<?php
$page_title = 'Tableau de bord Bureau';
$active_nav = 'bur-dashboard';
require_once __DIR__ . '/../layout/header.php';
require_role(['bureau']);

$chorale = current_chorale();

$choraleId = $user['chorale_id'];
$today = date('Y-m-d');

$nbMembresStmt = db()->prepare("SELECT COUNT(*) c FROM membres WHERE chorale_id = ? AND statut = 'actif'");
$nbMembresStmt->execute([$choraleId]);
$nbMembres = (int)$nbMembresStmt->fetch()['c'];

$stmt = db()->prepare("SELECT
    SUM(CASE WHEN type IN ('cotisation','don','autre_entree') THEN montant ELSE 0 END) AS entrees,
    SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END) AS sorties
    FROM finances WHERE chorale_id = ?");
$stmt->execute([$choraleId]);
$fin = $stmt->fetch();
$entrees = (float)($fin['entrees'] ?? 0);
$sorties = (float)($fin['sorties'] ?? 0);
$solde = $entrees - $sorties;

$moisCourant = date('Y-m');
$stmt = db()->prepare("SELECT COUNT(DISTINCT membre_id) c FROM finances WHERE chorale_id = ? AND type = 'cotisation' AND DATE_FORMAT(mois_concerne, '%Y-%m') = ?");
$stmt->execute([$choraleId, $moisCourant]);
$aJourCeMois = (int)$stmt->fetch()['c'];

$stmt = db()->prepare("SELECT COUNT(*) c FROM membres WHERE chorale_id = ? AND role = 'membre' AND statut = 'actif'");
$stmt->execute([$choraleId]);
$totalChoristes = (int)$stmt->fetch()['c'];

$resteAjour = max(0, $totalChoristes - $aJourCeMois);

$stmt = db()->prepare("SELECT type, COUNT(*) c FROM evenements WHERE chorale_id = ? AND date_evenement = CURDATE() GROUP BY type");
$stmt->execute([$choraleId]);
$todayEvents = ['Répétition' => 0, 'Concert' => 0, 'Messe' => 0, 'Autre' => 0];
foreach ($stmt->fetchAll() as $row) {
    $todayEvents[$row['type']] = (int)$row['c'];
}
$todayEventsTotal = array_sum($todayEvents);

$stmt = db()->prepare("SELECT COUNT(*) c FROM evenements WHERE chorale_id = ? AND date_evenement BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
$stmt->execute([$choraleId]);
$nextWeekEvents = (int)$stmt->fetch()['c'];

$stmt = db()->prepare("SELECT COUNT(*) c FROM membres WHERE chorale_id = ? AND statut = 'actif' AND date_creation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$stmt->execute([$choraleId]);
$nouveauxMembres = (int)$stmt->fetch()['c'];

$stmt = db()->prepare("SELECT * FROM evenements WHERE chorale_id = ? AND date_evenement >= CURDATE() ORDER BY date_evenement LIMIT 1");
$stmt->execute([$choraleId]);
$prochain = $stmt->fetch();

$presenceStats = ['present' => 0, 'absent' => 0, 'indecis' => 0];
if ($prochain) {
    $stmt = db()->prepare("SELECT statut, COUNT(*) c FROM presences WHERE evenement_id = ? GROUP BY statut");
    $stmt->execute([$prochain['id']]);
    foreach ($stmt->fetchAll() as $r) {
        $presenceStats[$r['statut']] = (int)$r['c'];
    }
}

$stmt = db()->prepare("SELECT f.*, m.nom, m.prenom FROM finances f LEFT JOIN membres m ON m.id = f.membre_id WHERE f.chorale_id = ? ORDER BY f.date_creation DESC LIMIT 5");
$stmt->execute([$choraleId]);
$recentes = $stmt->fetchAll();

$stmt = db()->prepare("SELECT titre, type, date_evenement, heure_debut, lieu FROM evenements WHERE chorale_id = ? AND date_evenement >= CURDATE() ORDER BY date_evenement ASC, heure_debut ASC LIMIT 4");
$stmt->execute([$choraleId]);
$agendaCourt = $stmt->fetchAll();

$timelineItems = [];
foreach ($recentes as $operation) {
    $timelineItems[] = [
        'kind' => 'finance',
        'title' => $operation['type'] === 'cotisation'
            ? 'Cotisation reçue — ' . trim(($operation['prenom'] ?? '') . ' ' . ($operation['nom'] ?? ''))
            : ucfirst(str_replace('_', ' ', (string)$operation['type'])),
        'subtitle' => $operation['description'] ?? 'Opération financière',
        'date' => $operation['date_operation'] ?? $operation['date_creation'] ?? null,
        'meta' => $operation['type'] === 'depense'
            ? '-' . format_montant((float)$operation['montant'])
            : '+' . format_montant((float)$operation['montant']),
        'accent' => $operation['type'] === 'depense' ? 'text-red-600' : 'text-green-700',
    ];
}
foreach ($agendaCourt as $event) {
    $timelineItems[] = [
        'kind' => 'event',
        'title' => $event['titre'],
        'subtitle' => trim(($event['type'] ?? 'Événement') . ' · ' . ($event['lieu'] ?? 'Lieu non renseigné')),
        'date' => $event['date_evenement'] ?? null,
        'meta' => $event['heure_debut'] ? substr($event['heure_debut'], 0, 5) : '—',
        'accent' => 'text-copper-600',
    ];
}
usort($timelineItems, static function (array $left, array $right): int {
    return strtotime((string)($right['date'] ?? 'now')) <=> strtotime((string)($left['date'] ?? 'now'));
});
?>

<div class="cc-dashboard-hero mb-6">
  <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
    <div class="max-w-3xl">
      <p class="cc-dashboard-kicker text-xs font-semibold uppercase tracking-[0.28em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · Bonjour <?= e($user['prenom']) ?></p>
      <h2 class="cc-dashboard-title font-display text-3xl lg:text-5xl font-semibold mt-3">Tableau de bord — Bureau</h2>
      <p class="cc-dashboard-subtitle text-sm lg:text-base text-white/78 mt-3 max-w-2xl">Vue d’ensemble de la chorale, des finances, des événements et des réponses de présence. La journée se pilote ici en quelques secondes.</p>
      <div class="mt-5 flex flex-wrap gap-2">
        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-3 py-1.5 text-sm text-white/90 backdrop-blur-sm"><i class="fa-solid fa-calendar-days text-copper-400"></i> <?= format_date_fr($today) ?></span>
        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-3 py-1.5 text-sm text-white/90 backdrop-blur-sm"><i class="fa-solid fa-users text-copper-400"></i> <?= $nbMembres ?> membres actifs</span>
        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-3 py-1.5 text-sm text-white/90 backdrop-blur-sm"><i class="fa-solid fa-bolt text-copper-400"></i> <?= $todayEventsTotal ?> événement(s) aujourd'hui</span>
      </div>
    </div>
    <div class="grid grid-cols-2 gap-3 lg:min-w-[24rem]">
      <a href="<?= base_url('bureau/membres') ?>" class="rounded-2xl bg-white/10 border border-white/10 p-4 backdrop-blur-sm cc-transition hover:bg-white/15">
        <p class="text-xs uppercase tracking-[0.24em] text-white/55 font-semibold">Membres</p>
        <p class="text-3xl font-bold text-white mt-2"><?= $nbMembres ?></p>
        <p class="text-xs text-white/65 mt-1">Vue générale</p>
      </a>
      <a href="<?= base_url('bureau/finances') ?>" class="rounded-2xl bg-white/10 border border-white/10 p-4 backdrop-blur-sm cc-transition hover:bg-white/15">
        <p class="text-xs uppercase tracking-[0.24em] text-white/55 font-semibold">Solde</p>
        <p class="text-3xl font-bold text-white mt-2"><?= format_montant($solde) ?></p>
        <p class="text-xs text-white/65 mt-1">Caisse de <?= e($chorale['nom_chorale'] ?? 'la chorale') ?></p>
      </a>
      <a href="<?= base_url('bureau/modules') ?>" class="rounded-2xl bg-white/10 border border-white/10 p-4 backdrop-blur-sm cc-transition hover:bg-white/15 col-span-2">
        <p class="text-xs uppercase tracking-[0.24em] text-white/55 font-semibold">Modules avancés</p>
        <p class="text-base font-semibold text-white mt-2">Centre analytique, exports, sauvegarde et évolutions IA</p>
        <p class="text-xs text-white/65 mt-1">Accès direct aux fonctions qui complètent le socle métier.</p>
      </a>
    </div>
  </div>
</div>

<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5 cc-transition hover:-translate-y-0.5">
    <div class="w-11 h-11 rounded-2xl bg-navy-900 text-white grid place-items-center mb-4 shadow-lg shadow-navy-900/10"><i class="fa-solid fa-users"></i></div>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900"><?= $nbMembres ?></p><p class="text-sm text-gray-600 mt-1">Membres actifs</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5 cc-transition hover:-translate-y-0.5">
    <div class="w-11 h-11 rounded-2xl bg-green-100 text-green-700 grid place-items-center mb-4"><i class="fa-solid fa-sack-dollar"></i></div>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-green-700"><?= format_montant($solde) ?></p><p class="text-sm text-gray-600 mt-1">Solde de caisse</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5 cc-transition hover:-translate-y-0.5">
    <div class="w-11 h-11 rounded-2xl bg-copper-100 text-copper-600 grid place-items-center mb-4"><i class="fa-solid fa-check-double"></i></div>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900"><?= $aJourCeMois ?>/<?= $totalChoristes ?></p><p class="text-sm text-gray-600 mt-1">Cotisations à jour</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5 cc-transition hover:-translate-y-0.5">
    <div class="w-11 h-11 rounded-2xl bg-red-100 text-red-600 grid place-items-center mb-4"><i class="fa-solid fa-arrow-trend-down"></i></div>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-red-600"><?= format_montant($sorties) ?></p><p class="text-sm text-gray-600 mt-1">Dépenses totales</p>
  </div>
</div>

<div class="grid xl:grid-cols-3 gap-6">
  <div class="xl:col-span-2 space-y-6">
    <div class="cc-surface-strong rounded-[1.75rem] p-5 sm:p-6">
      <div class="flex items-center justify-between gap-4 mb-5">
        <div>
          <h3 class="font-display text-2xl font-semibold text-navy-900">Aujourd'hui</h3>
          <p class="text-sm text-gray-600 mt-1">Réunissez les informations prioritaires de la journée en un coup d'œil.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full bg-sand-100 px-3 py-1.5 text-xs font-semibold text-navy-800">
          <i class="fa-solid fa-bolt text-copper-500"></i> Vue temps réel
        </span>
      </div>

      <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="cc-surface-strong rounded-2xl p-4 cc-transition hover:-translate-y-0.5">
          <p class="text-sm text-gray-600">Répétitions</p>
          <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= (int)$todayEvents['Répétition'] ?></p>
        </div>
        <div class="cc-surface-strong rounded-2xl p-4 cc-transition hover:-translate-y-0.5">
          <p class="text-sm text-gray-600">Concerts</p>
          <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= (int)$todayEvents['Concert'] ?></p>
        </div>
        <div class="cc-surface-strong rounded-2xl p-4 cc-transition hover:-translate-y-0.5">
          <p class="text-sm text-gray-600">Présences confirmées</p>
          <p class="cc-dashboard-stat__value text-3xl font-bold text-green-700 mt-2"><?= $presenceStats['present'] ?></p>
        </div>
        <div class="cc-surface-strong rounded-2xl p-4 cc-transition hover:-translate-y-0.5">
          <p class="text-sm text-gray-600">Absences</p>
          <p class="cc-dashboard-stat__value text-3xl font-bold text-red-600 mt-2"><?= $presenceStats['absent'] ?></p>
        </div>
      </div>

      <div class="grid lg:grid-cols-[1.1fr_0.9fr] gap-4 mt-5">
        <div class="cc-surface-strong rounded-2xl p-4">
          <div class="flex items-center justify-between gap-3 mb-3">
            <h4 class="font-semibold text-navy-900">Répartition du jour</h4>
            <span class="text-xs text-gray-600">Activité planifiée</span>
          </div>
          <?php
            $todayBreakdown = [
              'Répétitions' => (int)$todayEvents['Répétition'],
              'Concerts' => (int)$todayEvents['Concert'],
              'Messes' => (int)$todayEvents['Messe'],
              'Autres' => (int)$todayEvents['Autre'],
            ];
            $todayMax = max(1, max($todayBreakdown));
          ?>
          <div class="cc-chart-row">
            <?php foreach ($todayBreakdown as $label => $count): ?>
            <div class="cc-chart-bar">
              <div class="flex items-center justify-between text-sm">
                <span class="text-gray-600"><?= e($label) ?></span>
                <span class="font-semibold text-navy-900"><?= $count ?></span>
              </div>
              <div class="cc-chart-track">
                <div class="cc-chart-fill" style="width: <?= round(($count / $todayMax) * 100) ?>%"></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="cc-surface-strong rounded-2xl p-4">
          <div class="flex items-center justify-between gap-3 mb-3">
            <h4 class="font-semibold text-navy-900">Vue stratégique</h4>
            <span class="text-xs text-gray-600">7 jours</span>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div class="rounded-2xl bg-green-50 p-3">
              <p class="text-xs text-green-700 font-semibold uppercase tracking-[0.18em]">Cotisations à jour</p>
              <p class="text-2xl font-bold text-green-700 mt-2"><?= $aJourCeMois ?></p>
            </div>
            <div class="rounded-2xl bg-amber-50 p-3">
              <p class="text-xs text-amber-700 font-semibold uppercase tracking-[0.18em]">À relancer</p>
              <p class="text-2xl font-bold text-amber-700 mt-2"><?= $resteAjour ?></p>
            </div>
            <div class="cc-surface-strong rounded-2xl p-3 col-span-2">
              <div class="flex items-center justify-between text-sm mb-2">
                <span class="text-gray-600">Événements à venir</span>
                <span class="font-semibold text-navy-900"><?= $nextWeekEvents ?></span>
              </div>
              <div class="h-2 rounded-full bg-sand-100 overflow-hidden">
                <div class="h-full rounded-full bg-copper-500" style="width: <?= min(100, $nextWeekEvents * 12) ?>%"></div>
              </div>
              <p class="text-xs text-gray-600 mt-2">Lecture rapide de l’agenda pour le suivi de la semaine.</p>
            </div>
          </div>
        </div>
      </div>

      <div class="grid lg:grid-cols-2 gap-4 mt-5">
        <div class="cc-surface-strong rounded-2xl p-4">
          <div class="flex items-center justify-between mb-3">
            <h4 class="font-semibold text-navy-900">Santé financière</h4>
            <span class="text-xs text-gray-600">Solde global</span>
          </div>
          <div class="space-y-3">
            <div>
              <div class="flex items-center justify-between text-sm mb-1">
                <span class="text-gray-600">Entrées</span>
                <span class="font-semibold text-green-700"><?= format_montant($entrees) ?></span>
              </div>
              <div class="h-2 rounded-full bg-sand-100 overflow-hidden"><div class="h-full rounded-full bg-green-500" style="width: <?= $entrees > 0 ? 100 : 0 ?>%"></div></div>
            </div>
            <div>
              <div class="flex items-center justify-between text-sm mb-1">
                <span class="text-gray-600">Sorties</span>
                <span class="font-semibold text-red-600"><?= format_montant($sorties) ?></span>
              </div>
              <div class="h-2 rounded-full bg-sand-100 overflow-hidden"><div class="h-full rounded-full bg-red-500" style="width: <?= $entrees > 0 ? min(100, ($sorties / max($entrees, 1)) * 100) : 0 ?>%"></div></div>
            </div>
          </div>
        </div>

        <div class="cc-surface-strong rounded-2xl p-4">
          <div class="flex items-center justify-between mb-3">
            <h4 class="font-semibold text-navy-900">Progression cotisations</h4>
            <span class="text-xs text-gray-600"><?= $aJourCeMois ?>/<?= $totalChoristes ?></span>
          </div>
          <div class="h-3 rounded-full bg-sand-100 overflow-hidden">
            <div class="h-full rounded-full bg-copper-500" style="width: <?= $totalChoristes > 0 ? round(($aJourCeMois / $totalChoristes) * 100) : 0 ?>%"></div>
          </div>
          <p class="text-sm text-gray-600 mt-3"><?= $resteAjour ?> membre(s) restent à régulariser pour le mois en cours.</p>
          <div class="mt-4 grid grid-cols-2 gap-3 text-center">
            <div class="rounded-2xl bg-green-50 p-3">
              <p class="text-xl font-bold text-green-700"><?= $aJourCeMois ?></p>
              <p class="text-xs text-green-700">À jour</p>
            </div>
            <div class="rounded-2xl bg-amber-50 p-3">
              <p class="text-xl font-bold text-amber-700"><?= $resteAjour ?></p>
              <p class="text-xs text-amber-700">À relancer</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-5 sm:p-6">
      <div class="flex items-center justify-between gap-4 mb-4">
        <div>
          <h3 class="font-display text-2xl font-semibold text-navy-900">Activité récente</h3>
          <p class="text-sm text-gray-600 mt-1">Derniers mouvements financiers et rendez-vous à venir.</p>
        </div>
        <a href="<?= base_url('bureau/finances') ?>" class="text-sm text-copper-600 font-semibold hover:underline">Voir la caisse</a>
      </div>

      <?php if (!$timelineItems): ?>
        <p class="text-gray-600 text-sm py-8 text-center">Aucune activité récente.</p>
      <?php else: ?>
      <div class="cc-timeline">
        <?php foreach ($timelineItems as $item): ?>
        <div class="cc-timeline-item">
          <div class="cc-timeline-dot"></div>
          <div class="min-w-0">
            <p class="text-sm font-semibold text-navy-900 truncate"><?= e($item['title']) ?></p>
            <p class="text-xs text-gray-600 mt-1 truncate"><?= e($item['subtitle']) ?></p>
          </div>
          <div class="text-right shrink-0">
            <p class="text-xs text-gray-600"><?= $item['date'] ? format_date_fr($item['date']) : '' ?></p>
            <p class="text-sm font-semibold <?= e($item['accent']) ?> mt-1"><?= e($item['meta']) ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="mt-5 grid sm:grid-cols-2 gap-3">
        <?php foreach ($agendaCourt as $event): ?>
        <div class="cc-surface-strong rounded-2xl p-4">
          <div class="flex items-start justify-between gap-3">
            <div>
              <p class="text-sm font-semibold text-navy-900"><?= e($event['titre']) ?></p>
              <p class="text-xs text-gray-600 mt-1"><?= e($event['type']) ?> · <?= format_date_fr($event['date_evenement']) ?></p>
            </div>
            <span class="rounded-full bg-copper-100 px-2.5 py-1 text-[11px] font-semibold text-copper-700"><?= $event['heure_debut'] ? substr($event['heure_debut'], 0, 5) : '—' ?></span>
          </div>
          <p class="text-xs text-gray-600 mt-3"><?= e($event['lieu'] ?? 'Lieu non renseigné') ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-5 sm:p-6">
      <div class="flex items-center justify-between gap-4 mb-4">
        <div>
          <h3 class="font-display text-2xl font-semibold text-navy-900">Présence rapide</h3>
          <p class="text-sm text-gray-600 mt-1">Préparez le scan QR ou copiez le lien de présence pour l’événement à venir.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full bg-sand-100 px-3 py-1.5 text-xs font-semibold text-navy-800"><i class="fa-solid fa-qrcode text-copper-500"></i> QR / Scan</span>
      </div>

      <?php if (!$prochain): ?>
        <div class="cc-empty-state">
          <div class="w-14 h-14 rounded-2xl bg-sand-100 grid place-items-center text-copper-500 shadow-soft"><i class="fa-solid fa-calendar-check text-xl"></i></div>
          <div>
            <p class="font-semibold text-navy-900">Aucun événement prochain.</p>
            <p class="text-sm text-gray-600 mt-1">Le scan rapide apparaîtra dès qu’une répétition ou un concert est planifié.</p>
          </div>
        </div>
      <?php else: ?>
      <div class="grid lg:grid-cols-[1.1fr_0.9fr] gap-4">
        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Événement ciblé</p>
          <h4 class="font-semibold text-navy-900 mt-2 text-lg"><?= e($prochain['titre']) ?></h4>
          <p class="text-sm text-gray-600 mt-1"><?= format_date_fr($prochain['date_evenement']) ?> · <?= substr($prochain['heure_debut'], 0, 5) ?></p>
          <div class="mt-4 grid sm:grid-cols-3 gap-3 text-center">
            <div class="cc-surface-strong rounded-2xl p-3">
              <p class="text-lg font-bold text-green-700"><?= $presenceStats['present'] ?></p>
              <p class="text-[11px] text-green-600">Présents</p>
            </div>
            <div class="cc-surface-strong rounded-2xl p-3">
              <p class="text-lg font-bold text-red-600"><?= $presenceStats['absent'] ?></p>
              <p class="text-[11px] text-red-500">Absents</p>
            </div>
            <div class="cc-surface-strong rounded-2xl p-3">
              <p class="text-lg font-bold text-amber-700"><?= $presenceStats['indecis'] ?></p>
              <p class="text-[11px] text-amber-600">Indécis</p>
            </div>
          </div>
        </div>
        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Actions rapides</p>
          <div class="mt-3 space-y-3">
            <button type="button" id="presence-scan-open" class="w-full cc-btn-primary justify-center text-sm"><i class="fa-solid fa-camera mr-2"></i>Scanner un QR</button>
            <button type="button" id="presence-link-copy" class="w-full cc-btn-secondary justify-center text-sm"><i class="fa-solid fa-link mr-2"></i>Copier le lien de présence</button>
          </div>
          <p class="text-xs text-gray-600 mt-3">Le lien cible la fiche du prochain événement. Le scan utilise la caméra du navigateur si disponible.</p>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="space-y-6">
    <div class="cc-surface-strong rounded-[1.75rem] p-5 sm:p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Prochain événement</h3>
      <?php if (!$prochain): ?>
        <p class="text-gray-600 text-sm py-6 text-center">Aucun événement programmé.</p>
      <?php else: ?>
        <p class="font-semibold text-navy-900 text-lg"><?= e($prochain['titre']) ?></p>
        <p class="text-xs text-gray-600 mb-4 mt-1"><?= format_date_fr($prochain['date_evenement']) ?> à <?= substr($prochain['heure_debut'],0,5) ?></p>
        <div class="grid grid-cols-3 gap-2 text-center">
          <div class="bg-green-50 rounded-2xl py-3"><p class="font-bold text-green-700"><?= $presenceStats['present'] ?></p><p class="text-[10px] text-green-600">Présents</p></div>
          <div class="bg-red-50 rounded-2xl py-3"><p class="font-bold text-red-700"><?= $presenceStats['absent'] ?></p><p class="text-[10px] text-red-600">Absents</p></div>
          <div class="bg-amber-50 rounded-2xl py-3"><p class="font-bold text-amber-700"><?= $presenceStats['indecis'] ?></p><p class="text-[10px] text-amber-600">Indécis</p></div>
        </div>
        <div class="mt-4 rounded-2xl bg-sand-100 p-4 text-sm text-gray-700">
          <div class="flex items-center gap-2 text-navy-900 font-semibold"><i class="fa-solid fa-location-dot text-copper-500"></i> <?= e($prochain['lieu'] ?? 'Lieu non défini') ?></div>
          <p class="mt-2">Gestion en temps réel des réponses et de la présence des membres.</p>
        </div>
      <?php endif; ?>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-5 sm:p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Nouveaux repères</h3>
      <div class="grid gap-3">
        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-sm text-gray-600">Nouveaux membres (30 jours)</p>
          <p class="text-2xl font-bold text-navy-900 mt-1"><?= $nouveauxMembres ?></p>
        </div>
        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-sm text-gray-600">Événements à venir</p>
          <p class="text-2xl font-bold text-navy-900 mt-1"><?= $nextWeekEvents ?></p>
        </div>
        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-sm text-gray-600">Membres à relancer</p>
          <p class="text-2xl font-bold text-navy-900 mt-1"><?= $resteAjour ?></p>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($prochain): ?>
<div id="presence-scan-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm p-4">
  <div class="min-h-full grid place-items-center">
    <div class="cc-surface-strong rounded-[1.75rem] p-6 w-full max-w-xl cc-transition shadow-glow">
      <div class="flex items-start justify-between gap-4 mb-4">
        <div>
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Scan rapide</p>
          <h3 class="font-display text-2xl font-semibold text-navy-900 mt-2">Scanner un QR de présence</h3>
          <p class="text-sm text-gray-600 mt-1">Autorisez la caméra puis visez le QR du membre ou de l’événement.</p>
        </div>
        <button type="button" id="presence-scan-close" class="w-10 h-10 rounded-full border border-sand-500 text-navy-700 hover:bg-sand-100 cc-transition"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <div class="grid lg:grid-cols-[1fr_0.9fr] gap-4 items-start">
        <div class="rounded-2xl bg-navy-900 overflow-hidden min-h-[280px] grid place-items-center relative">
          <video id="presence-video" class="w-full h-full object-cover hidden" playsinline></video>
          <div id="presence-camera-placeholder" class="text-center text-white/70 p-8">
            <div class="w-16 h-16 rounded-2xl bg-white/10 grid place-items-center mx-auto mb-3"><i class="fa-solid fa-camera text-xl text-copper-400"></i></div>
            <p class="font-semibold">Caméra en attente</p>
            <p class="text-sm mt-1">Démarrez le scanner pour activer la lecture QR.</p>
          </div>
        </div>
        <div class="space-y-3">
          <div class="cc-surface-strong rounded-2xl p-4">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Événement</p>
            <p class="font-semibold text-navy-900 mt-1"><?= e($prochain['titre']) ?></p>
            <p class="text-sm text-gray-600 mt-1"><?= format_date_fr($prochain['date_evenement']) ?> · <?= substr($prochain['heure_debut'], 0, 5) ?></p>
          </div>
          <div class="cc-surface-strong rounded-2xl p-4">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Lien de présence</p>
            <p class="text-sm text-gray-600 mt-1 break-all"><?= base_url('membre/calendrier') ?></p>
          </div>
          <p id="presence-scan-status" class="text-sm text-gray-600">Prêt à scanner.</p>
          <div class="flex gap-2">
            <button type="button" id="presence-scan-start" class="cc-btn-primary flex-1 text-sm justify-center">Démarrer</button>
            <button type="button" id="presence-scan-stop" class="cc-btn-secondary flex-1 text-sm justify-center">Arrêter</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(function() {
  const openBtn = document.getElementById('presence-scan-open');
  const copyBtn = document.getElementById('presence-link-copy');
  const modal = document.getElementById('presence-scan-modal');
  const closeBtn = document.getElementById('presence-scan-close');
  const startBtn = document.getElementById('presence-scan-start');
  const stopBtn = document.getElementById('presence-scan-stop');
  const status = document.getElementById('presence-scan-status');
  const video = document.getElementById('presence-video');
  const placeholder = document.getElementById('presence-camera-placeholder');
  let stream = null;
  let detector = null;
  let rafId = null;

  async function startScanner() {
    if (!modal) return;
    modal.classList.remove('hidden');
    if (!navigator.mediaDevices?.getUserMedia) {
      status.textContent = 'Caméra non disponible dans ce navigateur.';
      return;
    }
    try {
      if (!detector && 'BarcodeDetector' in window) {
        detector = new BarcodeDetector({ formats: ['qr_code'] });
      }
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
      video.srcObject = stream;
      video.classList.remove('hidden');
      placeholder.classList.add('hidden');
      await video.play();
      status.textContent = 'Scanner actif. Visez un QR.';

      const tick = async () => {
        if (!stream) return;
        if (detector) {
          try {
            const codes = await detector.detect(video);
            if (codes.length) {
              status.textContent = 'QR détecté: ' + codes[0].rawValue;
              window.CCToast?.show('QR détecté.', 'success', 2200);
              stopScanner();
              return;
            }
          } catch (e) {}
        }
        rafId = requestAnimationFrame(tick);
      };
      tick();
    } catch (error) {
      status.textContent = 'Impossible d’accéder à la caméra.';
    }
  }

  function stopScanner() {
    if (rafId) cancelAnimationFrame(rafId);
    rafId = null;
    if (stream) {
      stream.getTracks().forEach(track => track.stop());
      stream = null;
    }
    video.pause();
    video.srcObject = null;
    video.classList.add('hidden');
    placeholder.classList.remove('hidden');
    if (status) status.textContent = 'Prêt à scanner.';
  }

  openBtn?.addEventListener('click', startScanner);
  startBtn?.addEventListener('click', startScanner);
  stopBtn?.addEventListener('click', stopScanner);
  closeBtn?.addEventListener('click', () => { stopScanner(); modal.classList.add('hidden'); });
  modal?.addEventListener('click', (event) => {
    if (event.target === modal) { stopScanner(); modal.classList.add('hidden'); }
  });

  copyBtn?.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText('<?= base_url('membre/calendrier') ?>');
      window.CCToast?.show('Lien de présence copié.', 'success', 2200);
    } catch (error) {
      window.CCToast?.show('Impossible de copier le lien.', 'error', 2200);
    }
  });
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
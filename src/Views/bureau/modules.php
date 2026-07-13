<?php
$page_title = 'Modules avancés';
$active_nav = 'bur-modules';
require_once __DIR__ . '/../layout/header.php';
require_role(['bureau']);

$chorale = current_chorale();

$scoreDisponible = 7;
$scoreEnPreparation = 5;
$totalPupitres = array_sum(array_map(static fn($row) => (int)$row['c'], $repartitionPupitres));
$pupitreMax = max(1, max(array_map(static fn($row) => (int)$row['c'], $repartitionPupitres ?: [['c' => 0]])));
?>

<div class="cc-dashboard-hero mb-6">
  <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
    <div class="max-w-3xl">
      <p class="cc-dashboard-kicker text-xs font-semibold uppercase tracking-[0.28em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · extensions</p>
      <h2 class="cc-dashboard-title font-display text-3xl lg:text-5xl font-semibold mt-3">Modules avancés</h2>
      <p class="cc-dashboard-subtitle text-sm lg:text-base text-white/78 mt-3 max-w-2xl">Vue d'ensemble des fonctionnalités déjà en place et des modules à brancher pour atteindre le niveau SaaS demandé dans le cahier des charges.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="<?= base_url('bureau/rapport') ?>" class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-4 py-2 text-sm text-white/90 backdrop-blur-sm cc-transition hover:bg-white/15"><i class="fa-solid fa-print text-copper-400"></i> Export PDF</a>
      <a href="<?= base_url('bureau/evenements') ?>" class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-4 py-2 text-sm text-white/90 backdrop-blur-sm cc-transition hover:bg-white/15"><i class="fa-solid fa-calendar-plus text-copper-400"></i> Agenda</a>
    </div>
  </div>
</div>

<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Modules actifs</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= $scoreDisponible ?></p>
    <p class="text-sm text-gray-600 mt-1">Déjà utilisables aujourd'hui</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Modules à brancher</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-copper-600 mt-2"><?= $scoreEnPreparation ?></p>
    <p class="text-sm text-gray-600 mt-1">Prêts pour la prochaine itération</p>
  </div>
  <a href="<?= base_url('bureau/documents') ?>" class="cc-dashboard-stat rounded-[1.5rem] p-5 cc-transition hover:-translate-y-0.5 hover:shadow-soft block">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Documents</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= $nbPartitions + $nbAudios ?></p>
    <p class="text-sm text-gray-600 mt-1">Partitions et audios hébergés localement</p>
  </a>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Activité 30 j</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-green-700 mt-2"><?= $activiteRecente ?></p>
    <p class="text-sm text-gray-600 mt-1">Journal et mises à jour récentes</p>
  </div>
</div>

<div class="grid xl:grid-cols-3 gap-6">
  <div class="xl:col-span-2 space-y-6">
    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <div class="flex items-center justify-between gap-4 mb-4">
        <div>
          <h3 class="font-display text-2xl font-semibold text-navy-900">Centre analytique</h3>
          <p class="text-sm text-gray-600 mt-1">Mesure les volumes déjà disponibles dans l'application.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full bg-sand-100 px-3 py-1.5 text-xs font-semibold text-navy-800"><i class="fa-solid fa-chart-column text-copper-500"></i> Vue locale</span>
      </div>

      <div class="grid sm:grid-cols-2 gap-4">
        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-sm text-gray-600">Membres actifs</p>
          <p class="text-3xl font-bold text-navy-900 mt-2"><?= $membresActifs ?></p>
        </div>
        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-sm text-gray-600">Membres inactifs</p>
          <p class="text-3xl font-bold text-red-600 mt-2"><?= $membresInactifs ?></p>
        </div>
      </div>

      <div class="mt-5">
        <div class="flex items-center justify-between mb-3">
          <h4 class="font-semibold text-navy-900">Répartition par pupitre</h4>
          <span class="text-xs text-gray-600"><?= $totalPupitres ?> choristes actifs</span>
        </div>
        <div class="space-y-3">
          <?php foreach ($repartitionPupitres as $row): $width = round(((int)$row['c'] / $pupitreMax) * 100); ?>
          <div>
            <div class="flex items-center justify-between text-sm mb-1">
              <span class="text-gray-600"><?= e($row['pupitre']) ?></span>
              <span class="font-semibold text-navy-900"><?= (int)$row['c'] ?></span>
            </div>
            <div class="cc-chart-track"><div class="cc-chart-fill" style="width: <?= $width ?>%"></div></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="grid lg:grid-cols-3 gap-4 mt-6">
        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Finances du mois</p>
          <p class="text-2xl font-bold text-navy-900 mt-2"><?= number_format((float)($financesMois['entrees'] ?? 0), 0, ',', ' ') ?> FCFA</p>
          <p class="text-sm text-gray-600 mt-2">Entrées: <?= number_format((float)($financesMois['entrees'] ?? 0), 0, ',', ' ') ?> · Sorties: <?= number_format((float)($financesMois['depenses'] ?? 0), 0, ',', ' ') ?></p>
          <p class="text-sm font-semibold text-<?= $soldeMois >= 0 ? 'green' : 'red' ?>-700 mt-2">Solde: <?= number_format($soldeMois, 0, ',', ' ') ?> FCFA</p>
        </div>

        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Présence prochaine répétition</p>
          <?php if ($prochainEvenement && $presenceStats): ?>
            <p class="text-2xl font-bold text-navy-900 mt-2"><?= e($prochainEvenement['titre']) ?></p>
            <p class="text-sm text-gray-600 mt-1"><?= format_date_fr($prochainEvenement['date_evenement']) ?></p>
            <p class="text-sm text-gray-700 mt-2">Présents: <?= (int)($presenceStats['present'] ?? 0) ?> · Absents: <?= (int)($presenceStats['absent'] ?? 0) ?> · Indécis: <?= (int)($presenceStats['indecis'] ?? 0) ?></p>
          <?php else: ?>
            <p class="text-sm text-gray-600 mt-2">Aucun événement à venir pour calculer la présence.</p>
          <?php endif; ?>
        </div>

        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Évolution 6 mois</p>
          <?php if ($evolutionFinances): ?>
            <div class="mt-3 space-y-2">
              <?php foreach ($evolutionFinances as $row): ?>
                <div class="flex items-center justify-between text-sm">
                  <span class="text-gray-600"><?= mois_annee_fr($row['mois'] . '-01') ?></span>
                  <span class="font-semibold text-navy-900"><?= number_format((float)$row['entrees'] - (float)$row['depenses'], 0, ',', ' ') ?> FCFA</span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="text-sm text-gray-600 mt-2">Aucune opération financière récente.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <div class="flex items-center justify-between gap-4 mb-4">
        <div>
          <h3 class="font-display text-2xl font-semibold text-navy-900">Modules à finaliser</h3>
          <p class="text-sm text-gray-500 mt-1">Ce qui manque encore pour couvrir tout le cahier des charges sans refonte.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full bg-copper-100 px-3 py-1.5 text-xs font-semibold text-copper-700"><i class="fa-solid fa-layer-group"></i> État du socle</span>
      </div>

      <div class="grid md:grid-cols-2 gap-4">
        <a href="<?= base_url('bureau/anniversaires') ?>" class="cc-surface-strong rounded-2xl p-4 cc-transition hover:-translate-y-0.5 hover:shadow-soft block">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Anniversaires</p>
          <p class="font-semibold text-navy-900 mt-2">À brancher sur la base membre</p>
          <p class="text-sm text-gray-600 mt-1">Le module fonctionne quand la colonne date de naissance est disponible dans la base locale.</p>
        </a>
        <a href="<?= base_url('bureau/documents') ?>" class="cc-surface-strong rounded-2xl p-4 cc-transition hover:-translate-y-0.5 hover:shadow-soft block">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Documents</p>
          <p class="font-semibold text-navy-900 mt-2">Inventaire musical prêt à imprimer</p>
          <p class="text-sm text-gray-600 mt-1">Partitions, audios et dossiers sont consolidés dans une vue bureau dédiée.</p>
        </a>
        <a href="<?= base_url('bureau/gamification') ?>" class="cc-surface-strong rounded-2xl p-4 cc-transition hover:-translate-y-0.5 hover:shadow-soft block">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Gamification</p>
          <p class="font-semibold text-navy-900 mt-2">Badges et défis prêts à modéliser</p>
          <p class="text-sm text-gray-600 mt-1">Les critères sont calculés à partir des présences, cotisations et ancienneté.</p>
        </a>
        <a href="<?= base_url('bureau/communication') ?>" class="cc-surface-strong rounded-2xl p-4 cc-transition hover:-translate-y-0.5 hover:shadow-soft block">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Communication</p>
          <p class="font-semibold text-navy-900 mt-2">Commentaires, réactions, accusés de lecture</p>
          <p class="text-sm text-gray-600 mt-1">Les annonces et notifications sont déjà là ; le niveau conversationnel reste à compléter.</p>
        </a>
        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">IA prête</p>
          <p class="font-semibold text-navy-900 mt-2">Architecture compatible assistant</p>
          <p class="text-sm text-gray-600 mt-1">Les requêtes “qui est absent”, “qui n’a pas payé” et “quel chant dimanche” peuvent se brancher sans refonte.</p>
        </div>
      </div>
    </div>
  </div>

  <div class="space-y-6">
    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Exports et sauvegardes</h3>
      <div class="space-y-3">
        <a href="<?= base_url('bureau/rapport') ?>" class="cc-btn-primary w-full justify-center text-sm"><i class="fa-solid fa-file-pdf mr-2"></i>Rapport PDF</a>
        <button type="button" onclick="window.print()" class="cc-btn-secondary w-full justify-center text-sm"><i class="fa-solid fa-print mr-2"></i>Impression navigateur</button>
        <div class="cc-surface-strong rounded-2xl p-4 text-sm text-gray-700">
          <p class="font-semibold text-navy-900 mb-2">Sauvegarde locale</p>
          <p class="mb-1">Windows: scripts/backup.bat</p>
          <p>Linux/Mac: scripts/backup.sh</p>
        </div>
      </div>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Journal d’activité</h3>
      <?php if (!$journal): ?>
        <div class="cc-empty-state">
          <div class="w-12 h-12 rounded-2xl bg-sand-100 grid place-items-center text-copper-500"><i class="fa-solid fa-clock-rotate-left"></i></div>
          <p class="text-sm text-gray-600">Aucune entrée récente.</p>
        </div>
      <?php else: ?>
        <div class="space-y-3">
          <?php foreach ($journal as $item): ?>
          <div class="cc-surface-strong rounded-2xl p-4">
            <p class="text-sm font-semibold text-navy-900"><?= e($item['action']) ?></p>
            <p class="text-xs text-gray-600 mt-1"><?= format_date_fr($item['date_action']) ?></p>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">PWA et offline</h3>
      <div class="space-y-3 text-sm text-gray-600">
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i>Cache local et service worker actifs.</p>
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i>Installation mobile disponible.</p>
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i>Navigation clavier et raccourcis déjà branchés.</p>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
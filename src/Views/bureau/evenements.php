<?php
$page_title = 'Événements';
$active_nav = 'bur-evenements';
require_once __DIR__ . '/../layout/header.php';
require_role(['bureau']);

$chorale = current_chorale();

$choraleId = $user['chorale_id'];
$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['form_action'] ?? '';
    try {
        if ($action === 'creer_evenement') {
            $titre = trim($_POST['titre'] ?? '');
            $type = $_POST['type'] ?? 'Répétition';
            $date = $_POST['date_evenement'] ?? '';
            $heureDebut = $_POST['heure_debut'] ?: null;
            $heureFin = $_POST['heure_fin'] ?: null;
            $lieu = trim($_POST['lieu'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if ($titre === '' || $date === '') throw new RuntimeException('Le titre et la date sont obligatoires.');
            $stmt = db()->prepare('INSERT INTO evenements (chorale_id, titre, type, date_evenement, heure_debut, heure_fin, lieu, description, cree_par) VALUES (?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$choraleId, $titre, $type, $date, $heureDebut, $heureFin, $lieu ?: null, $description ?: null, $user['id']]);
            $success = 'Événement créé avec succès.';
        }
        if ($action === 'supprimer_evenement') {
            $id = (int)$_POST['evenement_id'];
            db()->prepare('DELETE FROM evenements WHERE id = ? AND chorale_id = ?')->execute([$id, $choraleId]);
            $success = 'Événement supprimé.';
        }
    } catch (Throwable $e) { $errors[] = $e->getMessage(); }
}

$stmt = db()->prepare('SELECT * FROM evenements WHERE chorale_id = ? ORDER BY date_evenement DESC, heure_debut DESC');
$stmt->execute([$choraleId]);
$evenements = $stmt->fetchAll();
$token = csrf_token();
$today = date('Y-m-d');
$upcoming = array_filter($evenements, fn($e) => strtotime($e['date_evenement']) >= strtotime($today));
$todayEvents = array_filter($evenements, fn($e) => $e['date_evenement'] === $today);
$concertsMesses = array_filter($evenements, fn($e) => in_array($e['type'], ['Messe', 'Concert'], true));
?>

<div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · bureau</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Planification des événements</h2>
    <p class="text-sm text-gray-500 mt-2">Répétitions, messes et concerts de la chorale.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <a href="<?= base_url('bureau/evenements?format=csv') ?>" class="bg-white border border-sand-500 text-navy-800 text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5"><i class="fa-solid fa-file-csv mr-2 text-copper-600"></i>CSV</a>
    <button onclick="document.getElementById('modal-evenement').classList.remove('hidden')" class="bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-calendar-plus mr-2"></i>Nouvel événement</button>
  </div>
</div>

<?php if ($success): ?><div class="mb-4 rounded-2xl bg-green-50 text-green-700 text-sm px-4 py-3 cc-enter shadow-soft"><i class="fa-solid fa-circle-check mr-2"></i><?= e($success) ?></div><?php endif; ?>
<?php foreach ($errors as $err): ?><div class="mb-4 rounded-2xl bg-red-50 text-red-700 text-sm px-4 py-3 cc-enter shadow-soft"><i class="fa-solid fa-triangle-exclamation mr-2"></i><?= e($err) ?></div><?php endforeach; ?>

<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  <div class="cc-surface-strong rounded-[1.5rem] p-5"><p class="text-sm text-gray-500">Total</p><p class="text-3xl font-bold text-navy-900 mt-2"><?= count($evenements) ?></p></div>
  <div class="cc-surface-strong rounded-[1.5rem] p-5"><p class="text-sm text-gray-500">À venir</p><p class="text-3xl font-bold text-navy-900 mt-2"><?= count($upcoming) ?></p></div>
  <div class="cc-surface-strong rounded-[1.5rem] p-5"><p class="text-sm text-gray-500">Aujourd'hui</p><p class="text-3xl font-bold text-navy-900 mt-2"><?= count($todayEvents) ?></p></div>
  <div class="cc-surface-strong rounded-[1.5rem] p-5"><p class="text-sm text-gray-500">Messes / concerts</p><p class="text-3xl font-bold text-navy-900 mt-2"><?= count($concertsMesses) ?></p></div>
</div>

<div class="cc-surface-strong rounded-[1.75rem] p-6 mb-6">
  <div class="flex items-center justify-between gap-4 mb-4">
    <div>
      <h3 class="font-display text-2xl font-semibold text-navy-900">Lecture rapide</h3>
      <p class="text-sm text-gray-500 mt-1">Les événements à venir sont affichés en priorité pour le suivi du bureau.</p>
    </div>
    <span class="inline-flex items-center gap-2 rounded-full bg-sand-100 px-3 py-1.5 text-xs font-semibold text-navy-800"><i class="fa-solid fa-calendar-days text-copper-500"></i> Planning local</span>
  </div>
  <div class="grid md:grid-cols-3 gap-4">
    <div class="rounded-2xl bg-sand-100 p-4">
      <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Prochain total</p>
      <p class="text-2xl font-bold text-navy-900 mt-2"><?= count($upcoming) ?></p>
      <p class="text-sm text-gray-500 mt-1">Événements restants dans l’agenda.</p>
    </div>
    <div class="rounded-2xl bg-sand-100 p-4">
      <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Aujourd’hui</p>
      <p class="text-2xl font-bold text-navy-900 mt-2"><?= count($todayEvents) ?></p>
      <p class="text-sm text-gray-500 mt-1">À préparer ou rappeler immédiatement.</p>
    </div>
    <div class="rounded-2xl bg-sand-100 p-4">
      <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Messes / concerts</p>
      <p class="text-2xl font-bold text-navy-900 mt-2"><?= count($concertsMesses) ?></p>
      <p class="text-sm text-gray-500 mt-1">Les rendez-vous de visibilité externe.</p>
    </div>
  </div>
</div>

<div class="cc-surface-strong rounded-[1.75rem] overflow-hidden">
  <div class="overflow-x-auto">
  <table class="w-full text-sm">
    <thead><tr class="text-left text-gray-400 border-b border-sand-500 bg-sand-100/70">
      <th class="py-3 px-5 font-medium">Date</th><th class="py-3 px-5 font-medium">Titre</th>
      <th class="py-3 px-5 font-medium">Type</th><th class="py-3 px-5 font-medium">Lieu</th><th class="py-3 px-5 font-medium">Présences</th><th class="py-3 px-5 font-medium"></th>
    </tr></thead>
    <tbody>
      <?php foreach ($evenements as $ev): $badge = badge_type_evenement($ev['type']);
        $stmt = db()->prepare("SELECT statut, COUNT(*) c FROM presences WHERE evenement_id = ? GROUP BY statut");
        $stmt->execute([$ev['id']]);
        $counts = ['present'=>0,'absent'=>0,'indecis'=>0];
        foreach ($stmt->fetchAll() as $c) { $counts[$c['statut']] = (int)$c['c']; }
      ?>
      <tr class="border-b border-sand-500/70 last:border-0 hover:bg-sand-100/50 cc-transition">
        <td class="py-3 px-5 text-gray-500"><?= format_date_fr($ev['date_evenement']) ?><br><span class="text-xs text-gray-400"><?= substr($ev['heure_debut'],0,5) ?></span></td>
        <td class="py-3 px-5 font-medium text-navy-900"><?= e($ev['titre']) ?></td>
        <td class="py-3 px-5"><span class="text-xs font-semibold px-2 py-1 rounded-full <?= $badge['bg'] ?> <?= $badge['text'] ?>"><?= e($ev['type']) ?></span></td>
        <td class="py-3 px-5 text-gray-500"><?= e($ev['lieu'] ?? '—') ?></td>
        <td class="py-3 px-5 text-xs">
          <span class="text-green-600 mr-2"><i class="fa-solid fa-check"></i> <?= $counts['present'] ?></span>
          <span class="text-red-600 mr-2"><i class="fa-solid fa-xmark"></i> <?= $counts['absent'] ?></span>
          <span class="text-amber-600"><i class="fa-solid fa-question"></i> <?= $counts['indecis'] ?></span>
        </td>
        <td class="py-3 px-5">
          <form method="post" onsubmit="return confirm('Supprimer cet événement ?');">
            <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
            <input type="hidden" name="form_action" value="supprimer_evenement">
            <input type="hidden" name="evenement_id" value="<?= $ev['id'] ?>">
            <button class="text-red-400 hover:text-red-600"><i class="fa-solid fa-trash text-xs"></i></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php if (!$evenements): ?><p class="text-gray-400 text-sm py-10 text-center">Aucun événement programmé.</p><?php endif; ?>
</div>

<div id="modal-evenement" class="hidden fixed inset-0 bg-black/50 z-50 grid place-items-center p-4">
  <div class="cc-surface-strong rounded-[1.75rem] p-6 w-full max-w-md cc-transition">
    <h3 class="font-display font-semibold text-navy-900 mb-4">Nouvel événement</h3>
    <form method="post" class="space-y-3">
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <input type="hidden" name="form_action" value="creer_evenement">
      <input type="text" name="titre" required placeholder="Titre (ex : Répétition hebdomadaire)" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <select name="type" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
        <option value="Répétition">Répétition</option><option value="Messe">Messe</option><option value="Concert">Concert</option><option value="Autre">Autre</option>
      </select>
      <input type="date" name="date_evenement" required class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <div class="grid grid-cols-2 gap-3">
        <input type="time" name="heure_debut" value="18:30" class="px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
        <input type="time" name="heure_fin" value="20:30" class="px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      </div>
      <input type="text" name="lieu" placeholder="Lieu" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <textarea name="description" placeholder="Description (optionnel)" rows="2" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white"></textarea>
      <div class="flex gap-2 justify-end pt-2">
        <button type="button" onclick="document.getElementById('modal-evenement').classList.add('hidden')" class="px-4 py-2 text-sm rounded-2xl border border-sand-500">Annuler</button>
        <button type="submit" class="px-4 py-2 text-sm rounded-2xl bg-navy-900 text-white font-semibold">Créer</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
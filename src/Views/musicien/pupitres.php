<?php
$page_title = 'Suivi des pupitres';
$active_nav = 'mus-pupitres';
require_once __DIR__ . '/../layout/header.php';
require_role(['musicien']);

$chorale = current_chorale();

$choraleId = $user['chorale_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $partitionId = (int)$_POST['partition_id'];
    $membreId = (int)$_POST['membre_id'];
    $niveau = $_POST['niveau'] === 'maitrise' ? 'maitrise' : 'en_cours';
    db()->prepare(
        'INSERT INTO pupitre_validations (chorale_id, partition_id, membre_id, valide_par, niveau)
         VALUES (?,?,?,?,?)
         ON DUPLICATE KEY UPDATE niveau = VALUES(niveau), valide_par = VALUES(valide_par), date_validation = NOW()'
    )->execute([$choraleId, $partitionId, $membreId, $user['id'], $niveau]);
    flash_set('success', 'Validation enregistrée.');
    header('Location: ' . base_url('musicien/pupitres?partition=' . $partitionId));
    exit;
}

$stmt = db()->prepare('SELECT id, titre FROM partitions WHERE chorale_id = ? ORDER BY titre');
$stmt->execute([$choraleId]);
$partitions = $stmt->fetchAll();

$partitionId = (int)($_GET['partition'] ?? ($partitions[0]['id'] ?? 0));

$stmt = db()->prepare("SELECT id, nom, prenom, pupitre FROM membres WHERE chorale_id = ? AND statut = 'actif' AND role = 'membre' ORDER BY pupitre, nom");
$stmt->execute([$choraleId]);
$membres = $stmt->fetchAll();

$validations = [];
if ($partitionId) {
    $stmt = db()->prepare('SELECT membre_id, niveau FROM pupitre_validations WHERE partition_id = ?');
    $stmt->execute([$partitionId]);
    foreach ($stmt->fetchAll() as $v) { $validations[$v['membre_id']] = $v['niveau']; }
}
$token = csrf_token();
?>

<div class="mb-6">
  <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em] mb-2"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · musicien</p>
  <h2 class="font-display text-2xl font-semibold text-navy-900">Suivi des pupitres</h2>
  <p class="text-sm text-gray-600">Validez l'apprentissage de chaque choriste, œuvre par œuvre.</p>
</div>

<?php if (!$partitions): ?>
  <div class="cc-empty-state"><div class="w-14 h-14 rounded-2xl bg-sand-100 grid place-items-center text-copper-500 shadow-soft"><i class="fa-solid fa-folder-open text-xl"></i></div><p class="font-semibold text-navy-900">Ajoutez d'abord des partitions dans la bibliothèque.</p><p class="text-sm text-gray-600">Le suivi des pupitres apparaîtra ici dès qu'une œuvre sera disponible.</p></div>
<?php else: ?>

<div class="cc-filter-bar pb-2 mb-6 overflow-x-auto">
  <?php foreach ($partitions as $p): ?>
  <a href="<?= base_url('musicien/pupitres?partition=' . $p['id']) ?>" class="cc-filter-pill shrink-0 <?= $partitionId === (int)$p['id'] ? 'is-active' : '' ?>"><?= e($p['titre']) ?></a>
  <?php endforeach; ?>
</div>

<div class="cc-table-shell">
  <table class="w-full text-sm">
    <thead><tr class="text-left text-gray-500 border-b border-violet-50">
      <th class="py-3 px-5 font-medium">Choriste</th>
      <th class="py-3 px-5 font-medium">Pupitre</th>
      <th class="py-3 px-5 font-medium">Niveau</th>
      <th class="py-3 px-5 font-medium">Action</th>
    </tr></thead>
    <tbody>
      <?php foreach ($membres as $m): $niveau = $validations[$m['id']] ?? null; ?>
      <tr class="border-b border-violet-50 last:border-0">
        <td class="py-3 px-5 font-medium"><?= e($m['prenom']) ?> <?= e($m['nom']) ?></td>
        <td class="py-3 px-5 text-gray-500"><?= e($m['pupitre']) ?></td>
        <td class="py-3 px-5">
          <?php if ($niveau === 'maitrise'): ?>
            <span class="inline-flex items-center text-xs font-bold px-2.5 py-1 rounded-full bg-green-100 text-green-800 border border-green-200"><i class="fa-solid fa-star mr-1"></i>Maîtrisé</span>
          <?php elseif ($niveau === 'en_cours'): ?>
            <span class="inline-flex items-center text-xs font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-200"><i class="fa-solid fa-clock mr-1"></i>En cours</span>
          <?php else: ?>
            <span class="inline-flex items-center text-xs font-bold px-2.5 py-1 rounded-full bg-sand-100 text-navy-900 border border-sand-500">Non évalué</span>
          <?php endif; ?>
        </td>
        <td class="py-3 px-5">
          <form method="post" class="flex gap-1.5">
            <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
            <input type="hidden" name="partition_id" value="<?= $partitionId ?>">
            <input type="hidden" name="membre_id" value="<?= $m['id'] ?>">
            <button name="niveau" value="en_cours" class="text-xs px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-800 font-semibold hover:bg-amber-100 cc-transition">En cours</button>
            <button name="niveau" value="maitrise" class="text-xs px-2.5 py-1.5 rounded-lg bg-green-50 text-green-800 font-semibold hover:bg-green-100 cc-transition">Maîtrisé</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
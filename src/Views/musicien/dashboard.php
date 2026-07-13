<?php
$page_title = 'Espace musicien';
$active_nav = 'mus-dashboard';
require_once __DIR__ . '/../layout/header.php';
require_role(['musicien']);

$chorale = current_chorale();

$choraleId = $user['chorale_id'];
$nbPartitions = db()->prepare("SELECT COUNT(*) c FROM partitions WHERE chorale_id = ?");
$nbPartitions->execute([$choraleId]);
$nbPartitions = $nbPartitions->fetch()['c'];

$nbAudios = db()->prepare("SELECT COUNT(*) c FROM audios WHERE chorale_id = ?");
$nbAudios->execute([$choraleId]);
$nbAudios = $nbAudios->fetch()['c'];

$nbDossiers = db()->prepare("SELECT COUNT(*) c FROM dossiers WHERE chorale_id = ?");
$nbDossiers->execute([$choraleId]);
$nbDossiers = $nbDossiers->fetch()['c'];

$stmt = db()->prepare("SELECT p.*, COUNT(a.id) nb_audios FROM partitions p LEFT JOIN audios a ON a.partition_id = p.id WHERE p.chorale_id = ? GROUP BY p.id ORDER BY p.date_ajout DESC LIMIT 5");
$stmt->execute([$choraleId]);
$recentes = $stmt->fetchAll();
?>

<div class="mb-6">
  <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em] mb-2"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · musicien</p>
  <h2 class="font-display text-2xl font-semibold text-navy-900">Espace musicien</h2>
  <p class="text-sm text-gray-600">Gérez la bibliothèque musicale de la chorale.</p>
</div>

<div class="grid sm:grid-cols-3 gap-4 mb-8">
  <div class="bg-white rounded-2xl border border-violet-100 p-5 flex items-center gap-4 cc-transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-violet-100/60">
    <div class="w-12 h-12 rounded-xl bg-violet-100 text-violet-600 grid place-items-center"><i class="fa-solid fa-file-music text-lg"></i></div>
    <div><p class="text-2xl font-bold text-navy-900"><?= $nbPartitions ?></p><p class="text-xs text-gray-500">Partitions</p></div>
  </div>
  <div class="bg-white rounded-2xl border border-violet-100 p-5 flex items-center gap-4 cc-transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-violet-100/60">
    <div class="w-12 h-12 rounded-xl bg-gold-100 text-gold-600 grid place-items-center"><i class="fa-solid fa-headphones text-lg"></i></div>
    <div><p class="text-2xl font-bold text-navy-900"><?= $nbAudios ?></p><p class="text-xs text-gray-500">Fichiers audio</p></div>
  </div>
  <div class="bg-white rounded-2xl border border-violet-100 p-5 flex items-center gap-4 cc-transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-violet-100/60">
    <div class="w-12 h-12 rounded-xl bg-green-100 text-green-600 grid place-items-center"><i class="fa-solid fa-folder text-lg"></i></div>
    <div><p class="text-2xl font-bold text-navy-900"><?= $nbDossiers ?></p><p class="text-xs text-gray-500">Dossiers</p></div>
  </div>
</div>

<div class="flex flex-wrap gap-3 mb-8">
  <a href="<?= base_url('musicien/bibliotheque?action=nouvelle') ?>" class="bg-violet-700 hover:bg-violet-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl cc-transition hover:-translate-y-0.5"><i class="fa-solid fa-plus mr-2"></i>Ajouter une partition</a>
  <a href="<?= base_url('musicien/bibliotheque?action=dossier') ?>" class="bg-white border border-violet-200 text-violet-700 text-sm font-semibold px-5 py-2.5 rounded-xl cc-transition hover:-translate-y-0.5"><i class="fa-solid fa-folder-plus mr-2"></i>Créer un dossier</a>
  <a href="<?= base_url('musicien/pupitres') ?>" class="bg-white border border-violet-200 text-violet-700 text-sm font-semibold px-5 py-2.5 rounded-xl cc-transition hover:-translate-y-0.5"><i class="fa-solid fa-people-group mr-2"></i>Suivi des pupitres</a>
</div>

<div class="bg-white rounded-2xl border border-violet-100 p-5 cc-transition hover:shadow-lg hover:shadow-violet-100/60">
  <h3 class="font-display font-semibold text-navy-900 mb-4">Dernières partitions ajoutées</h3>
  <?php if (!$recentes): ?>
    <p class="text-gray-500 text-sm py-6 text-center">Aucune partition pour le moment. Commencez par en ajouter une.</p>
  <?php else: ?>
  <div class="divide-y divide-violet-50">
    <?php foreach ($recentes as $p): ?>
    <div class="flex items-center justify-between py-3">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-lg bg-violet-100 text-violet-600 grid place-items-center shrink-0"><i class="fa-solid fa-file-music"></i></div>
        <div class="min-w-0">
          <p class="text-sm font-semibold truncate"><?= e($p['titre']) ?></p>
          <p class="text-xs text-gray-500"><?= $p['nb_audios'] ?> audio(s) · Ajouté le <?= format_date_fr($p['date_ajout']) ?></p>
        </div>
      </div>
      <a href="<?= base_url('musicien/bibliotheque?edit=' . $p['id']) ?>" class="text-xs font-semibold text-violet-600 hover:underline shrink-0">Gérer</a>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
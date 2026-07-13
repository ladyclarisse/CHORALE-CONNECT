<?php
$page_title = 'Documents';
$active_nav = 'bur-documents';
require_once __DIR__ . '/../layout/header.php';
require_role(['bureau']);

$chorale = current_chorale();
?>

<div class="no-print flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · bibliothèque</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Documents et exports</h2>
    <p class="text-sm text-gray-600 mt-2">Vue consolidée des partitions, dossiers et audios disponibles pour le bureau et les responsables.</p>
  </div>
  <div class="flex gap-2 flex-wrap">
    <a href="<?= base_url('bureau/rapport') ?>" class="bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-print mr-2"></i>Rapport financier</a>
    <a href="<?= base_url('bureau/documents?format=csv') ?>" class="bg-white border border-sand-500 text-navy-800 text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5"><i class="fa-solid fa-file-csv mr-2 text-copper-600"></i>Inventaire CSV</a>
    <button onclick="window.print()" class="bg-white border border-sand-500 text-navy-800 text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5"><i class="fa-solid fa-file-arrow-down mr-2"></i>Imprimer / PDF</button>
  </div>
</div>

<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Partitions</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= $totalPartitions ?></p>
    <p class="text-sm text-gray-600 mt-1">Répertoire documentaire total</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Dossiers</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-copper-600 mt-2"><?= $totalDossiers ?></p>
    <p class="text-sm text-gray-600 mt-1">Classement par œuvres et usages</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Audios</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-green-700 mt-2"><?= $totalAudios ?></p>
    <p class="text-sm text-gray-600 mt-1">Pistes de travail et de répétition</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Partitions sonorisées</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= $partitionsAvecAudio ?></p>
    <p class="text-sm text-gray-600 mt-1">Œuvres avec au moins une piste audio</p>
  </div>
</div>

<div class="grid xl:grid-cols-3 gap-6">
  <div class="xl:col-span-2 space-y-6">
    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <div class="flex items-center justify-between gap-4 mb-4">
        <div>
          <h3 class="font-display text-2xl font-semibold text-navy-900">Répartition par dossier</h3>
          <p class="text-sm text-gray-600 mt-1">Lecture rapide de la bibliothèque musicale de la chorale.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full bg-sand-100 px-3 py-1.5 text-xs font-semibold text-navy-800"><i class="fa-solid fa-folder-tree text-copper-500"></i> Vue bureau</span>
      </div>

      <div class="space-y-3">
        <?php foreach ($dossiersStats as $dossier): ?>
        <div class="cc-surface-strong rounded-2xl p-4 flex items-center justify-between gap-4">
          <div>
            <p class="font-semibold text-navy-900"><?= e($dossier['nom']) ?></p>
            <p class="text-sm text-gray-600 mt-1"><?= e($dossier['type'] ?? 'Autre') ?></p>
          </div>
          <div class="text-right">
            <p class="text-2xl font-bold text-navy-900"><?= (int)$dossier['nb_partitions'] ?></p>
            <p class="text-xs text-gray-600">partition(s)</p>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$dossiersStats): ?>
        <div class="cc-empty-state">
          <div class="w-12 h-12 rounded-2xl bg-sand-100 grid place-items-center text-copper-500"><i class="fa-solid fa-folder-open"></i></div>
          <p class="text-sm text-gray-600">Aucun dossier n’est encore déclaré.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <div class="flex items-center justify-between gap-4 mb-4">
        <div>
          <h3 class="font-display text-2xl font-semibold text-navy-900">Dernières partitions</h3>
          <p class="text-sm text-gray-600 mt-1">Ce qui a été ajouté ou modifié récemment.</p>
        </div>
        <a href="<?= base_url('musicien/bibliotheque') ?>" class="text-sm font-semibold text-copper-600 hover:underline">Ouvrir la bibliothèque</a>
      </div>

      <div class="space-y-3">
        <?php foreach ($recentes as $partition): ?>
        <div class="cc-surface-strong rounded-2xl p-4 flex items-center justify-between gap-4">
          <div>
            <p class="font-semibold text-navy-900"><?= e($partition['titre']) ?></p>
            <p class="text-sm text-gray-600 mt-1"><?= e($partition['compositeur'] ?: 'Compositeur non renseigné') ?><?php if (!empty($partition['dossier_nom'])): ?> · <?= e($partition['dossier_nom']) ?><?php endif; ?></p>
          </div>
          <div class="text-right">
            <p class="text-sm font-semibold text-navy-900"><?= (int)$partition['nb_audios'] ?> audio(s)</p>
            <p class="text-xs text-gray-600"><?= format_date_fr($partition['date_ajout']) ?></p>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$recentes): ?>
        <div class="cc-empty-state">
          <div class="w-12 h-12 rounded-2xl bg-sand-100 grid place-items-center text-copper-500"><i class="fa-solid fa-file-circle-plus"></i></div>
          <p class="text-sm text-gray-600">Aucune partition récente.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="space-y-6">
    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Exports rapides</h3>
      <div class="space-y-3">
        <a href="<?= base_url('bureau/rapport') ?>" class="cc-btn-primary w-full justify-center text-sm"><i class="fa-solid fa-file-pdf mr-2"></i>Rapport financier</a>
        <a href="<?= base_url('bureau/documents?format=csv') ?>" class="cc-btn-secondary w-full justify-center text-sm"><i class="fa-solid fa-file-csv mr-2"></i>Inventaire CSV</a>
        <a href="<?= base_url('membre/bibliotheque') ?>" class="cc-btn-secondary w-full justify-center text-sm"><i class="fa-solid fa-book-open mr-2"></i>Bibliothèque membre</a>
        <a href="<?= base_url('musicien/bibliotheque') ?>" class="cc-btn-secondary w-full justify-center text-sm"><i class="fa-solid fa-folder-plus mr-2"></i>Bibliothèque musicien</a>
        <div class="cc-surface-strong rounded-2xl p-4 text-sm text-gray-700">
          <p class="font-semibold text-navy-900 mb-2">Impression locale</p>
          <p class="mb-1">Utilisez le bouton d’impression pour générer un PDF navigateur.</p>
          <p>Les ressources restent accessibles hors ligne via le service worker.</p>
        </div>
      </div>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Derniers audios</h3>
      <div class="space-y-3">
        <?php foreach ($audiosRecents as $audio): ?>
        <div class="cc-surface-strong rounded-2xl p-4">
          <p class="text-sm font-semibold text-navy-900"><?= e($audio['titre']) ?></p>
          <p class="text-xs text-gray-600 mt-1"><?= e($audio['pupitre']) ?><?php if (!empty($audio['fichier_path'])): ?> · Fichier prêt<?php endif; ?></p>
        </div>
        <?php endforeach; ?>
        <?php if (!$audiosRecents): ?>
        <div class="cc-empty-state">
          <div class="w-12 h-12 rounded-2xl bg-sand-100 grid place-items-center text-copper-500"><i class="fa-solid fa-wave-square"></i></div>
          <p class="text-sm text-gray-600">Aucun audio récent.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
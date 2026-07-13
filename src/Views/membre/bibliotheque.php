<?php
/**
 * src/Views/membre/bibliotheque.php
 * Bibliothèque des partitions et audios pour les choristes.
 */
$page_title = 'Bibliothèque';
$active_nav = 'bibliotheque';
require_once __DIR__ . '/../layout/header.php';
$chorale = current_chorale();
?>

<div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · ressources</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Bibliothèque musicale</h2>
    <p class="text-sm text-gray-600 font-medium mt-2">Partitions, audios de pupitres et ressources de travail.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800 shadow-soft"><i class="fa-solid fa-headphones text-copper-500"></i> Lecteur avancé</span>
    <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800 shadow-soft"><i class="fa-solid fa-cloud-arrow-down text-copper-500"></i> Hors connexion</span>
  </div>
</div>

<!-- Filtres par dossier -->
<div class="flex gap-2 overflow-x-auto pb-2 mb-6">
  <a href="<?= base_url('membre/bibliotheque') ?>" class="shrink-0 text-sm font-semibold px-4 py-2 rounded-full <?= !$dossierFiltre ? 'bg-navy-900 text-white' : 'bg-white border border-sand-500 text-navy-700 hover:border-copper-300' ?>">Tous les dossiers</a>
  <?php foreach ($dossiers as $d): ?>
  <a href="<?= base_url('membre/bibliotheque?dossier=' . $d['id']) ?>" class="shrink-0 text-sm font-semibold px-4 py-2 rounded-full <?= $dossierFiltre === (int)$d['id'] ? 'bg-navy-900 text-white' : 'bg-white border border-sand-500 text-navy-700 hover:border-copper-300' ?>">
    <i class="fa-solid fa-folder mr-1.5 text-xs"></i><?= e($d['nom']) ?>
  </a>
  <?php endforeach; ?>
</div>

<?php if (!$partitions): ?>
  <div class="cc-surface-strong rounded-[1.75rem] p-10 text-center text-gray-600">
    <i class="fa-solid fa-book-open text-4xl mb-3 text-copper-200"></i>
    <p class="font-medium">Aucune partition disponible dans ce dossier pour le moment.</p>
  </div>
<?php else: ?>
<div class="grid gap-4">
  <?php foreach ($partitions as $p): $isFocus = $focusId === (int)$p['id']; ?>
  <div class="cc-surface-strong rounded-[1.75rem] border <?= $isFocus ? 'border-copper-400 ring-2 ring-copper-100' : 'border-sand-500' ?> p-5 cc-transition hover:-translate-y-0.5 hover:shadow-glow">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex items-start gap-3">
        <div class="w-12 h-12 rounded-xl bg-navy-900 text-white grid place-items-center shrink-0 shadow-lg shadow-navy-900/10"><i class="fa-solid fa-file-music text-lg"></i></div>
        <div>
          <h3 class="font-semibold text-navy-900"><?= e($p['titre']) ?></h3>
          <p class="text-xs text-gray-600 font-medium"><?= e($p['compositeur'] ?? 'Compositeur non renseigné') ?> <?php if ($p['dossier_nom']): ?>· <?= e($p['dossier_nom']) ?><?php endif; ?></p>
          <?php if ($p['notes']): ?><p class="text-sm text-gray-600 mt-1.5"><?= e($p['notes']) ?></p><?php endif; ?>
        </div>
      </div>
      <div class="flex gap-2 shrink-0">
        <?php if ($p['fichier_path']): ?>
        <a href="<?= base_url('uploads/partitions/' . rawurlencode($p['fichier_path'])) ?>" target="_blank"
           class="text-xs font-semibold bg-navy-900 text-white px-3.5 py-2.5 rounded-xl hover:bg-navy-800 flex items-center gap-1.5 shadow-soft"><i class="fa-solid fa-download"></i>PDF</a>
        <?php endif; ?>
        <?php if ($p['lien_externe']): ?>
        <a href="<?= e($p['lien_externe']) ?>" target="_blank" rel="noopener"
           class="text-xs font-semibold bg-red-50 text-red-600 px-3.5 py-2.5 rounded-xl hover:bg-red-100 flex items-center gap-1.5"><i class="fa-brands fa-youtube"></i>Écouter</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($audiosParPartition[$p['id']])): ?>
    <div class="mt-4 pt-4 border-t border-sand-500 space-y-3">
      <?php foreach ($audiosParPartition[$p['id']] as $a): ?>
      <div class="cc-audio-player rounded-2xl bg-sand-100/70 border border-sand-500 p-4 flex-wrap" data-track-id="<?= e($p['id'] . '-' . $a['pupitre']) ?>" data-src="<?= base_url('uploads/audios/' . rawurlencode($a['fichier_path'])) ?>">
        <button class="cc-play-btn cc-play-toggle focus:outline-none" aria-label="Jouer/Pause"><i class="fa-solid fa-play"></i></button>
        <button type="button" class="w-10 h-10 rounded-full bg-white border border-sand-500 text-navy-700 grid place-items-center cc-transition hover:-translate-y-0.5 cc-skip-back" aria-label="Reculer 10 secondes"><i class="fa-solid fa-rotate-left text-xs"></i></button>
        <div class="flex-1 min-w-0">
          <div class="flex items-center justify-between mb-1">
            <span class="text-xs font-semibold text-gray-700"><i class="fa-solid fa-microphone-lines mr-1 text-copper-400"></i><?= e($a['pupitre']) ?></span>
            <span class="text-[11px] text-gray-600 cc-time">0:00</span>
          </div>
          <div class="cc-audio-progress"><div class="cc-audio-progress-fill"></div></div>
        </div>
        <span class="text-[11px] text-gray-600 cc-duration">0:00</span>
        <button type="button" class="w-10 h-10 rounded-full bg-white border border-sand-500 text-navy-700 grid place-items-center cc-transition hover:-translate-y-0.5 cc-skip-forward" aria-label="Avancer 10 secondes"><i class="fa-solid fa-rotate-right text-xs"></i></button>
        <button type="button" class="w-10 h-10 rounded-full bg-white border border-sand-500 text-navy-700 grid place-items-center cc-transition hover:-translate-y-0.5 cc-loop-toggle" aria-label="Boucle"><i class="fa-solid fa-infinity text-xs"></i></button>
        <select class="cc-speed text-xs border border-sand-500 rounded-xl px-2 py-1.5 text-gray-700 bg-white">
          <option value="0.5">0.5x</option>
          <option value="0.75">0.75x</option>
          <option value="1" selected>1x</option>
          <option value="1.25">1.25x</option>
          <option value="1.5">1.5x</option>
        </select>
        <input type="range" min="0" max="100" value="90" class="cc-volume accent-copper-500 w-24">
        <audio class="cc-audio-el" src="<?= base_url('uploads/audios/' . rawurlencode($a['fichier_path'])) ?>" preload="none"></audio>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script src="<?= base_url('assets/js/player.js') ?>"></script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>

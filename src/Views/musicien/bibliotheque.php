<?php
$page_title = 'Gérer la bibliothèque';
$active_nav = 'mus-biblio';
require_once __DIR__ . '/../layout/header.php';
require_role(['musicien']);

$chorale = current_chorale();

$errors = $errors ?? [];
$success = $success ?? null;
$dossiers = $dossiers ?? [];
$partitions = $partitions ?? [];
$audiosParPartition = $audiosParPartition ?? [];
$token = csrf_token();
$openForm = $openForm ?? ($_GET['action'] ?? '');
?>

<div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · musicien</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Gérer la bibliothèque</h2>
    <p class="text-sm text-gray-500 mt-2">Ajoutez des partitions, organisez-les par dossier et téléversez les audios de pupitres.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <button onclick="document.getElementById('modal-dossier').classList.remove('hidden')" class="bg-white border border-sand-500 text-navy-700 text-sm font-semibold px-4 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-folder-plus mr-2 text-copper-500"></i>Nouveau dossier</button>
    <button onclick="document.getElementById('modal-partition').classList.remove('hidden')" class="bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold px-4 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-plus mr-2"></i>Nouvelle partition</button>
  </div>
</div>

<?php if ($success): ?><div class="mb-4 rounded-2xl bg-green-50 text-green-700 text-sm px-4 py-3 cc-enter shadow-soft"><i class="fa-solid fa-circle-check mr-2"></i><?= e($success) ?></div><?php endif; ?>
<?php foreach ($errors as $err): ?><div class="mb-4 rounded-2xl bg-red-50 text-red-700 text-sm px-4 py-3 cc-enter shadow-soft"><i class="fa-solid fa-triangle-exclamation mr-2"></i><?= e($err) ?></div><?php endforeach; ?>

<div class="flex gap-2 overflow-x-auto pb-2 mb-6">
  <?php foreach ($dossiers as $d): ?>
  <span class="shrink-0 text-sm font-semibold px-4 py-2 rounded-full bg-white border border-sand-500 text-navy-700 shadow-soft"><i class="fa-solid fa-folder mr-1.5 text-xs text-copper-500"></i><?= e($d['nom']) ?> <span class="text-gray-300">· <?= e($d['type']) ?></span></span>
  <?php endforeach; ?>
  <?php if (!$dossiers): ?><p class="text-sm text-gray-400 py-2">Aucun dossier créé pour le moment.</p><?php endif; ?>
</div>

<div class="grid gap-4">
  <?php foreach ($partitions as $p): ?>
  <div class="cc-surface-strong rounded-[1.75rem] border border-sand-500 p-5 cc-transition hover:-translate-y-0.5 hover:shadow-glow">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex items-start gap-3">
        <div class="w-12 h-12 rounded-xl bg-navy-900 text-white grid place-items-center shrink-0 shadow-lg shadow-navy-900/10"><i class="fa-solid fa-file-music text-lg"></i></div>
        <div>
          <h3 class="font-semibold text-navy-900"><?= e($p['titre']) ?></h3>
          <p class="text-xs text-gray-400"><?= e($p['compositeur'] ?? '—') ?> <?php if ($p['dossier_nom']): ?>· <?= e($p['dossier_nom']) ?><?php endif; ?></p>
        </div>
      </div>
      <div class="flex gap-2 shrink-0">
        <?php if ($p['fichier_path']): ?>
        <a href="<?= base_url('uploads/partitions/' . rawurlencode($p['fichier_path'])) ?>" target="_blank" class="text-xs font-semibold bg-sand-100 text-navy-700 px-3 py-2 rounded-xl"><i class="fa-solid fa-eye mr-1 text-copper-500"></i>Voir PDF</a>
        <?php endif; ?>
        <button onclick="document.getElementById('modal-audio-<?= $p['id'] ?>').classList.remove('hidden')" class="text-xs font-semibold bg-copper-100 text-copper-700 px-3 py-2 rounded-xl"><i class="fa-solid fa-headphones mr-1"></i>+ Audio</button>
        <form method="post" onsubmit="return confirm('Supprimer définitivement cette partition ?');">
          <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
          <input type="hidden" name="form_action" value="supprimer_partition">
          <input type="hidden" name="partition_id" value="<?= $p['id'] ?>">
          <button type="submit" class="text-xs font-semibold bg-red-50 text-red-600 px-3 py-2 rounded-xl"><i class="fa-solid fa-trash"></i></button>
        </form>
      </div>
    </div>

    <?php if (!empty($audiosParPartition[$p['id']])): ?>
    <div class="mt-3 pt-3 border-t border-sand-500 flex flex-wrap gap-2">
      <?php foreach ($audiosParPartition[$p['id']] as $a): ?>
        <span class="text-xs bg-sand-100 text-navy-700 px-2.5 py-1 rounded-full"><i class="fa-solid fa-microphone-lines mr-1 text-copper-500"></i><?= e($a['pupitre']) ?></span>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div id="modal-audio-<?= $p['id'] ?>" class="hidden fixed inset-0 bg-black/50 z-50 grid place-items-center p-4">
    <div class="cc-surface-strong rounded-[1.75rem] p-6 w-full max-w-sm cc-transition">
      <h3 class="font-display font-semibold text-navy-900 mb-4">Ajouter un audio — <?= e($p['titre']) ?></h3>
      <form method="post" enctype="multipart/form-data" class="space-y-3">
        <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
        <input type="hidden" name="form_action" value="ajouter_audio">
        <input type="hidden" name="partition_id" value="<?= $p['id'] ?>">
        <select name="pupitre" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
          <option>Soprano</option><option>Alto</option><option>Tenor</option><option>Basse</option><option selected>Ensemble</option>
        </select>
        <input type="file" name="audio_fichier" accept="audio/*" required class="w-full text-sm">
        <div class="flex gap-2 justify-end pt-2">
          <button type="button" onclick="document.getElementById('modal-audio-<?= $p['id'] ?>').classList.add('hidden')" class="px-4 py-2 text-sm rounded-2xl border border-sand-500">Annuler</button>
          <button type="submit" class="px-4 py-2 text-sm rounded-2xl bg-navy-900 text-white font-semibold">Envoyer</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>

  <?php if (!$partitions): ?>
    <div class="cc-surface-strong rounded-[1.75rem] p-10 text-center text-gray-400 cc-transition hover:-translate-y-0.5">
      <i class="fa-solid fa-book text-3xl mb-3 text-copper-200"></i><p>Aucune partition. Cliquez sur « Nouvelle partition » pour commencer.</p>
    </div>
  <?php endif; ?>
</div>

<div id="modal-dossier" class="<?= $openForm==='dossier' ? '' : 'hidden' ?> fixed inset-0 bg-black/50 z-50 grid place-items-center p-4">
  <div class="cc-surface-strong rounded-[1.75rem] p-6 w-full max-w-sm cc-transition">
    <h3 class="font-display font-semibold text-navy-900 mb-4">Nouveau dossier</h3>
    <form method="post" class="space-y-3">
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <input type="hidden" name="form_action" value="creer_dossier">
      <input type="text" name="nom" required placeholder="Ex : Messe de Noël 2026" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <select name="type" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
        <option value="Messe">Messe</option><option value="Concert">Concert</option><option value="Style">Style</option><option value="Autre">Autre</option>
      </select>
      <div class="flex gap-2 justify-end pt-2">
        <button type="button" onclick="document.getElementById('modal-dossier').classList.add('hidden')" class="px-4 py-2 text-sm rounded-2xl border border-sand-500">Annuler</button>
        <button type="submit" class="px-4 py-2 text-sm rounded-2xl bg-navy-900 text-white font-semibold">Créer</button>
      </div>
    </form>
  </div>
</div>

<div id="modal-partition" class="<?= $openForm==='nouvelle' ? '' : 'hidden' ?> fixed inset-0 bg-black/50 z-50 grid place-items-center p-4 overflow-y-auto">
  <div class="cc-surface-strong rounded-[1.75rem] p-6 w-full max-w-lg my-8 cc-transition">
    <h3 class="font-display font-semibold text-navy-900 mb-4">Nouvelle partition</h3>
    <form method="post" enctype="multipart/form-data" class="space-y-3" id="partition-form">
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <input type="hidden" name="form_action" value="ajouter_partition">
      <input type="text" name="titre" required placeholder="Titre de l'œuvre" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <input type="text" name="compositeur" placeholder="Compositeur (optionnel)" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <select name="dossier_id" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
        <option value="">Aucun dossier</option>
        <?php foreach ($dossiers as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['nom']) ?></option><?php endforeach; ?>
      </select>
      <div>
        <label class="text-xs font-medium text-gray-500 block mb-1">Fichier PDF (optionnel)</label>
        <input type="file" name="fichier_pdf" accept="application/pdf" class="w-full text-sm">
      </div>
      <input type="url" name="lien_externe" placeholder="Lien externe (YouTube, Google…)" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <textarea name="notes" placeholder="Notes (optionnel)" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white" rows="2"></textarea>

      <div id="audio-rows" class="space-y-2">
        <label class="text-xs font-medium text-gray-500 block">Fichiers audio par pupitre (optionnel)</label>
        <div class="flex gap-2 audio-row">
          <select name="audio_pupitre[]" class="px-2 py-2 rounded-xl border border-sand-500 text-xs w-28 bg-white">
            <option>Soprano</option><option>Alto</option><option>Tenor</option><option>Basse</option><option selected>Ensemble</option>
          </select>
          <input type="file" name="audios[]" accept="audio/*" class="flex-1 text-xs">
        </div>
      </div>
      <button type="button" id="add-audio-row" class="text-xs font-semibold text-copper-600"><i class="fa-solid fa-plus mr-1"></i>Ajouter un autre audio</button>

      <div class="flex gap-2 justify-end pt-3 border-t border-sand-500 mt-2">
        <button type="button" onclick="document.getElementById('modal-partition').classList.add('hidden')" class="px-4 py-2 text-sm rounded-2xl border border-sand-500">Annuler</button>
        <button type="submit" class="px-4 py-2 text-sm rounded-2xl bg-navy-900 text-white font-semibold">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('add-audio-row')?.addEventListener('click', () => {
  const wrap = document.getElementById('audio-rows');
  const row = wrap.querySelector('.audio-row').cloneNode(true);
  row.querySelectorAll('input,select').forEach(el => el.value = '');
  wrap.appendChild(row);
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
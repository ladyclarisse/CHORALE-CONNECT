<?php
/**
 * src/Views/membre/annuaire.php
 * Annuaire interne des membres actifs de la chorale.
 */
$page_title = 'Annuaire';
$active_nav = 'annuaire';
require_once __DIR__ . '/../layout/header.php';
$user = current_user();
$chorale = current_chorale();

$pupitres = ['Soprano', 'Alto', 'Tenor', 'Basse', 'Direction', 'Autre'];
?>
<div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · communauté</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Annuaire</h2>
    <p class="text-sm text-gray-600 font-medium mt-2">Retrouvez les coordonnées des membres de la chorale.</p>
  </div>
  <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800 shadow-soft">
    <i class="fa-solid fa-address-book text-copper-500"></i> Annuaire interne
  </span>
</div>

<!-- Recherche + Filtre pupitre -->
<div class="flex flex-wrap gap-3 mb-6 items-center">
  <form method="get" class="relative flex-1 min-w-[240px] max-w-xl">
    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-copper-400"></i>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Rechercher un membre…" onchange="this.form.submit()"
           class="w-full pl-11 pr-4 py-3 rounded-2xl border border-sand-500 outline-none focus:border-copper-500 text-sm bg-white shadow-soft">
  </form>
  <div class="flex gap-1.5 flex-wrap">
    <a href="<?= base_url('membre/annuaire') ?>" class="text-xs font-semibold px-3 py-2 rounded-full cc-transition <?= $pupitreFiltre === '' ? 'bg-navy-900 text-white' : 'bg-white border border-sand-500 text-navy-700 hover:bg-sand-100' ?>">Tous</a>
    <?php foreach ($pupitres as $p): ?>
      <a href="<?= base_url('membre/annuaire?pupitre=' . urlencode($p)) ?>" class="text-xs font-semibold px-3 py-2 rounded-full cc-transition <?= $pupitreFiltre === $p ? 'bg-navy-900 text-white' : 'bg-white border border-sand-500 text-navy-700 hover:bg-sand-100' ?>"><?= e($p) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<?php if (!$membres): ?>
<div class="cc-surface-strong rounded-[1.75rem] p-10 text-center text-gray-600">
  <i class="fa-solid fa-address-book text-3xl mb-3"></i>
  <p>Aucun membre trouvé.</p>
</div>
<?php else: ?>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
  <?php foreach ($membres as $m): ?>
  <div class="cc-surface-strong rounded-[1.5rem] p-5 cc-transition hover:-translate-y-0.5 hover:shadow-glow">
    <div class="flex items-center gap-3 mb-3">
      <span class="w-12 h-12 rounded-full bg-navy-900 text-white grid place-items-center font-bold text-lg font-display shrink-0 shadow-lg shadow-navy-900/10"><?= e(initiales($m['prenom'], $m['nom'])) ?></span>
      <div class="min-w-0">
        <p class="font-semibold truncate text-navy-900"><?= e($m['prenom']) ?> <?= e($m['nom']) ?></p>
        <p class="text-xs text-gray-600"><?= e($m['pupitre']) ?></p>
      </div>
    </div>
    <?php if (!empty($m['telephone'])): ?>
      <a href="tel:<?= e($m['telephone']) ?>" class="flex items-center gap-2 text-sm text-navy-700 hover:text-navy-900 font-medium mb-1.5">
        <i class="fa-solid fa-phone w-4 text-xs text-copper-400"></i><?= e($m['telephone']) ?>
      </a>
    <?php endif; ?>
    <?php if (!empty($m['email'])): ?>
      <a href="mailto:<?= e($m['email']) ?>" class="flex items-center gap-2 text-sm text-navy-700 hover:text-navy-900 font-medium">
        <i class="fa-solid fa-envelope w-4 text-xs text-copper-400"></i><?= e($m['email']) ?>
      </a>
    <?php endif; ?>
    <?php if (empty($m['telephone']) && empty($m['email'])): ?>
      <p class="text-xs text-gray-600 italic">Aucun contact renseigné</p>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
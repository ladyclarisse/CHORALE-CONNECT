<?php
/**
 * src/Views/recherche/index.php
 * Résultats de la recherche globale.
 */
$page_title = 'Recherche : ' . e($q);
$active_nav = '';
require_once __DIR__ . '/../layout/header.php';
$chorale = current_chorale();
?>
<div class="mb-6">
  <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em] mb-2"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · recherche</p>
  <h2 class="font-display text-2xl font-semibold text-violet-900">Résultats de recherche</h2>
  <p class="text-sm text-gray-500 font-medium">
    <?= $count ?> résultat<?= $count > 1 ? 's' : '' ?> pour « <strong><?= e($q) ?></strong> »
  </p>
</div>

<?php if (!$results): ?>
<div class="bg-white rounded-2xl border border-violet-100 p-10 text-center text-gray-400 shadow-sm">
  <i class="fa-solid fa-magnifying-glass text-3xl mb-3"></i>
  <p>Aucun résultat trouvé pour votre recherche.</p>
  <a href="<?= base_url('index') ?>" class="text-sm text-violet-600 font-semibold hover:underline mt-3 inline-block">&larr; Retour au tableau de bord</a>
</div>
<?php else: ?>
<div class="grid gap-3">
  <?php foreach ($results as $r): ?>
    <?php
      $icon = match ($r['type']) {
        'partition' => 'fa-file-music text-violet-600',
        'evenement' => 'fa-calendar-days text-gold-600',
        'annonce'   => 'fa-bullhorn text-amber-600',
        'membre'    => 'fa-user text-green-600',
        default     => 'fa-circle text-gray-400',
      };
      $link = match ($r['type']) {
        'partition' => base_url('membre/bibliotheque?partition=' . $r['id']),
        'evenement' => base_url('membre/calendrier#evt-' . $r['id']),
        'annonce'   => base_url('membre/annonces'),
        'membre'    => base_url('membre/annuaire?q=' . urlencode($r['titre'])),
        default     => '#',
      };
    ?>
    <a href="<?= $link ?>" class="bg-white rounded-xl border border-violet-100 p-4 flex items-center gap-4 cc-transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-violet-100/60">
      <div class="w-10 h-10 rounded-xl bg-violet-50 grid place-items-center shrink-0">
        <i class="fa-solid <?= $icon ?>"></i>
      </div>
      <div class="min-w-0 flex-1">
        <p class="font-semibold text-sm truncate"><?= e($r['titre']) ?></p>
        <p class="text-xs text-gray-400 truncate">
          <span class="uppercase text-[10px] font-semibold text-violet-500 mr-2"><?= e($r['type']) ?></span>
          <?= e($r['sous_titre'] ?? '') ?>
        </p>
      </div>
      <i class="fa-solid fa-chevron-right text-xs text-gray-300"></i>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
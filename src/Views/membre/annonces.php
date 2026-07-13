<?php
/**
 * src/Views/membre/annonces.php
 * Tableau d'affichage des annonces pour les membres.
 */
$page_title = 'Annonces';
$active_nav = 'annonces';
require_once __DIR__ . '/../layout/header.php';
$chorale = current_chorale();
?>
<div class="mb-6">
  <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em] mb-2"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · membre</p>
  <h2 class="font-display text-2xl font-semibold text-violet-900">Tableau d'affichage</h2>
  <p class="text-sm text-gray-600 font-medium">Les dernières communications du bureau de la chorale.</p>
</div>

<?php if (!empty($flash)): ?>
  <div class="mb-4 rounded-xl px-4 py-3 text-sm <?= ($flash['type'] ?? '') === 'error' ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-700' ?>">
    <i class="fa-solid <?= ($flash['type'] ?? '') === 'error' ? 'fa-triangle-exclamation' : 'fa-circle-check' ?> mr-2"></i><?= e($flash['message'] ?? '') ?>
  </div>
<?php endif; ?>

<?php if (!$annonces): ?>
<div class="cc-surface-strong rounded-2xl p-10 text-center text-gray-600">
  <i class="fa-solid fa-bullhorn text-3xl mb-3"></i>
  <p>Aucune annonce publiée pour le moment.</p>
</div>
<?php else: ?>
<div class="grid gap-4">
  <?php foreach ($annonces as $a): ?>
  <div class="cc-surface-strong rounded-2xl border <?= $a['epingle'] ? 'border-gold-300 ring-2 ring-gold-100' : 'border-sand-500' ?> p-5 cc-transition hover:-translate-y-0.5 hover:shadow-glow">
    <div class="flex items-start gap-4">
      <div class="w-10 h-10 rounded-xl bg-copper-100 text-copper-600 grid place-items-center shrink-0 mt-1">
        <i class="fa-solid fa-bullhorn text-sm"></i>
      </div>
      <div class="min-w-0 flex-1">
        <div class="flex items-center gap-2 mb-1">
          <?php if ($a['epingle']): ?>
            <span class="bg-gold-100 text-gold-700 text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1"><i class="fa-solid fa-thumbtack"></i>Épinglé</span>
          <?php endif; ?>
          <h3 class="font-semibold text-navy-900"><?= e($a['titre']) ?></h3>
        </div>
        <p class="text-xs text-gray-600 mb-2">
          Publié le <?= format_date_fr($a['date_publication'], true) ?>
          · Par <?= e($a['prenom'] ?? '') ?> <?= e($a['nom'] ?? 'Le bureau') ?>
        </p>
        <div class="text-sm text-gray-700 whitespace-pre-line leading-relaxed"><?= e($a['contenu']) ?></div>

        <div class="mt-4 flex flex-wrap gap-2">
          <?php
            $reactionButtons = [
              'like' => ['label' => 'J’aime', 'icon' => 'fa-thumbs-up'],
              'love' => ['label' => 'Cœur', 'icon' => 'fa-heart'],
              'support' => ['label' => 'Soutien', 'icon' => 'fa-hands-clapping'],
              'celebrate' => ['label' => 'Bravo', 'icon' => 'fa-party-horn'],
            ];
          ?>
          <?php foreach ($reactionButtons as $code => $meta): ?>
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_action" value="reacter">
            <input type="hidden" name="annonce_id" value="<?= (int)$a['id'] ?>">
            <input type="hidden" name="reaction" value="<?= e($code) ?>">
            <button type="submit" class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold border <?= ($a['reaction_user'] ?? '') === $code ? 'bg-navy-900 text-white border-navy-900' : 'bg-white text-navy-700 border-sand-500 hover:border-copper-300' ?>">
              <i class="fa-solid <?= $meta['icon'] ?>"></i><?= e($meta['label']) ?>
            </button>
          </form>
          <?php endforeach; ?>
        </div>

        <div class="mt-4 cc-reaction-grid sm:grid-cols-2 lg:grid-cols-5">
          <span class="cc-reaction-chip is-likes">👍 <strong>J’aime</strong> <span class="cc-reaction-count"><?= (int)($a['engagement']['likes'] ?? 0) ?></span></span>
          <span class="cc-reaction-chip is-loves">❤️ <strong>Cœur</strong> <span class="cc-reaction-count"><?= (int)($a['engagement']['loves'] ?? 0) ?></span></span>
          <span class="cc-reaction-chip is-supports">🙌 <strong>Soutien</strong> <span class="cc-reaction-count"><?= (int)($a['engagement']['supports'] ?? 0) ?></span></span>
          <span class="cc-reaction-chip is-celebrates">🎉 <strong>Bravo</strong> <span class="cc-reaction-count"><?= (int)($a['engagement']['celebrates'] ?? 0) ?></span></span>
          <span class="cc-reaction-chip is-comments">💬 <strong>Commentaires</strong> <span class="cc-reaction-count"><?= (int)($a['engagement']['comments'] ?? 0) ?></span></span>
        </div>

        <div class="mt-4 rounded-2xl bg-sand-100/70 border border-sand-500 p-4">
          <p class="text-xs font-semibold uppercase tracking-[0.16em] text-copper-700 mb-3">Commenter</p>
          <form method="post" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_action" value="commenter">
            <input type="hidden" name="annonce_id" value="<?= (int)$a['id'] ?>">
            <textarea name="contenu" rows="2" maxlength="500" placeholder="Ajouter un commentaire…" class="w-full rounded-xl border border-sand-500 bg-white px-3 py-2 text-sm text-gray-700 focus:outline-none focus:border-copper-500"></textarea>
            <div class="flex justify-end">
              <button type="submit" class="cc-btn-primary text-xs px-4 py-2">Publier</button>
            </div>
          </form>

          <?php if (!empty($a['commentaires'])): ?>
          <div class="mt-4 space-y-3">
            <?php foreach ($a['commentaires'] as $commentaire): ?>
            <div class="rounded-xl bg-white border border-sand-500 p-3 shadow-soft">
              <div class="flex items-center justify-between gap-2 text-xs text-gray-600 mb-1">
                <span class="font-semibold text-navy-900"><?= e($commentaire['prenom'] . ' ' . $commentaire['nom']) ?></span>
                <span><?= format_date_fr($commentaire['date_commentaire'], true) ?></span>
              </div>
              <p class="text-sm text-gray-700 whitespace-pre-line"><?= e($commentaire['contenu']) ?></p>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
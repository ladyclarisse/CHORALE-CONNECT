<?php
/**
 * src/Views/notifications/index.php
 * Liste des notifications de l'utilisateur connecté.
 */
$page_title = 'Notifications';
$active_nav = '';
require_once __DIR__ . '/../layout/header.php';
$user = current_user();
$chorale = current_chorale();
?>
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · messages internes</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Notifications</h2>
    <p class="text-sm text-gray-500 font-medium">
      <?= $unread > 0 ? $unread . ' non lue' . ($unread > 1 ? 's' : '') : 'Aucune notification non lue' ?>
    </p>
  </div>
  <?php if ($unread > 0): ?>
  <form method="post" action="<?= base_url('notifications/mark-read') ?>">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="id" value="0">
    <button type="submit" class="cc-btn-primary text-sm">
      <i class="fa-solid fa-check-double mr-2"></i>Tout marquer comme lu
    </button>
  </form>
  <?php endif; ?>
</div>

<?php if (!$notifications): ?>
<div class="cc-empty-state">
  <div class="w-14 h-14 rounded-2xl bg-sand-100 grid place-items-center text-copper-500 shadow-soft"><i class="fa-solid fa-bell text-xl"></i></div>
  <div>
    <p class="font-semibold text-navy-900">Aucune notification pour le moment.</p>
    <p class="text-sm text-gray-500 mt-1">Les nouvelles annonces, événements et rappels s'afficheront ici.</p>
  </div>
</div>
<?php else: ?>
<div class="grid gap-3">
  <?php foreach ($notifications as $n):
    $icon = match ($n['type']) {
      'annonce'  => 'fa-bullhorn text-amber-600',
      'evenement' => 'fa-calendar-check text-gold-600',
      'finance'  => 'fa-sack-dollar text-green-600',
      default    => 'fa-circle-info text-violet-500',
    };
    $bg = $n['lue'] ? 'bg-white' : 'bg-brand-50 border-brand-200';
  ?>
  <div class="<?= $bg ?> rounded-2xl border border-sand-500 p-4 flex items-start gap-3 cc-transition hover:-translate-y-0.5 hover:shadow-glow">
    <div class="w-10 h-10 rounded-xl bg-sand-100 grid place-items-center shrink-0 mt-0.5 shadow-soft">
      <i class="fa-solid <?= $icon ?>"></i>
    </div>
    <div class="min-w-0 flex-1">
      <div class="flex items-center gap-2 mb-0.5">
        <p class="font-semibold text-sm"><?= e($n['titre']) ?></p>
        <?php if (!$n['lue']): ?>
          <span class="w-2 h-2 rounded-full bg-brand-700 shrink-0"></span>
        <?php endif; ?>
      </div>
      <?php if ($n['message']): ?>
        <p class="text-xs text-gray-500"><?= e($n['message']) ?></p>
      <?php endif; ?>
      <div class="flex items-center justify-between mt-1.5">
        <span class="text-[11px] text-gray-400"><?= format_date_fr($n['date_creation'], true) ?></span>
        <div class="flex gap-2">
          <?php if ($n['lien']): ?>
            <a href="<?= base_url($n['lien']) ?>" class="text-xs font-semibold text-brand-700 hover:underline">Voir</a>
          <?php endif; ?>
          <?php if (!$n['lue']): ?>
          <form method="post" action="<?= base_url('notifications/mark-read') ?>">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" value="<?= $n['id'] ?>">
            <button type="submit" class="text-xs font-semibold text-gray-400 hover:text-gray-600">Marquer lue</button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<?php
$page_title = 'Anniversaires';
$active_nav = 'bur-anniversaires';
require_once __DIR__ . '/../layout/header.php';
require_role(['bureau']);

$chorale = current_chorale();

$todayMonthDay = date('m-d');
$thisMonth = date('m');
$today = array_values(array_filter($anniversaires, static function ($membre) use ($todayMonthDay) {
    return date('m-d', strtotime($membre['date_naissance'])) === $todayMonthDay;
}));
$thisMonthList = array_values(array_filter($anniversaires, static function ($membre) use ($thisMonth) {
    return date('m', strtotime($membre['date_naissance'])) === $thisMonth;
}));
?>

<div class="cc-dashboard-hero mb-6">
  <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
    <div class="max-w-3xl">
      <p class="cc-dashboard-kicker text-xs font-semibold uppercase tracking-[0.28em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · membres</p>
      <h2 class="cc-dashboard-title font-display text-3xl lg:text-5xl font-semibold mt-3">Anniversaires</h2>
      <p class="cc-dashboard-subtitle text-sm lg:text-base text-white/78 mt-3 max-w-2xl">Le suivi est basé sur la date de naissance des membres. Quand la colonne est disponible, la page affiche les anniversaires du jour, du mois et les prochains à fêter.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="<?= base_url('bureau/anniversaires?format=csv') ?>" class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-4 py-2 text-sm text-white/90 backdrop-blur-sm cc-transition hover:bg-white/15"><i class="fa-solid fa-file-csv text-copper-400"></i> CSV</a>
      <a href="<?= base_url('bureau/modules') ?>" class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-4 py-2 text-sm text-white/90 backdrop-blur-sm cc-transition hover:bg-white/15"><i class="fa-solid fa-layer-group text-copper-400"></i> Modules avancés</a>
      <a href="<?= base_url('bureau/membres') ?>" class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-4 py-2 text-sm text-white/90 backdrop-blur-sm cc-transition hover:bg-white/15"><i class="fa-solid fa-users text-copper-400"></i> Membres</a>
    </div>
  </div>
</div>

<div class="grid sm:grid-cols-3 gap-4 mb-6">
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-500 font-semibold">Aujourd'hui</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-copper-600 mt-2"><?= count($today) ?></p>
    <p class="text-sm text-gray-500 mt-1">Anniversaires à souhaiter</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-500 font-semibold">Ce mois</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= count($thisMonthList) ?></p>
    <p class="text-sm text-gray-500 mt-1">Fêtes du mois courant</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-500 font-semibold">Membres suivis</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-green-700 mt-2"><?= count($anniversaires) ?></p>
    <p class="text-sm text-gray-500 mt-1">Date de naissance renseignée</p>
  </div>
</div>

<div class="cc-surface-strong rounded-[1.75rem] p-6 mb-6">
  <div class="flex items-center justify-between gap-4 mb-4">
    <div>
      <h3 class="font-display text-2xl font-semibold text-navy-900">Lecture rapide</h3>
      <p class="text-sm text-gray-500 mt-1">Aperçu pratique pour préparer les félicitations et les rappels du bureau.</p>
    </div>
    <span class="inline-flex items-center gap-2 rounded-full bg-sand-100 px-3 py-1.5 text-xs font-semibold text-navy-800"><i class="fa-solid fa-cake-candles text-copper-500"></i> Suivi anniversaire</span>
  </div>
  <div class="grid md:grid-cols-3 gap-4">
    <div class="rounded-2xl bg-sand-100 p-4">
      <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">À souhaiter aujourd’hui</p>
      <p class="text-2xl font-bold text-navy-900 mt-2"><?= count($today) ?></p>
      <p class="text-sm text-gray-500 mt-1">Membres à célébrer immédiatement.</p>
    </div>
    <div class="rounded-2xl bg-sand-100 p-4">
      <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Ce mois</p>
      <p class="text-2xl font-bold text-navy-900 mt-2"><?= count($thisMonthList) ?></p>
      <p class="text-sm text-gray-500 mt-1">Fêtes à planifier dans le mois.</p>
    </div>
    <div class="rounded-2xl bg-sand-100 p-4">
      <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Membres suivis</p>
      <p class="text-2xl font-bold text-navy-900 mt-2"><?= count($anniversaires) ?></p>
      <p class="text-sm text-gray-500 mt-1">Fiches avec date de naissance renseignée.</p>
    </div>
  </div>
</div>

<?php if (!$hasBirthDate): ?>
  <div class="cc-surface-strong rounded-[1.75rem] p-6">
    <div class="cc-empty-state">
      <div class="w-14 h-14 rounded-2xl bg-sand-100 grid place-items-center text-copper-500 shadow-soft"><i class="fa-solid fa-cake-candles text-xl"></i></div>
      <div>
        <p class="font-semibold text-navy-900">La colonne date_naissance n'est pas encore disponible dans cette base.</p>
        <p class="text-sm text-gray-500 mt-1">Le schéma a été préparé, mais la base locale doit être réimportée ou migrée pour activer ce module.</p>
      </div>
    </div>
  </div>
<?php else: ?>
  <div class="grid xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">
      <div class="cc-surface-strong rounded-[1.75rem] p-6">
        <div class="flex items-center justify-between gap-4 mb-4">
          <div>
            <h3 class="font-display text-2xl font-semibold text-navy-900">Anniversaires du jour</h3>
            <p class="text-sm text-gray-500 mt-1">Les membres à célébrer aujourd'hui.</p>
          </div>
          <span class="inline-flex items-center gap-2 rounded-full bg-copper-100 px-3 py-1.5 text-xs font-semibold text-copper-700"><i class="fa-solid fa-birthday-cake"></i> Animation festive</span>
        </div>

        <?php if (!$today): ?>
          <div class="cc-empty-state">
            <div class="w-14 h-14 rounded-2xl bg-sand-100 grid place-items-center text-copper-500 shadow-soft"><i class="fa-solid fa-calendar-day text-xl"></i></div>
            <p class="text-sm text-gray-500">Aucun anniversaire aujourd'hui.</p>
          </div>
        <?php else: ?>
          <div class="grid md:grid-cols-2 gap-4">
            <?php foreach ($today as $membre): ?>
            <div class="rounded-2xl border border-sand-500 bg-white p-4 shadow-soft">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <p class="font-semibold text-navy-900"><?= e($membre['prenom']) ?> <?= e($membre['nom']) ?></p>
                  <p class="text-xs text-gray-500 mt-1"><?= e($membre['pupitre']) ?> · <?= (int)$membre['age'] ?> ans</p>
                </div>
                <span class="rounded-full bg-copper-100 px-2.5 py-1 text-[11px] font-semibold text-copper-700">Aujourd'hui</span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="cc-surface-strong rounded-[1.75rem] p-6">
        <div class="flex items-center justify-between gap-4 mb-4">
          <div>
            <h3 class="font-display text-2xl font-semibold text-navy-900">Prochains anniversaires</h3>
            <p class="text-sm text-gray-500 mt-1">Les 10 prochains membres à souhaiter.</p>
          </div>
        </div>

        <?php if (!$anniversaires): ?>
          <div class="cc-empty-state">
            <div class="w-14 h-14 rounded-2xl bg-sand-100 grid place-items-center text-copper-500 shadow-soft"><i class="fa-solid fa-cake-candles text-xl"></i></div>
            <p class="text-sm text-gray-500">Aucune date de naissance enregistrée.</p>
          </div>
        <?php else: ?>
          <div class="space-y-3">
            <?php foreach (array_slice($anniversaires, 0, 10) as $membre): ?>
            <div class="flex items-center justify-between gap-4 rounded-2xl border border-sand-500 bg-sand-100/60 px-4 py-3">
              <div>
                <p class="font-semibold text-navy-900"><?= e($membre['prenom']) ?> <?= e($membre['nom']) ?></p>
                <p class="text-xs text-gray-500 mt-1"><?= e($membre['pupitre']) ?> · <?= (int)$membre['age'] ?> ans</p>
              </div>
              <div class="text-right">
                <p class="text-sm font-semibold text-copper-600"><?= format_date_fr($membre['prochain_anniversaire']) ?></p>
                <p class="text-xs text-gray-500">Prochain passage</p>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="space-y-6">
      <div class="cc-surface-strong rounded-[1.75rem] p-6">
        <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Conseil d'usage</h3>
        <div class="space-y-3 text-sm text-gray-600">
          <p><i class="fa-solid fa-circle-info text-copper-500 mr-2"></i>Ajoutez la date de naissance lors de la création d'un membre dans le bureau.</p>
          <p><i class="fa-solid fa-circle-info text-copper-500 mr-2"></i>Le module reste compatible avec les bases locales anciennes.</p>
          <p><i class="fa-solid fa-circle-info text-copper-500 mr-2"></i>Une notification festive peut ensuite être branchée sur ce flux.</p>
        </div>
      </div>

      <div class="cc-surface-strong rounded-[1.75rem] p-6">
        <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Accès rapide</h3>
        <div class="space-y-3">
          <a href="<?= base_url('bureau/membres') ?>" class="cc-btn-secondary w-full justify-center text-sm">Créer / modifier un membre</a>
          <a href="<?= base_url('bureau/modules') ?>" class="cc-btn-secondary w-full justify-center text-sm">Retour au centre avancé</a>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
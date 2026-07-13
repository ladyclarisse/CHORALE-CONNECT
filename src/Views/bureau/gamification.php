<?php
$page_title = 'Gamification';
$active_nav = 'bur-gamification';
require_once __DIR__ . '/../layout/header.php';
require_role(['bureau']);

$chorale = current_chorale();

$maxScore = max(1, max(array_map(static fn($row) => (int)$row['score'], $topMembres ?: [['score' => 0]])));
?>

<div class="no-print flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · engagement</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Gamification</h2>
    <p class="text-sm text-gray-500 mt-2">Classement interne basé sur la présence, les cotisations et l’ancienneté des membres.</p>
  </div>
  <div class="flex gap-2 flex-wrap">
    <a href="<?= base_url('bureau/modules') ?>" class="bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-layer-group mr-2"></i>Retour aux modules</a>
    <a href="<?= base_url('bureau/gamification?format=csv') ?>" class="bg-white border border-sand-500 text-navy-800 text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5"><i class="fa-solid fa-file-csv mr-2 text-copper-600"></i>CSV</a>
    <button onclick="window.print()" class="bg-white border border-sand-500 text-navy-800 text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5"><i class="fa-solid fa-print mr-2"></i>Imprimer</button>
  </div>
</div>

<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-500 font-semibold">Membres actifs</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= $membresActifs ?></p>
    <p class="text-sm text-gray-500 mt-1">Éligibles au classement</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-500 font-semibold">Badges distribués</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-copper-600 mt-2"><?= $badgesDistribues ?></p>
    <p class="text-sm text-gray-500 mt-1">Récompenses obtenues cette saison</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-500 font-semibold">Membres primés</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-green-700 mt-2"><?= $membresAvecBadge ?></p>
    <p class="text-sm text-gray-500 mt-1">Ont déjà débloqué un badge</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-500 font-semibold">Score moyen</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= $scoreMoyen ?></p>
    <p class="text-sm text-gray-500 mt-1">Référence de progression</p>
  </div>
</div>

<div class="grid xl:grid-cols-3 gap-6">
  <div class="xl:col-span-2 space-y-6">
    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <div class="flex items-center justify-between gap-4 mb-4">
        <div>
          <h3 class="font-display text-2xl font-semibold text-navy-900">Classement des membres</h3>
          <p class="text-sm text-gray-500 mt-1">Le score privilégie la régularité et l’engagement durable.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full bg-sand-100 px-3 py-1.5 text-xs font-semibold text-navy-800"><i class="fa-solid fa-ranking-star text-copper-500"></i> Score interne</span>
      </div>

      <div class="space-y-3">
        <?php foreach ($topMembres as $index => $membre): ?>
        <?php $width = round(((int)$membre['score'] / $maxScore) * 100); ?>
        <div class="rounded-2xl border border-sand-500 bg-white p-4">
          <div class="flex items-center justify-between gap-4">
            <div>
              <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">#<?= $index + 1 ?></p>
              <p class="font-semibold text-navy-900 mt-1"><?= e($membre['prenom'] . ' ' . $membre['nom']) ?></p>
              <p class="text-sm text-gray-500 mt-1"><?= e($membre['pupitre']) ?> · <?= (int)$membre['presences'] ?> présence(s) · <?= (int)$membre['mois_payes_6m'] ?> mois payés</p>
            </div>
            <div class="text-right">
              <p class="text-2xl font-bold text-navy-900"><?= (int)$membre['score'] ?></p>
              <p class="text-xs text-gray-500">points</p>
            </div>
          </div>
          <div class="cc-chart-track mt-3"><div class="cc-chart-fill" style="width: <?= $width ?>%"></div></div>
          <div class="flex flex-wrap gap-2 mt-3">
            <?php foreach ($membre['badges'] as $badge): ?>
            <span class="inline-flex items-center rounded-full bg-sand-100 px-3 py-1 text-xs font-semibold text-navy-800"><?= e($badge) ?></span>
            <?php endforeach; ?>
            <?php if (!$membre['badges']): ?>
            <span class="inline-flex items-center rounded-full bg-sand-100 px-3 py-1 text-xs font-semibold text-gray-500">En progression</span>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="space-y-6">
    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Règles de badges</h3>
      <div class="space-y-3 text-sm text-gray-600">
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i><strong class="text-navy-900">Présence fidèle</strong> dès 3 présences validées.</p>
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i><strong class="text-navy-900">Cotisant régulier</strong> dès 3 mois payés sur les 6 derniers mois.</p>
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i><strong class="text-navy-900">Pilier de la chorale</strong> à partir de 2 ans d’ancienneté.</p>
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i><strong class="text-navy-900">Ambassadeur complet</strong> quand le membre réunit les trois critères.</p>
      </div>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Lecture rapide</h3>
      <?php if (!$topMembres): ?>
        <div class="cc-empty-state">
          <div class="w-12 h-12 rounded-2xl bg-sand-100 grid place-items-center text-copper-500"><i class="fa-solid fa-trophy"></i></div>
          <p class="text-sm text-gray-500">Aucun membre actif à classer.</p>
        </div>
      <?php else: ?>
        <div class="rounded-2xl bg-sand-100 p-4 text-sm text-gray-600">
          <p class="font-semibold text-navy-900 mb-2">Interprétation</p>
          <p>Le score récompense d’abord la présence, puis la régularité de cotisation, puis l’ancienneté. Le palier pilier demande désormais 2 ans d’engagement continu.</p>
        </div>
        <div class="rounded-2xl bg-white border border-sand-500 p-4 mt-4 text-sm text-gray-600">
          <p class="font-semibold text-navy-900 mb-2">Top 3 à suivre</p>
          <p>Les trois premiers du classement sont les meilleurs candidats pour la valorisation, les rappels positifs et les rôles relais.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
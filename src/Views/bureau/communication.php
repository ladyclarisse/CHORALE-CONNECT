<?php
$page_title = 'Communication';
$active_nav = 'bur-communication';
require_once __DIR__ . '/../layout/header.php';
require_role(['bureau']);

$chorale = current_chorale();
?>

<div class="no-print flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · messages</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Communication interne</h2>
    <p class="text-sm text-gray-600 mt-2">Centralise les annonces, les notifications et le suivi des messages visibles par la chorale.</p>
  </div>
  <div class="flex gap-2 flex-wrap">
    <a href="<?= base_url('bureau/annonces') ?>" class="bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-bullhorn mr-2"></i>Tableau d'affichage</a>
    <a href="<?= base_url('notifications') ?>" class="bg-white border border-sand-500 text-navy-800 text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5"><i class="fa-solid fa-bell mr-2"></i>Notifications</a>
  </div>
</div>

<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Annonces totales</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= $totalAnnonces ?></p>
    <p class="text-sm text-gray-600 mt-1">Publié sur le tableau d'affichage</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Annonces 30 j</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-copper-600 mt-2"><?= $annonces30j ?></p>
    <p class="text-sm text-gray-600 mt-1">Rythme de communication récent</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Notifications non lues</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-red-600 mt-2"><?= $notificationsNonLues ?></p>
    <p class="text-sm text-gray-600 mt-1">Sur la boîte du bureau</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Membres actifs</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-green-700 mt-2"><?= $destinatairesActifs ?></p>
    <p class="text-sm text-gray-600 mt-1">Destinataires potentiels</p>
  </div>
  <div class="cc-dashboard-stat rounded-[1.5rem] p-5">
    <p class="text-xs uppercase tracking-[0.22em] text-gray-600 font-semibold">Annonces épinglées</p>
    <p class="cc-dashboard-stat__value text-3xl font-bold text-navy-900 mt-2"><?= $annoncesEpinglees ?></p>
    <p class="text-sm text-gray-600 mt-1">Messages prioritaires en haut du flux</p>
  </div>
</div>

<div class="grid xl:grid-cols-3 gap-6">
  <div class="xl:col-span-2 space-y-6">
    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <div class="flex items-center justify-between gap-4 mb-4">
        <div>
          <h3 class="font-display text-2xl font-semibold text-navy-900">Dernières annonces</h3>
          <p class="text-sm text-gray-600 mt-1">Flux des messages publiés côté bureau.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full bg-sand-100 px-3 py-1.5 text-xs font-semibold text-navy-800"><i class="fa-solid fa-layer-group text-copper-500"></i> Flux public</span>
      </div>

      <div class="space-y-3">
        <?php foreach ($annonces as $annonce): ?>
        <div class="cc-surface-strong rounded-2xl p-4">
          <div class="flex items-start justify-between gap-3">
            <div>
              <div class="flex items-center gap-2">
                <p class="font-semibold text-navy-900"><?= e($annonce['titre']) ?></p>
                <?php if (!empty($annonce['epingle'])): ?><span class="inline-flex items-center rounded-full bg-copper-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.16em] text-copper-700">Épinglé</span><?php endif; ?>
              </div>
              <p class="text-xs text-gray-600 mt-1"><?= format_date_fr($annonce['date_publication'], true) ?> · Par <?= e(($annonce['prenom'] ?? '') . ' ' . ($annonce['nom'] ?? '')) ?></p>
              <p class="text-sm text-gray-600 mt-2 whitespace-pre-line"><?= e($annonce['contenu']) ?></p>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$annonces): ?>
        <div class="cc-empty-state">
          <div class="w-12 h-12 rounded-2xl bg-sand-100 grid place-items-center text-copper-500"><i class="fa-solid fa-bullhorn"></i></div>
          <p class="text-sm text-gray-600">Aucune annonce récente.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="space-y-6">
    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <div class="flex items-center justify-between gap-3 mb-4">
        <h3 class="font-display text-2xl font-semibold text-navy-900">Notifications récentes</h3>
        <?php if (!empty($notificationsNonLues)): ?>
        <form method="post" action="<?= base_url('notifications/mark-read') ?>">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <input type="hidden" name="id" value="0">
          <button type="submit" class="text-xs font-semibold text-copper-700 hover:text-copper-800 inline-flex items-center gap-2">
            <i class="fa-solid fa-check-double"></i>Tout marquer comme lu
          </button>
        </form>
        <?php endif; ?>
      </div>
      <div class="space-y-3">
        <?php foreach ($notifications as $notification): ?>
        <div class="rounded-2xl bg-sand-100 p-4 <?= empty($notification['lue']) ? 'ring-1 ring-copper-200' : '' ?>">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="text-sm font-semibold text-navy-900"><?= e($notification['titre']) ?></p>
              <?php if (!empty($notification['message'])): ?><p class="text-xs text-gray-600 mt-1"><?= e($notification['message']) ?></p><?php endif; ?>
              <p class="text-[11px] text-gray-600 mt-2"><?= format_date_fr($notification['date_creation'], true) ?></p>
            </div>
            <?php if (empty($notification['lue'])): ?>
            <form method="post" action="<?= base_url('notifications/mark-read') ?>" class="shrink-0">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="id" value="<?= (int)$notification['id'] ?>">
              <button type="submit" class="text-xs font-semibold text-gray-600 hover:text-navy-900">Marquer lue</button>
            </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$notifications): ?>
        <div class="cc-empty-state">
          <div class="w-12 h-12 rounded-2xl bg-sand-100 grid place-items-center text-copper-500"><i class="fa-solid fa-bell-slash"></i></div>
          <p class="text-sm text-gray-600">Aucune notification récente.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Canaux actifs</h3>
      <div class="space-y-3 text-sm text-gray-600">
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i>Tableau d’affichage pour les annonces officielles.</p>
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i>Notifications individuelles pour les alertes système et annonces.</p>
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i>Événements à venir reliés au rappel de présence.</p>
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i>Commentaires et réactions branchés sur les annonces.</p>
      </div>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Lecture du flux</h3>
      <div class="space-y-3 text-sm text-gray-600">
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i>Le bureau voit rapidement les annonces publiées sans ouvrir le détail complet.</p>
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i>Les annonces épinglées restent prioritaires pour les membres actifs.</p>
        <p><i class="fa-solid fa-circle-check text-green-600 mr-2"></i>Les alertes restent reliées aux événements à venir et aux notifications.</p>
      </div>
    </div>

    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Accès rapide</h3>
      <div class="space-y-3">
        <a href="<?= base_url('bureau/annonces') ?>" class="cc-btn-primary w-full justify-center text-sm"><i class="fa-solid fa-bullhorn mr-2"></i>Gérer les annonces</a>
        <a href="<?= base_url('notifications') ?>" class="cc-btn-secondary w-full justify-center text-sm"><i class="fa-solid fa-bell mr-2"></i>Voir les notifications</a>
        <a href="<?= base_url('bureau/evenements') ?>" class="cc-btn-secondary w-full justify-center text-sm"><i class="fa-solid fa-calendar-plus mr-2"></i>Événements à venir</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
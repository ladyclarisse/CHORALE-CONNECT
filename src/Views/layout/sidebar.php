<?php
/**
 * src/Views/layout/sidebar.php
 * Barre de navigation latérale de l'application (incluse deux fois : desktop + mobile).
 */
$user = $user ?? current_user();
$role = $user['role'] ?? 'membre';
$isSuper = !empty($user['is_super_admin']);
$chorale = current_chorale();
?>
<div class="flex items-center gap-3 px-5 h-16 border-b border-white/10 shrink-0">
  <span class="w-10 h-10 rounded-xl bg-copper-500 text-white grid place-items-center font-display text-lg shadow-lg shadow-copper-500/20">𝄞</span>
  <div class="leading-tight min-w-0">
    <div class="font-display text-base cc-sidebar-brand">ChoraleConnect</div>
    <div class="text-[11px] text-white/40 cc-sidebar-subtitle"><?= e($chorale['nom_chorale'] ?? 'Ma chorale') ?></div>
  </div>
  <button id="sidebar-collapse-btn" type="button" class="hidden lg:grid ml-auto w-9 h-9 place-items-center rounded-xl border border-white/10 bg-white/5 text-white/70 hover:bg-white/10 hover:text-white cc-transition" aria-label="Réduire le menu">
    <i class="fa-solid fa-angles-left text-xs"></i>
  </button>
</div>

<nav class="flex-1 overflow-y-auto cc-scrollbar px-3 py-5 space-y-0.5">
  <p class="px-4 text-[11px] uppercase tracking-wider text-white/30 font-semibold mb-2 cc-sidebar-section-title">Mon espace</p>
  <?= nav_item('membre/dashboard', 'fa-house', 'Tableau de bord', $active_nav, 'dashboard') ?>
  <?= nav_item('membre/calendrier', 'fa-calendar-days', 'Calendrier', $active_nav, 'calendrier') ?>
  <?= nav_item('membre/bibliotheque', 'fa-book-open', 'Bibliothèque', $active_nav, 'bibliotheque') ?>
  <?= nav_item('membre/finances', 'fa-sack-dollar', 'Mes cotisations', $active_nav, 'mes-finances') ?>
  <?= nav_item('membre/annuaire', 'fa-address-book', 'Annuaire', $active_nav, 'annuaire') ?>
  <?= nav_item('membre/annonces', 'fa-bullhorn', 'Annonces', $active_nav, 'annonces') ?>

  <?php if ($role === 'musicien' || $isSuper): ?>
  <p class="px-4 pt-5 text-[11px] uppercase tracking-wider text-white/30 font-semibold mb-2 cc-sidebar-section-title">Musicien</p>
  <?= nav_item('musicien/dashboard', 'fa-music', 'Espace musicien', $active_nav, 'mus-dashboard') ?>
  <?= nav_item('musicien/bibliotheque', 'fa-folder-plus', 'Gérer la bibliothèque', $active_nav, 'mus-biblio') ?>
  <?= nav_item('musicien/pupitres', 'fa-people-group', 'Suivi des pupitres', $active_nav, 'mus-pupitres') ?>
  <?php endif; ?>

  <?php if ($role === 'bureau' || $isSuper): ?>
  <p class="px-4 pt-5 text-[11px] uppercase tracking-wider text-white/30 font-semibold mb-2 cc-sidebar-section-title">Bureau</p>
  <?= nav_item('bureau/dashboard', 'fa-chart-pie', 'Tableau de bord', $active_nav, 'bur-dashboard') ?>
  <?= nav_item('bureau/membres', 'fa-users', 'Membres', $active_nav, 'bur-membres') ?>
  <?= nav_item('bureau/anniversaires', 'fa-cake-candles', 'Anniversaires', $active_nav, 'bur-anniversaires') ?>
  <?= nav_item('bureau/documents', 'fa-folder-open', 'Documents', $active_nav, 'bur-documents') ?>
  <?= nav_item('bureau/gamification', 'fa-trophy', 'Gamification', $active_nav, 'bur-gamification') ?>
  <?= nav_item('bureau/communication', 'fa-comments', 'Communication', $active_nav, 'bur-communication') ?>
  <?= nav_item('bureau/finances', 'fa-money-bill-trend-up', 'Finances', $active_nav, 'bur-finances') ?>
  <?= nav_item('bureau/evenements', 'fa-calendar-plus', 'Événements', $active_nav, 'bur-evenements') ?>
  <?= nav_item('bureau/annonces', 'fa-bullhorn', 'Annonces', $active_nav, 'bur-annonces') ?>
  <?= nav_item('bureau/rapport', 'fa-file-invoice-dollar', 'Rapport financier', $active_nav, 'bur-rapport') ?>
  <?= nav_item('bureau/modules', 'fa-layer-group', 'Modules avancés', $active_nav, 'bur-modules') ?>
  <?php endif; ?>
</nav>

<div class="px-4 py-4 border-t border-white/10 text-xs text-white/30 shrink-0 cc-sidebar-footer-text">
  <div class="flex items-center gap-2 mb-1"><i class="fa-solid fa-wifi text-copper-400"></i> Réseau local — 100% hors-ligne</div>
  <div>v1.1 — ChoraleConnect</div>
</div>

<script>
(function(){
  const links = document.querySelectorAll('nav a[href*="annonces"]');
  if (!links.length) return;
  fetch('<?= base_url("api/annonces/unread") ?>').then(r=>r.json()).then(d=>{
    if (d.count > 0) {
      links.forEach(link => {
        const span = link.querySelector('span');
        if (span && !link.querySelector('.announce-badge-side')) {
          const badge = document.createElement('span');
          badge.className = 'announce-badge-side ml-auto bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none';
          badge.textContent = d.count > 99 ? '99+' : d.count;
          link.appendChild(badge);
        }
      });
    }
  }).catch(()=>{});
})();
</script>
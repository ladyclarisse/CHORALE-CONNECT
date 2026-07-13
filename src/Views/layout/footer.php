<?php
/**
 * src/Views/layout/footer.php
 * Pied de page commun contenant la navigation du bas pour mobile et le chargement d'app.js.
 */
$chorale = current_chorale();
$active_nav = $active_nav ?? '';
?>
    </main>

    <!-- ================= BOTTOM NAV (mobile) ================= -->
    <nav class="no-print lg:hidden fixed bottom-0 inset-x-0 z-30 cc-bottom-nav cc-surface px-2 py-1.5 pb-[calc(0.4rem+env(safe-area-inset-bottom))]">
      <div class="grid grid-cols-5 text-center">
        <a href="<?= base_url('membre/dashboard') ?>" class="flex flex-col items-center gap-0.5 py-1.5 rounded-lg <?= $active_nav==='dashboard' ? 'text-brand-700' : 'text-slate-500' ?>">
          <i class="fa-solid fa-house text-lg"></i><span class="text-[10px] font-medium">Accueil</span>
        </a>
        <a href="<?= base_url('membre/calendrier') ?>" class="flex flex-col items-center gap-0.5 py-1.5 rounded-lg <?= $active_nav==='calendrier' ? 'text-brand-700' : 'text-slate-500' ?>">
          <i class="fa-solid fa-calendar-days text-lg"></i><span class="text-[10px] font-medium">Agenda</span>
        </a>
        <a href="<?= base_url('membre/bibliotheque') ?>" class="flex flex-col items-center gap-0.5 py-1.5 rounded-lg <?= $active_nav==='bibliotheque' ? 'text-brand-700' : 'text-slate-500' ?>">
          <i class="fa-solid fa-book-open text-lg"></i><span class="text-[10px] font-medium">Partitions</span>
        </a>
        <a href="<?= base_url('membre/finances') ?>" class="flex flex-col items-center gap-0.5 py-1.5 rounded-lg <?= $active_nav==='mes-finances' ? 'text-brand-700' : 'text-slate-500' ?>">
          <i class="fa-solid fa-sack-dollar text-lg"></i><span class="text-[10px] font-medium">Finances</span>
        </a>
        <a href="<?= base_url('membre/annonces') ?>" id="announce-mobile" class="relative flex flex-col items-center gap-0.5 py-1.5 rounded-lg <?= $active_nav==='annonces' ? 'text-brand-700' : 'text-slate-500' ?>">
          <i class="fa-solid fa-bullhorn text-lg"></i>
          <span id="announce-mobile-badge" class="hidden absolute -top-0.5 right-2 w-4 h-4 bg-red-500 text-white text-[9px] font-bold rounded-full grid place-items-center leading-none border border-white"></span>
          <span class="text-[10px] font-medium">Annonces</span>
        </a>
      </div>
    </nav>

  </div>
</div>

<div id="pwa-install-banner" class="hidden fixed bottom-20 right-4 z-40 max-w-sm cc-auth-card rounded-2xl p-4 cc-enter">
  <div class="flex items-start gap-3">
    <div class="w-11 h-11 rounded-2xl bg-navy-900 text-copper-400 grid place-items-center shrink-0">
      <i class="fa-solid fa-mobile-screen-button"></i>
    </div>
    <div class="min-w-0 flex-1">
      <p class="font-semibold text-navy-900">Installer <?= e($chorale['nom_chorale'] ?? 'ChoraleConnect') ?></p>
      <p class="text-sm text-gray-600 mt-1">Accès rapide, usage hors connexion et navigation plus fluide pour votre espace.</p>
      <div class="mt-3 flex gap-2">
        <button id="pwa-install-btn" type="button" class="cc-btn-primary text-sm">Installer</button>
        <button id="pwa-dismiss-btn" type="button" class="cc-btn-secondary text-sm">Plus tard</button>
      </div>
    </div>
  </div>
</div>

<script src="<?= base_url('assets/js/app.js') ?>"></script>
<script>
(function() {
  const badge = document.getElementById('notif-badge');
  if (!badge) return;
  async function updateNotif() {
    try {
      const r = await fetch('<?= base_url("api/notifications/unread") ?>');
      const d = await r.json();
      if (d.count > 0) { badge.textContent = d.count > 99 ? '99+' : d.count; badge.classList.remove('hidden'); }
      else { badge.classList.add('hidden'); }
    } catch(e) { }
  }
  updateNotif();
  setInterval(updateNotif, 30000);
})();

(function() {
  const badge = document.getElementById('announce-badge');
  const badgeMobile = document.getElementById('announce-mobile-badge');
  async function updateAnnounce() {
    try {
      const r = await fetch('<?= base_url("api/annonces/unread") ?>');
      const d = await r.json();
      const show = d.count > 0;
      const txt = d.count > 99 ? '99+' : d.count;
      if (badge) { badge.textContent = txt; badge.classList.toggle('hidden', !show); }
      if (badgeMobile) { badgeMobile.textContent = txt; badgeMobile.classList.toggle('hidden', !show); }
      const links = document.querySelectorAll('nav a[href*="annonces"]');
      if (show) {
        links.forEach(link => {
          let sb = link.querySelector('.announce-badge-side');
          if (!sb) {
            sb = document.createElement('span');
            sb.className = 'announce-badge-side ml-auto bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none';
            link.appendChild(sb);
          }
          sb.textContent = txt;
        });
      } else {
        document.querySelectorAll('.announce-badge-side').forEach(el => el.remove());
      }
    } catch(e) { }
  }
  if (badge || badgeMobile || document.querySelector('nav a[href*="annonces"]')) {
    updateAnnounce();
    setInterval(updateAnnounce, 30000);
  }
})();
</script>
</body>
</html>
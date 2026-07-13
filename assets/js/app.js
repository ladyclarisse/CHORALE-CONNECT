/* =========================================================
   ChoraleConnect — app.js
   Comportements globaux : sidebar mobile, menu utilisateur,
   enregistrement du service worker (PWA), anti-double-clic
   ========================================================= */
(function () {
  const STORAGE_THEME_KEY = 'cc-theme';
  const STORAGE_SIDEBAR_KEY = 'cc-sidebar-collapsed';

  function getStoredTheme() {
    try {
      return localStorage.getItem(STORAGE_THEME_KEY);
    } catch (error) {
      return null;
    }
  }

  function prefersDarkMode() {
    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  }

  function applyTheme(theme) {
    const resolvedTheme = theme === 'dark' || theme === 'light'
      ? theme
      : (prefersDarkMode() ? 'dark' : 'light');

    document.documentElement.dataset.theme = resolvedTheme;
    document.body?.setAttribute('data-theme', resolvedTheme);

    const themeColorMeta = document.querySelector('meta[name="theme-color"]');
    if (themeColorMeta) {
      themeColorMeta.setAttribute('content', resolvedTheme === 'dark' ? '#0F172A' : '#F8FAFC');
    }

    const toggleIcon = document.querySelector('[data-theme-toggle-icon]');
    const toggleLabel = document.querySelector('[data-theme-toggle-label]');
    if (toggleIcon) {
      toggleIcon.className = resolvedTheme === 'dark'
        ? 'fa-solid fa-sun text-lg'
        : 'fa-solid fa-moon text-lg';
    }
    if (toggleLabel) {
      toggleLabel.textContent = resolvedTheme === 'dark' ? 'Mode clair' : 'Mode sombre';
    }
    return resolvedTheme;
  }

  function saveTheme(theme) {
    try {
      localStorage.setItem(STORAGE_THEME_KEY, theme);
    } catch (error) {
      // Stockage indisponible: on garde le thème en mémoire uniquement.
    }
  }

  function getStoredSidebarState() {
    try {
      return localStorage.getItem(STORAGE_SIDEBAR_KEY) === '1';
    } catch (error) {
      return false;
    }
  }

  function saveSidebarState(collapsed) {
    try {
      localStorage.setItem(STORAGE_SIDEBAR_KEY, collapsed ? '1' : '0');
    } catch (error) {
      // stockage indisponible
    }
  }

  function applySidebarState(collapsed) {
    const resolvedCollapsed = Boolean(collapsed);
    document.body?.classList.toggle('cc-sidebar-collapsed', resolvedCollapsed);

    const toggleButton = document.getElementById('sidebar-collapse-btn');
    if (toggleButton) {
      const icon = toggleButton.querySelector('i');
      if (icon) {
        icon.className = resolvedCollapsed ? 'fa-solid fa-angles-right text-xs' : 'fa-solid fa-angles-left text-xs';
      }
      toggleButton.setAttribute('aria-label', resolvedCollapsed ? 'Déplier le menu' : 'Réduire le menu');
    }

    return resolvedCollapsed;
  }

  function ensureToastRoot() {
    let root = document.getElementById('cc-toast-root');
    if (!root) {
      root = document.createElement('div');
      root.id = 'cc-toast-root';
      root.className = 'cc-toast-stack';
      document.body.appendChild(root);
    }
    return root;
  }

  function showToast(message, type = 'info', timeout = 4500) {
    const root = ensureToastRoot();
    const toast = document.createElement('div');
    toast.className = 'cc-toast cc-enter';
    toast.dataset.type = type;
    toast.setAttribute('role', 'status');
    const wrapper = document.createElement('div');
    wrapper.className = 'flex items-start gap-3';

    const icon = document.createElement('div');
    icon.className = `mt-0.5 w-9 h-9 rounded-xl grid place-items-center ${type === 'success' ? 'bg-green-100 text-green-700' : type === 'error' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700'}`;
    icon.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-circle-check' : type === 'error' ? 'fa-triangle-exclamation' : 'fa-circle-info'}"></i>`;

    const content = document.createElement('div');
    content.className = 'min-w-0 flex-1';
    const title = document.createElement('p');
    title.className = 'text-sm font-semibold text-navy-900';
    title.textContent = 'ChoraleConnect';
    const body = document.createElement('p');
    body.className = 'text-sm text-gray-600 mt-0.5';
    body.textContent = message;
    content.append(title, body);

    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'text-gray-400 hover:text-gray-700 cc-transition';
    closeButton.setAttribute('aria-label', 'Fermer la notification');
    closeButton.innerHTML = '<i class="fa-solid fa-xmark"></i>';

    wrapper.append(icon, content, closeButton);
    toast.appendChild(wrapper);

    const closeBtn = closeButton;
    let timer = window.setTimeout(() => dismiss(), timeout);

    function dismiss() {
      window.clearTimeout(timer);
      toast.style.transition = 'opacity .2s ease, transform .2s ease';
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(-8px)';
      window.setTimeout(() => toast.remove(), 220);
    }

    closeBtn?.addEventListener('click', dismiss);
    root.appendChild(toast);
    return toast;
  }

  function bindThemeToggle() {
    const toggle = document.getElementById('theme-toggle-btn');
    if (!toggle) return;

    toggle.addEventListener('click', () => {
      const currentTheme = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
      const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
      applyTheme(nextTheme);
      saveTheme(nextTheme);
      showToast(nextTheme === 'dark' ? 'Mode sombre activé.' : 'Mode clair activé.', 'info', 2400);
    });
  }

  function bindSidebarToggle() {
    const button = document.getElementById('sidebar-collapse-btn');
    if (!button) return;

    button.addEventListener('click', () => {
      const collapsed = !document.body.classList.contains('cc-sidebar-collapsed');
      applySidebarState(collapsed);
      saveSidebarState(collapsed);
    });
  }

  function bindKeyboardShortcuts() {
    document.addEventListener('keydown', (event) => {
      const key = event.key.toLowerCase();
      const isCommand = event.metaKey || event.ctrlKey;

      if (isCommand && key === 'k') {
        const search = document.getElementById('global-search');
        if (search) {
          event.preventDefault();
          search.focus();
          search.select?.();
        }
      }

      if (key === 'escape') {
        document.getElementById('mobile-sidebar-overlay')?.classList.add('hidden');
        document.getElementById('mobile-sidebar')?.classList.add('-translate-x-full');
        document.body.style.overflow = '';
        document.querySelectorAll('#user-menu-dropdown:not(.hidden)').forEach(dropdown => dropdown.classList.add('hidden'));
      }
    });
  }

  function normalizeFlashMessages() {
    return;
  }

  applyTheme(getStoredTheme());
  applySidebarState(getStoredSidebarState());

  // ---------- Anti-double-clic sur tous les formulaires ----------
  document.addEventListener('submit', function (e) {
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    if (!submitBtn) return;
    // Si déjà désactivé, on bloque la soumission
    if (submitBtn.disabled) {
      e.preventDefault();
      return;
    }
    // Désactiver après 100ms pour laisser le temps au submit de partir
    setTimeout(() => {
      submitBtn.disabled = true;
      submitBtn.classList.add('opacity-60', 'cursor-not-allowed');
      // Sauvegarder le texte original et afficher un indicateur
      const originalHtml = submitBtn.innerHTML;
      submitBtn.dataset.originalHtml = originalHtml;
      if (!submitBtn.querySelector('.spinner')) {
        submitBtn.innerHTML = '<span class="spinner inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin mr-1"></span> ' + (submitBtn.textContent || 'Envoi...');
      }
    }, 50);
  });

  // ---------- Sidebar mobile ----------
  const openBtn = document.getElementById('open-sidebar-btn');
  const sidebar = document.getElementById('mobile-sidebar');
  const overlay = document.getElementById('mobile-sidebar-overlay');

  function openSidebar() {
    if (!sidebar || !overlay) return;
    sidebar.classList.remove('-translate-x-full');
    overlay.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    if (!sidebar || !overlay) return;
    sidebar.classList.add('-translate-x-full');
    overlay.classList.add('hidden');
    document.body.style.overflow = '';
  }
  if (openBtn) openBtn.addEventListener('click', openSidebar);
  if (overlay) overlay.addEventListener('click', closeSidebar);

  // ---------- Menu utilisateur (dropdown) ----------
  const menuBtn = document.getElementById('user-menu-btn');
  const dropdown = document.getElementById('user-menu-dropdown');
  if (menuBtn && dropdown) {
    menuBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      dropdown.classList.toggle('hidden');
    });
    document.addEventListener('click', (e) => {
      if (!dropdown.contains(e.target) && e.target !== menuBtn) dropdown.classList.add('hidden');
    });
  }

  // ---------- Fermeture automatique des alertes flash ----------
  document.querySelectorAll('[data-autoclose]').forEach(el => {
    setTimeout(() => { el.style.transition = 'opacity .4s, transform .4s'; el.style.opacity = '0'; el.style.transform = 'translateY(-8px)'; setTimeout(() => el.remove(), 400); }, 4200);
  });

  bindThemeToggle();
  bindSidebarToggle();
  bindKeyboardShortcuts();
  window.CCToast = { show: showToast };

  // ---------- Enregistrement du Service Worker (PWA) ----------
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      const swPath = document.body.dataset.swPath || '/sw.js';
      navigator.serviceWorker.register(swPath).catch(err => {
        console.warn('[ChoraleConnect] Service worker non enregistré :', err.message);
      });
    });
  }

  // ---------- Bannière d'installation PWA ----------
  let deferredPrompt;
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    const banner = document.getElementById('pwa-install-banner');
    if (banner) banner.classList.remove('hidden');
  });
  const installBtn = document.getElementById('pwa-install-btn');
  if (installBtn) {
    installBtn.addEventListener('click', async () => {
      const banner = document.getElementById('pwa-install-banner');
      if (!deferredPrompt) { if (banner) banner.classList.add('hidden'); return; }
      deferredPrompt.prompt();
      await deferredPrompt.userChoice;
      deferredPrompt = null;
      if (banner) banner.classList.add('hidden');
    });
  }
  const dismissBtn = document.getElementById('pwa-dismiss-btn');
  if (dismissBtn) {
    dismissBtn.addEventListener('click', () => {
      document.getElementById('pwa-install-banner')?.classList.add('hidden');
    });
  }
})();
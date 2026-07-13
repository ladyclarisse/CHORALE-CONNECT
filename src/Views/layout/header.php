<?php
/**
 * src/Views/layout/header.php
 * En-tête HTML commun aux pages de l'espace membre / administration.
 */
$user = $user ?? current_user();
$chorale = current_chorale();
$page_title = $page_title ?? 'Tableau de bord';
$active_nav = $active_nav ?? '';
$flash = flash_get();
$page_title_suffix = $chorale ? ' · ' . e($chorale['nom_chorale']) : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= e($page_title) ?><?= $page_title_suffix ?> · ChoraleConnect</title>
<meta name="theme-color" content="#000000">
<script>
(function () {
  try {
    var stored = localStorage.getItem('cc-theme');
    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    var theme = stored === 'dark' || stored === 'light' ? stored : (prefersDark ? 'dark' : 'light');
    document.documentElement.dataset.theme = theme;
  } catch (e) {}
})();
</script>
<link rel="manifest" href="<?= base_url('manifest.json') ?>">
<!-- Logo de l'application : clé dorée sur fond noir -->
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='22' fill='%23000000'/%3E%3Ctext x='50' y='78' font-size='58' font-family='serif' fill='%23FFD700' text-anchor='middle'%3E%F0%9F%94%91%3C/text%3E%3C/svg%3E">
<link rel="apple-touch-icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='22' fill='%23000000'/%3E%3Ctext x='50' y='78' font-size='58' font-family='serif' fill='%23FFD700' text-anchor='middle'%3E%F0%9F%94%91%3C/text%3E%3C/svg%3E">

<link rel="stylesheet" href="<?= base_url('assets/css/tailwind.css?v=20260710') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/fontawesome/all.min.css?v=20260710') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=20260710') ?>">
</head>
<body class="bg-sand-100 text-navy-900 antialiased cc-shell" data-sw-path="<?= e(base_url('sw.js')) ?>">

<div class="min-h-screen flex">

  <!-- ================= SIDEBAR (desktop) ================= -->
  <aside class="hidden lg:flex lg:flex-col w-72 shrink-0 bg-navy-900 text-white cc-sidebar">
    <?php require __DIR__ . '/sidebar.php'; ?>
  </aside>

  <!-- ================= SIDEBAR (mobile overlay) ================= -->
  <div id="mobile-sidebar-overlay" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>
  <aside id="mobile-sidebar" class="fixed inset-y-0 left-0 w-72 bg-navy-900 text-white z-50 -translate-x-full transition-transform duration-300 lg:hidden cc-sidebar">
    <?php require __DIR__ . '/sidebar.php'; ?>
  </aside>

  <!-- ================= CONTENU PRINCIPAL ================= -->
  <div class="flex-1 flex flex-col min-w-0">

    <!-- Topbar -->
    <header class="no-print sticky top-0 z-30 bg-white/85 backdrop-blur-xl border-b border-sand-500/80">
      <div class="flex items-center justify-between gap-4 px-4 lg:px-8 h-16">
        <div class="flex items-center gap-3">
          <button id="open-sidebar-btn" class="lg:hidden w-11 h-11 grid place-items-center rounded-lg hover:bg-sand-500 text-navy-700 focus:outline-none" aria-label="Ouvrir le menu">
            <i class="fa-solid fa-bars text-lg"></i>
          </button>
          <h1 class="font-display text-lg lg:text-xl text-navy-800"><?= e($page_title) ?></h1>
        </div>
        <div class="flex items-center gap-3">
          <form action="<?= base_url('recherche') ?>" method="get" class="relative hidden sm:block">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-copper-500 text-xs"></i>
            <input id="global-search" type="text" name="q" placeholder="Rechercher…"
                   class="w-40 lg:w-56 pl-8 pr-3 py-1.5 rounded-xl border border-sand-500 bg-sand-100/50 text-sm outline-none focus:border-copper-500 focus:bg-white cc-transition">
          </form>
          <button id="theme-toggle-btn" type="button" class="hidden sm:inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-sand-500 bg-white/70 hover:bg-white text-sm font-medium text-navy-800 cc-transition" title="Basculer le thème">
            <i data-theme-toggle-icon class="fa-solid fa-moon text-lg"></i>
            <span data-theme-toggle-label>Mode sombre</span>
          </button>
          <a href="<?= base_url('notifications') ?>" id="notif-bell" class="relative w-10 h-10 grid place-items-center rounded-full hover:bg-sand-500 text-navy-700 cc-transition" title="Notifications">
            <i class="fa-solid fa-bell text-lg"></i>
            <span id="notif-badge" class="hidden absolute -top-0.5 -right-0.5 w-4.5 h-4.5 bg-red-500 text-white text-[10px] font-bold rounded-full grid place-items-center leading-none shadow-sm border border-white"></span>
          </a>
          <a href="<?= base_url('membre/annonces') ?>" id="announce-bell" class="relative hidden sm:grid w-10 h-10 place-items-center rounded-full hover:bg-sand-500 text-navy-700 cc-transition" title="Annonces">
            <i class="fa-solid fa-bullhorn text-lg"></i>
            <span id="announce-badge" class="hidden absolute -top-0.5 -right-0.5 w-4.5 h-4.5 bg-red-500 text-white text-[10px] font-bold rounded-full grid place-items-center leading-none shadow-sm border border-white"></span>
          </a>
          <div class="relative" id="user-menu">
            <button id="user-menu-btn" class="flex items-center gap-2 pl-2 pr-3 py-1.5 rounded-full hover:bg-sand-500 focus:outline-none">
              <span class="w-9 h-9 rounded-full bg-copper-500 text-white grid place-items-center font-bold text-sm font-display">
                <?= e(initiales($user['prenom'], $user['nom'])) ?>
              </span>
              <span class="hidden sm:block text-sm font-medium text-left leading-tight">
                <?= e($user['prenom']) ?><br>
                <span class="text-xs text-copper-600 capitalize"><?= e($user['role']) ?></span>
              </span>
              <i class="fa-solid fa-chevron-down text-xs text-copper-500"></i>
            </button>
            <div id="user-menu-dropdown"
                 class="hidden absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-sand-500 py-2 text-sm z-30">
              <a href="<?= base_url('membre/profil') ?>" class="block px-4 py-2.5 hover:bg-sand-100"><i class="fa-solid fa-user mr-2 text-copper-500"></i>Mon profil</a>
              <a href="<?= base_url('auth/logout') ?>" class="block px-4 py-2.5 hover:bg-sand-100 text-red-600"><i class="fa-solid fa-right-from-bracket mr-2"></i>Déconnexion</a>
            </div>
          </div>
        </div>
      </div>
    </header>

    <?php if ($flash): ?>
    <div class="no-print fixed top-4 right-4 z-40 w-[min(24rem,calc(100vw-1rem))]">
      <div class="cc-toast cc-enter" data-autoclose>
        <div class="flex items-start gap-3">
          <div class="mt-0.5 w-9 h-9 rounded-xl grid place-items-center <?= $flash['type'] === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
            <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
          </div>
          <div class="min-w-0">
            <p class="text-sm font-semibold text-navy-900">Information</p>
            <p class="text-sm text-gray-600 mt-0.5"><?= e($flash['message']) ?></p>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Zone de contenu -->
    <main class="flex-1 px-4 lg:px-8 py-6 pb-24 lg:pb-8">
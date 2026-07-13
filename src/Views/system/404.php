<?php
require_once __DIR__ . '/../../../includes/functions.php';
$title = 'Page introuvable';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>404 · ChoraleConnect</title>
<meta name="theme-color" content="#0F172A">
<link rel="stylesheet" href="<?= base_url('assets/css/tailwind.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/fontawesome/all.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body class="min-h-screen cc-shell bg-sand-100 cc-auth-page" data-sw-path="<?= e(base_url('sw.js')) ?>">
  <main class="min-h-screen grid place-items-center p-6">
    <div class="cc-surface-strong rounded-[2rem] p-8 sm:p-10 max-w-xl w-full text-center cc-enter cc-page-accent">
      <div class="w-16 h-16 mx-auto rounded-2xl bg-navy-900 text-copper-500 grid place-items-center shadow-lg shadow-navy-900/15 mb-5">
        <i class="fa-solid fa-circle-question text-2xl"></i>
      </div>
      <p class="text-sm font-semibold uppercase tracking-[0.25em] text-copper-600">Erreur 404</p>
      <h1 class="font-display text-4xl sm:text-5xl font-semibold text-navy-900 mt-3">Page introuvable</h1>
      <p class="text-gray-500 mt-4 text-sm sm:text-base">La page demandée n'existe pas ou a été déplacée. Revenez à un espace connu pour continuer votre navigation.</p>
      <div class="mt-7 flex flex-wrap gap-3 justify-center">
        <a href="<?= base_url('index.php') ?>" class="cc-btn-primary">Retour à l'accueil</a>
        <a href="<?= base_url('auth/login') ?>" class="cc-btn-secondary">Connexion</a>
      </div>
    </div>
  </main>
  <script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>
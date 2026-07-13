<?php
/**
 * src/Views/auth/login.php
 * Formulaire de connexion.
 */
require_once __DIR__ . '/../../../includes/functions.php';

$error = $error ?? null;
$token = csrf_token();
$success = flash_get();
$chorales = $chorales ?? [];
$formData = $form_data ?? [];
$selectedChoraleId = (int)($formData['chorale_id'] ?? 0);
$selectedChorale = null;
foreach ($chorales as $chorale) {
  if ((int)$chorale['id'] === $selectedChoraleId) {
    $selectedChorale = $chorale;
    break;
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion<?= $selectedChorale ? ' · ' . e($selectedChorale['nom_chorale']) : '' ?> · ChoraleConnect</title>
<meta name="theme-color" content="#0A0F1E">
<script>
(function () {
  try {
    var stored = localStorage.getItem('cc-theme');
    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    document.documentElement.dataset.theme = stored === 'dark' || stored === 'light' ? stored : (prefersDark ? 'dark' : 'light');
  } catch (e) {}
})();
</script>
<link rel="manifest" href="<?= base_url('manifest.json') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/tailwind.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/fontawesome/all.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body class="min-h-screen font-sans bg-sand-100 cc-shell cc-auth-page" data-sw-path="<?= e(base_url('sw.js')) ?>">
<div class="min-h-screen grid lg:grid-cols-2">

  <!-- Volet visuel -->
  <div class="login-hero cc-auth-hero staff-lines hidden lg:flex flex-col justify-between text-white p-12 relative overflow-hidden cc-page-accent">
    <div class="flex items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <span class="w-12 h-12 rounded-2xl bg-copper-500 text-white grid place-items-center font-display text-2xl shadow-lg shadow-black/20">𝄞</span>
        <span class="font-display text-2xl">ChoraleConnect</span>
      </div>
      <div class="text-right text-xs text-white/60">
        <p>Local first</p>
        <p>Hors connexion</p>
      </div>
    </div>
    <div class="max-w-xl space-y-6">
      <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs uppercase tracking-[0.25em] text-white/80 backdrop-blur">
        <span class="w-2 h-2 rounded-full bg-copper-400"></span>
        Plateforme de gestion chorale premium
      </div>
      <h1 class="font-display text-5xl leading-tight">La voix de votre chorale, centralisée et accessible à tous.</h1>
      <p class="text-white/70 text-lg max-w-lg">Partitions, audios, calendrier, cotisations et transparence financière, avec une expérience rapide, élégante et utilisable même sans connexion internet.</p>
      <div class="grid grid-cols-3 gap-3 max-w-lg">
        <div class="rounded-2xl bg-white/10 backdrop-blur px-4 py-3 border border-white/10">
          <p class="text-2xl font-semibold font-display">PWA</p>
          <p class="text-xs text-white/60 mt-1">Installation instantanée</p>
        </div>
        <div class="rounded-2xl bg-white/10 backdrop-blur px-4 py-3 border border-white/10">
          <p class="text-2xl font-semibold font-display">Local</p>
          <p class="text-xs text-white/60 mt-1">Rapide et autonome</p>
        </div>
        <div class="rounded-2xl bg-white/10 backdrop-blur px-4 py-3 border border-white/10">
          <p class="text-2xl font-semibold font-display">SaaS</p>
          <p class="text-xs text-white/60 mt-1">Interface premium</p>
        </div>
      </div>
    </div>
    <div class="flex items-end justify-between gap-6">
      <div class="space-y-3 text-sm text-white/70 max-w-sm">
        <p class="flex items-center gap-2"><i class="fa-solid fa-shield-halved text-copper-300"></i> Sessions sécurisées et formulaires protégés.</p>
        <p class="flex items-center gap-2"><i class="fa-solid fa-wifi text-copper-300"></i> Fonctionne en réseau local et hors ligne.</p>
        <p class="flex items-center gap-2"><i class="fa-solid fa-bell text-copper-300"></i> Notifications et activité en temps réel.</p>
      </div>
      <p class="text-white/40 text-sm">© <?= date('Y') ?> ChoraleConnect</p>
    </div>
  </div>

  <!-- Formulaire -->
  <div class="flex items-center justify-center p-6 sm:p-10 relative">
    <button id="theme-toggle-btn" type="button" class="absolute top-5 right-5 inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-sand-500 bg-white/70 hover:bg-white text-sm font-medium text-navy-800 cc-transition" title="Basculer le thème">
      <i data-theme-toggle-icon class="fa-solid fa-moon text-lg"></i>
      <span data-theme-toggle-label>Mode sombre</span>
    </button>

    <div class="w-full max-w-md cc-auth-card rounded-[1.75rem] p-6 sm:p-8 cc-enter cc-page-accent">
      <div class="lg:hidden flex items-center gap-3 mb-8 justify-center">
        <span class="w-11 h-11 rounded-2xl bg-navy-800 text-copper-500 grid place-items-center font-display text-xl shadow-lg shadow-black/10">𝄞</span>
        <span class="font-display text-xl text-navy-800">ChoraleConnect</span>
      </div>

      <div class="mb-6">
        <h2 class="font-display text-3xl text-navy-800 mb-2">Connexion</h2>
        <p class="text-sm text-copper-600 font-medium">Accédez à l'espace de votre chorale.</p>
        <?php if ($selectedChorale): ?>
          <p class="text-xs text-gray-500 mt-2">Chorale sélectionnée : <strong><?= e($selectedChorale['nom_chorale']) ?></strong></p>
        <?php endif; ?>
      </div>

      <?php if ($success): ?>
        <div class="mb-4 rounded-xl bg-green-50 text-green-700 text-sm px-4 py-3 flex items-center gap-2" data-autoclose>
          <i class="fa-solid fa-circle-check"></i><?= e($success['message']) ?>
        </div>
      <?php endif; ?>

      <?php if ($error): ?>
        <div class="mb-4 rounded-xl bg-red-50 text-red-700 text-sm px-4 py-3 flex items-center gap-2" data-autoclose>
          <i class="fa-solid fa-triangle-exclamation"></i><?= e($error) ?>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= base_url('auth/login') ?>" class="space-y-4" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
        <div>
          <label class="block text-sm font-medium text-navy-800 mb-1.5">Chorale</label>
          <select name="chorale_id" required class="w-full px-4 py-3 rounded-xl border border-sand-500 focus:border-copper-500 focus:ring-2 focus:ring-copper-200 outline-none bg-white cc-transition">
            <option value="">Choisir votre chorale</option>
            <?php foreach ($chorales as $chorale): ?>
              <option value="<?= (int)$chorale['id'] ?>" <?= (int)($formData['chorale_id'] ?? 0) === (int)$chorale['id'] ? 'selected' : '' ?>>
                <?= e($chorale['nom_chorale']) ?><?php if (!empty($chorale['paroisse_ou_structure'])): ?> · <?= e($chorale['paroisse_ou_structure']) ?><?php endif; ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-navy-800 mb-1.5">Identifiant</label>
          <div class="relative">
            <i class="fa-solid fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-copper-500"></i>
            <input type="text" name="login" required autofocus placeholder="ex : bureau"
                   class="w-full pl-10 pr-4 py-3 rounded-xl border border-sand-500 focus:border-copper-500 focus:ring-2 focus:ring-copper-200 outline-none bg-white cc-transition">
          </div>
        </div>
        <div>
          <label class="block text-sm font-medium text-navy-800 mb-1.5">Mot de passe</label>
          <div class="relative">
            <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-copper-500"></i>
            <input type="password" name="password" id="password" required placeholder="••••••••"
                   class="w-full pl-10 pr-10 py-3 rounded-xl border border-sand-500 focus:border-copper-500 focus:ring-2 focus:ring-copper-200 outline-none bg-white cc-transition">
            <button type="button" onclick="const p=document.getElementById('password'); p.type = p.type==='password'?'text':'password';"
                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-copper-500">
              <i class="fa-solid fa-eye"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="w-full bg-navy-800 hover:bg-navy-900 text-white font-semibold py-3 rounded-xl cc-transition shadow-lg shadow-navy-900/15">
          Se connecter
        </button>
      </form>

      <div class="mt-6 text-center text-sm">
        <span class="text-copper-600">Pas encore de compte ?</span>
        <a href="<?= base_url('auth/register') ?>" class="text-navy-800 hover:text-navy-900 font-semibold ml-1 hover:underline">Créer un compte</a>
      </div>

      <div class="mt-8 rounded-2xl bg-sand-500/60 border border-copper-200 px-4 py-4 text-xs text-navy-800 cc-transition">
        <strong>Démo :</strong> musicien / bureau / membre — mot de passe : <code class="bg-white px-1.5 py-0.5 rounded">chorale2026</code>
        <div class="mt-3 flex flex-wrap gap-2">
          <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1"><i class="fa-solid fa-lock text-copper-500"></i> CSRF activé</span>
          <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1"><i class="fa-solid fa-wifi text-copper-500"></i> Hors ligne</span>
          <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1"><i class="fa-solid fa-mobile-screen text-copper-500"></i> PWA</span>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>
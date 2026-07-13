<?php
/**
 * src/Views/auth/register.php
 * Page d'inscription pour les membres, musiciens, et gestionnaires du bureau.
 */
require_once __DIR__ . '/../../../includes/functions.php';

$error = $error ?? null;
$token = csrf_token();
$chorales = $chorales ?? [];
$formData = $form_data ?? [];
$selectedChoraleId = (int)($formData['chorale_select'] ?? 0);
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
<title>Inscription<?= $selectedChorale ? ' · ' . e($selectedChorale['nom_chorale']) : '' ?> · ChoraleConnect</title>
<meta name="theme-color" content="#F8FAFC">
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
    <div class="flex items-center gap-3">
      <span class="w-12 h-12 rounded-2xl bg-copper-500 text-white grid place-items-center font-display text-2xl shadow-lg shadow-black/20">𝄞</span>
      <span class="font-display text-2xl font-semibold">ChoraleConnect</span>
    </div>
    <div class="max-w-md space-y-6">
      <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs uppercase tracking-[0.25em] text-white/80 backdrop-blur">
        <span class="w-2 h-2 rounded-full bg-copper-400"></span>
        Rejoindre la chorale
      </div>
      <h1 class="font-display text-5xl leading-tight">Une inscription claire, rapide et prête pour le travail d’équipe.</h1>
      <p class="text-white/70 text-lg max-w-lg">Créez votre compte pour accéder aux partitions, aux audios, au calendrier et aux informations internes de votre chorale, même hors connexion.</p>
      <div class="grid grid-cols-3 gap-3 max-w-lg">
        <div class="rounded-2xl bg-white/10 backdrop-blur px-4 py-3 border border-white/10">
          <p class="text-2xl font-semibold font-display">PWA</p>
          <p class="text-xs text-white/60 mt-1">Installation locale</p>
        </div>
        <div class="rounded-2xl bg-white/10 backdrop-blur px-4 py-3 border border-white/10">
          <p class="text-2xl font-semibold font-display">Simple</p>
          <p class="text-xs text-white/60 mt-1">Moins de friction</p>
        </div>
        <div class="rounded-2xl bg-white/10 backdrop-blur px-4 py-3 border border-white/10">
          <p class="text-2xl font-semibold font-display">Sûr</p>
          <p class="text-xs text-white/60 mt-1">CSRF et sessions</p>
        </div>
      </div>
    </div>
    <div class="flex items-end justify-between gap-6">
      <div class="space-y-3 text-sm text-white/70 max-w-sm">
        <p class="flex items-center gap-2"><i class="fa-solid fa-shield-halved text-copper-300"></i> Accès protégé et contrôlé par la chorale.</p>
        <p class="flex items-center gap-2"><i class="fa-solid fa-wifi text-copper-300"></i> Fonctionne en réseau local et hors ligne.</p>
        <p class="flex items-center gap-2"><i class="fa-solid fa-users text-copper-300"></i> Un seul espace pour toute la communauté.</p>
      </div>
      <p class="text-white/40 text-sm">© <?= date('Y') ?> ChoraleConnect</p>
    </div>
  </div>

  <!-- Formulaire -->
  <div class="flex items-center justify-center p-6 sm:p-10 relative overflow-y-auto">
    <button id="theme-toggle-btn" type="button" class="absolute top-5 right-5 inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-sand-500 bg-white/70 hover:bg-white text-sm font-medium text-navy-800 cc-transition shadow-soft" title="Basculer le thème">
      <i data-theme-toggle-icon class="fa-solid fa-moon text-lg"></i>
      <span data-theme-toggle-label>Mode sombre</span>
    </button>

    <div class="w-full max-w-md cc-auth-card rounded-[1.75rem] p-6 sm:p-8 cc-enter cc-page-accent">
      <div class="lg:hidden flex items-center gap-3 mb-8 justify-center">
        <span class="w-11 h-11 rounded-2xl bg-navy-800 text-copper-500 grid place-items-center font-display text-xl shadow-lg shadow-black/10">𝄞</span>
        <span class="font-display text-xl text-navy-800">ChoraleConnect</span>
      </div>

      <div class="mb-6">
        <h2 class="font-display text-3xl text-navy-800 mb-2">Créer un compte</h2>
        <p class="text-sm text-copper-600 font-medium">Inscrivez-vous pour rejoindre votre groupe vocal.</p>
        <?php if ($selectedChorale): ?>
          <p class="text-xs text-gray-500 mt-2">Chorale ciblée : <strong><?= e($selectedChorale['nom_chorale']) ?></strong></p>
        <?php endif; ?>
      </div>

      <?php if ($error): ?>
        <div class="mb-4 rounded-2xl bg-red-50 text-red-700 text-sm px-4 py-3 flex items-center gap-2 shadow-soft" data-autoclose>
          <i class="fa-solid fa-triangle-exclamation"></i><span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= base_url('auth/register') ?>" class="space-y-4" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($token) ?>">

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-navy-800 mb-1.5">Prénom</label>
            <input type="text" name="prenom" required value="<?= e($formData['prenom'] ?? '') ?>" placeholder="Jean"
                   class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
          </div>
          <div>
            <label class="block text-sm font-medium text-navy-800 mb-1.5">Nom</label>
            <input type="text" name="nom" required value="<?= e($formData['nom'] ?? '') ?>" placeholder="Dupont"
                   class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-navy-800 mb-1.5">Rôle / Statut</label>
            <select name="role" class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
              <option value="membre" <?= ($formData['role'] ?? '') === 'membre' ? 'selected' : '' ?>>Membre (Choriste)</option>
              <option value="musicien" <?= ($formData['role'] ?? '') === 'musicien' ? 'selected' : '' ?>>Musicien (Chef de chœur/pupitre)</option>
              <option value="bureau" <?= ($formData['role'] ?? '') === 'bureau' ? 'selected' : '' ?>>Bureau (Administrateur)</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-navy-800 mb-1.5">Pupitre</label>
            <select name="pupitre" class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
              <option value="Soprano" <?= ($formData['pupitre'] ?? '') === 'Soprano' ? 'selected' : '' ?>>Soprano</option>
              <option value="Alto" <?= ($formData['pupitre'] ?? '') === 'Alto' ? 'selected' : '' ?>>Alto</option>
              <option value="Tenor" <?= ($formData['pupitre'] ?? '') === 'Tenor' ? 'selected' : '' ?>>Ténor</option>
              <option value="Basse" <?= ($formData['pupitre'] ?? '') === 'Basse' ? 'selected' : '' ?>>Basse</option>
              <option value="Direction" <?= ($formData['pupitre'] ?? '') === 'Direction' ? 'selected' : '' ?>>Direction</option>
              <option value="Autre" <?= ($formData['pupitre'] ?? 'Autre') === 'Autre' ? 'selected' : '' ?>>Autre</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-navy-800 mb-1.5">Téléphone</label>
            <input type="tel" name="telephone" value="<?= e($formData['telephone'] ?? '') ?>" placeholder="90000001"
                   class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
          </div>
          <div>
            <label class="block text-sm font-medium text-navy-800 mb-1.5">Email (optionnel)</label>
            <input type="email" name="email" value="<?= e($formData['email'] ?? '') ?>" placeholder="nom@site.com"
                   class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-navy-800 mb-1.5">Date d'anniversaire</label>
          <input type="date" name="date_naissance" value="<?= e($formData['date_naissance'] ?? '') ?>"
                 class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
          <p class="text-xs text-gray-500 mt-1">Optionnel, utilisé pour le suivi des anniversaires du bureau.</p>
        </div>

        <div>
          <label class="block text-sm font-medium text-navy-800 mb-1.5">Sélectionner votre chorale</label>
          <select name="chorale_select" id="chorale_select" class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
            <?php foreach ($chorales as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (int)($formData['chorale_select'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                <?= e($c['nom_chorale']) ?> (<?= e($c['paroisse_ou_structure'] ?? 'Structure locale') ?>)
              </option>
            <?php endforeach; ?>
            <option value="new" <?= ($formData['chorale_select'] ?? '') === 'new' ? 'selected' : '' ?>>+ Créer une nouvelle chorale...</option>
          </select>
        </div>

        <div id="nouvelle_chorale_group" class="<?= ($formData['chorale_select'] ?? '') === 'new' ? '' : 'hidden' ?>">
          <label class="block text-sm font-medium text-navy-800 mb-1.5">Nom de la nouvelle chorale</label>
             <input type="text" name="nouvelle_chorale_nom" value="<?= e($formData['nouvelle_chorale_nom'] ?? '') ?>" placeholder="ex : Chorale du quartier"
                 class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
        </div>

        <div class="pt-2 border-t border-sand-500">
          <label class="block text-sm font-medium text-navy-800 mb-1.5">Identifiant de connexion</label>
          <input type="text" name="login" required value="<?= e($formData['login'] ?? '') ?>" placeholder="ex : afi.mensah"
                 class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
        </div>

        <div>
          <label class="block text-sm font-medium text-navy-800 mb-1.5">Mot de passe</label>
          <input type="password" name="password" required placeholder="6 caractères minimum"
                 class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-300 outline-none text-sm bg-white cc-transition">
        </div>

        <button type="submit" class="w-full cc-btn-primary mt-2 text-sm">
          S'inscrire
        </button>
      </form>

      <div class="mt-6 text-center text-sm">
        <span class="text-gray-500">Déjà inscrit ?</span>
        <a href="<?= base_url('auth/login') ?>" class="text-brand-700 hover:text-brand-800 font-semibold ml-1 hover:underline">Se connecter</a>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('chorale_select').addEventListener('change', function() {
    var group = document.getElementById('nouvelle_chorale_group');
    var input = group.querySelector('input');
    if (this.value === 'new') {
        group.classList.remove('hidden');
        input.setAttribute('required', 'required');
        input.focus();
    } else {
        group.classList.add('hidden');
        input.removeAttribute('required');
    }
});
</script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>

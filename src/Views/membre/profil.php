<?php
/**
 * src/Views/membre/profil.php
 * Page de profil pour modifier téléphone, email et mot de passe.
 */
$page_title = 'Mon profil';
$active_nav = '';
require_once __DIR__ . '/../layout/header.php';
$user = current_user();
$chorale = current_chorale();
?>
<div class="max-w-5xl mx-auto space-y-6">
  <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
    <div>
      <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · espace personnel</p>
      <h2 class="font-display text-3xl lg:text-4xl font-semibold text-navy-900 mt-2">Mon profil</h2>
      <p class="text-sm text-gray-600 font-medium mt-2">Consultez et modifiez vos informations personnelles.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800"><i class="fa-solid fa-id-card text-copper-500"></i> <?= e($user['matricule'] ?? '—') ?></span>
      <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800"><i class="fa-solid fa-user-shield text-copper-500"></i> <?= e($user['role']) ?></span>
    </div>
  </div>

  <?php if ($success): ?>
    <div class="rounded-2xl bg-green-50 text-green-700 text-sm px-4 py-3 flex items-center gap-2 cc-enter shadow-soft">
      <i class="fa-solid fa-circle-check"></i><span>Profil mis à jour avec succès.</span>
    </div>
  <?php endif; ?>
  <?php foreach ($errors as $err): ?>
    <div class="rounded-2xl bg-red-50 text-red-700 text-sm px-4 py-3 flex items-center gap-2 cc-enter shadow-soft">
      <i class="fa-solid fa-triangle-exclamation"></i><span><?= e($err) ?></span>
    </div>
  <?php endforeach; ?>

  <div class="grid lg:grid-cols-[1.15fr_0.85fr] gap-6">
    <!-- Carte identité -->
    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <div class="flex items-center gap-4 mb-6">
        <span class="w-16 h-16 rounded-full bg-navy-900 text-white grid place-items-center text-xl font-bold font-display shadow-lg shadow-navy-900/15"><?= e(initiales($user['prenom'], $user['nom'])) ?></span>
        <div>
          <h3 class="font-display text-2xl font-semibold text-navy-900"><?= e($user['prenom']) ?> <?= e($user['nom']) ?></h3>
          <p class="text-sm text-gray-600 mt-1">
            <span class="font-medium capitalize text-navy-800"><?= e($user['role']) ?></span>
            · <?= e($user['pupitre']) ?>
            · Matricule <?= e($user['matricule'] ?? '—') ?>
          </p>
        </div>
      </div>

      <div class="grid sm:grid-cols-3 gap-3">
        <div class="rounded-2xl bg-sand-100 p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-600">Téléphone</p>
          <p class="font-semibold text-navy-900 mt-2"><?= e($user['telephone'] ?? 'Non renseigné') ?></p>
        </div>
        <div class="rounded-2xl bg-sand-100 p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-600">Email</p>
          <p class="font-semibold text-navy-900 mt-2 break-words"><?= e($user['email'] ?? 'Non renseigné') ?></p>
        </div>
        <div class="rounded-2xl bg-sand-100 p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-600">Dernière connexion</p>
          <p class="font-semibold text-navy-900 mt-2"><?= format_date_fr($user['derniere_connexion'] ?? null, true) ?: 'Première connexion' ?></p>
        </div>
      </div>
    </div>

    <!-- Formulaire de modification -->
    <div class="cc-surface-strong rounded-[1.75rem] p-6">
      <h3 class="font-display text-2xl font-semibold text-navy-900 mb-4">Modifier mes informations</h3>
      <form method="post" action="<?= base_url('membre/profil') ?>" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1.5">Téléphone</label>
          <input type="tel" name="telephone" value="<?= e($user['telephone'] ?? '') ?>" placeholder="Votre numéro de téléphone"
                 class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-copper-500 outline-none text-sm cc-transition bg-white">
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1.5">Email (optionnel)</label>
          <input type="email" name="email" value="<?= e($user['email'] ?? '') ?>" placeholder="votre@email.com"
                 class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-copper-500 outline-none text-sm cc-transition bg-white">
        </div>

        <hr class="border-sand-500 my-2">

        <h4 class="font-display font-semibold text-navy-900 text-sm">Changer de mot de passe</h4>
        <p class="text-xs text-gray-600">Laissez vide pour conserver le mot de passe actuel.</p>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1.5">Mot de passe actuel</label>
          <input type="password" name="current_password" autocomplete="current-password"
                 class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-copper-500 outline-none text-sm cc-transition bg-white">
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1.5">Nouveau mot de passe</label>
            <input type="password" name="new_password" minlength="6" autocomplete="new-password"
                   class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-copper-500 outline-none text-sm cc-transition bg-white">
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1.5">Confirmer</label>
            <input type="password" name="new_password_confirm" minlength="6" autocomplete="new-password"
                   class="w-full px-4 py-3 rounded-2xl border border-sand-500 focus:border-copper-500 outline-none text-sm cc-transition bg-white">
          </div>
        </div>

        <div class="pt-2 flex items-center gap-3">
          <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white font-semibold text-sm px-6 py-3 rounded-2xl cc-transition shadow-lg shadow-navy-900/10 hover:-translate-y-0.5">
            <i class="fa-solid fa-floppy-disk mr-2"></i>Enregistrer
          </button>
          <span class="text-xs text-gray-600">Vos changements sont sécurisés par CSRF.</span>
        </div>
      </form>
    </div>
  </div>

  <!-- Infos complémentaires -->
  <div class="cc-surface-strong rounded-[1.75rem] p-5">
    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 text-sm">
      <div class="rounded-2xl bg-sand-100 p-4">
        <span class="text-gray-600 text-xs uppercase tracking-[0.2em]">Identifiant de connexion</span>
        <p class="font-semibold text-navy-900 mt-2"><?= e($user['login']) ?></p>
      </div>
      <div class="rounded-2xl bg-sand-100 p-4">
        <span class="text-gray-600 text-xs uppercase tracking-[0.2em]">Date d'adhésion</span>
        <p class="font-semibold text-navy-900 mt-2"><?= format_date_fr($user['date_adhesion'] ?? $user['date_creation'] ?? null) ?></p>
      </div>
      <div class="rounded-2xl bg-sand-100 p-4">
        <span class="text-gray-600 text-xs uppercase tracking-[0.2em]">Dernière connexion</span>
        <p class="font-semibold text-navy-900 mt-2"><?= format_date_fr($user['derniere_connexion'] ?? null, true) ?: 'Première connexion' ?></p>
      </div>
      <div class="rounded-2xl bg-sand-100 p-4">
        <span class="text-gray-600 text-xs uppercase tracking-[0.2em]">Chorale</span>
        <p class="font-semibold text-navy-900 mt-2"><?= e($chorale['nom_chorale'] ?? '—') ?></p>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
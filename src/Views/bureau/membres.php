<?php
$page_title = 'Gestion des membres';
$active_nav = 'bur-membres';
require_once __DIR__ . '/../layout/header.php';
require_role(['bureau']);

$chorale = current_chorale();

$choraleId = $user['chorale_id'];
$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['form_action'] ?? '';

    try {
        if ($action === 'creer_membre') {
            $nom = trim($_POST['nom'] ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
          $dateNaissance = $_POST['date_naissance'] ?? null;
            $pupitre = $_POST['pupitre'] ?? 'Autre';
            $role = in_array($_POST['role'] ?? '', ['membre','bureau','musicien'], true) ? $_POST['role'] : 'membre';
            $telephone = trim($_POST['telephone'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $login = trim($_POST['login'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($nom === '' || $prenom === '' || $login === '' || $password === '') {
                throw new RuntimeException('Nom, prénom, identifiant et mot de passe sont obligatoires.');
            }
            if (strlen($password) < 6) {
                throw new RuntimeException('Le mot de passe doit contenir au moins 6 caractères.');
            }

            \App\Models\Membre::create([
              'chorale_id' => $choraleId,
              'nom' => $nom,
              'prenom' => $prenom,
              'date_naissance' => $dateNaissance,
              'pupitre' => $pupitre,
              'role' => $role,
              'telephone' => $telephone,
              'email' => $email,
              'login' => $login,
              'password' => $password,
            ]);
            log_activity($choraleId, $user['id'], "A créé le compte de $prenom $nom ($login)");
            $success = "Membre $prenom $nom créé avec succès (identifiant : $login).";
        }

        if ($action === 'changer_statut') {
            $id = (int)$_POST['membre_id'];
            $nouveauStatut = $_POST['statut'] === 'inactif' ? 'inactif' : 'actif';
            db()->prepare('UPDATE membres SET statut = ? WHERE id = ? AND chorale_id = ?')->execute([$nouveauStatut, $id, $choraleId]);
            $success = 'Statut du membre mis à jour.';
        }

        if ($action === 'reinitialiser_mdp') {
            $id = (int)$_POST['membre_id'];
            $nouveauMdp = $_POST['nouveau_mdp'] ?? '';
            if (strlen($nouveauMdp) < 6) throw new RuntimeException('Le nouveau mot de passe doit contenir au moins 6 caractères.');
            db()->prepare('UPDATE membres SET password_hash = ? WHERE id = ? AND chorale_id = ?')
                ->execute([password_hash($nouveauMdp, PASSWORD_BCRYPT), $id, $choraleId]);
            $success = 'Mot de passe réinitialisé avec succès.';
        }
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}

$q = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM membres WHERE chorale_id = ?";
$params = [$choraleId];
if ($q !== '') { $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR login LIKE ?)"; $params = array_merge($params, ["%$q%","%$q%","%$q%"]); }
$sql .= " ORDER BY statut DESC, nom, prenom";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$membres = $stmt->fetchAll();

$token = csrf_token();
$roleLabels = ['musicien' => 'Musicien', 'bureau' => 'Bureau', 'membre' => 'Membre'];
$roleColors = ['musicien' => 'bg-indigo-100 text-indigo-700', 'bureau' => 'bg-copper-100 text-copper-700', 'membre' => 'bg-sand-100 text-navy-700'];
$actifs = count(array_filter($membres, fn($m) => $m['statut'] === 'actif'));
$inactifs = count($membres) - $actifs;
?>

<div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · administration</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Gestion des membres</h2>
    <p class="text-sm text-gray-500 mt-2">Registre des choristes et création de comptes d'accès.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800"><i class="fa-solid fa-user-check text-green-600"></i> <?= $actifs ?> actifs</span>
    <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800"><i class="fa-solid fa-user-slash text-red-500"></i> <?= $inactifs ?> inactifs</span>
    <a href="<?= base_url('bureau/membres?format=csv' . ($q !== '' ? '&q=' . urlencode($q) : '')) ?>" class="bg-white border border-sand-500 text-navy-800 text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5"><i class="fa-solid fa-file-csv mr-2 text-copper-600"></i>CSV</a>
    <button onclick="document.getElementById('modal-membre').classList.remove('hidden')" class="bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-lg shadow-navy-900/10"><i class="fa-solid fa-user-plus mr-2"></i>Nouveau membre</button>
  </div>
</div>

<?php if ($success): ?><div class="mb-4 rounded-2xl bg-green-50 text-green-700 text-sm px-4 py-3 cc-enter shadow-soft"><i class="fa-solid fa-circle-check mr-2"></i><?= e($success) ?></div><?php endif; ?>
<?php foreach ($errors as $err): ?><div class="mb-4 rounded-2xl bg-red-50 text-red-700 text-sm px-4 py-3 cc-enter shadow-soft"><i class="fa-solid fa-triangle-exclamation mr-2"></i><?= e($err) ?></div><?php endforeach; ?>

<form method="get" class="relative mb-5 max-w-xl">
  <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-copper-400"></i>
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Rechercher un membre…" onchange="this.form.submit()" class="w-full pl-11 pr-4 py-3 rounded-2xl border border-sand-500 outline-none focus:border-copper-500 bg-white cc-transition shadow-soft">
</form>

<div class="cc-table-shell">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead>
        <tr class="text-left text-gray-400 border-b border-sand-500 bg-sand-100/70">
          <th class="py-3 px-5 font-medium">Membre</th>
          <th class="py-3 px-5 font-medium">Pupitre</th>
          <th class="py-3 px-5 font-medium">Rôle</th>
          <th class="py-3 px-5 font-medium">Identifiant</th>
          <th class="py-3 px-5 font-medium">Statut</th>
          <th class="py-3 px-5 font-medium">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($membres as $m): ?>
        <tr class="border-b border-sand-500/60 last:border-0 <?= $m['statut']==='inactif' ? 'opacity-60' : '' ?> hover:bg-sand-100/50 cc-transition">
          <td class="py-4 px-5">
            <div class="flex items-center gap-3">
              <span class="w-10 h-10 rounded-full bg-navy-900 text-white grid place-items-center text-xs font-bold shrink-0 shadow-lg shadow-navy-900/10"><?= e(initiales($m['prenom'], $m['nom'])) ?></span>
              <div>
                <p class="font-semibold text-navy-900"><?= e($m['prenom']) ?> <?= e($m['nom']) ?></p>
                <p class="text-xs text-gray-400"><?= e($m['matricule']) ?></p>
              </div>
            </div>
          </td>
          <td class="py-4 px-5 text-gray-600"><?= e($m['pupitre']) ?></td>
          <td class="py-4 px-5"><span class="text-xs font-semibold px-2.5 py-1 rounded-full <?= $roleColors[$m['role']] ?>"><?= $roleLabels[$m['role']] ?></span></td>
          <td class="py-4 px-5 text-gray-600 font-mono text-xs"><?= e($m['login']) ?></td>
          <td class="py-4 px-5">
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full <?= $m['statut']==='actif' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?>"><?= $m['statut']==='actif' ? 'Actif' : 'Inactif' ?></span>
          </td>
          <td class="py-4 px-5">
            <div class="flex gap-1.5">
              <button onclick="document.getElementById('modal-mdp-<?= $m['id'] ?>').classList.remove('hidden')" class="w-9 h-9 grid place-items-center rounded-xl bg-sand-100 text-navy-700 hover:bg-sand-200 cc-transition" title="Réinitialiser le mot de passe"><i class="fa-solid fa-key text-xs"></i></button>
              <form method="post" class="inline">
                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                <input type="hidden" name="form_action" value="changer_statut">
                <input type="hidden" name="membre_id" value="<?= $m['id'] ?>">
                <input type="hidden" name="statut" value="<?= $m['statut']==='actif' ? 'inactif' : 'actif' ?>">
                <button type="submit" class="w-9 h-9 grid place-items-center rounded-xl <?= $m['statut']==='actif' ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-green-50 text-green-600 hover:bg-green-100' ?> cc-transition" title="<?= $m['statut']==='actif' ? 'Désactiver' : 'Réactiver' ?>">
                  <i class="fa-solid <?= $m['statut']==='actif' ? 'fa-user-slash' : 'fa-user-check' ?> text-xs"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>

        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (!$membres): ?><div class="cc-empty-state"><div class="w-14 h-14 rounded-2xl bg-sand-100 grid place-items-center text-copper-500 shadow-soft"><i class="fa-solid fa-users text-xl"></i></div><p class="font-semibold text-navy-900">Aucun membre trouvé.</p><p class="text-sm text-gray-500">Essayez un autre mot-clé ou créez un nouveau membre.</p></div><?php endif; ?>
</div>

<?php foreach ($membres as $m): ?>
<div id="modal-mdp-<?= $m['id'] ?>" class="hidden fixed inset-0 bg-black/50 z-50 grid place-items-center p-4">
  <div class="cc-surface-strong rounded-[1.75rem] p-6 w-full max-w-sm cc-transition">
    <h3 class="font-display font-semibold text-navy-900 mb-4">Réinitialiser le mot de passe</h3>
    <p class="text-sm text-gray-500 mb-3"><?= e($m['prenom']) ?> <?= e($m['nom']) ?> (<?= e($m['login']) ?>)</p>
    <form method="post" class="space-y-3">
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <input type="hidden" name="form_action" value="reinitialiser_mdp">
      <input type="hidden" name="membre_id" value="<?= $m['id'] ?>">
      <input type="text" name="nouveau_mdp" required minlength="6" placeholder="Nouveau mot de passe (6 car. min)" class="w-full px-4 py-3 rounded-2xl border border-sand-500 text-sm outline-none focus:border-copper-500">
      <div class="flex gap-2 justify-end pt-2">
        <button type="button" onclick="document.getElementById('modal-mdp-<?= $m['id'] ?>').classList.add('hidden')" class="px-4 py-2 text-sm rounded-2xl border border-sand-500">Annuler</button>
        <button type="submit" class="px-4 py-2 text-sm rounded-2xl bg-navy-900 text-white font-semibold">Valider</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<div id="modal-membre" class="hidden fixed inset-0 bg-black/50 z-50 grid place-items-center p-4 overflow-y-auto">
  <div class="cc-surface-strong rounded-[1.75rem] p-6 w-full max-w-lg my-8 cc-transition">
    <h3 class="font-display font-semibold text-navy-900 mb-4">Nouveau membre</h3>
    <form method="post" class="space-y-3">
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <input type="hidden" name="form_action" value="creer_membre">
      <div class="grid grid-cols-2 gap-3">
        <input type="text" name="prenom" required placeholder="Prénom" class="px-4 py-3 rounded-2xl border border-sand-500 text-sm outline-none focus:border-copper-500">
        <input type="text" name="nom" required placeholder="Nom" class="px-4 py-3 rounded-2xl border border-sand-500 text-sm outline-none focus:border-copper-500">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <select name="pupitre" class="px-4 py-3 rounded-2xl border border-sand-500 text-sm outline-none focus:border-copper-500 bg-white">
          <option>Soprano</option><option>Alto</option><option>Tenor</option><option>Basse</option><option>Direction</option><option selected>Autre</option>
        </select>
        <select name="role" class="px-4 py-3 rounded-2xl border border-sand-500 text-sm outline-none focus:border-copper-500 bg-white">
          <option value="membre" selected>Membre</option><option value="musicien">Musicien</option><option value="bureau">Bureau</option>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <input type="tel" name="telephone" placeholder="Téléphone" class="px-4 py-3 rounded-2xl border border-sand-500 text-sm outline-none focus:border-copper-500">
        <input type="email" name="email" placeholder="Email (optionnel)" class="px-4 py-3 rounded-2xl border border-sand-500 text-sm outline-none focus:border-copper-500">
      </div>
      <div>
        <input type="date" name="date_naissance" placeholder="Date de naissance" class="w-full px-4 py-3 rounded-2xl border border-sand-500 text-sm outline-none focus:border-copper-500 bg-white">
      </div>
      <div class="grid grid-cols-2 gap-3 pt-2 border-t border-sand-500">
        <input type="text" name="login" required placeholder="Identifiant de connexion" class="px-4 py-3 rounded-2xl border border-sand-500 text-sm outline-none focus:border-copper-500">
        <input type="text" name="password" required minlength="6" placeholder="Mot de passe (6 car. min)" class="px-4 py-3 rounded-2xl border border-sand-500 text-sm outline-none focus:border-copper-500">
      </div>
      <div class="flex gap-2 justify-end pt-2">
        <button type="button" onclick="document.getElementById('modal-membre').classList.add('hidden')" class="px-4 py-2 text-sm rounded-2xl border border-sand-500">Annuler</button>
        <button type="submit" class="px-4 py-2 text-sm rounded-2xl bg-navy-900 text-white font-semibold">Créer le compte</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
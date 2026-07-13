<?php
$page_title = 'Finances';
$active_nav = 'bur-finances';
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
        if ($action === 'saisir_cotisation') {
            $membreId = (int)$_POST['membre_id'];
            $montant = (float)$_POST['montant'];
            $moisConcerne = $_POST['mois_concerne'] . '-01';
            $dateOp = $_POST['date_operation'] ?: date('Y-m-d');
            if ($montant <= 0) throw new RuntimeException('Le montant doit être supérieur à zéro.');
            $stmt = db()->prepare('INSERT INTO finances (chorale_id, type, membre_id, montant, mois_concerne, description, date_operation, saisi_par) VALUES (?,"cotisation",?,?,?,?,?,?)');
            $stmt->execute([$choraleId, $membreId, $montant, $moisConcerne, 'Cotisation ' . mois_annee_fr($moisConcerne), $dateOp, $user['id']]);
            $success = 'Cotisation enregistrée avec succès.';
        }
        if ($action === 'saisir_depense') {
            $montant = (float)$_POST['montant'];
            $categorie = trim($_POST['categorie'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $dateOp = $_POST['date_operation'] ?: date('Y-m-d');
            if ($montant <= 0) throw new RuntimeException('Le montant doit être supérieur à zéro.');
            $stmt = db()->prepare('INSERT INTO finances (chorale_id, type, montant, categorie, description, date_operation, saisi_par) VALUES (?,"depense",?,?,?,?,?)');
            $stmt->execute([$choraleId, $montant, $categorie ?: 'Autre', $description ?: null, $dateOp, $user['id']]);
            $success = 'Dépense enregistrée avec succès.';
        }
        if ($action === 'supprimer_operation') {
            $id = (int)$_POST['finance_id'];
            db()->prepare('DELETE FROM finances WHERE id = ? AND chorale_id = ?')->execute([$id, $choraleId]);
            $success = 'Opération supprimée.';
        }
    } catch (Throwable $e) { $errors[] = $e->getMessage(); }
}

$stmt = db()->prepare("SELECT id, nom, prenom FROM membres WHERE chorale_id = ? AND statut = 'actif' ORDER BY nom");
$stmt->execute([$choraleId]);
$membresListe = $stmt->fetchAll();

$filtreType = $_GET['type'] ?? '';
$sql = "SELECT f.*, m.nom, m.prenom FROM finances f LEFT JOIN membres m ON m.id = f.membre_id WHERE f.chorale_id = ?";
$params = [$choraleId];
if ($filtreType === 'entrees') { $sql .= " AND f.type IN ('cotisation','don','autre_entree')"; }
if ($filtreType === 'depenses') { $sql .= " AND f.type = 'depense'"; }
$sql .= " ORDER BY f.date_operation DESC, f.id DESC LIMIT 100";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$operations = $stmt->fetchAll();

$stmt = db()->prepare("SELECT SUM(CASE WHEN type IN ('cotisation','don','autre_entree') THEN montant ELSE 0 END) e, SUM(CASE WHEN type='depense' THEN montant ELSE 0 END) s FROM finances WHERE chorale_id = ?");
$stmt->execute([$choraleId]);
$tot = $stmt->fetch();
$entrees = (float)($tot['e'] ?? 0); $sorties = (float)($tot['s'] ?? 0);

$token = csrf_token();
?>

<div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · comptabilité</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Gestion financière</h2>
    <p class="text-sm text-gray-500 mt-2">Cotisations individuelles et dépenses de la chorale.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <button onclick="document.getElementById('modal-cotisation').classList.remove('hidden')" class="bg-white border border-sand-500 text-navy-700 text-sm font-semibold px-4 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-plus mr-2 text-green-600"></i>Cotisation</button>
    <button onclick="document.getElementById('modal-depense').classList.remove('hidden')" class="bg-white border border-sand-500 text-navy-700 text-sm font-semibold px-4 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-plus mr-2 text-red-600"></i>Dépense</button>
    <a href="<?= base_url('bureau/finances?type=' . urlencode($filtreType) . '&format=csv') ?>" class="bg-white border border-sand-500 text-navy-700 text-sm font-semibold px-4 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-file-csv mr-2 text-copper-600"></i>CSV</a>
    <a href="<?= base_url('bureau/rapport') ?>" class="bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold px-4 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-file-invoice-dollar mr-2"></i>Rapport</a>
  </div>
</div>

<?php if ($success): ?><div class="mb-4 rounded-2xl bg-green-50 text-green-700 text-sm px-4 py-3 cc-enter shadow-soft"><i class="fa-solid fa-circle-check mr-2"></i><?= e($success) ?></div><?php endif; ?>
<?php foreach ($errors as $err): ?><div class="mb-4 rounded-2xl bg-red-50 text-red-700 text-sm px-4 py-3 cc-enter shadow-soft"><i class="fa-solid fa-triangle-exclamation mr-2"></i><?= e($err) ?></div><?php endforeach; ?>

<div class="grid sm:grid-cols-3 gap-4 mb-6">
  <div class="cc-surface-strong rounded-[1.5rem] p-5 cc-transition hover:-translate-y-0.5"><p class="text-xs text-gray-400 mb-1 uppercase tracking-[0.2em]">Total entrées</p><p class="text-3xl font-bold text-green-700">+ <?= format_montant($entrees) ?></p></div>
  <div class="cc-surface-strong rounded-[1.5rem] p-5 cc-transition hover:-translate-y-0.5"><p class="text-xs text-gray-400 mb-1 uppercase tracking-[0.2em]">Total dépenses</p><p class="text-3xl font-bold text-red-600">− <?= format_montant($sorties) ?></p></div>
  <div class="cc-surface-strong rounded-[1.5rem] p-5 cc-transition hover:-translate-y-0.5"><p class="text-xs text-gray-400 mb-1 uppercase tracking-[0.2em]">Solde</p><p class="text-3xl font-bold text-navy-900"><?= format_montant($entrees - $sorties) ?></p></div>
</div>

<div class="cc-surface-strong rounded-[1.75rem] p-6 mb-6">
  <div class="flex items-center justify-between gap-4 mb-4">
    <div>
      <h3 class="font-display text-2xl font-semibold text-navy-900">Lecture rapide</h3>
      <p class="text-sm text-gray-500 mt-1">Un aperçu immédiat pour le bureau avant d’ouvrir le rapport complet.</p>
    </div>
    <span class="inline-flex items-center gap-2 rounded-full bg-sand-100 px-3 py-1.5 text-xs font-semibold text-navy-800"><i class="fa-solid fa-wallet text-copper-500"></i> Suivi caisse</span>
  </div>
  <div class="grid md:grid-cols-3 gap-4">
    <div class="rounded-2xl bg-sand-100 p-4">
      <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Entrées</p>
      <p class="text-2xl font-bold text-navy-900 mt-2"><?= format_montant($entrees) ?></p>
      <p class="text-sm text-gray-500 mt-1">Cotisations, dons et autres recettes.</p>
    </div>
    <div class="rounded-2xl bg-sand-100 p-4">
      <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Dépenses</p>
      <p class="text-2xl font-bold text-navy-900 mt-2"><?= format_montant($sorties) ?></p>
      <p class="text-sm text-gray-500 mt-1">Sorties déjà enregistrées.</p>
    </div>
    <div class="rounded-2xl bg-sand-100 p-4">
      <p class="text-xs font-semibold uppercase tracking-[0.2em] text-copper-600">Solde</p>
      <p class="text-2xl font-bold text-navy-900 mt-2"><?= format_montant($entrees - $sorties) ?></p>
      <p class="text-sm text-gray-500 mt-1">Différence nette de la caisse.</p>
    </div>
  </div>
</div>

<div class="flex gap-2 mb-4">
  <a href="?type=" class="text-xs font-semibold px-3 py-1.5 rounded-full <?= !$filtreType ? 'bg-navy-900 text-white' : 'bg-white border border-sand-500 text-navy-700' ?>">Tout</a>
  <a href="?type=entrees" class="text-xs font-semibold px-3 py-1.5 rounded-full <?= $filtreType==='entrees' ? 'bg-navy-900 text-white' : 'bg-white border border-sand-500 text-navy-700' ?>">Entrées</a>
  <a href="?type=depenses" class="text-xs font-semibold px-3 py-1.5 rounded-full <?= $filtreType==='depenses' ? 'bg-navy-900 text-white' : 'bg-white border border-sand-500 text-navy-700' ?>">Dépenses</a>
</div>

<div class="cc-surface-strong rounded-[1.75rem] overflow-hidden">
  <div class="overflow-x-auto">
  <table class="w-full text-sm">
    <thead><tr class="text-left text-gray-400 border-b border-sand-500 bg-sand-100/70">
      <th class="py-3 px-5 font-medium">Date</th><th class="py-3 px-5 font-medium">Type</th>
      <th class="py-3 px-5 font-medium">Description</th><th class="py-3 px-5 font-medium">Montant</th><th class="py-3 px-5 font-medium"></th>
    </tr></thead>
    <tbody>
      <?php foreach ($operations as $op): $isEntree = $op['type'] !== 'depense'; ?>
      <tr class="border-b border-sand-500/70 last:border-0 hover:bg-sand-100/50 cc-transition">
        <td class="py-3 px-5 text-gray-500"><?= format_date_fr($op['date_operation']) ?></td>
        <td class="py-3 px-5"><span class="text-xs font-semibold px-2 py-1 rounded-full <?= $isEntree ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>"><?= $op['type']==='cotisation' ? 'Cotisation' : ucfirst($op['type']) ?></span></td>
        <td class="py-3 px-5 text-navy-900"><?= $op['type']==='cotisation' ? e($op['prenom'].' '.$op['nom']) . ' — ' . mois_annee_fr($op['mois_concerne']) : e($op['description'] ?? $op['categorie'] ?? '—') ?></td>
        <td class="py-3 px-5 font-semibold <?= $isEntree ? 'text-green-600' : 'text-red-600' ?>"><?= $isEntree?'+':'−' ?> <?= format_montant($op['montant']) ?></td>
        <td class="py-3 px-5">
          <form method="post" onsubmit="return confirm('Supprimer cette opération ?');">
            <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
            <input type="hidden" name="form_action" value="supprimer_operation">
            <input type="hidden" name="finance_id" value="<?= $op['id'] ?>">
            <button class="text-red-400 hover:text-red-600"><i class="fa-solid fa-trash text-xs"></i></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php if (!$operations): ?><p class="text-gray-400 text-sm py-10 text-center">Aucune opération enregistrée.</p><?php endif; ?>
</div>

<div id="modal-cotisation" class="hidden fixed inset-0 bg-black/50 z-50 grid place-items-center p-4">
  <div class="cc-surface-strong rounded-[1.75rem] p-6 w-full max-w-sm cc-transition">
    <h3 class="font-display font-semibold text-navy-900 mb-4">Saisir une cotisation</h3>
    <form method="post" class="space-y-3">
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <input type="hidden" name="form_action" value="saisir_cotisation">
      <select name="membre_id" required class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
        <option value="">Choisir un membre</option>
        <?php foreach ($membresListe as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['prenom'].' '.$m['nom']) ?></option><?php endforeach; ?>
      </select>
      <input type="number" name="montant" required min="1" step="1" value="1000" placeholder="Montant (FCFA)" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <div>
        <label class="text-xs text-gray-500 block mb-1">Mois concerné</label>
        <input type="month" name="mois_concerne" required value="<?= date('Y-m') ?>" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      </div>
      <div>
        <label class="text-xs text-gray-500 block mb-1">Date de paiement</label>
        <input type="date" name="date_operation" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      </div>
      <div class="flex gap-2 justify-end pt-2">
        <button type="button" onclick="document.getElementById('modal-cotisation').classList.add('hidden')" class="px-4 py-2 text-sm rounded-2xl border border-sand-500">Annuler</button>
        <button type="submit" class="px-4 py-2 text-sm rounded-2xl bg-green-600 text-white font-semibold">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<div id="modal-depense" class="hidden fixed inset-0 bg-black/50 z-50 grid place-items-center p-4">
  <div class="cc-surface-strong rounded-[1.75rem] p-6 w-full max-w-sm cc-transition">
    <h3 class="font-display font-semibold text-navy-900 mb-4">Saisir une dépense</h3>
    <form method="post" class="space-y-3">
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <input type="hidden" name="form_action" value="saisir_depense">
      <input type="number" name="montant" required min="1" step="1" placeholder="Montant (FCFA)" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <input type="text" name="categorie" placeholder="Catégorie (ex : Location salle)" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <textarea name="description" placeholder="Description" rows="2" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white"></textarea>
      <input type="date" name="date_operation" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-xl border border-sand-500 text-sm bg-white">
      <div class="flex gap-2 justify-end pt-2">
        <button type="button" onclick="document.getElementById('modal-depense').classList.add('hidden')" class="px-4 py-2 text-sm rounded-2xl border border-sand-500">Annuler</button>
        <button type="submit" class="px-4 py-2 text-sm rounded-2xl bg-red-600 text-white font-semibold">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
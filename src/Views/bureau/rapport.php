<?php
$page_title = 'Rapport financier';
$active_nav = 'bur-rapport';
require_once __DIR__ . '/../layout/header.php';
require_role(['bureau']);

$choraleId = $user['chorale_id'];
$mois = $_GET['mois'] ?? date('Y-m');

$stmt = db()->prepare("SELECT nom_chorale, paroisse_ou_structure, adresse, devise FROM chorales WHERE id = ?");
$stmt->execute([$choraleId]);
$chorale = $stmt->fetch();

$stmt = db()->prepare("SELECT f.*, m.nom, m.prenom FROM finances f LEFT JOIN membres m ON m.id = f.membre_id
    WHERE f.chorale_id = ? AND DATE_FORMAT(f.date_operation, '%Y-%m') = ? ORDER BY f.date_operation");
$stmt->execute([$choraleId, $mois]);
$operations = $stmt->fetchAll();

$entrees = array_filter($operations, fn($o) => $o['type'] !== 'depense');
$depenses = array_filter($operations, fn($o) => $o['type'] === 'depense');
$totalEntrees = array_sum(array_column($entrees, 'montant'));
$totalDepenses = array_sum(array_column($depenses, 'montant'));

$stmt = db()->prepare("SELECT
    SUM(CASE WHEN type IN ('cotisation','don','autre_entree') THEN montant ELSE 0 END) e,
    SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END) s
    FROM finances WHERE chorale_id = ? AND date_operation <= LAST_DAY(?)");
$stmt->execute([$choraleId, $mois . '-01']);
$cumule = $stmt->fetch();
$soldeCumule = (float)($cumule['e'] ?? 0) - (float)($cumule['s'] ?? 0);
?>

<div class="no-print flex flex-col xl:flex-row xl:items-end xl:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · rapport</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Rapport financier</h2>
    <p class="text-sm text-gray-500 mt-2">Générez et imprimez le rapport mensuel pour le bureau.</p>
  </div>
  <div class="flex gap-2 items-center">
    <input type="month" value="<?= e($mois) ?>" onchange="location.href='?mois='+this.value" class="px-3 py-2 rounded-2xl border border-sand-500 text-sm bg-white">
    <a href="<?= base_url('bureau/rapport?mois=' . urlencode($mois) . '&format=csv') ?>" class="bg-white border border-sand-500 hover:bg-sand-100 text-navy-900 text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-file-csv mr-2 text-copper-600"></i>CSV</a>
    <button onclick="window.print()" class="bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-2xl cc-transition hover:-translate-y-0.5 shadow-soft"><i class="fa-solid fa-print mr-2"></i>Imprimer / Export PDF</button>
  </div>
</div>

<div class="print-area cc-surface-strong rounded-[1.75rem] p-8 max-w-4xl mx-auto cc-transition">
  <div class="flex items-center justify-between border-b border-sand-500 pb-6 mb-6">
    <div>
      <h1 class="font-display text-3xl font-bold text-navy-900"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?></h1>
      <p class="text-sm text-gray-500"><?= e($chorale['paroisse_ou_structure'] ?? '') ?></p>
      <p class="text-xs text-gray-400"><?= e($chorale['adresse'] ?? '') ?></p>
    </div>
    <div class="text-right">
      <p class="font-display font-semibold text-copper-600">Rapport financier</p>
      <p class="text-sm text-gray-500"><?= mois_annee_fr($mois . '-01') ?></p>
    </div>
  </div>

  <div class="grid grid-cols-3 gap-4 mb-8">
    <div class="bg-white rounded-2xl p-4 text-center border border-green-200 shadow-soft">
      <p class="text-xs font-semibold text-green-700 mb-1 uppercase tracking-[0.18em]">Entrées du mois</p>
      <p class="text-lg font-bold text-navy-900">+ <?= format_montant($totalEntrees, $chorale['devise'] ?? 'FCFA') ?></p>
    </div>
    <div class="bg-white rounded-2xl p-4 text-center border border-red-200 shadow-soft">
      <p class="text-xs font-semibold text-red-700 mb-1 uppercase tracking-[0.18em]">Dépenses du mois</p>
      <p class="text-lg font-bold text-navy-900">− <?= format_montant($totalDepenses, $chorale['devise'] ?? 'FCFA') ?></p>
    </div>
    <div class="bg-white rounded-2xl p-4 text-center border border-copper-200 shadow-soft">
      <p class="text-xs font-semibold text-copper-700 mb-1 uppercase tracking-[0.18em]">Solde cumulé (fin de mois)</p>
      <p class="text-lg font-bold text-navy-900"><?= format_montant($soldeCumule, $chorale['devise'] ?? 'FCFA') ?></p>
    </div>
  </div>

  <h3 class="font-display font-semibold text-navy-900 mb-3">Entrées (cotisations, dons)</h3>
  <table class="w-full text-sm mb-8">
    <thead><tr class="text-left text-navy-700 border-b border-sand-500"><th class="py-2">Date</th><th class="py-2">Membre / Origine</th><th class="py-2 text-right">Montant</th></tr></thead>
    <tbody>
      <?php if (!$entrees): ?><tr><td colspan="3" class="py-4 text-center text-gray-500">Aucune entrée ce mois-ci.</td></tr><?php endif; ?>
      <?php foreach ($entrees as $e): ?>
      <tr class="border-b border-sand-500/70">
        <td class="py-2"><?= format_date_fr($e['date_operation']) ?></td>
        <td class="py-2"><?= $e['type']==='cotisation' ? e($e['prenom'].' '.$e['nom']) : e($e['description'] ?? ucfirst($e['type'])) ?></td>
        <td class="py-2 text-right font-medium text-green-700">+ <?= format_montant($e['montant'], $chorale['devise'] ?? 'FCFA') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <h3 class="font-display font-semibold text-navy-900 mb-3">Dépenses</h3>
  <table class="w-full text-sm mb-8">
    <thead><tr class="text-left text-navy-700 border-b border-sand-500"><th class="py-2">Date</th><th class="py-2">Catégorie</th><th class="py-2">Description</th><th class="py-2 text-right">Montant</th></tr></thead>
    <tbody>
      <?php if (!$depenses): ?><tr><td colspan="4" class="py-4 text-center text-gray-500">Aucune dépense ce mois-ci.</td></tr><?php endif; ?>
      <?php foreach ($depenses as $d): ?>
      <tr class="border-b border-sand-500/70">
        <td class="py-2"><?= format_date_fr($d['date_operation']) ?></td>
        <td class="py-2"><?= e($d['categorie'] ?? '—') ?></td>
        <td class="py-2 text-gray-500"><?= e($d['description'] ?? '—') ?></td>
        <td class="py-2 text-right font-medium text-red-700">− <?= format_montant($d['montant'], $chorale['devise'] ?? 'FCFA') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="pt-6 border-t border-sand-500 flex justify-between text-xs text-gray-500">
    <span>Document généré automatiquement par ChoraleConnect le <?= format_date_fr(date('Y-m-d'), true) ?></span>
    <span>Page 1/1</span>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<?php
/**
 * src/Views/membre/finances.php
 * Finances personnelles et transparence des dépenses de la chorale.
 */
$page_title = 'Mes cotisations & Transparence';
$active_nav = 'mes-finances';
require_once __DIR__ . '/../layout/header.php';
$chorale = current_chorale();
?>

<div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · transparence</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Suivi financier & Transparence</h2>
    <p class="text-sm text-gray-600 font-medium mt-2">Consultez l'état de vos cotisations et le journal en temps réel des dépenses de la chorale.</p>
  </div>
  <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800 shadow-soft"><i class="fa-solid fa-shield-halved text-copper-500"></i> Lecture seule</span>
</div>

<!-- Sommaire personnel -->
<div class="grid sm:grid-cols-3 gap-4 mb-6">
  <div class="cc-surface-strong rounded-[1.5rem] p-5">
    <p class="text-xs text-gray-600 mb-1 font-semibold uppercase tracking-[0.2em]">Votre statut de cotisation</p>
    <p class="text-2xl font-bold <?= $statut['a_jour'] ? 'text-green-600' : 'text-red-600' ?>"><?= e($statut['label']) ?></p>
  </div>
  <div class="cc-surface-strong rounded-[1.5rem] p-5">
    <p class="text-xs text-gray-600 mb-1 font-semibold uppercase tracking-[0.2em]">Total versé (historique personnel)</p>
    <p class="text-2xl font-bold text-navy-900"><?= format_montant($totalPaye) ?></p>
  </div>
  <div class="cc-surface-strong rounded-[1.5rem] p-5">
    <p class="text-xs text-gray-600 mb-1 font-semibold uppercase tracking-[0.2em]">Mois payés (6 derniers mois)</p>
    <p class="text-2xl font-bold text-navy-900"><?= $statut['mois_payes_6m'] ?> / 6</p>
  </div>
</div>

<!-- Timeline des 6 derniers mois -->
<div class="cc-surface-strong rounded-[1.75rem] p-5 mb-6">
  <h3 class="font-display font-semibold text-navy-900 mb-4">État de couverture (6 derniers mois)</h3>
  <div class="grid grid-cols-3 sm:grid-cols-6 gap-3">
    <?php foreach ($mois6 as $m): $paye = in_array($m, $moisPayes, true); [$y,$mo] = explode('-', $m); ?>
    <div class="cc-surface-strong flex flex-col items-center gap-1.5 p-3 rounded-2xl text-center border <?= $paye ? 'border-green-200' : 'border-red-200' ?>">
      <i class="fa-solid <?= $paye ? 'fa-circle-check text-green-600' : 'fa-circle-xmark text-red-600' ?> text-xl"></i>
      <span class="text-xs font-semibold text-navy-900 leading-tight">
        <?= MOIS_FR[(int)$mo] ?? $mo ?>
      </span>
      <span class="text-[11px] font-medium <?= $paye ? 'text-green-700' : 'text-red-700' ?>">
        <?= $paye ? 'Payé' : 'En attente' ?>
      </span>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="grid lg:grid-cols-2 gap-6">
  <!-- Historique détaillé personnel -->
  <div class="cc-surface-strong rounded-[1.75rem] overflow-hidden">
    <h3 class="font-display font-semibold text-navy-900 p-5 pb-0">Historique de mes versements</h3>
    <?php if (!$cotisations): ?>
      <p class="text-gray-600 text-sm py-10 text-center">Aucune cotisation enregistrée pour le moment.</p>
    <?php else: ?>
    <div class="overflow-x-auto mt-3">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-gray-700 border-y border-sand-500 bg-sand-100/80">
          <th class="py-2.5 px-5 font-semibold">Mois couvert</th>
          <th class="py-2.5 px-5 font-semibold">Date versement</th>
          <th class="py-2.5 px-5 font-semibold text-right">Montant</th>
        </tr></thead>
        <tbody>
          <?php foreach ($cotisations as $c): ?>
          <tr class="border-b border-sand-500/70 last:border-0 hover:bg-sand-100/30">
            <td class="py-3 px-5 font-medium text-navy-900"><?= mois_annee_fr($c['mois_concerne']) ?></td>
            <td class="py-3 px-5 text-gray-600"><?= format_date_fr($c['date_operation']) ?></td>
            <td class="py-3 px-5 font-semibold text-green-700 text-right">+ <?= format_montant($c['montant']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- Transparence : Dépenses globales de la chorale -->
  <div class="cc-surface-strong rounded-[1.75rem] overflow-hidden">
    <h3 class="font-display font-semibold text-navy-900 p-5 pb-0">Dépenses de la chorale (Transparence)</h3>
    <?php if (!$depenses): ?>
      <p class="text-gray-600 text-sm py-10 text-center">Aucune dépense enregistrée pour le moment.</p>
    <?php else: ?>
    <div class="overflow-x-auto mt-3">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-gray-700 border-y border-sand-500 bg-sand-100/80">
          <th class="py-2.5 px-5 font-semibold">Date</th>
          <th class="py-2.5 px-5 font-semibold">Catégorie / Motif</th>
          <th class="py-2.5 px-5 font-semibold text-right">Montant</th>
        </tr></thead>
        <tbody>
          <?php foreach ($depenses as $d): ?>
          <tr class="border-b border-sand-500/70 last:border-0 hover:bg-sand-100/30">
            <td class="py-3 px-5 text-gray-600"><?= format_date_fr($d['date_operation']) ?></td>
            <td class="py-3 px-5">
              <p class="font-medium text-navy-900"><?= e($d['categorie'] ?? 'Dépense') ?></p>
              <?php if ($d['description']): ?><p class="text-xs text-gray-700 mt-0.5"><?= e($d['description']) ?></p><?php endif; ?>
            </td>
            <td class="py-3 px-5 font-semibold text-red-600 text-right">− <?= format_montant($d['montant']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<p class="text-xs text-gray-700 mt-6"><i class="fa-solid fa-circle-info mr-1 text-copper-500"></i>Seuls les membres autorisés du bureau peuvent saisir des cotisations ou des dépenses dans l'application locale.</p>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

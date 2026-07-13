<?php
/**
 * src/Views/membre/calendrier.php
 * Calendrier des événements et réponses de présence.
 */
$page_title = 'Calendrier';
$active_nav = 'calendrier';
require_once __DIR__ . '/../layout/header.php';
$chorale = current_chorale();

$passes = array_filter($evenements, fn($e) => strtotime($e['date_evenement']) < strtotime(date('Y-m-d')));
$avenir = array_filter($evenements, fn($e) => strtotime($e['date_evenement']) >= strtotime(date('Y-m-d')));
$today = date('Y-m-d');
$thisWeekEnd = date('Y-m-d', strtotime('+7 days'));
$thisWeek = array_filter($avenir, fn($e) => $e['date_evenement'] <= $thisWeekEnd);
?>

<div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · agenda</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Calendrier de la chorale</h2>
    <p class="text-sm text-gray-600 font-medium mt-2">Suivez les répétitions, concerts et célébrations avec un aperçu clair des prochaines échéances.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800 shadow-soft"><i class="fa-solid fa-calendar-day text-copper-500"></i> <?= count($avenir) ?> à venir</span>
    <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800 shadow-soft"><i class="fa-solid fa-calendar-week text-copper-500"></i> <?= count($thisWeek) ?> cette semaine</span>
    <span class="inline-flex items-center gap-2 rounded-full bg-white border border-sand-500 px-3 py-1.5 text-sm text-navy-800 shadow-soft"><i class="fa-solid fa-clock text-copper-500"></i> <?= count($passes) ?> passés</span>
  </div>
</div>

<?php if (!$avenir): ?>
  <div class="cc-surface-strong rounded-[1.75rem] p-10 text-center text-gray-600">
    <i class="fa-solid fa-calendar-xmark text-4xl mb-3 text-copper-200"></i>
    <p class="font-medium">Aucun événement à venir programmé.</p>
  </div>
<?php else: ?>
<div class="grid xl:grid-cols-4 gap-4 mb-6">
  <div class="cc-surface-strong rounded-[1.5rem] p-5"><p class="text-sm text-gray-600">À venir</p><p class="text-3xl font-bold text-navy-900 mt-2"><?= count($avenir) ?></p></div>
  <div class="cc-surface-strong rounded-[1.5rem] p-5"><p class="text-sm text-gray-600">Cette semaine</p><p class="text-3xl font-bold text-navy-900 mt-2"><?= count($thisWeek) ?></p></div>
  <div class="cc-surface-strong rounded-[1.5rem] p-5"><p class="text-sm text-gray-600">Aujourd'hui</p><p class="text-3xl font-bold text-navy-900 mt-2"><?= count(array_filter($avenir, fn($e) => $e['date_evenement'] === $today)) ?></p></div>
  <div class="cc-surface-strong rounded-[1.5rem] p-5"><p class="text-sm text-gray-600">Passés</p><p class="text-3xl font-bold text-navy-900 mt-2"><?= count($passes) ?></p></div>
</div>

<div class="grid gap-4">
  <?php foreach ($avenir as $ev): $badge = badge_type_evenement($ev['type']); $ma = $mesReponses[$ev['id']] ?? null;
    $counts = \App\Models\Presence::getEventPresenceCounts($ev['id']);
  ?>
  <div class="cc-surface-strong rounded-[1.75rem] border border-sand-500 p-5 cc-transition hover:-translate-y-0.5 hover:shadow-glow">
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div class="flex items-start gap-4">
        <div class="w-16 h-16 rounded-2xl <?= $badge['bg'] ?> <?= $badge['text'] ?> flex flex-col items-center justify-center shrink-0 shadow-lg shadow-navy-900/10">
          <span class="text-xs font-bold uppercase"><?= date('M', strtotime($ev['date_evenement'])) ?></span>
          <span class="text-xl font-bold leading-none"><?= date('d', strtotime($ev['date_evenement'])) ?></span>
        </div>
        <div>
          <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full <?= $badge['bg'] ?> <?= $badge['text'] ?>"><i class="fa-solid <?= $badge['icon'] ?> mr-1"></i><?= e($ev['type']) ?></span>
          <h3 class="font-semibold text-navy-900 text-lg mt-1.5"><?= e($ev['titre']) ?></h3>
          <p class="text-sm text-gray-600 mt-0.5 font-medium">
            <i class="fa-solid fa-clock mr-1 text-copper-400"></i><?= substr($ev['heure_debut'],0,5) ?><?= $ev['heure_fin'] ? ' – ' . substr($ev['heure_fin'],0,5) : '' ?>
            &nbsp;·&nbsp;<i class="fa-solid fa-location-dot mr-1 text-copper-400"></i><?= e($ev['lieu'] ?? 'Lieu à confirmer') ?>
          </p>
          <?php if ($ev['description']): ?><p class="text-sm text-gray-600 mt-2 max-w-lg"><?= e($ev['description']) ?></p><?php endif; ?>
        </div>
      </div>

      <div class="flex flex-col items-end gap-2 shrink-0 w-full sm:w-auto">
        <div class="flex gap-3 text-xs text-gray-600 font-semibold mb-1">
          <span><i class="fa-solid fa-check text-green-500 mr-1"></i><?= $counts['present'] ?> présent(s)</span>
          <span><i class="fa-solid fa-xmark text-red-500 mr-1"></i><?= $counts['absent'] ?> absent(s)</span>
          <span><i class="fa-solid fa-question text-amber-500 mr-1"></i><?= $counts['indecis'] ?></span>
        </div>
        <div class="flex gap-2 w-full sm:w-auto justify-end presence-widget" data-evenement="<?= (int)$ev['id'] ?>">
          <button data-statut="present" class="presence-btn text-xs font-semibold px-3 py-2 rounded-xl border-2 flex-1 sm:flex-none <?= $ma==='present' ? 'bg-green-100 border-green-500 text-green-700' : 'border-sand-500 text-gray-600 hover:border-copper-300' ?>">Présent</button>
          <button data-statut="absent" class="presence-btn text-xs font-semibold px-3 py-2 rounded-xl border-2 flex-1 sm:flex-none <?= $ma==='absent' ? 'bg-red-100 border-red-500 text-red-700' : 'border-sand-500 text-gray-600 hover:border-copper-300' ?>">Absent</button>
          <button data-statut="indecis" class="presence-btn text-xs font-semibold px-3 py-2 rounded-xl border-2 flex-1 sm:flex-none <?= $ma==='indecis' ? 'bg-amber-100 border-amber-500 text-amber-700' : 'border-sand-500 text-gray-600 hover:border-copper-300' ?>">Indécis</button>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($passes): ?>
<h3 class="font-display text-2xl font-semibold text-navy-900 mt-10 mb-4">Événements passés</h3>
<div class="grid gap-2">
  <?php foreach (array_reverse($passes) as $ev): $badge = badge_type_evenement($ev['type']); ?>
  <div class="bg-white/80 rounded-2xl border border-sand-500 p-4 flex items-center gap-4 shadow-soft">
    <div class="w-10 h-10 rounded-lg <?= $badge['bg'] ?> <?= $badge['text'] ?> grid place-items-center text-xs font-bold shrink-0 shadow-sm"><?= date('d/m', strtotime($ev['date_evenement'])) ?></div>
    <div class="min-w-0">
      <p class="text-sm font-semibold truncate text-navy-900"><?= e($ev['titre']) ?></p>
      <p class="text-xs text-gray-600 font-medium"><?= e($ev['lieu'] ?? '') ?></p>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script>
document.querySelectorAll('.presence-widget').forEach(widget => {
  widget.querySelectorAll('.presence-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const evenementId = widget.dataset.evenement;
      const statut = btn.dataset.statut;
      try {
        const res = await fetch('<?= base_url("api/presence") ?>', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ evenement_id: evenementId, statut })
        });
        const data = await res.json();
        if (data.success) {
          const colors = { present: 'bg-green-100 border-green-500 text-green-700', absent: 'bg-red-100 border-red-500 text-red-700', indecis: 'bg-amber-100 border-amber-500 text-amber-700' };
          widget.querySelectorAll('.presence-btn').forEach(b => b.className = 'presence-btn text-xs font-semibold px-3 py-2 rounded-xl border-2 border-sand-500 text-gray-600 hover:border-copper-300 flex-1 sm:flex-none');
          btn.className = 'presence-btn text-xs font-semibold px-3 py-2 rounded-xl border-2 flex-1 sm:flex-none ' + colors[statut];
          window.CCToast?.show('Réponse de présence enregistrée.', 'success', 2200);
        }
      } catch (e) { console.error(e); }
    });
  });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

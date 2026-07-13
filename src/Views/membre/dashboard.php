<?php
/**
 * src/Views/membre/dashboard.php
 * Tableau de bord d'un choriste.
 */
$page_title = 'Tableau de bord';
$active_nav = 'dashboard';
require_once __DIR__ . '/../layout/header.php';
$chorale = current_chorale();
?>

<!-- En-tête de bienvenue -->
<div class="cc-auth-hero rounded-[1.75rem] bg-gradient-to-br from-navy-900 to-navy-700 text-white p-6 lg:p-8 mb-6 relative overflow-hidden staff-lines shadow-glow">
  <p class="text-copper-200 text-sm mb-1 font-semibold uppercase tracking-[0.25em]">Bonjour</p>
  <h2 class="font-display text-3xl lg:text-4xl font-semibold mb-2"><?= e($user['prenom']) ?> <?= e($user['nom']) ?> 👋</h2>
  <p class="text-white/75 text-sm max-w-xl">Pupitre <strong><?= e($user['pupitre']) ?></strong> · Bienvenue sur l'espace de <?= e($chorale['nom_chorale'] ?? 'la chorale choisie') ?>.</p>
</div>

<div class="grid lg:grid-cols-3 gap-6">

  <!-- Colonne principale -->
  <div class="lg:col-span-2 space-y-6">

    <!-- Prochains événements -->
    <div class="cc-surface-strong rounded-[1.75rem] p-5">
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-display font-semibold text-navy-900 text-lg"><i class="fa-solid fa-calendar-days text-copper-600 mr-2"></i>Prochains rendez-vous</h3>
        <a href="<?= base_url('membre/calendrier') ?>" class="text-sm text-copper-600 font-medium hover:underline">Voir tout</a>
      </div>
      <?php if (!$prochains): ?>
        <p class="text-gray-600 text-sm py-6 text-center">Aucun événement programmé pour le moment.</p>
      <?php else: foreach ($prochains as $i => $ev): $badge = badge_type_evenement($ev['type']); ?>
        <div class="flex items-center gap-4 py-3 <?= $i < count($prochains)-1 ? 'border-b border-sand-500' : '' ?>">
          <div class="w-14 h-14 rounded-xl <?= $badge['bg'] ?> <?= $badge['text'] ?> flex flex-col items-center justify-center shrink-0">
            <span class="text-xs font-bold uppercase"><?= date('M', strtotime($ev['date_evenement'])) ?></span>
            <span class="text-lg font-bold leading-none"><?= date('d', strtotime($ev['date_evenement'])) ?></span>
          </div>
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-sm truncate"><?= e($ev['titre']) ?></p>
            <p class="text-xs text-gray-600"><i class="fa-solid fa-location-dot mr-1"></i><?= e($ev['lieu'] ?? 'Lieu à confirmer') ?> · <?= substr($ev['heure_debut'],0,5) ?></p>
          </div>
          <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full <?= $badge['bg'] ?> <?= $badge['text'] ?>"><?= e($ev['type']) ?></span>
        </div>
      <?php endforeach; endif; ?>

      <?php if ($prochains): ?>
      <div class="mt-4 pt-4 border-t border-sand-500">
        <p class="text-sm font-medium text-gray-600 mb-2">Serez-vous présent(e) à « <?= e($prochains[0]['titre']) ?> » ?</p>
        <div class="grid grid-cols-3 gap-2" id="quick-presence" data-evenement="<?= (int)$prochains[0]['id'] ?>">
          <button data-statut="present" class="quick-presence-btn text-xs font-semibold py-2.5 rounded-xl border-2 <?= $maPresence==='present' ? 'bg-green-100 border-green-500 text-green-700' : 'border-sand-500 text-gray-500' ?>"><i class="fa-solid fa-check mr-1"></i>Présent</button>
          <button data-statut="absent" class="quick-presence-btn text-xs font-semibold py-2.5 rounded-xl border-2 <?= $maPresence==='absent' ? 'bg-red-100 border-red-500 text-red-700' : 'border-sand-500 text-gray-500' ?>"><i class="fa-solid fa-xmark mr-1"></i>Absent</button>
          <button data-statut="indecis" class="quick-presence-btn text-xs font-semibold py-2.5 rounded-xl border-2 <?= $maPresence==='indecis' ? 'bg-amber-100 border-amber-500 text-amber-700' : 'border-sand-500 text-gray-500' ?>"><i class="fa-solid fa-question mr-1"></i>Indécis</button>
        </div>
        <p id="quick-presence-msg" class="text-xs text-green-600 mt-2 hidden"><i class="fa-solid fa-circle-check mr-1"></i>Réponse enregistrée.</p>
      </div>
      <?php endif; ?>
    </div>

    <!-- Dernières partitions -->
    <div class="cc-surface-strong rounded-[1.75rem] p-5">
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-display font-semibold text-navy-900 text-lg"><i class="fa-solid fa-book-open text-copper-600 mr-2"></i>Dernières partitions</h3>
        <a href="<?= base_url('membre/bibliotheque') ?>" class="text-sm text-copper-600 font-medium hover:underline">Bibliothèque</a>
      </div>
      <?php if (!$partitions): ?>
        <p class="text-gray-600 text-sm py-6 text-center">Aucune partition disponible pour le moment.</p>
      <?php else: ?>
      <div class="grid sm:grid-cols-2 gap-3">
        <?php foreach ($partitions as $p): ?>
        <a href="<?= base_url('membre/bibliotheque?partition=' . $p['id']) ?>" class="flex items-center gap-3 p-3 rounded-xl border border-sand-500 hover:border-copper-300 hover:bg-sand-100/50 cc-transition">
          <div class="w-10 h-10 rounded-lg bg-navy-900 text-white grid place-items-center shrink-0"><i class="fa-solid fa-file-music"></i></div>
          <div class="min-w-0">
            <p class="text-sm font-semibold truncate"><?= e($p['titre']) ?></p>
            <p class="text-xs text-gray-600 truncate"><?= e($p['compositeur'] ?? '—') ?></p>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Colonne latérale -->
  <div class="space-y-6">

    <!-- Statut cotisation -->
    <div class="cc-surface-strong rounded-[1.75rem] p-5">
      <h3 class="font-display font-semibold text-navy-900 text-base mb-3"><i class="fa-solid fa-sack-dollar text-copper-600 mr-2"></i>Mes cotisations</h3>
      <div class="flex items-center gap-3 mb-3">
        <span class="w-3 h-3 rounded-full <?= $statut['a_jour'] ? 'bg-green-500' : 'bg-red-500' ?>"></span>
        <span class="font-semibold <?= $statut['a_jour'] ? 'text-green-700' : 'text-red-600' ?>"><?= e($statut['label']) ?></span>
      </div>
      <p class="text-xs text-gray-600 mb-4"><?= $statut['mois_payes_6m'] ?> mois payé(s) sur les 6 derniers mois.</p>
      <a href="<?= base_url('membre/finances') ?>" class="block text-center bg-sand-100 text-navy-700 font-semibold text-sm py-2.5 rounded-xl hover:bg-sand-200 cc-transition">Voir le détail</a>
    </div>

    <!-- Annonces -->
    <div class="cc-surface-strong rounded-[1.75rem] p-5">
      <div class="flex items-center justify-between mb-3">
        <h3 class="font-display font-semibold text-navy-900 text-base"><i class="fa-solid fa-bullhorn text-copper-600 mr-2"></i>Annonces</h3>
        <a href="<?= base_url('membre/annonces') ?>" class="text-xs text-copper-600 font-medium hover:underline">Tout voir</a>
      </div>
      <?php if (!$annonces): ?>
        <p class="text-gray-600 text-sm py-4 text-center">Aucune annonce pour le moment.</p>
      <?php else: foreach ($annonces as $a): ?>
        <div class="py-2.5 border-b border-sand-500 last:border-0">
          <p class="text-sm font-semibold flex items-center gap-1.5"><?php if ($a['epingle']): ?><i class="fa-solid fa-thumbtack text-copper-600 text-xs"></i><?php endif; ?><?= e($a['titre']) ?></p>
          <p class="text-xs text-gray-600 line-clamp-2 mt-0.5"><?= e($a['contenu']) ?></p>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.quick-presence-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    const wrap = document.getElementById('quick-presence');
    const evenementId = wrap.dataset.evenement;
    const statut = btn.dataset.statut;
    try {
      const res = await fetch('<?= base_url("api/presence") ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ evenement_id: evenementId, statut })
      });
      const data = await res.json();
        if (data.success) {
          wrap.querySelectorAll('.quick-presence-btn').forEach(b => {
            b.className = 'quick-presence-btn text-xs font-semibold py-2.5 rounded-xl border-2 border-sand-500 text-gray-500';
          });
          const colors = { present: 'bg-green-100 border-green-500 text-green-700', absent: 'bg-red-100 border-red-500 text-red-700', indecis: 'bg-amber-100 border-amber-500 text-amber-700' };
          btn.className = 'quick-presence-btn text-xs font-semibold py-2.5 rounded-xl border-2 ' + colors[statut];
          const msg = document.getElementById('quick-presence-msg');
          msg.classList.remove('hidden');
          setTimeout(() => msg.classList.add('hidden'), 3000);
          window.CCToast?.show('Présence enregistrée.', 'success', 2200);
        }
      }
    } catch (e) { console.error(e); }
  });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

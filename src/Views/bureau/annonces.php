<?php
$page_title = 'Annonces';
$active_nav = 'bur-annonces';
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
        if ($action === 'publier') {
            $titre = trim($_POST['titre'] ?? '');
            $contenu = trim($_POST['contenu'] ?? '');
            $epingle = isset($_POST['epingle']) ? 1 : 0;
            if ($titre === '' || $contenu === '') throw new RuntimeException('Le titre et le contenu sont obligatoires.');
            db()->prepare('INSERT INTO annonces (chorale_id, titre, contenu, epingle, auteur_id) VALUES (?,?,?,?,?)')
                ->execute([$choraleId, $titre, $contenu, $epingle, $user['id']]);
            $success = 'Annonce publiée.';
        }
        if ($action === 'supprimer') {
            $id = (int)$_POST['annonce_id'];
            db()->prepare('DELETE FROM annonces WHERE id = ? AND chorale_id = ?')->execute([$id, $choraleId]);
            $success = 'Annonce supprimée.';
        }
        if ($action === 'epingler') {
            $id = (int)$_POST['annonce_id'];
            $etat = (int)$_POST['etat'];
            db()->prepare('UPDATE annonces SET epingle = ? WHERE id = ? AND chorale_id = ?')->execute([$etat, $id, $choraleId]);
        }
    } catch (Throwable $e) { $errors[] = $e->getMessage(); }
}

$stmt = db()->prepare("SELECT a.*, m.prenom, m.nom FROM annonces a LEFT JOIN membres m ON m.id = a.auteur_id WHERE a.chorale_id = ? ORDER BY a.epingle DESC, a.date_publication DESC");
$stmt->execute([$choraleId]);
$annonces = $stmt->fetchAll();
$token = csrf_token();
?>

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <p class="text-sm font-semibold text-copper-600 uppercase tracking-[0.25em]"><?= e($chorale['nom_chorale'] ?? 'Chorale') ?> · messages internes</p>
    <h2 class="font-display text-3xl font-semibold text-navy-900 mt-2">Tableau d'affichage</h2>
    <p class="text-sm text-gray-500 mt-2">Publiez des annonces visibles par tous les membres.</p>
  </div>
  <button onclick="document.getElementById('modal-annonce').classList.remove('hidden')" class="cc-btn-primary text-sm"><i class="fa-solid fa-plus mr-2"></i>Publier une annonce</button>
</div>

<?php if ($success): ?><div class="mb-4 rounded-xl bg-green-50 text-green-700 text-sm px-4 py-3"><i class="fa-solid fa-circle-check mr-2"></i><?= e($success) ?></div><?php endif; ?>
<?php foreach ($errors as $err): ?><div class="mb-4 rounded-xl bg-red-50 text-red-700 text-sm px-4 py-3"><i class="fa-solid fa-triangle-exclamation mr-2"></i><?= e($err) ?></div><?php endforeach; ?>

<div class="grid gap-4">
  <?php foreach ($annonces as $a): ?>
  <div class="cc-surface-strong rounded-[1.75rem] border <?= $a['epingle'] ? 'border-copper-400 ring-2 ring-copper-100' : 'border-sand-500' ?> p-5 cc-transition hover:-translate-y-0.5 hover:shadow-glow">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <h3 class="font-semibold text-lg flex items-center gap-2"><?php if($a['epingle']):?><i class="fa-solid fa-thumbtack text-gold-600 text-sm"></i><?php endif;?><?= e($a['titre']) ?></h3>
        <p class="text-xs text-gray-400 mt-0.5"><?= format_date_fr($a['date_publication'], true) ?> · Par <?= e($a['prenom'].' '.$a['nom']) ?></p>
        <p class="text-sm text-gray-600 mt-2 whitespace-pre-line"><?= e($a['contenu']) ?></p>
      </div>
      <div class="flex gap-1.5 shrink-0">
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
          <input type="hidden" name="form_action" value="epingler">
          <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
          <input type="hidden" name="etat" value="<?= $a['epingle'] ? 0 : 1 ?>">
          <button class="w-8 h-8 grid place-items-center rounded-lg bg-gold-100 text-gold-600 hover:bg-gold-100/70" title="Épingler"><i class="fa-solid fa-thumbtack text-xs"></i></button>
        </form>
        <form method="post" onsubmit="return confirm('Supprimer cette annonce ?');">
          <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
          <input type="hidden" name="form_action" value="supprimer">
          <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
          <button class="w-8 h-8 grid place-items-center rounded-lg bg-red-50 text-red-600 hover:bg-red-100" title="Supprimer"><i class="fa-solid fa-trash text-xs"></i></button>
        </form>
      </div>
    </div>

    <div class="mt-4 rounded-2xl bg-sand-100 p-4">
      <div class="cc-reaction-grid sm:grid-cols-2 lg:grid-cols-5">
        <span class="cc-reaction-chip is-likes">👍 <strong>J’aime</strong> <span class="cc-reaction-count"><?= (int)($a['engagement']['likes'] ?? 0) ?></span></span>
        <span class="cc-reaction-chip is-loves">❤️ <strong>Cœur</strong> <span class="cc-reaction-count"><?= (int)($a['engagement']['loves'] ?? 0) ?></span></span>
        <span class="cc-reaction-chip is-supports">🙌 <strong>Soutien</strong> <span class="cc-reaction-count"><?= (int)($a['engagement']['supports'] ?? 0) ?></span></span>
        <span class="cc-reaction-chip is-celebrates">🎉 <strong>Bravo</strong> <span class="cc-reaction-count"><?= (int)($a['engagement']['celebrates'] ?? 0) ?></span></span>
        <span class="cc-reaction-chip is-comments">💬 <strong>Commentaires</strong> <span class="cc-reaction-count"><?= (int)($a['engagement']['comments'] ?? 0) ?></span></span>
      </div>

      <?php if (!empty($a['commentaires'])): ?>
      <div class="mt-4 space-y-2">
        <?php foreach ($a['commentaires'] as $commentaire): ?>
        <div class="rounded-xl bg-white border border-sand-500 p-3">
          <div class="flex items-center justify-between gap-2 text-xs text-gray-400 mb-1">
            <span class="font-semibold text-navy-900"><?= e($commentaire['prenom'] . ' ' . $commentaire['nom']) ?></span>
            <span><?= format_date_fr($commentaire['date_commentaire'], true) ?></span>
          </div>
          <p class="text-sm text-gray-700 whitespace-pre-line"><?= e($commentaire['contenu']) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (!$annonces): ?><div class="cc-empty-state"><div class="w-14 h-14 rounded-2xl bg-sand-100 grid place-items-center text-copper-500 shadow-soft"><i class="fa-solid fa-bullhorn text-xl"></i></div><p class="font-semibold text-navy-900">Aucune annonce publiée.</p><p class="text-sm text-gray-500">Le tableau d'affichage est prêt à recevoir vos messages internes.</p></div><?php endif; ?>
</div>

<div id="modal-annonce" class="hidden fixed inset-0 bg-black/50 z-50 grid place-items-center p-4">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md cc-transition">
    <h3 class="font-display font-semibold text-violet-900 mb-4">Publier une annonce</h3>
    <form method="post" class="space-y-3">
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <input type="hidden" name="form_action" value="publier">
      <input type="text" name="titre" required placeholder="Titre de l'annonce" class="w-full px-3 py-2 rounded-lg border border-violet-100 text-sm">
      <textarea name="contenu" required rows="4" placeholder="Contenu de l'annonce…" class="w-full px-3 py-2 rounded-lg border border-violet-100 text-sm"></textarea>
      <label class="flex items-center gap-2 text-sm text-gray-600"><input type="checkbox" name="epingle" class="rounded"> Épingler en haut du tableau</label>
      <div class="flex gap-2 justify-end pt-2">
        <button type="button" onclick="document.getElementById('modal-annonce').classList.add('hidden')" class="px-4 py-2 text-sm rounded-lg border border-violet-100">Annuler</button>
        <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-violet-700 text-white font-semibold">Publier</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
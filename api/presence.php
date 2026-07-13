<?php
/**
 * api/presence.php
 * Endpoint JSON appelé en AJAX pour enregistrer la réponse de présence
 * d'un membre à un événement (répétition, messe, concert).
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();
header('Content-Type: application/json; charset=utf-8');

$user = current_user();
$input = json_decode(file_get_contents('php://input'), true) ?? [];

$evenementId = (int)($input['evenement_id'] ?? 0);
$statut = $input['statut'] ?? '';
$motif = trim($input['motif'] ?? '');

if (!$evenementId || !in_array($statut, ['present', 'absent', 'indecis'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Requête invalide.']);
    exit;
}

// Vérifie que l'événement appartient bien à la chorale de l'utilisateur
$stmt = db()->prepare('SELECT id FROM evenements WHERE id = ? AND chorale_id = ?');
$stmt->execute([$evenementId, $user['chorale_id']]);
if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Événement introuvable.']);
    exit;
}

$stmt = db()->prepare(
    'INSERT INTO presences (chorale_id, evenement_id, membre_id, statut, motif)
     VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE statut = VALUES(statut), motif = VALUES(motif), date_reponse = NOW()'
);
$stmt->execute([$user['chorale_id'], $evenementId, $user['id'], $statut, $motif ?: null]);

log_activity($user['chorale_id'], $user['id'], "A répondu \"$statut\" pour l'événement #$evenementId");

echo json_encode(['success' => true]);

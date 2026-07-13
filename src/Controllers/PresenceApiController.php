<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Presence;
use App\Models\Evenement;
use App\Models\JournalActivite;

class PresenceApiController extends Controller {
    public function __construct()
    {
        require_login();
    }

    public function update()
    {
        $user = current_user();
        $input = json_decode(file_get_contents('php://input'), true) ?? [];

        $evenementId = (int)($input['evenement_id'] ?? 0);
        $statut = $input['statut'] ?? '';
        $motif = trim($input['motif'] ?? '');

        if (!$evenementId || !in_array($statut, ['present', 'absent', 'indecis'], true)) {
            $this->json(['success' => false, 'message' => 'Requête invalide.'], 400);
        }

        $evenement = Evenement::getById($evenementId, $user['chorale_id']);
        if (!$evenement) {
            $this->json(['success' => false, 'message' => 'Événement introuvable.'], 404);
        }

        Presence::updatePresence($user['chorale_id'], $evenementId, $user['id'], $statut, $motif);
        JournalActivite::log($user['chorale_id'], $user['id'], "A répondu \"$statut\" pour l'événement #$evenementId");

        $this->json(['success' => true]);
    }
}

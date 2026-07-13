<?php
namespace App\Controllers;

use App\Core\Controller;

class SearchController extends Controller {
    public function __construct()
    {
        require_login();
    }

    public function search()
    {
        $q = trim($_GET['q'] ?? '');
        if ($q === '') {
            $this->redirect('index');
        }

        $user = current_user();
        $choraleId = $user['chorale_id'];
        $like = '%' . $q . '%';

        // Partitions
        $stmt = db()->prepare(
            "SELECT id, titre, 'partition' AS type, compositeur AS sous_titre,
                    fichier_path, NULL AS date_info
             FROM partitions WHERE chorale_id = ? AND (titre LIKE ? OR compositeur LIKE ?)
             LIMIT 8"
        );
        $stmt->execute([$choraleId, $like, $like]);
        $partitions = $stmt->fetchAll();

        // Événements
        $stmt = db()->prepare(
            "SELECT id, titre, 'evenement' AS type, type AS sous_titre,
                    NULL AS fichier_path, date_evenement AS date_info
             FROM evenements WHERE chorale_id = ? AND titre LIKE ?
             LIMIT 8"
        );
        $stmt->execute([$choraleId, $like]);
        $evenements = $stmt->fetchAll();

        // Annonces
        $stmt = db()->prepare(
            "SELECT id, titre, 'annonce' AS type, LEFT(contenu, 80) AS sous_titre,
                    NULL AS fichier_path, date_publication AS date_info
             FROM annonces WHERE chorale_id = ? AND (titre LIKE ? OR contenu LIKE ?)
             LIMIT 8"
        );
        $stmt->execute([$choraleId, $like, $like]);
        $annonces = $stmt->fetchAll();

        // Membres (uniquement nom/prénom)
        $stmt = db()->prepare(
            "SELECT id, CONCAT(prenom, ' ', nom) AS titre, 'membre' AS type,
                    pupitre AS sous_titre, NULL AS fichier_path, telephone AS date_info
             FROM membres WHERE chorale_id = ? AND (nom LIKE ? OR prenom LIKE ?)
             LIMIT 8"
        );
        $stmt->execute([$choraleId, $like, $like]);
        $membres = $stmt->fetchAll();

        $results = array_merge($partitions, $evenements, $annonces, $membres);

        $this->view('recherche/index', [
            'q' => $q,
            'results' => $results,
            'count' => count($results)
        ]);
    }
}
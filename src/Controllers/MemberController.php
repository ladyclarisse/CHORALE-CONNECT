<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Evenement;
use App\Models\Finance;
use App\Models\Annonce;
use App\Models\Partition;
use App\Models\Audio;
use App\Models\Presence;
use App\Models\Membre;
use App\Models\JournalActivite;

class MemberController extends Controller {
    public function __construct()
    {
        require_login();
    }

    public function dashboard()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        $prochains = Evenement::getUpcoming($choraleId, 3);
        $statut = Finance::getStatutCotisation($user['id']);
        $annonces = Annonce::getLatest($choraleId, 3);
        
        $partitions = array_slice(Partition::getAllByChorale($choraleId), 0, 4);

        $maPresence = null;
        if ($prochains) {
            $maPresence = Presence::getUserPresence($prochains[0]['id'], $user['id']);
        }

        $this->view('membre/dashboard', [
            'prochains' => $prochains,
            'statut' => $statut,
            'annonces' => $annonces,
            'partitions' => $partitions,
            'maPresence' => $maPresence
        ]);
    }

    public function bibliotheque()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        $dossiers = Partition::getDossiers($choraleId);
        $dossierFiltre = isset($_GET['dossier']) ? (int)$_GET['dossier'] : null;

        $partitions = Partition::getAllByChorale($choraleId, $dossierFiltre);

        $partitionIds = array_column($partitions, 'id');
        $audiosParPartition = Audio::getByPartitionIds($partitionIds);

        $focusId = isset($_GET['partition']) ? (int)$_GET['partition'] : null;

        $this->view('membre/bibliotheque', [
            'dossiers' => $dossiers,
            'dossierFiltre' => $dossierFiltre,
            'partitions' => $partitions,
            'audiosParPartition' => $audiosParPartition,
            'focusId' => $focusId
        ]);
    }

    public function calendrier()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        $evenements = Evenement::getAllByChorale($choraleId);

        // Mes réponses de présence
        $stmt = db()->prepare("SELECT evenement_id, statut FROM presences WHERE membre_id = ?");
        $stmt->execute([$user['id']]);
        $mesReponses = [];
        foreach ($stmt->fetchAll() as $r) {
            $mesReponses[$r['evenement_id']] = $r['statut'];
        }

        $this->view('membre/calendrier', [
            'evenements' => $evenements,
            'mesReponses' => $mesReponses
        ]);
    }

    public function finances()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        // Cotisations personnelles
        $stmt = db()->prepare("SELECT * FROM finances WHERE membre_id = ? AND type = 'cotisation' ORDER BY mois_concerne DESC");
        $stmt->execute([$user['id']]);
        $cotisations = $stmt->fetchAll();

        $statut = Finance::getStatutCotisation($user['id']);
        $totalPaye = array_sum(array_column($cotisations, 'montant'));

        // Génère les 6 derniers mois
        $mois6 = [];
        for ($i = 5; $i >= 0; $i--) {
            $mois6[] = date('Y-m', strtotime("-$i months"));
        }
        $moisPayes = array_map(fn($c) => date('Y-m', strtotime($c['mois_concerne'])), $cotisations);

        // Dépenses globales (Transparence financière pour le membre)
        $stmtDepenses = db()->prepare("SELECT * FROM finances WHERE chorale_id = ? AND type = 'depense' ORDER BY date_operation DESC LIMIT 20");
        $stmtDepenses->execute([$choraleId]);
        $depenses = $stmtDepenses->fetchAll();

        $this->view('membre/finances', [
            'cotisations' => $cotisations,
            'statut' => $statut,
            'totalPaye' => $totalPaye,
            'mois6' => $mois6,
            'moisPayes' => $moisPayes,
            'depenses' => $depenses
        ]);
    }

    public function profil()
    {
        $this->view('membre/profil', [
            'errors' => [],
            'success' => false
        ]);
    }

    public function updateProfil()
    {
        csrf_check();
        $user = current_user();
        $telephone = trim($_POST['telephone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $currentPwd = $_POST['current_password'] ?? '';
        $newPwd = $_POST['new_password'] ?? '';
        $newPwd2 = $_POST['new_password_confirm'] ?? '';

        $errors = [];
        $success = false;

        try {
            // Mise à jour de base
            Membre::update($user['id'], [
                'nom' => $user['nom'],
                'prenom' => $user['prenom'],
                'pupitre' => $user['pupitre'],
                'telephone' => $telephone,
                'email' => $email,
                'login' => $user['login']
            ]);

            // Mettre à jour la session
            $_SESSION['user']['telephone'] = $telephone;
            $_SESSION['user']['email'] = $email;

            if ($newPwd !== '') {
                // Vérifier l'ancien mot de passe
                $stmt = db()->prepare('SELECT password_hash FROM membres WHERE id = ?');
                $stmt->execute([$user['id']]);
                $row = $stmt->fetch();
                
                if (!password_verify($currentPwd, $row['password_hash'])) {
                    $errors[] = 'Le mot de passe actuel est incorrect.';
                } elseif (strlen($newPwd) < 6) {
                    $errors[] = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
                } elseif ($newPwd !== $newPwd2) {
                    $errors[] = 'La confirmation ne correspond pas au nouveau mot de passe.';
                } else {
                    Membre::resetPassword($user['id'], $user['chorale_id'], $newPwd);
                    JournalActivite::log($user['chorale_id'], $user['id'], 'A modifié son mot de passe');
                }
            }

            if (empty($errors)) {
                $success = true;
            }
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        // Met à jour la variable locale $user suite aux modifs pour la ré-injecter dans la vue
        $user = current_user();

        $this->view('membre/profil', [
            'errors' => $errors,
            'success' => $success
        ]);
    }

    public function annonces()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $action = $_POST['form_action'] ?? '';
            $annonceId = (int)($_POST['annonce_id'] ?? 0);

            try {
                if ($action === 'reacter' && $annonceId > 0) {
                    $reaction = $_POST['reaction'] ?? 'like';
                    if (Annonce::react($annonceId, $user['id'], $reaction)) {
                        flash_set('success', 'Votre réaction a été enregistrée.');
                    } else {
                        flash_set('error', 'Impossible d’enregistrer la réaction.');
                    }
                }

                if ($action === 'commenter' && $annonceId > 0) {
                    $contenu = trim($_POST['contenu'] ?? '');
                    if (Annonce::addComment($annonceId, $user['id'], $contenu)) {
                        flash_set('success', 'Votre commentaire a été publié.');
                    } else {
                        flash_set('error', 'Le commentaire est vide ou n’a pas pu être enregistré.');
                    }
                }
            } catch (\Throwable $e) {
                flash_set('error', $e->getMessage());
            }

            $this->redirect('membre/annonces');
        }

        $annonces = Annonce::getAllByChorale($choraleId);
        foreach ($annonces as &$annonce) {
            $annonce['engagement'] = Annonce::getEngagementSummary((int)$annonce['id']);
            $annonce['reaction_user'] = Annonce::getUserReaction((int)$annonce['id'], $user['id']);
            $annonce['commentaires'] = Annonce::getRecentComments((int)$annonce['id'], 3);
        }
        unset($annonce);

        // Marque toutes les annonces comme lues pour ce membre
        Annonce::marquerToutesLues($choraleId, $user['id']);
        $this->view('membre/annonces', [
            'annonces' => $annonces,
            'flash' => flash_get(),
            'csrf_token' => csrf_token(),
        ]);
    }

    /** API: retourne le nombre d'annonces non lues */
    public function annoncesUnreadCount()
    {
        $user = current_user();
        $count = Annonce::getUnreadCount($user['chorale_id'], $user['id']);
        $this->json(['count' => $count]);
    }

    public function annuaire()
    {
        $user = current_user();
        $q = trim($_GET['q'] ?? '');
        $pupitreFiltre = $_GET['pupitre'] ?? '';

        $membres = Membre::getAllByChorale($user['chorale_id'], $q);
        if ($pupitreFiltre !== '') {
            $membres = array_filter($membres, fn($m) => $m['pupitre'] === $pupitreFiltre && $m['statut'] === 'actif');
        } else {
            $membres = array_filter($membres, fn($m) => $m['statut'] === 'actif');
        }

        $this->view('membre/annuaire', [
            'membres' => $membres,
            'q' => $q,
            'pupitreFiltre' => $pupitreFiltre
        ]);
    }
}

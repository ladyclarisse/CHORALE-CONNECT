<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Membre;
use App\Models\Finance;
use App\Models\Evenement;
use App\Models\Annonce;
use App\Models\Chorale;
use App\Models\JournalActivite;
use App\Models\Presence;
use App\Models\Partition;
use App\Models\Audio;
use App\Models\Notification;

class BureauController extends Controller {
    public function __construct()
    {
        require_role(['bureau']);
    }

    public function dashboard()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        $stmt = db()->prepare("SELECT COUNT(*) FROM membres WHERE chorale_id = ? AND statut = 'actif'");
        $stmt->execute([$choraleId]);
        $nbMembres = (int)$stmt->fetchColumn();

        $stmt = db()->prepare("SELECT
            SUM(CASE WHEN type IN ('cotisation','don','autre_entree') THEN montant ELSE 0 END) AS entrees,
            SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END) AS sorties
            FROM finances WHERE chorale_id = ?");
        $stmt->execute([$choraleId]);
        $fin = $stmt->fetch();
        $entrees = (float)($fin['entrees'] ?? 0);
        $sorties = (float)($fin['sorties'] ?? 0);
        $solde = $entrees - $sorties;

        $moisCourant = date('Y-m');
        $stmt = db()->prepare("SELECT COUNT(DISTINCT membre_id) FROM finances WHERE chorale_id = ? AND type = 'cotisation' AND DATE_FORMAT(mois_concerne, '%Y-%m') = ?");
        $stmt->execute([$choraleId, $moisCourant]);
        $aJourCeMois = (int)$stmt->fetchColumn();

        $stmt = db()->prepare("SELECT COUNT(*) FROM membres WHERE chorale_id = ? AND role = 'membre' AND statut = 'actif'");
        $stmt->execute([$choraleId]);
        $totalChoristes = (int)$stmt->fetchColumn();

        $stmt = db()->prepare("SELECT * FROM evenements WHERE chorale_id = ? AND date_evenement >= CURDATE() ORDER BY date_evenement LIMIT 1");
        $stmt->execute([$choraleId]);
        $prochain = $stmt->fetch();

        $presenceStats = null;
        if ($prochain) {
            $presenceStats = Presence::getEventPresenceCounts($prochain['id']);
        }

        $stmt = db()->prepare("SELECT f.*, m.nom, m.prenom FROM finances f LEFT JOIN membres m ON m.id = f.membre_id WHERE f.chorale_id = ? ORDER BY f.date_creation DESC LIMIT 5");
        $stmt->execute([$choraleId]);
        $recentes = $stmt->fetchAll();

        $this->view('bureau/dashboard', [
            'nbMembres' => $nbMembres,
            'solde' => $solde,
            'aJourCeMois' => $aJourCeMois,
            'totalChoristes' => $totalChoristes,
            'prochain' => $prochain,
            'presenceStats' => $presenceStats,
            'recentes' => $recentes
        ]);
    }

    public function membres()
    {
        $user = current_user();
        $q = trim($_GET['q'] ?? '');
        $membres = Membre::getAllByChorale($user['chorale_id'], $q);

        if (($_GET['format'] ?? '') === 'csv') {
            $filename = 'registre-membres-' . date('Y-m-d') . '.csv';
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo "\xEF\xBB\xBF";

            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Matricule', 'Prénom', 'Nom', 'Pupitre', 'Rôle', 'Statut', 'Identifiant', 'Téléphone', 'Email', 'Date de naissance']);
            foreach ($membres as $membre) {
                fputcsv($handle, [
                    $membre['matricule'] ?? '',
                    $membre['prenom'] ?? '',
                    $membre['nom'] ?? '',
                    $membre['pupitre'] ?? '',
                    $membre['role'] ?? '',
                    $membre['statut'] ?? '',
                    $membre['login'] ?? '',
                    $membre['telephone'] ?? '',
                    $membre['email'] ?? '',
                    $membre['date_naissance'] ?? '',
                ]);
            }

            fclose($handle);
            exit;
        }

        $this->view('bureau/membres', [
            'membres' => $membres,
            'q' => $q,
            'success' => flash_get()['message'] ?? null,
            'errors' => []
        ]);
    }

    public function handleMembresPost()
    {
        csrf_check();
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $action = $_POST['form_action'] ?? '';

        $errors = [];
        $success = null;

        try {
            if ($action === 'creer_membre') {
                $nom = trim($_POST['nom'] ?? '');
                $prenom = trim($_POST['prenom'] ?? '');
                $pupitre = $_POST['pupitre'] ?? 'Autre';
                $role = in_array($_POST['role'] ?? '', ['membre','bureau','musicien'], true) ? $_POST['role'] : 'membre';
                $telephone = trim($_POST['telephone'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $login = trim($_POST['login'] ?? '');
                $password = $_POST['password'] ?? '';

                if ($nom === '' || $prenom === '' || $login === '' || $password === '') {
                    throw new \RuntimeException('Nom, prénom, identifiant et mot de passe sont obligatoires.');
                }
                if (strlen($password) < 6) {
                    throw new \RuntimeException('Le mot de passe doit contenir au moins 6 caractères.');
                }
                if (Membre::loginExists($login, $choraleId)) {
                    throw new \RuntimeException("Cet identifiant est déjà utilisé dans cette chorale.");
                }

                Membre::create([
                    'chorale_id' => $choraleId,
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'pupitre' => $pupitre,
                    'role' => $role,
                    'telephone' => $telephone,
                    'email' => $email,
                    'login' => $login,
                    'password' => $password
                ]);

                JournalActivite::log($choraleId, $user['id'], "A créé le compte de $prenom $nom ($login)");
                $success = "Membre $prenom $nom créé avec succès.";
            }

            if ($action === 'changer_statut') {
                $id = (int)$_POST['membre_id'];
                $nouveauStatut = $_POST['statut'] === 'inactif' ? 'inactif' : 'actif';
                Membre::updateStatus($id, $choraleId, $nouveauStatut);
                $success = 'Statut du membre mis à jour.';
            }

            if ($action === 'reinitialiser_mdp') {
                $id = (int)$_POST['membre_id'];
                $nouveauMdp = $_POST['nouveau_mdp'] ?? '';
                if (strlen($nouveauMdp) < 6) {
                    throw new \RuntimeException('Le nouveau mot de passe doit contenir au moins 6 caractères.');
                }
                Membre::resetPassword($id, $choraleId, $nouveauMdp);
                $success = 'Mot de passe réinitialisé avec succès.';
            }
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $membres = Membre::getAllByChorale($choraleId);

        $this->view('bureau/membres', [
            'membres' => $membres,
            'q' => '',
            'success' => $success,
            'errors' => $errors
        ]);
    }

    public function finances()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $format = $_GET['format'] ?? '';

        $membresListe = Membre::getAllByChorale($choraleId);
        $membresListe = array_filter($membresListe, fn($m) => $m['statut'] === 'actif');

        $filtreType = $_GET['type'] ?? '';
        $operations = Finance::getTransactions($choraleId);

        if ($filtreType === 'entrees') {
            $operations = array_filter($operations, fn($o) => $o['type'] !== 'depense');
        } elseif ($filtreType === 'depenses') {
            $operations = array_filter($operations, fn($o) => $o['type'] === 'depense');
        }

        $tot = db()->prepare("SELECT 
            SUM(CASE WHEN type IN ('cotisation','don','autre_entree') THEN montant ELSE 0 END) e, 
            SUM(CASE WHEN type='depense' THEN montant ELSE 0 END) s 
            FROM finances WHERE chorale_id = ?");
        $tot->execute([$choraleId]);
        $row = $tot->fetch();
        $entrees = (float)($row['e'] ?? 0);
        $sorties = (float)($row['s'] ?? 0);

        if ($format === 'csv') {
            $filename = 'operations-financieres-' . date('Y-m-d') . '.csv';
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo "\xEF\xBB\xBF";

            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Chorale', Chorale::getById($choraleId)['nom_chorale'] ?? '']);
            fputcsv($handle, ['Filtre', $filtreType ?: 'Tous']);
            fputcsv($handle, ['Total entrées', $entrees]);
            fputcsv($handle, ['Total dépenses', $sorties]);
            fputcsv($handle, ['Solde', $entrees - $sorties]);
            fputcsv($handle, []);
            fputcsv($handle, ['Date', 'Type', 'Description', 'Membre / Catégorie', 'Montant', 'Mois concerné']);
            foreach ($operations as $operation) {
                $libelle = $operation['type'] === 'cotisation'
                    ? trim(($operation['prenom'] ?? '') . ' ' . ($operation['nom'] ?? ''))
                    : ($operation['categorie'] ?? 'Dépense');

                fputcsv($handle, [
                    $operation['date_operation'] ?? '',
                    $operation['type'] ?? '',
                    $operation['description'] ?? '',
                    $libelle,
                    $operation['montant'] ?? '',
                    $operation['mois_concerne'] ?? '',
                ]);
            }

            fclose($handle);
            exit;
        }

        $this->view('bureau/finances', [
            'membresListe' => $membresListe,
            'filtreType' => $filtreType,
            'operations' => $operations,
            'entrees' => $entrees,
            'sorties' => $sorties,
            'success' => flash_get()['message'] ?? null,
            'errors' => []
        ]);
    }

    public function handleFinancesPost()
    {
        csrf_check();
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $action = $_POST['form_action'] ?? '';

        $errors = [];
        $success = null;

        try {
            if ($action === 'saisir_cotisation') {
                $membreId = (int)$_POST['membre_id'];
                $montant = (float)$_POST['montant'];
                $moisConcerne = $_POST['mois_concerne'] . '-01';
                $dateOp = $_POST['date_operation'] ?: date('Y-m-d');
                if ($montant <= 0) throw new \RuntimeException('Le montant doit être supérieur à zéro.');

                Finance::create([
                    'chorale_id' => $choraleId,
                    'type' => 'cotisation',
                    'membre_id' => $membreId,
                    'montant' => $montant,
                    'mois_concerne' => $moisConcerne,
                    'description' => 'Cotisation ' . mois_annee_fr($moisConcerne),
                    'date_operation' => $dateOp,
                    'saisi_par' => $user['id']
                ]);
                $success = 'Cotisation enregistrée avec succès.';
            }

            if ($action === 'saisir_depense') {
                $montant = (float)$_POST['montant'];
                $categorie = trim($_POST['categorie'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $dateOp = $_POST['date_operation'] ?: date('Y-m-d');
                if ($montant <= 0) throw new \RuntimeException('Le montant doit être supérieur à zéro.');

                Finance::create([
                    'chorale_id' => $choraleId,
                    'type' => 'depense',
                    'membre_id' => null,
                    'montant' => $montant,
                    'mois_concerne' => null,
                    'categorie' => $categorie ?: 'Autre',
                    'description' => $description,
                    'date_operation' => $dateOp,
                    'saisi_par' => $user['id']
                ]);
                $success = 'Dépense enregistrée avec succès.';
            }

            if ($action === 'supprimer_operation') {
                $id = (int)$_POST['finance_id'];
                db()->prepare('DELETE FROM finances WHERE id = ? AND chorale_id = ?')->execute([$id, $choraleId]);
                $success = 'Opération supprimée.';
            }
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $membresListe = Membre::getAllByChorale($choraleId);
        $membresListe = array_filter($membresListe, fn($m) => $m['statut'] === 'actif');
        $operations = Finance::getTransactions($choraleId);

        $tot = db()->prepare("SELECT 
            SUM(CASE WHEN type IN ('cotisation','don','autre_entree') THEN montant ELSE 0 END) e, 
            SUM(CASE WHEN type='depense' THEN montant ELSE 0 END) s 
            FROM finances WHERE chorale_id = ?");
        $tot->execute([$choraleId]);
        $row = $tot->fetch();
        $entrees = (float)($row['e'] ?? 0);
        $sorties = (float)($row['s'] ?? 0);

        $this->view('bureau/finances', [
            'membresListe' => $membresListe,
            'filtreType' => '',
            'operations' => $operations,
            'entrees' => $entrees,
            'sorties' => $sorties,
            'success' => $success,
            'errors' => $errors
        ]);
    }

    public function evenements()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $evenements = Evenement::getAllByChorale($choraleId);

        if (($_GET['format'] ?? '') === 'csv') {
            $filename = 'planning-evenements-' . date('Y-m-d') . '.csv';
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo "\xEF\xBB\xBF";

            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Heure début', 'Heure fin', 'Titre', 'Type', 'Lieu', 'Présents', 'Absents', 'Indécis']);
            foreach ($evenements as $evenement) {
                $stmt = db()->prepare("SELECT statut, COUNT(*) c FROM presences WHERE evenement_id = ? GROUP BY statut");
                $stmt->execute([$evenement['id']]);
                $counts = ['present' => 0, 'absent' => 0, 'indecis' => 0];
                foreach ($stmt->fetchAll() as $count) {
                    $counts[$count['statut']] = (int)$count['c'];
                }

                fputcsv($handle, [
                    $evenement['date_evenement'] ?? '',
                    substr((string)($evenement['heure_debut'] ?? ''), 0, 5),
                    substr((string)($evenement['heure_fin'] ?? ''), 0, 5),
                    $evenement['titre'] ?? '',
                    $evenement['type'] ?? '',
                    $evenement['lieu'] ?? '',
                    $counts['present'],
                    $counts['absent'],
                    $counts['indecis'],
                ]);
            }

            fclose($handle);
            exit;
        }

        $this->view('bureau/evenements', [
            'evenements' => $evenements,
            'success' => flash_get()['message'] ?? null,
            'errors' => []
        ]);
    }

    public function handleEvenementsPost()
    {
        csrf_check();
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $action = $_POST['form_action'] ?? '';

        $errors = [];
        $success = null;

        try {
            if ($action === 'creer_evenement') {
                $titre = trim($_POST['titre'] ?? '');
                $type = $_POST['type'] ?? 'Répétition';
                $date = $_POST['date_evenement'] ?? '';
                $heureDebut = $_POST['heure_debut'] ?: null;
                $heureFin = $_POST['heure_fin'] ?: null;
                $lieu = trim($_POST['lieu'] ?? '');
                $description = trim($_POST['description'] ?? '');

                if ($titre === '' || $date === '') throw new \RuntimeException('Le titre et la date sont obligatoires.');

                Evenement::create([
                    'chorale_id' => $choraleId,
                    'titre' => $titre,
                    'type' => $type,
                    'date_evenement' => $date,
                    'heure_debut' => $heureDebut,
                    'heure_fin' => $heureFin,
                    'lieu' => $lieu,
                    'description' => $description,
                    'cree_par' => $user['id']
                ]);
                $success = 'Événement créé avec succès.';
            }

            if ($action === 'supprimer_evenement') {
                $id = (int)$_POST['evenement_id'];
                Evenement::delete($id, $choraleId);
                $success = 'Événement supprimé.';
            }
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $evenements = Evenement::getAllByChorale($choraleId);

        $this->view('bureau/evenements', [
            'evenements' => $evenements,
            'success' => $success,
            'errors' => $errors
        ]);
    }

    public function annonces()
    {
        $user = current_user();
        $annonces = Annonce::getAllByChorale($user['chorale_id']);
        foreach ($annonces as &$annonce) {
            $annonce['engagement'] = Annonce::getEngagementSummary((int)$annonce['id']);
            $annonce['commentaires'] = Annonce::getRecentComments((int)$annonce['id'], 2);
        }
        unset($annonce);

        $this->view('bureau/annonces', [
            'annonces' => $annonces,
            'success' => flash_get()['message'] ?? null,
            'errors' => []
        ]);
    }

    public function handleAnnoncesPost()
    {
        csrf_check();
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $action = $_POST['form_action'] ?? '';

        $errors = [];
        $success = null;

        try {
            if ($action === 'creer_annonce') {
                $titre = trim($_POST['titre'] ?? '');
                $contenu = trim($_POST['contenu'] ?? '');
                $epingle = isset($_POST['epingle']) ? 1 : 0;

                if ($titre === '' || $contenu === '') throw new \RuntimeException('Le titre et le contenu sont obligatoires.');

                Annonce::create([
                    'chorale_id' => $choraleId,
                    'titre' => $titre,
                    'contenu' => $contenu,
                    'epingle' => $epingle,
                    'auteur_id' => $user['id']
                ]);
                $success = 'Annonce publiée.';
            }

            if ($action === 'supprimer_annonce') {
                $id = (int)$_POST['annonce_id'];
                Annonce::delete($id, $choraleId);
                $success = 'Annonce supprimée.';
            }
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $annonces = Annonce::getAllByChorale($choraleId);

        $this->view('bureau/annonces', [
            'annonces' => $annonces,
            'success' => $success,
            'errors' => $errors
        ]);
    }

    public function rapport()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $mois = $_GET['mois'] ?? date('Y-m');
        $format = $_GET['format'] ?? '';

        $chorale = Chorale::getById($choraleId);
        $rapport = Finance::getMonthlyReport($choraleId, $mois);

        if ($format === 'csv') {
            $filename = 'rapport-financier-' . $mois . '.csv';
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo "\xEF\xBB\xBF";

            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Chorale', $chorale['nom_chorale'] ?? '']);
            fputcsv($handle, ['Période', mois_annee_fr($mois . '-01')]);
            fputcsv($handle, []);
            fputcsv($handle, ['Date', 'Type', 'Membre / Catégorie', 'Description', 'Montant']);

            foreach ($rapport['operations'] as $operation) {
                $libelle = $operation['type'] === 'depense'
                    ? ($operation['categorie'] ?? 'Dépense')
                    : trim(($operation['prenom'] ?? '') . ' ' . ($operation['nom'] ?? ''));
                $description = trim((string)($operation['description'] ?? ''));
                $montant = (float)$operation['montant'];
                if ($operation['type'] === 'depense') {
                    $montant = -abs($montant);
                }

                fputcsv($handle, [
                    $operation['date_operation'] ?? '',
                    ucfirst((string)$operation['type']),
                    $libelle !== '' ? $libelle : '—',
                    $description !== '' ? $description : '—',
                    $montant,
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Total entrées', $rapport['totalEntrees']]);
            fputcsv($handle, ['Total dépenses', $rapport['totalDepenses']]);
            fputcsv($handle, ['Solde cumulé', $rapport['soldeCumule']]);

            fclose($handle);
            exit;
        }

        $this->view('bureau/rapport', [
            'mois' => $mois,
            'chorale' => $chorale,
            'operations' => $rapport['operations'],
            'entrees' => $rapport['entrees'],
            'depenses' => $rapport['depenses'],
            'totalEntrees' => $rapport['totalEntrees'],
            'totalDepenses' => $rapport['totalDepenses'],
            'soldeCumule' => $rapport['soldeCumule']
        ]);
    }

    public function documents()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $format = $_GET['format'] ?? '';

        $dossiers = Partition::getDossiers($choraleId);
        $partitions = Partition::getAllByChorale($choraleId);
        $partitionIds = array_column($partitions, 'id');
        $audiosParPartition = Audio::getByPartitionIds($partitionIds);

        $totalPartitions = count($partitions);
        $totalDossiers = count($dossiers);
        $totalAudios = 0;
        $partitionsAvecAudio = 0;
        foreach ($partitions as $partition) {
            $audios = $audiosParPartition[$partition['id']] ?? [];
            $totalAudios += count($audios);
            if (!empty($audios)) {
                $partitionsAvecAudio++;
            }
        }

        $stmt = db()->prepare(
            "SELECT d.id, d.nom, d.type, COUNT(p.id) AS nb_partitions
             FROM dossiers d
             LEFT JOIN partitions p ON p.dossier_id = d.id AND p.chorale_id = d.chorale_id
             WHERE d.chorale_id = ?
             GROUP BY d.id, d.nom, d.type
             ORDER BY nb_partitions DESC, d.nom ASC"
        );
        $stmt->execute([$choraleId]);
        $dossiersStats = $stmt->fetchAll();

        $stmt = db()->prepare(
            "SELECT p.id, p.titre, p.compositeur, p.date_ajout, d.nom AS dossier_nom,
                    COUNT(a.id) AS nb_audios
             FROM partitions p
             LEFT JOIN dossiers d ON d.id = p.dossier_id
             LEFT JOIN audios a ON a.partition_id = p.id
             WHERE p.chorale_id = ?
             GROUP BY p.id, p.titre, p.compositeur, p.date_ajout, d.nom
             ORDER BY p.date_ajout DESC
             LIMIT 6"
        );
        $stmt->execute([$choraleId]);
        $recentes = $stmt->fetchAll();

        $stmt = db()->prepare(
            "SELECT a.pupitre, a.fichier_path, a.date_ajout, p.titre, p.id AS partition_id
             FROM audios a
             INNER JOIN partitions p ON p.id = a.partition_id
             WHERE a.chorale_id = ?
             ORDER BY a.date_ajout DESC
             LIMIT 6"
        );
        $stmt->execute([$choraleId]);
        $audiosRecents = $stmt->fetchAll();

        if ($format === 'csv') {
            $filename = 'inventaire-documents-' . date('Y-m') . '.csv';
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo "\xEF\xBB\xBF";

            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Chorale', Chorale::getById($choraleId)['nom_chorale'] ?? '']);
            fputcsv($handle, ['Total partitions', $totalPartitions]);
            fputcsv($handle, ['Total dossiers', $totalDossiers]);
            fputcsv($handle, ['Total audios', $totalAudios]);
            fputcsv($handle, ['Partitions sonorisées', $partitionsAvecAudio]);
            fputcsv($handle, []);
            fputcsv($handle, ['Dossier', 'Type', 'Nb partitions']);
            foreach ($dossiersStats as $dossier) {
                fputcsv($handle, [
                    $dossier['nom'] ?? '',
                    $dossier['type'] ?? 'Autre',
                    (int)($dossier['nb_partitions'] ?? 0),
                ]);
            }
            fputcsv($handle, []);
            fputcsv($handle, ['Partition', 'Compositeur', 'Dossier', 'Nb audios', 'Date ajout']);
            foreach ($recentes as $partition) {
                fputcsv($handle, [
                    $partition['titre'] ?? '',
                    $partition['compositeur'] ?? '',
                    $partition['dossier_nom'] ?? '',
                    (int)($partition['nb_audios'] ?? 0),
                    $partition['date_ajout'] ?? '',
                ]);
            }

            fclose($handle);
            exit;
        }

        $this->view('bureau/documents', [
            'totalPartitions' => $totalPartitions,
            'totalDossiers' => $totalDossiers,
            'totalAudios' => $totalAudios,
            'partitionsAvecAudio' => $partitionsAvecAudio,
            'dossiersStats' => $dossiersStats,
            'recentes' => $recentes,
            'audiosRecents' => $audiosRecents,
        ]);
    }

    public function gamification()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $format = $_GET['format'] ?? '';

        $stmt = db()->prepare(
            "SELECT
                m.id,
                m.nom,
                m.prenom,
                m.pupitre,
                m.date_adhesion,
                COUNT(DISTINCT CASE WHEN pr.statut = 'present' THEN pr.evenement_id END) AS presences,
                COUNT(DISTINCT CASE WHEN f.type = 'cotisation' AND f.mois_concerne >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) THEN DATE_FORMAT(f.mois_concerne, '%Y-%m') END) AS mois_payes_6m
             FROM membres m
             LEFT JOIN presences pr ON pr.membre_id = m.id AND pr.chorale_id = ?
             LEFT JOIN finances f ON f.membre_id = m.id AND f.chorale_id = ?
             WHERE m.chorale_id = ? AND m.statut = 'actif'
             GROUP BY m.id, m.nom, m.prenom, m.pupitre, m.date_adhesion
             ORDER BY m.nom ASC, m.prenom ASC"
        );
        $stmt->execute([$choraleId, $choraleId, $choraleId]);
        $membres = $stmt->fetchAll();

        foreach ($membres as &$membre) {
            $anciennete = 0;
            if (!empty($membre['date_adhesion'])) {
                $joined = new \DateTime($membre['date_adhesion']);
                $now = new \DateTime('today');
                $anciennete = (int)$joined->diff($now)->format('%a');
            }

            $presences = (int)$membre['presences'];
            $moisPayes = (int)$membre['mois_payes_6m'];

            $membre['anciennete_jours'] = $anciennete;
            $membre['score'] = ($presences * 10) + ($moisPayes * 15) + (int)floor($anciennete / 30);
            $membre['badges'] = [];

            if ($presences >= 3) {
                $membre['badges'][] = 'Présence fidèle';
            }
            if ($moisPayes >= 3) {
                $membre['badges'][] = 'Cotisant régulier';
            }
            if ($anciennete >= 365) {
                $membre['badges'][] = 'Pilier de la chorale';
            }
            if (count($membre['badges']) >= 3) {
                $membre['badges'][] = 'Ambassadeur complet';
            }
        }
        unset($membre);

        usort($membres, static function ($left, $right) {
            return $right['score'] <=> $left['score'];
        });

        $topMembres = array_slice($membres, 0, 6);
        $badgesDistribues = 0;
        $membresAvecBadge = 0;
        $scoreTotal = 0;
        foreach ($membres as $membre) {
            $badgesDistribues += count($membre['badges']);
            $scoreTotal += (int)$membre['score'];
            if (!empty($membre['badges'])) {
                $membresAvecBadge++;
            }
        }

        $scoreMoyen = $membres ? round($scoreTotal / count($membres)) : 0;

        if ($format === 'csv') {
            $filename = 'classement-gamification-' . date('Y-m-d') . '.csv';
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo "\xEF\xBB\xBF";

            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Membre', 'Pupitre', 'Présences', 'Mois payés 6m', 'Ancienneté jours', 'Score', 'Badges']);
            foreach ($membres as $membre) {
                fputcsv($handle, [
                    trim(($membre['prenom'] ?? '') . ' ' . ($membre['nom'] ?? '')),
                    $membre['pupitre'] ?? '',
                    (int)($membre['presences'] ?? 0),
                    (int)($membre['mois_payes_6m'] ?? 0),
                    (int)($membre['anciennete_jours'] ?? 0),
                    (int)($membre['score'] ?? 0),
                    implode(' | ', $membre['badges'] ?? []),
                ]);
            }

            fclose($handle);
            exit;
        }

        $this->view('bureau/gamification', [
            'membres' => $membres,
            'topMembres' => $topMembres,
            'badgesDistribues' => $badgesDistribues,
            'membresAvecBadge' => $membresAvecBadge,
            'scoreMoyen' => $scoreMoyen,
            'membresActifs' => count($membres),
        ]);
    }

    public function communication()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        $stmt = db()->prepare("SELECT COUNT(*) c FROM annonces WHERE chorale_id = ?");
        $stmt->execute([$choraleId]);
        $totalAnnonces = (int)$stmt->fetch()['c'];

        $stmt = db()->prepare("SELECT COUNT(*) c FROM annonces WHERE chorale_id = ? AND date_publication >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute([$choraleId]);
        $annonces30j = (int)$stmt->fetch()['c'];

        $stmt = db()->prepare("SELECT COUNT(*) c FROM annonces WHERE chorale_id = ? AND epingle = 1");
        $stmt->execute([$choraleId]);
        $annoncesEpinglees = (int)$stmt->fetch()['c'];

        try {
            $stmt = db()->prepare("SELECT COUNT(*) c FROM notifications WHERE chorale_id = ? AND (membre_id IS NULL OR membre_id = ?) AND lue = 0");
            $stmt->execute([$choraleId, $user['id']]);
            $notificationsNonLues = (int)$stmt->fetch()['c'];
        } catch (\Throwable $e) {
            $notificationsNonLues = 0;
        }

        $stmt = db()->prepare("SELECT COUNT(*) c FROM membres WHERE chorale_id = ? AND statut = 'actif'");
        $stmt->execute([$choraleId]);
        $destinatairesActifs = (int)$stmt->fetch()['c'];

        $annonces = Annonce::getAllByChorale($choraleId);
        $annonces = array_slice($annonces, 0, 6);

        $notifications = Notification::getLatest($user['id'], 8);

        $stmt = db()->prepare("SELECT COUNT(*) c FROM evenements WHERE chorale_id = ? AND date_evenement >= CURDATE()");
        $stmt->execute([$choraleId]);
        $evenementsAVenir = (int)$stmt->fetch()['c'];

        $this->view('bureau/communication', [
            'totalAnnonces' => $totalAnnonces,
            'annonces30j' => $annonces30j,
            'annoncesEpinglees' => $annoncesEpinglees,
            'notificationsNonLues' => $notificationsNonLues,
            'destinatairesActifs' => $destinatairesActifs,
            'annonces' => $annonces,
            'notifications' => $notifications,
            'evenementsAVenir' => $evenementsAVenir,
        ]);
    }

    public function modules()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        $stmt = db()->prepare("SELECT COUNT(*) c FROM membres WHERE chorale_id = ? AND statut = 'actif'");
        $stmt->execute([$choraleId]);
        $membresActifs = (int)$stmt->fetch()['c'];

        $stmt = db()->prepare("SELECT COUNT(*) c FROM membres WHERE chorale_id = ? AND statut = 'inactif'");
        $stmt->execute([$choraleId]);
        $membresInactifs = (int)$stmt->fetch()['c'];

        $stmt = db()->prepare("SELECT pupitre, COUNT(*) c FROM membres WHERE chorale_id = ? AND statut = 'actif' GROUP BY pupitre ORDER BY c DESC, pupitre");
        $stmt->execute([$choraleId]);
        $repartitionPupitres = $stmt->fetchAll();

        $stmt = db()->prepare("SELECT COUNT(*) c FROM dossiers WHERE chorale_id = ?");
        $stmt->execute([$choraleId]);
        $nbDossiers = (int)$stmt->fetch()['c'];

        $stmt = db()->prepare("SELECT COUNT(*) c FROM partitions WHERE chorale_id = ?");
        $stmt->execute([$choraleId]);
        $nbPartitions = (int)$stmt->fetch()['c'];

        $stmt = db()->prepare("SELECT COUNT(*) c FROM audios WHERE chorale_id = ?");
        $stmt->execute([$choraleId]);
        $nbAudios = (int)$stmt->fetch()['c'];

        $stmt = db()->prepare("SELECT COUNT(*) c FROM evenements WHERE chorale_id = ? AND date_evenement >= CURDATE()");
        $stmt->execute([$choraleId]);
        $evenementsAVenir = (int)$stmt->fetch()['c'];

        $stmt = db()->prepare("SELECT COUNT(*) c FROM journal_activite WHERE chorale_id = ? AND date_action >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute([$choraleId]);
        $activiteRecente = (int)$stmt->fetch()['c'];

        $stmt = db()->prepare(
            "SELECT
                SUM(CASE WHEN type IN ('cotisation','don','autre_entree') THEN montant ELSE 0 END) AS entrees,
                SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END) AS depenses,
                COUNT(*) AS operations
             FROM finances
             WHERE chorale_id = ?
               AND DATE_FORMAT(date_operation, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')"
        );
        $stmt->execute([$choraleId]);
        $financesMois = $stmt->fetch() ?: [];

        $soldeMois = (float)($financesMois['entrees'] ?? 0) - (float)($financesMois['depenses'] ?? 0);

        $stmt = db()->prepare(
            "SELECT
                DATE_FORMAT(date_operation, '%Y-%m') AS mois,
                SUM(CASE WHEN type IN ('cotisation','don','autre_entree') THEN montant ELSE 0 END) AS entrees,
                SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END) AS depenses
             FROM finances
             WHERE chorale_id = ?
               AND date_operation >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
             GROUP BY DATE_FORMAT(date_operation, '%Y-%m')
             ORDER BY mois ASC"
        );
        $stmt->execute([$choraleId]);
        $evolutionFinances = $stmt->fetchAll();

        $stmt = db()->prepare(
            "SELECT id, titre, date_evenement
             FROM evenements
             WHERE chorale_id = ? AND date_evenement >= CURDATE()
             ORDER BY date_evenement ASC
             LIMIT 1"
        );
        $stmt->execute([$choraleId]);
        $prochainEvenement = $stmt->fetch() ?: null;

        $presenceStats = null;
        if ($prochainEvenement) {
            $presenceStats = Presence::getEventPresenceCounts((int)$prochainEvenement['id']);
        }

        $notificationsNonLues = 0;
        try {
            $stmt = db()->prepare("SELECT COUNT(*) c FROM notifications WHERE chorale_id = ? AND (membre_id IS NULL OR membre_id = ?) AND lue = 0");
            $stmt->execute([$choraleId, $user['id']]);
            $notificationsNonLues = (int)$stmt->fetch()['c'];
        } catch (\Throwable $e) {
            $notificationsNonLues = 0;
        }

        $stmt = db()->prepare("SELECT action, date_action FROM journal_activite WHERE chorale_id = ? ORDER BY date_action DESC LIMIT 6");
        $stmt->execute([$choraleId]);
        $journal = $stmt->fetchAll();

        $this->view('bureau/modules', [
            'membresActifs' => $membresActifs,
            'membresInactifs' => $membresInactifs,
            'repartitionPupitres' => $repartitionPupitres,
            'nbDossiers' => $nbDossiers,
            'nbPartitions' => $nbPartitions,
            'nbAudios' => $nbAudios,
            'evenementsAVenir' => $evenementsAVenir,
            'activiteRecente' => $activiteRecente,
            'financesMois' => $financesMois,
            'soldeMois' => $soldeMois,
            'evolutionFinances' => $evolutionFinances,
            'prochainEvenement' => $prochainEvenement,
            'presenceStats' => $presenceStats,
            'notificationsNonLues' => $notificationsNonLues,
            'journal' => $journal,
        ]);
    }

    public function anniversaires()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $hasBirthDate = db_column_exists('membres', 'date_naissance');
        $format = $_GET['format'] ?? '';

        $anniversaires = [];
        if ($hasBirthDate) {
            $stmt = db()->prepare(
                "SELECT id, nom, prenom, pupitre, date_naissance,
                        TIMESTAMPDIFF(YEAR, date_naissance, CURDATE()) AS age,
                        DATE_FORMAT(DATE_ADD(date_naissance, INTERVAL YEAR(CURDATE()) - YEAR(date_naissance) + (DATE_FORMAT(CURDATE(), '%m%d') > DATE_FORMAT(date_naissance, '%m%d')) YEAR), '%Y-%m-%d') AS prochain_anniversaire
                 FROM membres
                 WHERE chorale_id = ? AND statut = 'actif' AND date_naissance IS NOT NULL
                 ORDER BY prochain_anniversaire ASC, nom ASC, prenom ASC"
            );
            $stmt->execute([$choraleId]);
            $anniversaires = $stmt->fetchAll();
        }

        if ($format === 'csv') {
            $filename = 'anniversaires-' . date('Y-m-d') . '.csv';
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo "\xEF\xBB\xBF";

            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Membre', 'Pupitre', 'Date de naissance', 'Âge', 'Prochain anniversaire']);
            foreach ($anniversaires as $anniversaire) {
                fputcsv($handle, [
                    trim(($anniversaire['prenom'] ?? '') . ' ' . ($anniversaire['nom'] ?? '')),
                    $anniversaire['pupitre'] ?? '',
                    $anniversaire['date_naissance'] ?? '',
                    (int)($anniversaire['age'] ?? 0),
                    $anniversaire['prochain_anniversaire'] ?? '',
                ]);
            }

            fclose($handle);
            exit;
        }

        $this->view('bureau/anniversaires', [
            'hasBirthDate' => $hasBirthDate,
            'anniversaires' => $anniversaires,
        ]);
    }
}

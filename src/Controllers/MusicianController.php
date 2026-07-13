<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Partition;
use App\Models\Audio;
use App\Models\Membre;
use App\Models\JournalActivite;

class MusicianController extends Controller {
    public function __construct()
    {
        require_role(['musicien']);
    }

    public function dashboard()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        $stmt = db()->prepare("SELECT COUNT(*) FROM partitions WHERE chorale_id = ?");
        $stmt->execute([$choraleId]);
        $nbPartitions = (int)$stmt->fetchColumn();

        $stmt = db()->prepare("SELECT COUNT(*) FROM audios WHERE chorale_id = ?");
        $stmt->execute([$choraleId]);
        $nbAudios = (int)$stmt->fetchColumn();

        $stmt = db()->prepare("SELECT COUNT(*) FROM dossiers WHERE chorale_id = ?");
        $stmt->execute([$choraleId]);
        $nbDossiers = (int)$stmt->fetchColumn();

        $stmt = db()->prepare("SELECT p.*, COUNT(a.id) nb_audios FROM partitions p 
                               LEFT JOIN audios a ON a.partition_id = p.id 
                               WHERE p.chorale_id = ? 
                               GROUP BY p.id 
                               ORDER BY p.date_ajout DESC LIMIT 5");
        $stmt->execute([$choraleId]);
        $recentes = $stmt->fetchAll();

        $this->view('musicien/dashboard', [
            'nbPartitions' => $nbPartitions,
            'nbAudios' => $nbAudios,
            'nbDossiers' => $nbDossiers,
            'recentes' => $recentes
        ]);
    }

    public function bibliotheque()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        $dossiers = Partition::getDossiers($choraleId);
        $partitions = Partition::getAllByChorale($choraleId);

        $partitionIds = array_column($partitions, 'id');
        $audiosParPartition = Audio::getByPartitionIds($partitionIds);

        $openForm = $_GET['action'] ?? '';

        $this->view('musicien/bibliotheque', [
            'dossiers' => $dossiers,
            'partitions' => $partitions,
            'audiosParPartition' => $audiosParPartition,
            'openForm' => $openForm,
            'success' => flash_get()['message'] ?? null,
            'errors' => []
        ]);
    }

    public function handleLibraryPost()
    {
        csrf_check();
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $action = $_POST['form_action'] ?? '';

        $errors = [];
        $success = null;

        try {
            if ($action === 'creer_dossier') {
                $nom = trim($_POST['nom'] ?? '');
                $type = $_POST['type'] ?? 'Autre';
                if ($nom === '') throw new \RuntimeException('Le nom du dossier est requis.');
                Partition::createDossier($choraleId, $nom, $type);
                $success = 'Dossier créé avec succès.';
            }

            if ($action === 'ajouter_partition') {
                $titre = trim($_POST['titre'] ?? '');
                $compositeur = trim($_POST['compositeur'] ?? '');
                $dossierId = $_POST['dossier_id'] ?: null;
                $lienExterne = trim($_POST['lien_externe'] ?? '');
                $notes = trim($_POST['notes'] ?? '');
                if ($titre === '') throw new \RuntimeException('Le titre de la partition est requis.');

                $fichierPath = null;
                if (!empty($_FILES['fichier_pdf']['name'])) {
                    $fichierPath = handle_upload($_FILES['fichier_pdf'], UPLOAD_DIR_PARTITIONS, ['pdf']);
                }

                $partitionId = Partition::create([
                    'chorale_id' => $choraleId,
                    'dossier_id' => $dossierId,
                    'titre' => $titre,
                    'compositeur' => $compositeur,
                    'fichier_path' => $fichierPath,
                    'lien_externe' => $lienExterne,
                    'notes' => $notes,
                    'ajoute_par' => $user['id']
                ]);

                // Audios multiples
                if (!empty($_FILES['audios']['name'][0])) {
                    $pupitresAudio = $_POST['audio_pupitre'] ?? [];
                    foreach ($_FILES['audios']['name'] as $i => $name) {
                        if ($name === '') continue;
                        $fileArr = [
                            'name' => $_FILES['audios']['name'][$i],
                            'type' => $_FILES['audios']['type'][$i],
                            'tmp_name' => $_FILES['audios']['tmp_name'][$i],
                            'error' => $_FILES['audios']['error'][$i],
                            'size' => $_FILES['audios']['size'][$i],
                        ];
                        $audioPath = handle_upload($fileArr, UPLOAD_DIR_AUDIOS, ['mp3', 'wav', 'ogg', 'm4a']);
                        $pupitre = $pupitresAudio[$i] ?? 'Ensemble';
                        
                        Audio::create([
                            'chorale_id' => $choraleId,
                            'partition_id' => $partitionId,
                            'pupitre' => $pupitre,
                            'fichier_path' => $audioPath
                        ]);
                    }
                }
                JournalActivite::log($choraleId, $user['id'], "A ajouté la partition « $titre »");
                $success = 'Partition ajoutée avec succès.';
            }

            if ($action === 'supprimer_partition') {
                $id = (int)$_POST['partition_id'];
                $p = Partition::getById($id, $choraleId);
                if ($p) {
                    Partition::delete($id, $choraleId);
                    JournalActivite::log($choraleId, $user['id'], "A supprimé la partition « {$p['titre']} »");
                    $success = 'Partition supprimée.';
                }
            }

            if ($action === 'ajouter_audio') {
                $partitionId = (int)$_POST['partition_id'];
                $pupitre = $_POST['pupitre'] ?? 'Ensemble';
                if (!empty($_FILES['audio_fichier']['name'])) {
                    $audioPath = handle_upload($_FILES['audio_fichier'], UPLOAD_DIR_AUDIOS, ['mp3', 'wav', 'ogg', 'm4a']);
                    Audio::create([
                        'chorale_id' => $choraleId,
                        'partition_id' => $partitionId,
                        'pupitre' => $pupitre,
                        'fichier_path' => $audioPath
                    ]);
                    $success = 'Fichier audio ajouté.';
                }
            }
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $dossiers = Partition::getDossiers($choraleId);
        $partitions = Partition::getAllByChorale($choraleId);
        $partitionIds = array_column($partitions, 'id');
        $audiosParPartition = Audio::getByPartitionIds($partitionIds);

        $this->view('musicien/bibliotheque', [
            'dossiers' => $dossiers,
            'partitions' => $partitions,
            'audiosParPartition' => $audiosParPartition,
            'openForm' => '',
            'success' => $success,
            'errors' => $errors
        ]);
    }

    public function pupitres()
    {
        $user = current_user();
        $choraleId = $user['chorale_id'];

        $partitions = Partition::getAllByChorale($choraleId);
        $partitionId = (int)($_GET['partition'] ?? ($partitions[0]['id'] ?? 0));

        $membres = Membre::getAllByChorale($choraleId);
        // Filtrer pour ne garder que les choristes actifs de rôle "membre"
        $membres = array_filter($membres, fn($m) => $m['statut'] === 'actif' && $m['role'] === 'membre');

        $validations = [];
        if ($partitionId) {
            $stmt = db()->prepare('SELECT membre_id, niveau FROM pupitre_validations WHERE partition_id = ?');
            $stmt->execute([$partitionId]);
            foreach ($stmt->fetchAll() as $v) { 
                $validations[$v['membre_id']] = $v['niveau']; 
            }
        }

        $this->view('musicien/pupitres', [
            'partitions' => $partitions,
            'partitionId' => $partitionId,
            'membres' => $membres,
            'validations' => $validations
        ]);
    }

    public function savePupitreValidation()
    {
        csrf_check();
        $user = current_user();
        $choraleId = $user['chorale_id'];
        $partitionId = (int)$_POST['partition_id'];
        $membreId = (int)$_POST['membre_id'];
        $niveau = $_POST['niveau'] === 'maitrise' ? 'maitrise' : 'en_cours';

        db()->prepare(
            'INSERT INTO pupitre_validations (chorale_id, partition_id, membre_id, valide_par, niveau)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE niveau = VALUES(niveau), valide_par = VALUES(valide_par), date_validation = NOW()'
        )->execute([$choraleId, $partitionId, $membreId, $user['id'], $niveau]);

        flash_set('success', 'Validation enregistrée.');
        $this->redirect('musicien/pupitres?partition=' . $partitionId);
    }
}

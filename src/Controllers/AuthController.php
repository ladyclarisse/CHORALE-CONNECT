<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Membre;
use App\Models\Chorale;
use App\Models\JournalActivite;

class AuthController extends Controller {
    public function loginForm()
    {
        if (is_logged_in()) {
            $this->redirect('index.php');
        }
        $chorales = Chorale::getAll();
        $this->view('auth/login', [
            'error' => null,
            'chorales' => $chorales,
            'form_data' => [
                'chorale_id' => (int)($_GET['chorale_id'] ?? 0),
            ],
        ]);
    }

    public function login()
    {
        if (is_logged_in()) {
            $this->redirect('index.php');
        }

        csrf_check();
        $chorales = Chorale::getAll();
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';
        $choraleId = (int)($_POST['chorale_id'] ?? 0);

        if ($login === '' || $password === '' || $choraleId <= 0) {
            $this->view('auth/login', [
                'error' => 'Veuillez choisir votre chorale, puis renseigner votre identifiant et votre mot de passe.',
                'chorales' => $chorales,
                'form_data' => ['chorale_id' => $choraleId],
            ]);
            return;
        }

        $membre = attempt_login($login, $password, $choraleId);
        if ($membre) {
            login_user($membre);
            $this->redirect('index.php');
        } else {
            $this->view('auth/login', [
                'error' => 'Identifiant, mot de passe ou chorale incorrects.',
                'chorales' => $chorales,
                'form_data' => ['chorale_id' => $choraleId],
            ]);
        }
    }

    public function registerForm()
    {
        if (is_logged_in()) {
            $this->redirect('index.php');
        }
        $chorales = Chorale::getAll();
        $this->view('auth/register', [
            'chorales' => $chorales,
            'error' => null,
            'success' => null,
            'form_data' => []
        ]);
    }

    public function register()
    {
        if (is_logged_in()) {
            $this->redirect('index.php');
        }

        csrf_check();
        $chorales = Chorale::getAll();

        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $dateNaissance = $_POST['date_naissance'] ?? null;
        $telephone = trim($_POST['telephone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? 'membre');
        $pupitre = trim($_POST['pupitre'] ?? 'Autre');
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        $choraleSelect = $_POST['chorale_select'] ?? '1';
        $nouvelleChoraleNom = trim($_POST['nouvelle_chorale_nom'] ?? '');

        try {
            if ($nom === '' || $prenom === '' || $login === '' || $password === '') {
                throw new \RuntimeException("Les champs Prénom, Nom, Identifiant et Mot de passe sont obligatoires.");
            }
            if (strlen($password) < 6) {
                throw new \RuntimeException("Le mot de passe doit contenir au moins 6 caractères.");
            }

            // Déterminer le chorale_id
            $choraleId = 0;
            if ($choraleSelect === 'new') {
                if ($nouvelleChoraleNom === '') {
                    throw new \RuntimeException("Veuillez saisir le nom de la nouvelle chorale.");
                }
                $choraleId = Chorale::create($nouvelleChoraleNom);
                JournalActivite::log($choraleId, null, "Création de la chorale : " . $nouvelleChoraleNom);
            } else {
                $choraleId = (int)$choraleSelect;
                $chorale = Chorale::getById($choraleId);
                if (!$chorale) {
                    throw new \RuntimeException("La chorale sélectionnée n'existe pas.");
                }
            }

            // Vérifier si le login est déjà pris dans cette chorale
            if (Membre::loginExists($login, $choraleId)) {
                throw new \RuntimeException("Cet identifiant est déjà utilisé dans cette chorale.");
            }

            // Créer le membre
            $membreId = Membre::create([
                'chorale_id' => $choraleId,
                'nom' => $nom,
                'prenom' => $prenom,
                'date_naissance' => $dateNaissance,
                'telephone' => $telephone,
                'email' => $email,
                'role' => $role,
                'pupitre' => $pupitre,
                'login' => $login,
                'password' => $password
            ]);

            JournalActivite::log($choraleId, $membreId, "Inscription réussie du compte ($login) en tant que " . $role);

            flash_set('success', "Inscription réussie ! Vous pouvez maintenant vous connecter.");
            $this->redirect('auth/login?chorale_id=' . $choraleId);
        } catch (\Throwable $e) {
            $this->view('auth/register', [
                'chorales' => $chorales,
                'error' => $e->getMessage(),
                'success' => null,
                'form_data' => $_POST
            ]);
        }
    }

    public function logout()
    {
        logout_user();
        $this->redirect('auth/login');
    }
}

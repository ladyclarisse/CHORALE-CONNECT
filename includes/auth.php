<?php
/**
 * includes/auth.php
 * Authentification par session (login/mot de passe créés par le bureau,
 * pas d'email externe requis — conforme au cahier des charges).
 */
require_once __DIR__ . '/../config/config.php';

function start_session_safe(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function current_user(): ?array
{
    start_session_safe();
    return $_SESSION['user'] ?? null;
}

function current_chorale(): ?array
{
    $user = current_user();
    if (!$user || empty($user['chorale_id'])) {
        return null;
    }

    static $cache = [];
    $choraleId = (int)$user['chorale_id'];
    if (array_key_exists($choraleId, $cache)) {
        return $cache[$choraleId];
    }

    try {
        $stmt = db()->prepare('SELECT * FROM chorales WHERE id = ? LIMIT 1');
        $stmt->execute([$choraleId]);
        $cache[$choraleId] = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        $cache[$choraleId] = null;
    }

    return $cache[$choraleId];
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . base_url('auth/login'));
        exit;
    }
}

/**
 * Vérifie que l'utilisateur connecté a l'un des rôles autorisés.
 * @param string[] $roles
 */
function require_role(array $roles): void
{
    require_login();
    $user = current_user();
    if (!in_array($user['role'], $roles, true) && empty($user['is_super_admin'])) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:3rem;text-align:center;">
              <h1 style="color:#7C3AED;">Accès refusé</h1>
              <p>Vous n\'avez pas les droits nécessaires pour accéder à cette page.</p>
              <a href="' . base_url('index.php') . '">&larr; Retour au tableau de bord</a>
             </div>');
    }
}

function attempt_login(string $login, string $password, ?int $choraleId = null): ?array
{
    if ($choraleId) {
        $stmt = db()->prepare('SELECT * FROM membres WHERE login = ? AND chorale_id = ? AND statut = "actif" LIMIT 1');
        $stmt->execute([$login, $choraleId]);
    } else {
        $stmt = db()->prepare('SELECT * FROM membres WHERE login = ? AND statut = "actif" LIMIT 1');
        $stmt->execute([$login]);
    }
    $membre = $stmt->fetch();

    if ($membre && password_verify($password, $membre['password_hash'])) {
        db()->prepare('UPDATE membres SET derniere_connexion = NOW() WHERE id = ?')->execute([$membre['id']]);
        log_activity($membre['chorale_id'], $membre['id'], 'Connexion réussie');
        unset($membre['password_hash']);
        return $membre;
    }
    return null;
}

function login_user(array $membre): void
{
    start_session_safe();
    session_regenerate_id(true);
    $_SESSION['user'] = $membre;
}

function logout_user(): void
{
    start_session_safe();
    if (isset($_SESSION['user'])) {
        log_activity($_SESSION['user']['chorale_id'], $_SESSION['user']['id'], 'Déconnexion');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path']);
    }
    session_destroy();
}

function log_activity(int $choraleId, ?int $membreId, string $action): void
{
    try {
        db()->prepare('INSERT INTO journal_activite (chorale_id, membre_id, action) VALUES (?, ?, ?)')
            ->execute([$choraleId, $membreId, $action]);
    } catch (Throwable $e) { /* silencieux : le log ne doit jamais bloquer l'app */ }
}

/**
 * Construit une URL relative à la racine de l'application, quel que soit
 * le sous-dossier d'installation (utile en hébergement local).
 */
function base_url(string $path = ''): string
{
    static $root = null;
    if ($root === null) {
        // Utilise SCRIPT_NAME qui contient le chemin relatif propre
        // ex: /chorale-connect/index.php → /chorale-connect/
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $root = rtrim(dirname($scriptName), '/') . '/';
    }
    return $root . ltrim($path, '/');
}

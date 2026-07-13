<?php
/**
 * config/config.php
 * Configuration centrale de ChoraleConnect.
 * Adaptez les constantes DB_* à votre environnement local
 * (XAMPP : utilisateur "root", mot de passe vide par défaut).
 */

// ---- Base de données ----
define('DB_HOST', getenv('CHORALE_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('CHORALE_DB_NAME') ?: 'chorale_connect');
define('DB_USER', getenv('CHORALE_DB_USER') ?: 'root');
define('DB_PASS', getenv('CHORALE_DB_PASS') ?: '');
define('DB_PORT', getenv('CHORALE_DB_PORT') ?: '3306');

// ---- Application ----
define('APP_NAME', 'ChoraleConnect');
define('APP_URL', ''); // laissez vide pour une détection automatique en local
define('UPLOAD_DIR_PARTITIONS', __DIR__ . '/../uploads/partitions/');
define('UPLOAD_DIR_AUDIOS', __DIR__ . '/../uploads/audios/');
define('UPLOAD_DIR_AVATARS', __DIR__ . '/../uploads/avatars/');
define('MAX_UPLOAD_SIZE_MB', 64);

// ---- Sécurité session ----
define('SESSION_NAME', 'choraleconnect_sid');
define('SESSION_LIFETIME', 60 * 60 * 8); // 8h

// Affichage des erreurs : mettre à 0 en production
define('APP_DEBUG', true);
if (APP_DEBUG) {
  ini_set('display_errors', 1);
  error_reporting(E_ALL);
} else {
  ini_set('display_errors', 0);
  error_reporting(0);
}

date_default_timezone_set('Africa/Lome');

/**
 * Connexion PDO partagée (singleton simple).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Connexion à la base de données impossible. Vérifiez que MySQL est démarré (XAMPP/Laragon) '
                . 'et que la base "' . DB_NAME . '" existe (voir sql/schema.sql). Détail technique : ' . $e->getMessage());
        }
    }
    return $pdo;
}

// ---- Autoloader pour le namespace App ----
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/../src/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

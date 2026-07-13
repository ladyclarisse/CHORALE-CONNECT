<?php
/**
 * includes/functions.php
 * Fonctions utilitaires réutilisées par les différents modules.
 */
require_once __DIR__ . '/auth.php';

function e(?string $str): string
{
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function format_montant(float $montant, string $devise = 'FCFA'): string
{
    return number_format($montant, 0, ',', ' ') . ' ' . $devise;
}

function format_date_fr(?string $date, bool $withTime = false): string
{
    if (!$date) return '—';
    $ts = strtotime($date);
    $fmt = $withTime ? 'd/m/Y à H:i' : 'd/m/Y';
    return date($fmt, $ts);
}

const MOIS_FR = [1=>'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

function mois_annee_fr(?string $date): string
{
    if (!$date) return '—';
    $ts = strtotime($date);
    return MOIS_FR[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Calcule le statut de cotisation d'un membre pour le mois en cours :
 * "a_jour" si une cotisation existe pour le mois courant, sinon "en_retard".
 */
function statut_cotisation(int $membreId): array
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) AS nb FROM finances
         WHERE membre_id = ? AND type = 'cotisation'
         AND DATE_FORMAT(mois_concerne, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')"
    );
    $stmt->execute([$membreId]);
    $aJour = (int)$stmt->fetch()['nb'] > 0;

    $stmt2 = db()->prepare(
        "SELECT COUNT(*) AS nb_mois FROM finances
         WHERE membre_id = ? AND type = 'cotisation'
         AND mois_concerne >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)"
    );
    $stmt2->execute([$membreId]);
    $moisPayes = (int)$stmt2->fetch()['nb_mois'];

    return [
        'a_jour'      => $aJour,
        'label'       => $aJour ? 'À jour' : 'En retard',
        'mois_payes_6m' => $moisPayes,
    ];
}

/**
 * Gère un upload de fichier de façon sécurisée (extension + taille).
 * Retourne le nom de fichier stocké, ou lève une exception.
 */
function handle_upload(array $file, string $destDir, array $allowedExt): string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $message = match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Fichier trop volumineux pour le serveur (limite PHP actuelle).",
            UPLOAD_ERR_PARTIAL => "Le fichier a été envoyé partiellement.",
            UPLOAD_ERR_NO_FILE => "Aucun fichier n'a été envoyé.",
            UPLOAD_ERR_NO_TMP_DIR => "Le dossier temporaire PHP est introuvable.",
            UPLOAD_ERR_CANT_WRITE => "Impossible d'écrire le fichier sur le serveur.",
            UPLOAD_ERR_EXTENSION => "Une extension PHP a bloqué l'envoi du fichier.",
            default => "Erreur lors de l'envoi du fichier (code {$code}).",
        };
        throw new RuntimeException($message);
    }
    if ($file['size'] > MAX_UPLOAD_SIZE_MB * 1024 * 1024) {
        throw new RuntimeException('Fichier trop volumineux (max ' . MAX_UPLOAD_SIZE_MB . ' Mo).');
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException('Type de fichier non autorisé (.' . $ext . '). Formats acceptés : ' . implode(', ', $allowedExt));
    }
    if (!is_dir($destDir)) {
        mkdir($destDir, 0775, true);
    }
    $safeName = bin2hex(random_bytes(8)) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
    $destPath = rtrim($destDir, '/') . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException("Impossible d'enregistrer le fichier sur le serveur.");
    }
    return $safeName;
}

/** Génère des initiales pour un avatar de secours (pas de photo). */
function initiales(string $prenom, string $nom): string
{
    if (function_exists('mb_strtoupper')) {
        return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
    }
    return strtoupper(substr($prenom, 0, 1) . substr($nom, 0, 1));
}

/** Libellé + couleur Tailwind pour un statut d'événement */
function badge_type_evenement(string $type): array
{
    return match ($type) {
        'Messe'   => ['bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'icon' => 'fa-church'],
        'Concert' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'icon' => 'fa-music'],
        default   => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'icon' => 'fa-people-arrows'],
    };
}

function flash_set(string $type, string $message): void
{
    start_session_safe();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    start_session_safe();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    start_session_safe();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check(): void
{
    start_session_safe();
    $sent = $_POST['csrf_token'] ?? '';
    if (!$sent || !hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(400);
        die('Session expirée ou requête invalide. Merci de recharger la page et réessayer.');
    }
}

function db_column_exists(string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $stmt = db()->prepare(
            "SELECT COUNT(*) c
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = ?
               AND column_name = ?"
        );
        $stmt->execute([$table, $column]);
        $cache[$key] = (int)$stmt->fetch()['c'] > 0;
    } catch (Throwable $e) {
        $cache[$key] = false;
    }

    return $cache[$key];
}

/**
 * Génère un lien de navigation pour la sidebar (utilisé par includes/sidebar.php,
 * lui-même inclus deux fois par page : version desktop + overlay mobile).
 * Déclarée ici (chargé une seule fois via require_once) pour éviter toute
 * redéclaration de fonction.
 */
function nav_item(string $href, string $icon, string $label, string $active, string $key): string
{
    $isActive = $active === $key;
    $classes = $isActive ? 'active' : 'text-white/70 hover:bg-white/5 hover:text-white';
    return '<a href="' . base_url($href) . '" class="cc-nav-item ' . $classes . '"' . ($isActive ? ' aria-current="page"' : '') . '>
        <i class="fa-solid ' . $icon . ' w-5 text-center text-sm"></i>
        <span class="cc-sidebar-label text-sm font-medium">' . e($label) . '</span>
    </a>';
}

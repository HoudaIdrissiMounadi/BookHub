<?php
/**
 * BookHub Pro - Configuration
 */

// Environnement
define('ENV', 'development'); // 'development' ou 'production'

if (ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/error.log');
}

// Base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'bibliotheque');
define('DB_USER', 'root');
define('DB_PASS', '');

// Chemins et URLs
define('APP_NAME', 'BookHub Pro');
define('APP_URL', 'http://localhost');
define('UPLOADS_PATH', __DIR__ . '/../uploads/');
define('UPLOADS_URL', '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 Mo

// Sécurité Session
define('SESSION_LIFETIME', 1800); // 30 min
define('CSRF_TOKEN_NAME', 'csrf_token');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Strict');
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }

    session_start();
}

// Régénération de l'ID de session
if (!isset($_SESSION['last_regeneration'])) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > SESSION_LIFETIME) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// Token CSRF
if (empty($_SESSION[CSRF_TOKEN_NAME])) {
    $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
}

function verify_csrf_token($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

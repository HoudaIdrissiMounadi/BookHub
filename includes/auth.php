<?php
/**
 * BookHub Pro - Auth Helpers
 */

require_once __DIR__ . '/config.php';

/**
 * Vérifie si l'utilisateur est connecté.
 */
function is_logged_in() {
    return isset($_SESSION['membre_id']);
}

/**
 * Vérifie si l'utilisateur est admin.
 */
function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Redirige vers la page de connexion si l'utilisateur n'est pas connecté.
 */
function redirect_if_not_logged_in() {
    if (!is_logged_in()) {
        header('Location: /public/login.php');
        exit;
    }
}

/**
 * Redirige si non connecté.
 */
function require_login() {
    redirect_if_not_logged_in();
}

/**
 * Redirige si non admin.
 */
function require_admin() {
    redirect_if_not_logged_in();
    if (!is_admin()) {
        header('Location: /index.php');
        exit;
    }
}

/**
 * Gère le cookie "Remember Me".
 */
function set_remember_me($membre_id) {
    $token = bin2hex(random_bytes(32));
    setcookie('remember_me', $membre_id . ':' . $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
    // En production, stocker le token hashé en DB
}

/**
 * Détruit la session et le cookie.
 */
function logout() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    setcookie('remember_me', '', time() - 3600, '/');
    session_destroy();
}

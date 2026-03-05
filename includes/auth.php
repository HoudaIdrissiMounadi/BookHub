<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Identifiants admin codés en dur pour cet exercice
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');

/**
 * Vérifie si l'utilisateur est connecté en tant qu'administrateur.
 */
function is_logged_in() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Redirige vers la page de connexion si l'utilisateur n'est pas connecté.
 */
function redirect_if_not_logged_in() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
?>

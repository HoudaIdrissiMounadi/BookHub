<?php
/**
 * BookHub Pro - Authentification Membres
 */

require_once __DIR__ . '/db.php';

/**
 * Enregistre un nouveau membre.
 */
function register_membre($pdo, $data) {
    $errors = [];

    // Validation
    if (empty($data['nom'])) $errors[] = "Le nom est obligatoire.";
    if (empty($data['prenom'])) $errors[] = "Le prénom est obligatoire.";

    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Un email valide est obligatoire.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM membres WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            $errors[] = "Cet email est déjà utilisé.";
        }
    }

    $password = $data['mot_de_passe'] ?? '';
    if (strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[0-9]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères, une majuscule et un chiffre.";
    }

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }

    // Hashage
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {
        $sql = "INSERT INTO membres (nom, prenom, email, telephone, mot_de_passe) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['nom'],
            $data['prenom'],
            $data['email'],
            $data['telephone'] ?? null,
            $hashed_password
        ]);
        return ['success' => true, 'id' => $pdo->lastInsertId()];
    } catch (\PDOException $e) {
        return ['success' => false, 'errors' => ["Erreur lors de l'inscription."]];
    }
}

/**
 * Connecte un membre.
 */
function login_membre($pdo, $email, $password) {
    // Protection brute-force (5 tentatives / 15 min en session)
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['last_attempt_time'] = time();
    }

    if ($_SESSION['login_attempts'] >= 5 && (time() - $_SESSION['last_attempt_time'] < 900)) {
        return false; // Trop de tentatives
    }

    $stmt = $pdo->prepare("SELECT * FROM membres WHERE email = ? AND actif = 1");
    $stmt->execute([$email]);
    $membre = $stmt->fetch();

    if ($membre && password_verify($password, $membre['mot_de_passe'])) {
        // Succès
        $_SESSION['membre_id'] = $membre['id'];
        $_SESSION['membre_nom'] = $membre['nom'] . ' ' . $membre['prenom'];

        // Reset tentatives
        $_SESSION['login_attempts'] = 0;
        return true;
    }

    // Échec
    $_SESSION['login_attempts']++;
    $_SESSION['last_attempt_time'] = time();
    return false;
}

/**
 * Vérifie si le membre est connecté.
 */
function is_membre_logged_in() {
    return isset($_SESSION['membre_id']);
}

/**
 * Redirige vers login.php si le membre n'est pas connecté.
 */
function require_membre_login() {
    if (!is_membre_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Déconnecte le membre.
 */
function logout_membre() {
    unset($_SESSION['membre_id']);
    unset($_SESSION['membre_nom']);
    // On ne détruit pas toute la session car l'admin pourrait être connecté
}

/**
 * Met à jour le profil du membre.
 */
function update_profil_membre($pdo, $membre_id, $data) {
    try {
        // Si changement de mot de passe
        if (!empty($data['nouveau_mot_de_passe'])) {
            // Vérifier l'ancien
            $stmt = $pdo->prepare("SELECT mot_de_passe FROM membres WHERE id = ?");
            $stmt->execute([$membre_id]);
            $current_pass = $stmt->fetchColumn();

            if (!password_verify($data['ancien_mot_de_passe'], $current_pass)) {
                return ['success' => false, 'error' => "Ancien mot de passe incorrect."];
            }

            $hashed = password_hash($data['nouveau_mot_de_passe'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE membres SET nom = ?, telephone = ?, mot_de_passe = ? WHERE id = ?");
            $stmt->execute([$data['nom'], $data['telephone'], $hashed, $membre_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE membres SET nom = ?, telephone = ? WHERE id = ?");
            $stmt->execute([$data['nom'], $data['telephone'], $membre_id]);
        }
        return ['success' => true];
    } catch (\PDOException $e) {
        return ['success' => false, 'error' => "Erreur lors de la mise à jour."];
    }
}

/**
 * Génère un token de réinitialisation.
 */
function send_reset_email($pdo, $email) {
    $stmt = $pdo->prepare("SELECT id FROM membres WHERE email = ?");
    $stmt->execute([$email]);
    if (!$stmt->fetch()) return false;

    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

    $stmt = $pdo->prepare("UPDATE membres SET reset_token = ?, reset_token_expires = ? WHERE email = ?");
    return $stmt->execute([$token, $expires, $email]);
    // En situation réelle, envoyer l'email ici
}

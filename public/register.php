<?php
/**
 * BookHub Pro - Inscription
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_membre.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) die("CSRF invalid");

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (strlen($username) < 3) $errors['username'] = "Pseudo trop court.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "Email invalide.";
    if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors['password'] = "Mot de passe non sécurisé.";
    }
    if ($password !== $confirm_password) $errors['confirm_password'] = "Les mots de passe ne correspondent pas.";

    if (empty($errors)) {
        // Découper le pseudo en nom/prenom pour la structure existante
        $parts = explode(' ', $username, 2);
        $prenom = $parts[0];
        $nom = $parts[1] ?? ' ';

        $res = register_membre($pdo, [
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'mot_de_passe' => $password
        ]);

        if ($res['success']) {
            $_SESSION['flash'] = "Inscription réussie ! Connectez-vous.";
            header('Location: /public/login.php');
            exit;
        } else {
            $errors['general'] = $res['errors'][0];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription - BookHub Pro</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="public-body">
    <div class="container animate-up">
        <div class="glass-card form-container">
            <h1 class="font-title" style="text-align: center; margin-bottom: 2rem;">Rejoignez l'aventure</h1>

            <form action="register.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">

                <div class="form-group">
                    <label>Pseudo</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($username ?? ''); ?>" required>
                    <?php if(isset($errors['username'])): ?><small class="retard"><?php echo $errors['username']; ?></small><?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                    <?php if(isset($errors['email'])): ?><small class="retard"><?php echo $errors['email']; ?></small><?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" required>
                    <?php if(isset($errors['password'])): ?><small class="retard"><?php echo $errors['password']; ?></small><?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Confirmer le mot de passe</label>
                    <input type="password" name="confirm_password" required>
                    <?php if(isset($errors['confirm_password'])): ?><small class="retard"><?php echo $errors['confirm_password']; ?></small><?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">S'inscrire</button>
            </form>

            <p style="text-align: center; margin-top: 2rem; color: var(--text-muted);">
                Déjà membre ? <a href="login.php" style="color: var(--primary);">Connectez-vous</a>
            </p>
        </div>
    </div>
</body>
</html>

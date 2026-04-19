<?php
require_once '../includes/auth.php';

$error = '';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username === ADMIN_USER && $password === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: index.php');
        exit;
    } else {
        $error = "Identifiants invalides.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Admin - BookHub</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-body">
    <div class="login-card">
        <div style="text-align: center; margin-bottom: 20px;">
            <div class="logo" style="justify-content: center; font-size: 2.5rem; margin-bottom: 10px; color: var(--primary);">
                <i class="fas fa-book-open"></i>
            </div>
            <h1 class="font-title">BookHub Admin</h1>
            <p style="color: var(--text-muted);">Bienvenue ! Veuillez vous connecter.</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(255, 118, 117, 0.1); color: var(--danger); padding: 12px; border-radius: var(--radius-sm); margin-bottom: 20px; text-align: center; font-size: 0.9rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="username">Nom d'utilisateur</label>
                <div style="position: relative;">
                    <i class="fas fa-user" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                    <input type="text" id="username" name="username" required style="padding-left: 40px;">
                </div>
            </div>
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <div style="position: relative;">
                    <i class="fas fa-lock" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                    <input type="password" id="password" name="password" required style="padding-left: 40px;">
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 10px;">
                Se connecter
            </button>
            <div style="text-align: center; margin-top: 25px;">
                <a href="../index.php" style="color: var(--text-muted); font-size: 0.9rem;">
                    <i class="fas fa-arrow-left"></i> Retour à l'accueil
                </a>
            </div>
        </form>
    </div>
</body>
</html>

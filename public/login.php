<?php
/**
 * BookHub Pro - Connexion
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/auth_membre.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) die("CSRF invalid");

    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    if (login_membre($pdo, $email, $password)) {
        // Le rôle doit être récupéré car login_membre ne le met pas en session (on peut l'améliorer ou le faire ici)
        $stmt = $pdo->prepare("SELECT role FROM membres WHERE id = ?");
        $stmt->execute([$_SESSION['membre_id']]);
        $_SESSION['role'] = $stmt->fetchColumn();

        if ($remember) {
            set_remember_me($_SESSION['membre_id']);
        }

        if ($_SESSION['role'] === 'admin') {
            header('Location: /admin');
        } else {
            header('Location: /catalogue');
        }
        exit;
    } else {
        $error = "Identifiants incorrects ou trop de tentatives.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - BookHub Pro</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="public-body">
    <div class="container animate-up">
        <div class="glass-card form-container">
            <h1 class="font-title" style="text-align: center; margin-bottom: 2rem;">Heureux de vous revoir</h1>

            <?php if(isset($_SESSION['flash'])): ?>
                <div class="alert success"><?php echo $_SESSION['flash']; unset($_SESSION['flash']); ?></div>
            <?php endif; ?>
            <?php if($error): ?><div class="alert error"><?php echo $error; ?></div><?php endif; ?>

            <form action="login.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>

                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" required>
                </div>

                <div class="form-group" style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" name="remember" id="remember" style="width: auto;">
                    <label for="remember" style="margin-bottom: 0;">Se souvenir de moi</label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Se connecter</button>
            </form>

            <p style="text-align: center; margin-top: 2rem; color: var(--text-muted);">
                Pas encore de compte ? <a href="register.php" style="color: var(--primary);">Inscrivez-vous</a>
            </p>
        </div>
    </div>
</body>
</html>

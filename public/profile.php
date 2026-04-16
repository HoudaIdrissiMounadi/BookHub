<?php
/**
 * BookHub Pro - Profil Utilisateur
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

require_login();

$user_id = $_SESSION['membre_id'];
$message = '';
$error = '';

// Récupérer infos user
$stmt = $pdo->prepare("SELECT * FROM membres WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) die("CSRF invalid");

    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $username = trim($_POST['username']);
                $bio = trim($_POST['bio']);
                $email = trim($_POST['email']);

                // Vérif email unique si changé
                if ($email !== $user['email']) {
                    $chk = $pdo->prepare("SELECT id FROM membres WHERE email = ? AND id != ?");
                    $chk->execute([$email, $user_id]);
                    if ($chk->fetch()) {
                        $error = "Cet email est déjà utilisé.";
                        break;
                    }
                }

                $stmt = $pdo->prepare("UPDATE membres SET prenom = ?, bio = ?, email = ? WHERE id = ?");
                if ($stmt->execute([$username, $bio, $email, $user_id])) {
                    $message = "Profil mis à jour.";
                    // Rafraîchir
                    $stmt = $pdo->prepare("SELECT * FROM membres WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $user = $stmt->fetch();
                }
                break;

            case 'upload_avatar':
                if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
                    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
                        $path = __DIR__ . '/../uploads/avatars/' . $filename;

                        if (!is_dir(__DIR__ . '/../uploads/avatars/')) {
                            mkdir(__DIR__ . '/../uploads/avatars/', 0777, true);
                        }

                        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $path)) {
                            // En production, faire le resize ici
                            $stmt = $pdo->prepare("UPDATE membres SET avatar = ? WHERE id = ?");
                            $stmt->execute([$filename, $user_id]);
                            $user['avatar'] = $filename;
                            $message = "Avatar mis à jour.";
                        }
                    }
                }
                break;
        }
    }
}

// Stats
$nb_favoris = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?");
$nb_favoris->execute([$user_id]);
$nb_fav = $nb_favoris->fetchColumn();

$nb_avis = $pdo->prepare("SELECT COUNT(*) FROM avis WHERE membre_id = ?");
$nb_avis->execute([$user_id]);
$nb_av = $nb_avis->fetchColumn();

$nb_lus = $pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE membre_id = ? AND statut = 'rendu'");
$nb_lus->execute([$user_id]);
$nb_l = $nb_lus->fetchColumn();

// Initiales pour avatar
$initiales = strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Profil - BookHub Pro</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .profile-hero { height: 350px; background: var(--gradient-primary); position: relative; display: flex; align-items: flex-end; padding-bottom: 3rem; margin-bottom: 5rem; }
        .profile-float-card { position: absolute; bottom: -80px; left: 50%; transform: translateX(-50%); display: flex; align-items: center; gap: 2rem; width: 100%; max-width: 900px; padding: 2rem; }
        .avatar-container { position: relative; width: 150px; height: 150px; border-radius: 50%; border: 4px solid var(--bg-dark); overflow: hidden; background: #252530; }
        .avatar-img { width: 100%; height: 100%; object-fit: cover; }
        .avatar-initials { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 3rem; font-weight: bold; background: var(--gradient-accent); }
        .tab-nav { display: flex; gap: 3rem; margin-top: 5rem; border-bottom: 1px solid var(--glass-border); padding-bottom: 1rem; }
        .tab-btn { background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 1.1rem; border-bottom: 2px solid transparent; transition: 0.3s; }
        .tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); }
        .tab-pane { display: none; padding-top: 3rem; }
        .tab-pane.active { display: block; }
    </style>
</head>
<body class="public-body">
    <header class="main-header">
        <div class="container">
            <h1><a href="/">BookHub Pro</a></h1>
            <nav class="nav-links">
                <a href="/catalogue">Catalogue</a>
                <a href="/favorites">Mes Favoris</a>
                <a href="/profile" class="active">Mon Profil</a>
            </nav>
        </div>
    </header>

    <section class="profile-hero">
        <div class="container" style="position: relative;">
            <div class="glass-card profile-float-card">
                <div class="avatar-container">
                    <?php if($user['avatar']): ?>
                        <img src="/uploads/avatars/<?php echo $user['avatar']; ?>" class="avatar-img">
                    <?php else: ?>
                        <div class="avatar-initials"><?php echo $initiales; ?></div>
                    <?php endif; ?>
                </div>
                <div style="flex: 1;">
                    <h1 class="font-title" style="font-size: 2.5rem;"><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></h1>
                    <p style="color: var(--text-muted);">Membre depuis <?php echo date('F Y', strtotime($user['date_inscription'])); ?></p>
                </div>
                <div style="text-align: right;">
                    <form action="profile.php" method="POST" enctype="multipart/form-data" id="avatarForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                        <input type="hidden" name="action" value="upload_avatar">
                        <input type="file" name="avatar" id="avatarInput" style="display: none;" onchange="document.getElementById('avatarForm').submit()">
                        <button type="button" class="btn btn-primary" onclick="document.getElementById('avatarInput').click()">Changer photo</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <main class="container">
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; margin-top: 4rem;">
            <div class="glass-card" style="padding: 2rem; text-align: center;">
                <h4 style="color: var(--text-muted); text-transform: uppercase; font-size: 0.8rem; margin-bottom: 0.5rem;">Favoris</h4>
                <div style="font-size: 2.5rem; font-weight: bold; color: var(--accent);"><?php echo $nb_fav; ?></div>
            </div>
            <div class="glass-card" style="padding: 2rem; text-align: center;">
                <h4 style="color: var(--text-muted); text-transform: uppercase; font-size: 0.8rem; margin-bottom: 0.5rem;">Livres lus</h4>
                <div style="font-size: 2.5rem; font-weight: bold; color: var(--primary);"><?php echo $nb_l; ?></div>
            </div>
            <div class="glass-card" style="padding: 2rem; text-align: center;">
                <h4 style="color: var(--text-muted); text-transform: uppercase; font-size: 0.8rem; margin-bottom: 0.5rem;">Avis</h4>
                <div style="font-size: 2.5rem; font-weight: bold; color: #10b981;"><?php echo $nb_av; ?></div>
            </div>
        </div>

        <div class="tab-nav">
            <button class="tab-btn active" onclick="showTab('info')">Mon Profil</button>
            <button class="tab-btn" onclick="showTab('books')">Mes Livres</button>
            <button class="tab-btn" onclick="showTab('reviews')">Mes Avis</button>
        </div>

        <?php if ($message): ?>
            <div class="alert success" style="margin-top: 2rem;"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error" style="margin-top: 2rem;"><?php echo $error; ?></div>
        <?php endif; ?>

        <div id="info" class="tab-pane active">
            <div class="glass-card" style="max-width: 800px; padding: 3rem;">
                <form action="profile.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                    <input type="hidden" name="action" value="update_profile">

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                        <div class="form-group">
                            <label>Pseudo / Prénom</label>
                            <input type="text" name="username" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Bio</label>
                        <textarea name="bio" rows="4" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); border-radius: 10px; color: white; padding: 1rem;"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                </form>

                <hr style="border: 0; border-top: 1px solid var(--glass-border); margin: 3rem 0;">

                <h3>Changer le mot de passe</h3>
                <form action="profile.php" method="POST" style="margin-top: 1.5rem;">
                    <!-- Implementation password change here -->
                    <button type="button" class="btn btn-accent">Modifier le mot de passe</button>
                </form>
            </div>
        </div>

        <div id="books" class="tab-pane">
            <h2>Mes dernières lectures</h2>
            <!-- Emprunts list here -->
        </div>

        <div id="reviews" class="tab-pane">
            <h2>Mes avis postés</h2>
            <!-- Avis list here -->
        </div>
    </main>

    <script>
        function showTab(id) {
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(id).classList.add('active');
            event.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>

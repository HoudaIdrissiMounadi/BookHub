<?php
/**
 * BookHub Pro - Mes Favoris
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

require_login();

$user_id = $_SESSION['membre_id'];

// Récupérer les livres favoris
$sql = "SELECT l.* FROM livres l JOIN favorites f ON l.id = f.book_id WHERE f.user_id = ? ORDER BY f.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$favorites = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes Favoris - BookHub Pro</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="public-body">
    <header class="main-header">
        <div class="container">
            <h1><a href="/">BookHub Pro</a></h1>
            <nav class="nav-links">
                <a href="/catalogue">Catalogue</a>
                <a href="/favorites" class="active">Mes Favoris</a>
                <a href="/profile.php">Mon Profil</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div style="padding: 4rem 0;">
            <h1 class="font-title" style="font-size: 3rem; margin-bottom: 1rem;">Mes coups de cœur</h1>
            <p style="color: var(--text-muted);">Retrouvez ici tous les livres que vous avez aimés.</p>
        </div>

        <?php if (empty($favorites)): ?>
            <div class="glass-card" style="padding: 4rem; text-align: center;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">❤️</div>
                <h2>Aucun favori pour le moment</h2>
                <p style="margin-bottom: 2rem;">Explorez notre catalogue pour trouver votre prochaine lecture.</p>
                <a href="index.php" class="btn btn-primary">Voir le catalogue</a>
            </div>
        <?php else: ?>
            <div class="book-grid">
                <?php foreach ($favorites as $book): ?>
                    <div class="book-card-wrapper animate-up">
                        <div class="book-card">
                            <div class="card-inner">
                                <a href="/livre/<?php echo $book['id']; ?>">
                                    <div class="book-image">
                                        <img src="/uploads/<?php echo $book['image'] ?: 'placeholder.jpg'; ?>" alt="">
                                        <span class="badge <?php echo $book['disponible'] ? 'badge-dispo' : 'badge-indispo'; ?>">
                                            <?php echo $book['disponible'] ? 'Disponible' : 'Emprunté'; ?>
                                        </span>
                                    </div>
                                    <div class="card-content">
                                        <small style="color: var(--primary); font-weight: bold; text-transform: uppercase;"><?php echo htmlspecialchars($book['categorie']); ?></small>
                                        <h3 style="margin-top: 5px;"><?php echo htmlspecialchars($book['titre']); ?></h3>
                                        <p style="color: var(--text-muted); font-size: 0.9rem;">Par <?php echo htmlspecialchars($book['auteur']); ?></p>
                                    </div>
                                </a>
                                <button onclick="toggleFavorite(<?php echo $book['id']; ?>, this)" class="btn" style="position: absolute; bottom: 1.5rem; right: 1.5rem; background: var(--glass); padding: 0.5rem;">
                                    ❤️
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function toggleFavorite(bookId, btn) {
            fetch('api/toggle_favorite.php', {
                method: 'POST',
                body: JSON.stringify({ book_id: bookId }),
                headers: { 'Content-Type': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'removed') {
                    btn.closest('.book-card-wrapper').remove();
                }
            });
        }
    </script>
</body>
</html>

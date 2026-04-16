<?php
/**
 * BookHub Pro - Détail Livre (V2)
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$book = get_book_by_id($pdo, $id);

if (!$book) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['membre_id'] ?? null;
$message = '';

// Traitement Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_id) {
    if (!verify_csrf_token($_POST['csrf_token'])) die("CSRF invalid");

    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'review':
                $rating = (int)$_POST['rating'];
                $comment = htmlspecialchars($_POST['comment']);
                $stmt = $pdo->prepare("INSERT INTO avis (livre_id, membre_id, note, commentaire) VALUES (?, ?, ?, ?)");
                $stmt->execute([$id, $user_id, $rating, $comment]);
                $message = "Merci pour votre avis !";
                $book = get_book_by_id($pdo, $id);
                break;
        }
    }
}

// Avis
$stmt = $pdo->prepare("SELECT a.*, m.prenom, m.avatar FROM avis a JOIN membres m ON a.membre_id = m.id WHERE a.livre_id = ? ORDER BY a.date_avis DESC LIMIT 10");
$stmt->execute([$id]);
$reviews = $stmt->fetchAll();

// Similaires
$stmt = $pdo->prepare("SELECT * FROM livres WHERE categorie = ? AND id != ? ORDER BY RAND() LIMIT 4");
$stmt->execute([$book['categorie'], $id]);
$similar = $stmt->fetchAll();

// Est favori ?
$is_fav = false;
if ($user_id) {
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND book_id = ?");
    $stmt->execute([$user_id, $id]);
    $is_fav = (bool)$stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($book['titre']); ?> - BookHub Pro</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .book-hero { display: grid; grid-template-columns: 450px 1fr; gap: 5rem; padding: 6rem 0; align-items: start; }
        .hero-cover img { width: 100%; border-radius: 20px; box-shadow: 0 30px 60px rgba(0,0,0,0.6); }
        .hero-content h1 { font-size: 4rem; margin-bottom: 0.5rem; line-height: 1.1; }
        .hero-content .author { font-size: 1.5rem; color: var(--primary); margin-bottom: 2rem; }
        .synopsis { font-size: 1.15rem; color: var(--text-muted); line-height: 1.8; margin-bottom: 3rem; }
        .synopsis-content.collapsed { display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden; }
        .read-more-btn { background: none; border: none; color: var(--primary); cursor: pointer; font-weight: bold; margin-top: 10px; }

        .rating-stars { display: flex; gap: 5px; cursor: pointer; font-size: 1.5rem; }
        .star { color: #333; transition: 0.2s; }
        .star.active { color: var(--accent); }

        .review-card { padding: 2rem; margin-bottom: 2rem; }
        .review-avatar { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; }

        .breadcrumb { display: flex; gap: 10px; color: var(--text-muted); font-size: 0.9rem; margin-bottom: 2rem; }
        .breadcrumb a:hover { color: var(--primary); }
    </style>
</head>
<body class="public-body">
    <header class="main-header">
        <div class="container">
            <h1><a href="/">BookHub Pro</a></h1>
            <nav class="nav-links">
                <a href="/catalogue">Catalogue</a>
                <a href="/favorites.php">Mes Favoris</a>
                <a href="/profile.php">Mon Profil</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="breadcrumb" style="margin-top: 3rem;">
            <a href="/">Accueil</a> / <a href="/catalogue?category=<?php echo urlencode($book['categorie']); ?>"><?php echo htmlspecialchars($book['categorie']); ?></a> / <span><?php echo htmlspecialchars($book['titre']); ?></span>
        </div>

        <section class="book-hero">
            <div class="hero-cover animate-up">
                <img src="/uploads/<?php echo $book['image'] ?: 'placeholder.jpg'; ?>" alt="">
            </div>

            <div class="hero-content">
                <span class="badge badge-dispo" style="position: static; margin-bottom: 1rem; display: inline-block;">
                    <?php echo htmlspecialchars($book['categorie']); ?>
                </span>
                <h1 class="font-title"><?php echo htmlspecialchars($book['titre']); ?></h1>
                <p class="author">Par <?php echo htmlspecialchars($book['auteur']); ?></p>

                <div style="display: flex; gap: 2rem; align-items: center; margin-bottom: 3rem;">
                    <div style="font-size: 2rem; font-weight: bold; color: var(--accent);">
                        <?php echo round($book['note_moyenne'] ?? 0, 1); ?> <span style="font-size: 1rem; color: #666;">/ 5</span>
                    </div>
                    <div style="color: var(--text-muted);">
                        <?php echo str_repeat('★', round($book['note_moyenne'] ?? 0)); ?>
                        (<?php echo $book['total_emprunts']; ?> lecteurs)
                    </div>
                </div>

                <div class="synopsis">
                    <div id="synopsis-box" class="synopsis-content collapsed">
                        <?php echo nl2br(htmlspecialchars($book['description'] ?? 'Pas de synopsis disponible.')); ?>
                    </div>
                    <?php if(strlen($book['description'] ?? '') > 300): ?>
                        <button class="read-more-btn" onclick="toggleSynopsis()">Lire plus</button>
                    <?php endif; ?>
                </div>

                <div style="display: flex; gap: 1.5rem;">
                    <?php if($book['disponible']): ?>
                        <button class="btn btn-primary" style="padding: 1rem 3rem; font-size: 1.1rem;">Emprunter</button>
                    <?php else: ?>
                        <button class="btn" style="background: #333; color: #666;" disabled>Indisponible</button>
                    <?php endif; ?>

                    <button id="favBtn" class="btn" onclick="toggleFavorite(<?php echo $id; ?>)" style="background: var(--glass); font-size: 1.5rem;">
                        <?php echo $is_fav ? '❤️' : '🤍'; ?>
                    </button>
                </div>
            </div>
        </section>

        <section style="margin: 6rem 0;">
            <h2 class="font-title" style="font-size: 2.5rem; margin-bottom: 3rem;">Avis des lecteurs</h2>

            <?php if($user_id): ?>
                <div class="glass-card" style="padding: 3rem; margin-bottom: 4rem;">
                    <h3>Laissez votre empreinte</h3>
                    <form action="livre.php?id=<?php echo $id; ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                        <input type="hidden" name="action" value="review">

                        <div class="form-group">
                            <label>Note</label>
                            <div class="rating-stars" id="starContainer">
                                <span class="star" data-value="1">★</span>
                                <span class="star" data-value="2">★</span>
                                <span class="star" data-value="3">★</span>
                                <span class="star" data-value="4">★</span>
                                <span class="star" data-value="5">★</span>
                            </div>
                            <input type="hidden" name="rating" id="ratingInput" value="5">
                        </div>

                        <div class="form-group">
                            <label>Commentaire</label>
                            <textarea name="comment" rows="4" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); border-radius: 10px; color: white; padding: 1rem;" placeholder="Partagez votre avis sur cet ouvrage..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Publier l'avis</button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="reviews-grid">
                <?php foreach($reviews as $rev): ?>
                    <div class="glass-card review-card">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1.5rem;">
                            <div style="display: flex; gap: 1rem; align-items: center;">
                                <?php if($rev['avatar']): ?>
                                    <img src="/uploads/avatars/<?php echo $rev['avatar']; ?>" class="review-avatar">
                                <?php else: ?>
                                    <div class="review-avatar" style="background: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: bold; color: white;">
                                        <?php echo strtoupper(substr($rev['prenom'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <h4 style="margin: 0;"><?php echo htmlspecialchars($rev['prenom']); ?></h4>
                                    <small style="color: var(--text-muted);"><?php echo date('d/m/Y', strtotime($rev['date_avis'])); ?></small>
                                </div>
                            </div>
                            <div style="color: var(--accent);">
                                <?php echo str_repeat('★', $rev['note']); ?>
                            </div>
                        </div>
                        <p style="color: var(--text-main); font-size: 1rem;"><?php echo nl2br(htmlspecialchars($rev['commentaire'])); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section style="margin: 6rem 0;">
            <h2 class="font-title" style="font-size: 2.5rem; margin-bottom: 3rem;">Dans le même registre</h2>
            <div class="book-grid">
                <?php foreach($similar as $book): ?>
                    <div class="book-card-wrapper">
                        <div class="book-card">
                            <div class="card-inner">
                                <a href="/livre/<?php echo $book['id']; ?>">
                                    <div class="book-image" style="height: 250px;">
                                        <img src="/uploads/<?php echo $book['image'] ?: 'placeholder.jpg'; ?>" alt="">
                                    </div>
                                    <div class="card-content">
                                        <h3><?php echo htmlspecialchars($book['titre']); ?></h3>
                                        <p style="color: var(--text-muted); font-size: 0.8rem;"><?php echo htmlspecialchars($book['auteur']); ?></p>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <script>
        function toggleSynopsis() {
            const box = document.getElementById('synopsis-box');
            const btn = event.currentTarget;
            if (box.classList.contains('collapsed')) {
                box.classList.remove('collapsed');
                btn.textContent = 'Lire moins';
            } else {
                box.classList.add('collapsed');
                btn.textContent = 'Lire plus';
            }
        }

        // Stars handling
        const stars = document.querySelectorAll('.star');
        const ratingInput = document.getElementById('ratingInput');
        stars.forEach(s => {
            s.addEventListener('click', () => {
                const val = s.dataset.value;
                ratingInput.value = val;
                stars.forEach(st => {
                    st.classList.toggle('active', st.dataset.value <= val);
                });
            });
            s.addEventListener('mouseover', () => {
                const val = s.dataset.value;
                stars.forEach(st => {
                    st.style.color = st.dataset.value <= val ? 'var(--accent)' : '#333';
                });
            });
            s.addEventListener('mouseout', () => {
                const val = ratingInput.value;
                stars.forEach(st => {
                    st.style.color = st.dataset.value <= val ? 'var(--accent)' : '#333';
                });
            });
        });

        function toggleFavorite(id) {
            const btn = document.getElementById('favBtn');
            fetch('api/toggle_favorite.php', {
                method: 'POST',
                body: JSON.stringify({ book_id: id }),
                headers: { 'Content-Type': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                btn.textContent = data.status === 'added' ? '❤️' : '🤍';
                btn.classList.add('animate-pulse'); // Add pulse animation via CSS if defined
            });
        }
    </script>
</body>
</html>

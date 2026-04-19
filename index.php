<?php
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'titre';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$books = get_books($pdo, $search, $category, $sort_by, $limit, $offset);
$total_books = count_books($pdo, $search, $category);
$total_pages = ceil($total_books / $limit);
$categories = get_categories($pdo);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHub - Votre Bibliothèque Connectée</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container">
            <a href="index.php" class="logo">
                <i class="fas fa-book-open"></i>
                <span>BookHub</span>
            </a>

            <form action="index.php" method="GET" class="search-container">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Rechercher un livre..." value="<?php echo htmlspecialchars($search); ?>">
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                <input type="hidden" name="sort_by" value="<?php echo htmlspecialchars($sort_by); ?>">
            </form>

            <nav class="nav-links">
                <a href="index.php" class="active">Accueil</a>
                <?php if (is_logged_in()): ?>
                    <a href="admin/index.php">Admin</a>
                    <a href="admin/logout.php"><i class="fas fa-sign-out-alt"></i></a>
                <?php else: ?>
                    <a href="admin/login.php" class="btn btn-primary">Connexion</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <section style="padding: 40px 0 0 0;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
                <h2 class="font-title">Découvrir les Livres</h2>
                <form action="index.php" method="GET" style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <select name="category" onchange="this.form.submit()" style="padding: 8px 15px; border-radius: 20px; border: 1px solid #ddd;">
                        <option value="">Toutes catégories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="sort_by" onchange="this.form.submit()" style="padding: 8px 15px; border-radius: 20px; border: 1px solid #ddd;">
                        <option value="titre" <?php echo $sort_by === 'titre' ? 'selected' : ''; ?>>Titre</option>
                        <option value="auteur" <?php echo $sort_by === 'auteur' ? 'selected' : ''; ?>>Auteur</option>
                        <option value="annee" <?php echo $sort_by === 'annee' ? 'selected' : ''; ?>>Année</option>
                    </select>
                </form>
            </div>
        </section>

        <section class="book-grid">
            <?php if (empty($books)): ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 50px;">
                    <i class="fas fa-search" style="font-size: 3rem; color: #ddd; margin-bottom: 20px;"></i>
                    <p>Aucun livre ne correspond à votre recherche.</p>
                </div>
            <?php else: ?>
                <?php foreach ($books as $book): ?>
                    <div class="book-card">
                        <span class="category-badge"><?php echo htmlspecialchars($book['categorie']); ?></span>
                        <div class="card-image-wrapper">
                            <?php if ($book['image']): ?>
                                <img src="uploads/<?php echo htmlspecialchars($book['image']); ?>" alt="<?php echo htmlspecialchars($book['titre']); ?>">
                            <?php else: ?>
                                <div style="height: 100%; display: flex; align-items: center; justify-content: center; background: #eee; color: #ccc;">
                                    <i class="fas fa-book" style="font-size: 4rem;"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-overlay">
                                <a href="#" class="btn btn-primary">Voir détails</a>
                            </div>
                        </div>
                        <div class="book-info">
                            <h3><?php echo htmlspecialchars($book['titre']); ?></h3>
                            <p class="author"><?php echo htmlspecialchars($book['auteur']); ?></p>
                            <div class="book-meta">
                                <span><i class="far fa-calendar-alt"></i> <?php echo htmlspecialchars($book['annee']); ?></span>
                                <span style="color: var(--accent);"><i class="fas fa-star"></i> 4.5</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&sort_by=<?php echo urlencode($sort_by); ?>" class="<?php echo $page === $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="main-footer">
        <div class="container">
            <div style="margin-bottom: 20px;">
                <a href="#" class="logo" style="justify-content: center; margin-bottom: 10px;">
                    <i class="fas fa-book-open"></i>
                    <span>BookHub</span>
                </a>
                <p>La meilleure plateforme pour gérer et découvrir vos lectures préférées.</p>
            </div>
            <div style="display: flex; justify-content: center; gap: 20px; margin-bottom: 20px; font-size: 1.2rem;">
                <a href="#" style="color: rgba(255,255,255,0.6);"><i class="fab fa-facebook"></i></a>
                <a href="#" style="color: rgba(255,255,255,0.6);"><i class="fab fa-twitter"></i></a>
                <a href="#" style="color: rgba(255,255,255,0.6);"><i class="fab fa-instagram"></i></a>
            </div>
            <p>&copy; <?php echo date('Y'); ?> BookHub. Réalisé avec ❤️ par un passionné.</p>
        </div>
    </footer>

    <script src="assets/js/script.js"></script>
</body>
</html>

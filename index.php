<?php
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'titre';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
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
    <title>BookHub - Accueil</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container">
            <h1>📚 BookHub</h1>
            <nav>
                <?php if (is_logged_in()): ?>
                    <a href="admin/index.php" class="admin-link">Dashboard Admin</a>
                    <a href="admin/logout.php" class="logout-link">Déconnexion</a>
                <?php else: ?>
                    <a href="admin/login.php" class="login-link">Connexion Admin</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="search-sort-section">
            <form action="index.php" method="GET" class="search-form">
                <input type="text" name="search" placeholder="Titre ou auteur..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="category">
                    <option value="">Toutes catégories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="sort_by">
                    <option value="titre" <?php echo $sort_by === 'titre' ? 'selected' : ''; ?>>Trier par Titre</option>
                    <option value="auteur" <?php echo $sort_by === 'auteur' ? 'selected' : ''; ?>>Trier par Auteur</option>
                    <option value="annee" <?php echo $sort_by === 'annee' ? 'selected' : ''; ?>>Trier par Année</option>
                </select>
                <button type="submit" class="btn">Rechercher</button>
            </form>
        </section>

        <section class="book-grid">
            <?php if (empty($books)): ?>
                <p class="no-results">Aucun livre trouvé.</p>
            <?php else: ?>
                <?php foreach ($books as $book): ?>
                    <div class="book-card">
                        <div class="book-image">
                            <?php if ($book['image']): ?>
                                <img src="uploads/<?php echo htmlspecialchars($book['image']); ?>" alt="<?php echo htmlspecialchars($book['titre']); ?>">
                            <?php else: ?>
                                <div class="no-image">Pas d'image</div>
                            <?php endif; ?>
                        </div>
                        <div class="book-info">
                            <h3><?php echo htmlspecialchars($book['titre']); ?></h3>
                            <p class="author">Par <?php echo htmlspecialchars($book['auteur']); ?></p>
                            <p class="meta"><?php echo htmlspecialchars($book['annee']); ?> | <?php echo htmlspecialchars($book['categorie']); ?></p>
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
            <p>&copy; <?php echo date('Y'); ?> Ma Bibliothèque. Tous droits réservés.</p>
        </div>
    </footer>

    <script src="assets/js/script.js"></script>
</body>
</html>

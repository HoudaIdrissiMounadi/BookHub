<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirect_if_not_logged_in();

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
    <title>Administration - Bibliothèque</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <h1>Panel Admin</h1>
            <nav>
                <a href="../index.php">Voir le site</a>
                <a href="logout.php" class="logout-btn">Déconnexion</a>
            </nav>
        </div>
    </header>

    <main class="container admin-main">
        <div class="admin-actions">
            <h2>Gestion des livres</h2>
            <a href="add_book.php" class="btn btn-add">Ajouter un livre</a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div class="alert success"><?php echo htmlspecialchars($_GET['msg']); ?></div>
        <?php endif; ?>

        <section class="filters">
            <form action="index.php" method="GET" class="filter-form">
                <input type="text" name="search" placeholder="Rechercher..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="category">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn">Filtrer</button>
            </form>
        </section>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Titre</th>
                    <th>Auteur</th>
                    <th>Année</th>
                    <th>Catégorie</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td>
                            <?php if ($book['image']): ?>
                                <img src="../uploads/<?php echo htmlspecialchars($book['image']); ?>" alt="Couverture" class="thumb">
                            <?php else: ?>
                                <div class="no-img-thumb">N/A</div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($book['titre']); ?></td>
                        <td><?php echo htmlspecialchars($book['auteur']); ?></td>
                        <td><?php echo htmlspecialchars($book['annee']); ?></td>
                        <td><?php echo htmlspecialchars($book['categorie']); ?></td>
                        <td class="actions">
                            <a href="edit_book.php?id=<?php echo $book['id']; ?>" class="btn-edit">Modifier</a>
                            <a href="delete_book.php?id=<?php echo $book['id']; ?>" class="btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce livre ?');">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="<?php echo $page === $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </main>

    <script src="../assets/js/script.js"></script>
</body>
</html>

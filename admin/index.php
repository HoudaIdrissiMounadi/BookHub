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
$total_categories = count($categories);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - BookHub</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">
    <aside class="sidebar">
        <div class="sidebar-logo logo">
            <i class="fas fa-book-open"></i>
            <span>BookHub</span>
        </div>
        <nav class="sidebar-nav">
            <a href="index.php" class="active"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a>
            <a href="add_book.php"><i class="fas fa-plus-circle"></i> <span>Ajouter</span></a>
            <a href="../index.php"><i class="fas fa-globe"></i> <span>Voir le site</span></a>
            <a href="logout.php" style="margin-top: auto; color: var(--danger);"><i class="fas fa-sign-out-alt"></i> <span>Déconnexion</span></a>
        </nav>
    </aside>

    <main class="admin-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
            <h1 class="font-title">Tableau de bord</h1>
            <div style="display: flex; align-items: center; gap: 20px;">
                <form action="index.php" method="GET" class="search-container" style="background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.1);">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Filtrer les livres..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <img src="https://ui-avatars.com/api/?name=Admin&background=6C63FF&color=fff" alt="Avatar" style="width: 40px; height: 40px; border-radius: 50%;">
                    <span>Administrateur</span>
                </div>
            </div>
        </header>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fas fa-book"></i></div>
                <div class="stat-info">
                    <h4>Total Livres</h4>
                    <span><?php echo $total_books; ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon rose"><i class="fas fa-tags"></i></div>
                <div class="stat-info">
                    <h4>Catégories</h4>
                    <span><?php echo $total_categories; ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <h4>Membres</h4>
                    <span>1,240</span>
                </div>
            </div>
        </section>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 class="font-title" style="color: var(--white);">Gestion de la Bibliothèque</h2>
            <a href="add_book.php" class="btn btn-success"><i class="fas fa-plus"></i> Nouveau Livre</a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div style="background: var(--success); color: white; padding: 15px; border-radius: var(--radius-sm); margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['msg']); ?>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Livre</th>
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
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <?php if ($book['image']): ?>
                                        <img src="../uploads/<?php echo htmlspecialchars($book['image']); ?>" alt="Couverture" class="thumb-admin">
                                    <?php else: ?>
                                        <div class="thumb-admin" style="background: #eee; display: flex; align-items: center; justify-content: center; color: #ccc;">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                    <span style="font-weight: 600;"><?php echo htmlspecialchars($book['titre']); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($book['auteur']); ?></td>
                            <td><span style="background: #f1f2f6; padding: 4px 10px; border-radius: 15px; font-size: 0.85rem;"><?php echo htmlspecialchars($book['annee']); ?></span></td>
                            <td><?php echo htmlspecialchars($book['categorie']); ?></td>
                            <td>
                                <div style="display: flex; gap: 10px;">
                                    <a href="edit_book.php?id=<?php echo $book['id']; ?>" class="btn-edit" style="padding: 8px; border-radius: 8px; text-decoration: none;"><i class="fas fa-pencil-alt"></i></a>
                                    <a href="delete_book.php?id=<?php echo $book['id']; ?>" class="btn-danger" style="padding: 8px; border-radius: 8px; text-decoration: none;" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce livre ?');"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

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

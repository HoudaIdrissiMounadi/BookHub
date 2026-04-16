<?php
/**
 * BookHub Pro - Catalogue Public
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'titre';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$books = get_books($pdo, $search, $category, $sort_by, $limit, $offset);
$membre_id = $_SESSION['membre_id'] ?? null;
$total_books = count_books($pdo, $search, $category);
$total_pages = ceil($total_books / $limit);
$categories = get_categories($pdo);

// Ajax search handling
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    echo json_encode([
        'books' => $books,
        'pagination' => [
            'current' => $page,
            'total' => $total_pages
        ]
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue - BookHub Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        :root {
            --bg-dark: #0f0f13;
            --card-bg: #1a1a20;
            --text-light: #e0e0e0;
            --accent: #bb86fc;
        }

        body.public-body {
            background-color: var(--bg-dark);
            color: var(--text-light);
            font-family: 'DM Sans', sans-serif;
        }

        h1, h2, h3 {
            font-family: 'Playfair Display', serif;
        }

        .catalogue-header {
            padding: 4rem 0 2rem;
            text-align: center;
        }

        .search-container {
            max-width: 800px;
            margin: 0 auto 3rem;
            background: var(--card-bg);
            padding: 1rem;
            border-radius: 50px;
            display: flex;
            gap: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .search-container input, .search-container select {
            background: transparent;
            border: none;
            color: white;
            padding: 0.5rem 1rem;
        }

        .search-container input { flex: 2; border-right: 1px solid #333; }
        .search-container select { flex: 1; border-right: 1px solid #333; }

        .book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 2.5rem;
        }

        .book-card {
            background: var(--card-bg);
            border-radius: 15px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            position: relative;
        }

        .book-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
        }

        .book-card a { text-decoration: none; color: inherit; }

        .card-image {
            height: 320px;
            position: relative;
        }

        .card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-dispo { background: #27ae60; color: white; }
        .badge-indispo { background: #e74c3c; color: white; }

        .card-content {
            padding: 1.5rem;
        }

        .card-content h3 {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .card-content .author {
            color: #999;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .card-content .category {
            color: var(--accent);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .pagination {
            margin-top: 4rem;
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .pagination a {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--card-bg);
            border-radius: 50%;
            text-decoration: none;
            color: white;
            transition: 0.3s;
        }

        .pagination a.active {
            background: var(--accent);
            color: var(--bg-dark);
            font-weight: bold;
        }
    </style>
</head>
<body class="public-body">
    <header class="main-header">
        <div class="container">
            <h1><a href="/" style="color: white; text-decoration: none;">BookHub Pro</a></h1>
            <nav>
                <a href="/catalogue">Catalogue</a>
                <?php if (isset($_SESSION['membre_id'])): ?>
                    <a href="/mon-compte">Mon Compte</a>
                    <a href="/public/logout.php">Déconnexion</a>
                <?php else: ?>
                    <a href="/public/login.php">Connexion</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="catalogue-header">
            <h2>Explorez notre collection</h2>
            <p>Plus de <?php echo $total_books; ?> ouvrages à votre disposition</p>
        </div>

        <form action="/catalogue" method="GET" class="search-container" id="search-form">
            <input type="text" name="search" id="search-input" placeholder="Titre, auteur, ISBN..." value="<?php echo htmlspecialchars($search); ?>">
            <select name="category" id="category-filter">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="sort_by" id="sort-filter">
                <option value="titre" <?php echo $sort_by === 'titre' ? 'selected' : ''; ?>>Trier par titre</option>
                <option value="auteur" <?php echo $sort_by === 'auteur' ? 'selected' : ''; ?>>Trier par auteur</option>
                <option value="annee" <?php echo $sort_by === 'annee' ? 'selected' : ''; ?>>Plus récents</option>
                <option value="popularite" <?php echo $sort_by === 'popularite' ? 'selected' : ''; ?>>Plus populaires</option>
            </select>
            <button type="submit" class="btn" style="border-radius: 50px;">Filtrer</button>
        </form>

        <div class="book-grid" id="book-results">
            <?php foreach ($books as $book): ?>
                <div class="book-card-wrapper animate-up">
                    <div class="book-card">
                        <div class="card-inner">
                            <a href="/livre/<?php echo $book['id']; ?>">
                                <div class="book-image">
                                    <?php if ($book['image']): ?>
                                        <img src="/uploads/<?php echo htmlspecialchars($book['image']); ?>" alt="<?php echo htmlspecialchars($book['titre']); ?>">
                                    <?php else: ?>
                                        <div style="height: 100%; display: flex; align-items: center; justify-content: center; background: #2a2a35;">Pas d'image</div>
                                    <?php endif; ?>
                                    <span class="badge <?php echo $book['disponible'] ? 'badge-dispo' : 'badge-indispo'; ?>">
                                        <?php echo $book['disponible'] ? 'Disponible' : 'Emprunté'; ?>
                                    </span>
                                </div>
                                <div class="card-content">
                                    <span class="category" style="color: var(--primary); font-size: 0.8rem; font-weight: bold; text-transform: uppercase;"><?php echo htmlspecialchars($book['categorie']); ?></span>
                                    <h3 style="margin-top: 5px;"><?php echo htmlspecialchars($book['titre']); ?></h3>
                                    <p class="author" style="color: var(--text-muted); font-size: 0.9rem;">Par <?php echo htmlspecialchars($book['auteur']); ?></p>
                                </div>
                            </a>
                            <?php if($membre_id): ?>
                                <button onclick="toggleFavorite(<?php echo $book['id']; ?>, this)" class="btn" style="position: absolute; bottom: 1.5rem; right: 1.5rem; background: var(--glass); padding: 0.5rem;">
                                    🤍
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&sort_by=<?php echo urlencode($sort_by); ?>" class="<?php echo $page === $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>

    <footer class="main-footer">
        <p>&copy; <?php echo date('Y'); ?> BookHub Pro. L'excellence littéraire.</p>
    </footer>

    <script src="/assets/js/script.js"></script>
    <script>
        function toggleFavorite(bookId, btn) {
            fetch('/public/api/toggle_favorite.php', {
                method: 'POST',
                body: JSON.stringify({ book_id: bookId }),
                headers: { 'Content-Type': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                btn.textContent = data.status === 'added' ? '❤️' : '🤍';
            });
        }
        // Simple search improvement with Fetch
        const searchInput = document.getElementById('search-input');
        const filters = [document.getElementById('category-filter'), document.getElementById('sort-filter')];
        const resultsContainer = document.getElementById('book-results');

        let timeout = null;

        const updateResults = () => {
            const formData = new FormData(document.getElementById('search-form'));
            const params = new URLSearchParams(formData);

            fetch(`/catalogue?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                resultsContainer.innerHTML = '';
                data.books.forEach(book => {
                    resultsContainer.innerHTML += `
                        <div class="book-card">
                            <a href="/livre/${book.id}">
                                <div class="card-image">
                                    ${book.image ? `<img src="/uploads/${book.image}" alt="${book.titre}">` : `<div style="height: 100%; display: flex; align-items: center; justify-content: center; background: #2a2a35;">Pas d'image</div>`}
                                    <span class="badge ${book.disponible ? 'badge-dispo' : 'badge-indispo'}">
                                        ${book.disponible ? 'Disponible' : 'Emprunté'}
                                    </span>
                                </div>
                                <div class="card-content">
                                    <span class="category">${book.categorie}</span>
                                    <h3>${book.titre}</h3>
                                    <p class="author">${book.auteur}</p>
                                </div>
                            </a>
                        </div>
                    `;
                });
            });
        };

        searchInput.addEventListener('input', () => {
            clearTimeout(timeout);
            timeout = setTimeout(updateResults, 500);
        });

        filters.forEach(f => f.addEventListener('change', updateResults));
    </script>
</body>
</html>

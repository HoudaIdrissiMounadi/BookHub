<?php
/**
 * BookHub Pro - Détail Livre
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth_membre.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$book = get_book_by_id($pdo, $id);

if (!$book) {
    header('Location: index.php');
    exit;
}

$membre_id = $_SESSION['membre_id'] ?? null;
$message = '';

// Traitement Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $membre_id) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        die("CSRF Token invalid");
    }

    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'emprunter':
                if (emprunter_livre($pdo, $id, $membre_id)) {
                    $message = "Livre emprunté avec succès !";
                    $book = get_book_by_id($pdo, $id); // Refresh
                }
                break;
            case 'reserver':
                $stmt = $pdo->prepare("INSERT INTO reservations (livre_id, membre_id) VALUES (?, ?)");
                $stmt->execute([$id, $membre_id]);
                $message = "Réservation enregistrée.";
                break;
            case 'avis':
                $note = (int)$_POST['note'];
                $commentaire = htmlspecialchars($_POST['commentaire']);
                $stmt = $pdo->prepare("INSERT INTO avis (livre_id, membre_id, note, commentaire) VALUES (?, ?, ?, ?)");
                $stmt->execute([$id, $membre_id, $note, $commentaire]);
                $message = "Merci pour votre avis !";
                $book = get_book_by_id($pdo, $id); // Refresh
                break;
        }
    }
}

// Récupérer avis
$stmt = $pdo->prepare("SELECT a.*, m.prenom FROM avis a JOIN membres m ON a.membre_id = m.id WHERE a.livre_id = ? ORDER BY a.date_avis DESC LIMIT 10");
$stmt->execute([$id]);
$reviews = $stmt->fetchAll();

// Livres similaires
$stmt = $pdo->prepare("SELECT * FROM livres WHERE categorie = ? AND id != ? LIMIT 4");
$stmt->execute([$book['categorie'], $id]);
$similar_books = $stmt->fetchAll();

// Vérifier si déjà emprunté par l'utilisateur
$emprunt_en_cours = null;
if ($membre_id) {
    $stmt = $pdo->prepare("SELECT * FROM emprunts WHERE livre_id = ? AND membre_id = ? AND statut = 'en_cours'");
    $stmt->execute([$id, $membre_id]);
    $emprunt_en_cours = $stmt->fetch();
}

// Date de retour si indisponible
$date_retour = null;
if (!$book['disponible']) {
    $stmt = $pdo->prepare("SELECT date_retour_prevue FROM emprunts WHERE livre_id = ? AND statut = 'en_cours' ORDER BY date_retour_prevue ASC LIMIT 1");
    $stmt->execute([$id]);
    $date_retour = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($book['titre']); ?> - BookHub Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body.public-body { background: #0f0f13; color: #e0e0e0; font-family: 'DM Sans', sans-serif; }
        .book-detail-grid { display: grid; grid-template-columns: 400px 1fr; gap: 4rem; margin-top: 3rem; }
        .book-cover img { width: 100%; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.5); }
        .book-info h1 { font-family: 'Playfair Display', serif; font-size: 3rem; margin-bottom: 0.5rem; }
        .author { font-size: 1.5rem; color: #bb86fc; margin-bottom: 2rem; }
        .meta-info { display: flex; gap: 2rem; margin-bottom: 2rem; color: #999; }
        .description { font-size: 1.1rem; line-height: 1.8; margin-bottom: 3rem; }

        .action-box { background: #1a1a20; padding: 2rem; border-radius: 15px; margin-bottom: 3rem; }
        .stars { color: #ffb400; font-size: 1.2rem; }

        .reviews-section { margin-top: 5rem; }
        .review-card { background: #1a1a20; padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; }
        .review-header { display: flex; justify-content: space-between; margin-bottom: 1rem; }

        .similar-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 2rem; margin-top: 2rem; }
        .similar-card img { width: 100%; height: 250px; object-fit: cover; border-radius: 10px; }

        .badge { padding: 5px 15px; border-radius: 20px; font-weight: bold; }
        .badge-dispo { background: #27ae60; }
        .badge-indispo { background: #e74c3c; }

        textarea { width: 100%; background: #2a2a35; border: none; color: white; padding: 1rem; border-radius: 10px; margin-top: 1rem; }
        select.note-select { background: #2a2a35; color: white; border: none; padding: 0.5rem; border-radius: 5px; }
    </style>
</head>
<body class="public-body">
    <header class="main-header">
        <div class="container">
            <h1><a href="index.php" style="color: white; text-decoration: none;">BookHub Pro</a></h1>
            <nav>
                <a href="index.php">Catalogue</a>
                <?php if (isset($_SESSION['membre_id'])): ?>
                    <a href="mon-compte.php">Mon Compte</a>
                    <a href="logout.php">Déconnexion</a>
                <?php else: ?>
                    <a href="login.php">Connexion</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert success" style="margin-top: 2rem;"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="book-detail-grid">
            <div class="book-cover">
                <?php if ($book['image']): ?>
                    <img src="../uploads/<?php echo htmlspecialchars($book['image']); ?>" alt="<?php echo htmlspecialchars($book['titre']); ?>">
                <?php else: ?>
                    <div style="height: 500px; background: #1a1a20; display: flex; align-items: center; justify-content: center; border-radius: 20px;">Pas d'image</div>
                <?php endif; ?>
            </div>

            <div class="book-info">
                <h1><?php echo htmlspecialchars($book['titre']); ?></h1>
                <p class="author">Par <?php echo htmlspecialchars($book['auteur']); ?></p>

                <div class="meta-info">
                    <span>Année : <?php echo $book['annee']; ?></span>
                    <span>Catégorie : <?php echo htmlspecialchars($book['categorie']); ?></span>
                    <span>ISBN : <?php echo htmlspecialchars($book['isbn']); ?></span>
                </div>

                <div style="margin-bottom: 2rem;">
                    <span class="stars">
                        <?php
                        $note = round($book['note_moyenne'] ?? 0);
                        echo str_repeat('★', $note) . str_repeat('☆', 5 - $note);
                        ?>
                    </span>
                    <span style="margin-left: 10px; color: #999;">(<?php echo round($book['note_moyenne'] ?? 0, 1); ?>/5)</span>
                    <span style="margin-left: 20px; color: #999;">🔥 <?php echo $book['total_emprunts']; ?> emprunts</span>
                </div>

                <div class="description">
                    <?php echo nl2br(htmlspecialchars($book['description'] ?? 'Aucune description disponible.')); ?>
                </div>

                <div class="action-box">
                    <div style="margin-bottom: 1.5rem;">
                        Statut :
                        <?php if ($book['disponible']): ?>
                            <span class="badge badge-dispo">Disponible</span>
                        <?php else: ?>
                            <span class="badge badge-indispo">Emprunté</span>
                            <small style="display: block; margin-top: 5px; color: #999;">
                                Prévu le : <?php echo date('d/m/Y', strtotime($date_retour)); ?>
                            </small>
                        <?php endif; ?>
                    </div>

                    <?php if ($membre_id): ?>
                        <form action="livre.php?id=<?php echo $id; ?>" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">

                            <?php if ($book['disponible']): ?>
                                <button type="submit" name="action" value="emprunter" class="btn">Emprunter ce livre</button>
                            <?php elseif ($emprunt_en_cours): ?>
                                <div class="alert success">Vous avez ce livre. Retour prévu le <?php echo date('d/m/Y', strtotime($emprunt_en_cours['date_retour_prevue'])); ?></div>
                            <?php else: ?>
                                <button type="submit" name="action" value="reserver" class="btn btn-edit">Réserver le prochain exemplaire</button>
                            <?php endif; ?>
                        </form>
                    <?php else: ?>
                        <p><a href="login.php" style="color: var(--accent);">Connectez-vous</a> pour emprunter ou réserver ce livre.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <section class="reviews-section">
            <h2>Avis des lecteurs</h2>
            <?php if ($membre_id): ?>
                <div class="review-card">
                    <h3>Laisser un avis</h3>
                    <form action="livre.php?id=<?php echo $id; ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                        <input type="hidden" name="action" value="avis">
                        <div style="margin-top: 1rem;">
                            Note :
                            <select name="note" class="note-select" required>
                                <option value="5">5 - Excellent</option>
                                <option value="4">4 - Très bon</option>
                                <option value="3">3 - Moyen</option>
                                <option value="2">2 - Décevant</option>
                                <option value="1">1 - À éviter</option>
                            </select>
                        </div>
                        <textarea name="commentaire" rows="4" placeholder="Votre commentaire..." required></textarea>
                        <button type="submit" class="btn" style="margin-top: 1rem;">Publier mon avis</button>
                    </form>
                </div>
            <?php else: ?>
                <p style="margin-bottom: 2rem;"><a href="login.php" style="color: var(--accent);">Connectez-vous</a> pour laisser un avis.</p>
            <?php endif; ?>

            <?php if (empty($reviews)): ?>
                <p>Aucun avis pour le moment.</p>
            <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <strong><?php echo htmlspecialchars($rev['prenom']); ?></strong>
                            <span class="stars"><?php echo str_repeat('★', $rev['note']) . str_repeat('☆', 5 - $rev['note']); ?></span>
                        </div>
                        <p><?php echo nl2br(htmlspecialchars($rev['commentaire'])); ?></p>
                        <small style="color: #666; display: block; margin-top: 1rem;"><?php echo date('d/m/Y', strtotime($rev['date_avis'])); ?></small>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section style="margin-top: 5rem; margin-bottom: 5rem;">
            <h2>Dans la même catégorie</h2>
            <div class="similar-grid">
                <?php foreach ($similar_books as $sim): ?>
                    <div class="similar-card">
                        <a href="livre.php?id=<?php echo $sim['id']; ?>" style="text-decoration: none; color: inherit;">
                            <?php if ($sim['image']): ?>
                                <img src="../uploads/<?php echo htmlspecialchars($sim['image']); ?>" alt="">
                            <?php else: ?>
                                <div style="height: 250px; background: #1a1a20; border-radius: 10px;"></div>
                            <?php endif; ?>
                            <h4 style="margin-top: 10px;"><?php echo htmlspecialchars($sim['titre']); ?></h4>
                            <p style="font-size: 0.8rem; color: #999;"><?php echo htmlspecialchars($sim['auteur']); ?></p>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</body>
</html>

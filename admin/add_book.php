<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirect_if_not_logged_in();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $auteur = trim($_POST['auteur'] ?? '');
    $annee = trim($_POST['annee'] ?? '');
    $categorie = trim($_POST['categorie'] ?? '');

    // Validation
    if (empty($titre)) $errors[] = "Le titre est obligatoire.";
    if (empty($auteur)) $errors[] = "L'auteur est obligatoire.";
    if (!is_numeric($annee) || $annee < 0) $errors[] = "L'année doit être un nombre valide.";
    if (empty($categorie)) $errors[] = "La catégorie est obligatoire.";

    $image_name = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image_name = handle_image_upload($_FILES['image']);
        if (!$image_name) {
            $errors[] = "Erreur lors de l'upload de l'image (format non supporté).";
        }
    }

    if (empty($errors)) {
        $data = [
            'titre' => $titre,
            'auteur' => $auteur,
            'annee' => $annee,
            'categorie' => $categorie,
            'image' => $image_name
        ];

        if (add_book($pdo, $data)) {
            header('Location: index.php?msg=' . urlencode('Livre ajouté avec succès'));
            exit;
        } else {
            $errors[] = "Une erreur est survenue lors de l'ajout en base de données.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un livre - Administration</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <h1>Ajouter un livre</h1>
            <nav>
                <a href="index.php">Retour au dashboard</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="form-container">
            <?php if (!empty($errors)): ?>
                <div class="alert error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="add_book.php" method="POST" enctype="multipart/form-data" class="book-form" id="bookForm">
                <div class="form-group">
                    <label for="titre">Titre</label>
                    <input type="text" id="titre" name="titre" required>
                </div>
                <div class="form-group">
                    <label for="auteur">Auteur</label>
                    <input type="text" id="auteur" name="auteur" required>
                </div>
                <div class="form-group">
                    <label for="annee">Année</label>
                    <input type="number" id="annee" name="annee" required>
                </div>
                <div class="form-group">
                    <label for="categorie">Catégorie</label>
                    <input type="text" id="categorie" name="categorie" required>
                </div>
                <div class="form-group">
                    <label for="image">Image de couverture</label>
                    <input type="file" id="image" name="image" accept="image/*">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-add">Ajouter le livre</button>
                    <a href="index.php" class="btn-cancel">Annuler</a>
                </div>
            </form>
        </div>
    </main>

    <script src="../assets/js/script.js"></script>
</body>
</html>

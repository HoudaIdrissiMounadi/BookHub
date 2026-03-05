<?php
require_once 'db.php';

/**
 * Récupère les livres avec pagination, recherche, filtrage et tri.
 */
function get_books($pdo, $search = '', $category = '', $sort_by = 'titre', $limit = 10, $offset = 0) {
    $sql = "SELECT * FROM livres WHERE (titre LIKE :search OR auteur LIKE :search)";
    $params = [':search' => '%' . $search . '%'];

    if ($category !== '') {
        $sql .= " AND categorie = :category";
        $params[':category'] = $category;
    }

    // Autoriser uniquement certains tris pour éviter l'injection SQL
    $allowed_sort = ['titre', 'auteur', 'annee'];
    if (!in_array($sort_by, $allowed_sort)) {
        $sort_by = 'titre';
    }
    $sql .= " ORDER BY $sort_by ASC LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':search', $params[':search'], PDO::PARAM_STR);
    if ($category !== '') {
        $stmt->bindValue(':category', $params[':category'], PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Compte le nombre total de livres filtrés.
 */
function count_books($pdo, $search = '', $category = '') {
    $sql = "SELECT COUNT(*) FROM livres WHERE (titre LIKE :search OR auteur LIKE :search)";
    $params = [':search' => '%' . $search . '%'];

    if ($category !== '') {
        $sql .= " AND categorie = :category";
        $params[':category'] = $category;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

/**
 * Récupère un livre par son ID.
 */
function get_book_by_id($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM livres WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Récupère toutes les catégories distinctes.
 */
function get_categories($pdo) {
    $stmt = $pdo->query("SELECT DISTINCT categorie FROM livres ORDER BY categorie");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Ajoute un nouveau livre.
 */
function add_book($pdo, $data) {
    $sql = "INSERT INTO livres (titre, auteur, annee, categorie, image) VALUES (:titre, :auteur, :annee, :categorie, :image)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':titre' => $data['titre'],
        ':auteur' => $data['auteur'],
        ':annee' => $data['annee'],
        ':categorie' => $data['categorie'],
        ':image' => $data['image']
    ]);
}

/**
 * Modifie un livre existant.
 */
function update_book($pdo, $data) {
    $sql = "UPDATE livres SET titre = :titre, auteur = :auteur, annee = :annee, categorie = :categorie, image = :image WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':titre' => $data['titre'],
        ':auteur' => $data['auteur'],
        ':annee' => $data['annee'],
        ':categorie' => $data['categorie'],
        ':image' => $data['image'],
        ':id' => $data['id']
    ]);
}

/**
 * Supprime un livre par son ID.
 */
function delete_book($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM livres WHERE id = ?");
    return $stmt->execute([$id]);
}

/**
 * Gère l'upload d'image.
 */
function handle_image_upload($file, $target_dir = '../uploads/') {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $imageFileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($imageFileType, $allowed_types)) {
        return null;
    }

    $new_filename = uniqid() . '.' . $imageFileType;
    $target_file = $target_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return $new_filename;
    }

    return null;
}
?>

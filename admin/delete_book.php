<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirect_if_not_logged_in();

$id = $_GET['id'] ?? null;

if ($id) {
    $book = get_book_by_id($pdo, $id);
    if ($book) {
        // Supprimer l'image associée si elle existe
        if ($book['image'] && file_exists('../uploads/' . $book['image'])) {
            unlink('../uploads/' . $book['image']);
        }

        if (delete_book($pdo, $id)) {
            header('Location: index.php?msg=' . urlencode('Livre supprimé avec succès'));
            exit;
        }
    }
}

header('Location: index.php');
exit;
?>

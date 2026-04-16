<?php
/**
 * BookHub Pro - Toggle Favoris API
 */
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['error' => 'Non connecté']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$book_id = (int)($input['book_id'] ?? 0);
$user_id = $_SESSION['membre_id'];

if (!$book_id) {
    echo json_encode(['error' => 'ID livre manquant']);
    exit;
}

// Vérifier si déjà favori
$stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND book_id = ?");
$stmt->execute([$user_id, $book_id]);
$fav = $stmt->fetch();

if ($fav) {
    // Supprimer
    $stmt = $pdo->prepare("DELETE FROM favorites WHERE id = ?");
    $stmt->execute([$fav['id']]);
    $status = 'removed';
} else {
    // Ajouter
    $stmt = $pdo->prepare("INSERT INTO favorites (user_id, book_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $book_id]);
    $status = 'added';
}

// Nouveau compte
$stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE book_id = ?");
$stmt->execute([$book_id]);
$count = $stmt->fetchColumn();

echo json_encode(['status' => $status, 'count' => $count]);

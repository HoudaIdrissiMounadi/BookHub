<?php
/**
 * BookHub Pro - Fonctions Core
 */

require_once __DIR__ . '/db.php';

/**
 * Récupère les livres avec pagination, recherche, filtrage et tri.
 */
function get_books($pdo, $search = '', $category = '', $sort_by = 'titre', $limit = 12, $offset = 0) {
    $sql = "SELECT l.*,
            (SELECT AVG(note) FROM avis WHERE livre_id = l.id) as note_moyenne,
            (SELECT COUNT(*) FROM emprunts WHERE livre_id = l.id) as nb_emprunts
            FROM livres l
            WHERE (l.titre LIKE :search OR l.auteur LIKE :search OR l.isbn LIKE :search)";

    $params = [':search' => '%' . $search . '%'];

    if ($category !== '') {
        $sql .= " AND l.categorie = :category";
        $params[':category'] = $category;
    }

    $allowed_sort = [
        'titre' => 'l.titre ASC',
        'auteur' => 'l.auteur ASC',
        'annee' => 'l.annee DESC',
        'popularite' => 'nb_emprunts DESC'
    ];

    $order_by = $allowed_sort[$sort_by] ?? 'l.titre ASC';

    $sql .= " ORDER BY $order_by LIMIT :limit OFFSET :offset";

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
    $sql = "SELECT COUNT(*) FROM livres WHERE (titre LIKE :search OR auteur LIKE :search OR isbn LIKE :search)";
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
    $stmt = $pdo->prepare("SELECT l.*,
                           (SELECT AVG(note) FROM avis WHERE livre_id = l.id) as note_moyenne,
                           (SELECT COUNT(*) FROM emprunts WHERE livre_id = l.id) as total_emprunts
                           FROM livres l WHERE l.id = ?");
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
 * Emprunte un livre.
 * @return int|bool ID de l'emprunt ou false
 */
function emprunter_livre($pdo, $livre_id, $membre_id, $duree_jours = 14) {
    try {
        $pdo->beginTransaction();

        // Vérifier disponibilité
        $stmt = $pdo->prepare("SELECT disponible FROM livres WHERE id = ? FOR UPDATE");
        $stmt->execute([$livre_id]);
        $livre = $stmt->fetch();

        if (!$livre || !$livre['disponible']) {
            $pdo->rollBack();
            return false;
        }

        // Créer l'emprunt
        $date_emprunt = date('Y-m-d');
        $date_retour_prevue = date('Y-m-d', strtotime("+$duree_jours days"));

        $stmt = $pdo->prepare("INSERT INTO emprunts (livre_id, membre_id, date_emprunt, date_retour_prevue, statut) VALUES (?, ?, ?, ?, 'en_cours')");
        $stmt->execute([$livre_id, $membre_id, $date_emprunt, $date_retour_prevue]);
        $emprunt_id = $pdo->lastInsertId();

        // Mettre à jour livre
        $stmt = $pdo->prepare("UPDATE livres SET disponible = 0 WHERE id = ?");
        $stmt->execute([$livre_id]);

        $pdo->commit();
        return $emprunt_id;
    } catch (\Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

/**
 * Retourne un livre.
 */
function retourner_livre($pdo, $emprunt_id) {
    try {
        $pdo->beginTransaction();

        // Récupérer infos emprunt
        $stmt = $pdo->prepare("SELECT livre_id FROM emprunts WHERE id = ? FOR UPDATE");
        $stmt->execute([$emprunt_id]);
        $emprunt = $stmt->fetch();

        if (!$emprunt) {
            $pdo->rollBack();
            return false;
        }

        $livre_id = $emprunt['livre_id'];

        // Mettre à jour l'emprunt
        $stmt = $pdo->prepare("UPDATE emprunts SET date_retour_reelle = CURDATE(), statut = 'rendu' WHERE id = ?");
        $stmt->execute([$emprunt_id]);

        // Remettre disponible
        $stmt = $pdo->prepare("UPDATE livres SET disponible = 1 WHERE id = ?");
        $stmt->execute([$livre_id]);

        // Gérer réservation
        $stmt = $pdo->prepare("SELECT id FROM reservations WHERE livre_id = ? AND statut = 'en_attente' ORDER BY date_reservation ASC LIMIT 1");
        $stmt->execute([$livre_id]);
        $res = $stmt->fetch();

        if ($res) {
            $stmt = $pdo->prepare("UPDATE reservations SET statut = 'confirmee' WHERE id = ?");
            $stmt->execute([$res['id']]);
        }

        $pdo->commit();
        return true;
    } catch (\Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

/**
 * Récupère les emprunts en retard.
 */
function get_emprunts_en_retard($pdo) {
    $sql = "SELECT e.*, l.titre, l.auteur, m.nom, m.prenom, m.email, m.telephone,
            DATEDIFF(CURDATE(), e.date_retour_prevue) as jours_retard
            FROM emprunts e
            JOIN livres l ON e.livre_id = l.id
            JOIN membres m ON e.membre_id = m.id
            WHERE e.date_retour_prevue < CURDATE() AND e.statut = 'en_cours'";
    return $pdo->query($sql)->fetchAll();
}

/**
 * Historique des emprunts d'un membre.
 */
function get_emprunts_membre($pdo, $membre_id) {
    $stmt = $pdo->prepare("SELECT e.*, l.titre, l.auteur, l.image
                           FROM emprunts e
                           JOIN livres l ON e.livre_id = l.id
                           WHERE e.membre_id = ?
                           ORDER BY e.date_emprunt DESC");
    $stmt->execute([$membre_id]);
    return $stmt->fetchAll();
}

/**
 * Prolonge un emprunt.
 */
function prolonger_emprunt($pdo, $emprunt_id, $jours_supplementaires = 7) {
    try {
        // Vérifier si déjà réservé
        $stmt = $pdo->prepare("SELECT livre_id FROM emprunts WHERE id = ?");
        $stmt->execute([$emprunt_id]);
        $livre_id = $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE livre_id = ? AND statut = 'en_attente'");
        $stmt->execute([$livre_id]);
        if ($stmt->fetchColumn() > 0) {
            return false; // Impossible de prolonger si réservé
        }

        $stmt = $pdo->prepare("UPDATE emprunts SET date_retour_prevue = DATE_ADD(date_retour_prevue, INTERVAL ? DAY) WHERE id = ? AND statut = 'en_cours'");
        return $stmt->execute([$jours_supplementaires, $emprunt_id]);
    } catch (\Exception $e) {
        return false;
    }
}

/**
 * Récupère les statistiques du dashboard avec cache.
 */
function get_dashboard_stats($pdo) {
    if (isset($_SESSION['dashboard_stats_cache']) &&
        (time() - $_SESSION['dashboard_stats_time'] < 60)) {
        return $_SESSION['dashboard_stats_cache'];
    }

    $stats = [];

    // Stats globales en une requête
    $sql = "SELECT
            (SELECT COUNT(*) FROM livres) as total_livres,
            (SELECT COUNT(*) FROM livres WHERE disponible = 1) as livres_disponibles,
            (SELECT COUNT(*) FROM livres WHERE disponible = 0) as livres_empruntes,
            (SELECT COUNT(*) FROM membres WHERE actif = 1) as total_membres,
            (SELECT COUNT(*) FROM emprunts WHERE statut = 'en_cours') as emprunts_en_cours,
            (SELECT COUNT(*) FROM emprunts WHERE date_retour_prevue < CURDATE() AND statut = 'en_cours') as emprunts_en_retard,
            (SELECT COUNT(*) FROM reservations WHERE statut = 'en_attente') as reservations_en_attente,
            (SELECT COUNT(*) FROM membres WHERE date_inscription >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) as nouveaux_membres_ce_mois";

    $stats = $pdo->query($sql)->fetch();

    // Emprunts par mois (6 derniers mois)
    $sql_months = "SELECT DATE_FORMAT(date_emprunt, '%Y-%m') as mois, COUNT(*) as nb
                   FROM emprunts
                   WHERE date_emprunt >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                   GROUP BY mois ORDER BY mois ASC";
    $months_data = $pdo->query($sql_months)->fetchAll();
    $stats['emprunts_par_mois'] = [];
    foreach ($months_data as $row) {
        $stats['emprunts_par_mois'][$row['mois']] = $row['nb'];
    }

    // Top 5 livres
    $sql_top = "SELECT l.titre, COUNT(e.id) as nb_emprunts
                FROM livres l
                JOIN emprunts e ON l.id = e.livre_id
                GROUP BY l.id ORDER BY nb_emprunts DESC LIMIT 5";
    $stats['top_livres'] = $pdo->query($sql_top)->fetchAll();

    // Stats par catégorie
    $sql_cat = "SELECT categorie, COUNT(*) as nb FROM livres GROUP BY categorie";
    $stats['categories_stats'] = $pdo->query($sql_cat)->fetchAll();

    $_SESSION['dashboard_stats_cache'] = $stats;
    $_SESSION['dashboard_stats_time'] = time();

    return $stats;
}

/**
 * Gère l'upload d'image.
 */
function handle_image_upload($file, $target_dir = '../uploads/') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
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

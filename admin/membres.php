<?php
/**
 * BookHub Pro - Gestion Membres (Admin)
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

redirect_if_not_logged_in();

$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="membres_export_' . date('Y-m-d') . '.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Nom', 'Prenom', 'Email', 'Telephone', 'Inscription', 'Total Emprunts', 'Emprunts en cours']);

    $sql = "SELECT m.*,
            (SELECT COUNT(*) FROM emprunts WHERE membre_id = m.id) as total_emprunts,
            (SELECT COUNT(*) FROM emprunts WHERE membre_id = m.id AND statut = 'en_cours') as en_cours_emprunts
            FROM membres m";
    $stmt = $pdo->query($sql);
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['id'], $row['nom'], $row['prenom'], $row['email'], $row['telephone'],
            $row['date_inscription'], $row['total_emprunts'], $row['en_cours_emprunts']
        ]);
    }
    fclose($output);
    exit;
}

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) die("CSRF invalid");

    if ($_POST['action'] === 'toggle_status') {
        $stmt = $pdo->prepare("UPDATE membres SET actif = NOT actif WHERE id = ?");
        $stmt->execute([(int)$_POST['membre_id']]);
    }
}

// Stats rapides
$total_m = $pdo->query("SELECT COUNT(*) FROM membres")->fetchColumn();
$actifs_mois = $pdo->query("SELECT COUNT(*) FROM membres WHERE date_inscription >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
$retards_m = $pdo->query("SELECT COUNT(DISTINCT membre_id) FROM emprunts WHERE date_retour_prevue < CURDATE() AND statut = 'en_cours'")->fetchColumn();

// Liste membres
$sql = "SELECT m.*,
        (SELECT COUNT(*) FROM emprunts WHERE membre_id = m.id AND statut = 'en_cours') as nb_en_cours
        FROM membres m
        WHERE m.nom LIKE :s OR m.email LIKE :s
        ORDER BY m.date_inscription DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':s', "%$search%", PDO::PARAM_STR);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$membres = $stmt->fetchAll();

$count_sql = "SELECT COUNT(*) FROM membres WHERE nom LIKE ? OR email LIKE ?";
$stmt_count = $pdo->prepare($count_sql);
$stmt_count->execute(["%$search%", "%$search%"]);
$total_pages = ceil($stmt_count->fetchColumn() / $limit);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Membres - BookHub Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .admin-main { margin-left: 280px; padding: 2rem; }
        .sidebar { background: #1a1a20; color: white; width: 250px; min-height: 100vh; padding: 2rem; position: fixed; }
        .mini-stats { display: flex; gap: 2rem; margin-bottom: 2rem; }
        .m-card { background: #f8f9fa; padding: 1rem 2rem; border-radius: 8px; border-left: 4px solid var(--primary-color); }
        .m-card h4 { font-size: 0.8rem; color: #666; }
        .m-card p { font-size: 1.5rem; font-weight: bold; }
    </style>
</head>
<body class="admin-body">
    <div class="sidebar">
        <h2>BookHub Admin</h2>
        <nav class="sidebar-nav" style="margin-top: 3rem;">
            <a href="index.php">Dashboard</a>
            <a href="add_book.php">Ajouter un livre</a>
            <a href="membres.php" class="active">Membres</a>
            <a href="#">Emprunts</a>
            <a href="#">Réservations</a>
            <hr style="border: 0; border-top: 1px solid #333; margin: 1rem 0;">
            <a href="/">Voir le site</a>
            <a href="/public/logout.php">Déconnexion</a>
        </nav>
    </div>

    <main class="admin-main">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <div>
                <h1>Gestion des membres</h1>
                <p>Liste et administration des lecteurs</p>
            </div>
            <a href="?export=csv" class="btn">Exporter CSV</a>
        </header>

        <div class="mini-stats">
            <div class="m-card">
                <h4>Total membres</h4>
                <p><?php echo $total_m; ?></p>
            </div>
            <div class="m-card" style="border-left-color: #27ae60;">
                <h4>Nouveaux (30j)</h4>
                <p><?php echo $actifs_mois; ?></p>
            </div>
            <div class="m-card" style="border-left-color: #e74c3c;">
                <h4>Avec retards</h4>
                <p><?php echo $retards_m; ?></p>
            </div>
        </div>

        <section class="search-sort-section">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Nom ou email..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn">Rechercher</button>
            </form>
        </section>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Membre</th>
                    <th>Email / Tél</th>
                    <th>Inscription</th>
                    <th>Emprunts</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($membres as $m): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($m['nom'] . ' ' . $m['prenom']); ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($m['email']); ?><br>
                            <small><?php echo htmlspecialchars($m['telephone']); ?></small>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($m['date_inscription'])); ?></td>
                        <td><?php echo $m['nb_en_cours']; ?> en cours</td>
                        <td>
                            <span class="badge <?php echo $m['actif'] ? 'badge-dispo' : 'badge-indispo'; ?>">
                                <?php echo $m['actif'] ? 'Actif' : 'Bloqué'; ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                                <input type="hidden" name="membre_id" value="<?php echo $m['id']; ?>">
                                <button type="submit" name="action" value="toggle_status" class="btn-edit">
                                    <?php echo $m['actif'] ? 'Bloquer' : 'Activer'; ?>
                                </button>
                            </form>
                            <a href="membre_detail.php?id=<?php echo $m['id']; ?>" class="btn-add" style="background: #3498db; margin-left: 5px;">Détails</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="btn <?php echo $page === $i ? 'btn-primary' : 'btn-glass'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>

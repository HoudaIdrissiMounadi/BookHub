<?php
/**
 * BookHub Pro - Admin Dashboard
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

redirect_if_not_logged_in();

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) die("CSRF invalid");

    if ($_POST['action'] === 'marquer_rendu') {
        retourner_livre($pdo, (int)$_POST['emprunt_id']);
        header('Location: index.php?msg=Livre marqué comme rendu');
        exit;
    }
}

$stats = get_dashboard_stats($pdo);
$retards = get_emprunts_en_retard($pdo);

// Derniers logs
$logs = $pdo->query("SELECT * FROM logs ORDER BY created_at DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - BookHub Pro Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stats-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .stat-card h3 { font-size: 0.8rem; color: #666; text-transform: uppercase; margin-bottom: 0.5rem; }
        .stat-card .value { font-size: 2rem; font-weight: bold; color: var(--secondary-color); }

        .alert-retard { background: #fff5f5; border: 1px solid #feb2b2; padding: 1.5rem; border-radius: 10px; margin-bottom: 2rem; }
        .alert-retard h2 { color: #c53030; margin-bottom: 1rem; }

        .dashboard-row { display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-bottom: 2rem; }
        .chart-container { background: white; padding: 1.5rem; border-radius: 10px; }

        .top-books { background: white; padding: 1.5rem; border-radius: 10px; }
        .progress-bar { height: 8px; background: #eee; border-radius: 4px; margin-top: 5px; overflow: hidden; }
        .progress-fill { height: 100%; background: var(--primary-color); }

        .sidebar { background: #1a1a20; color: white; width: 250px; min-height: 100vh; padding: 2rem; position: fixed; }
        .admin-main { margin-left: 280px; padding: 2rem; }
        .sidebar-nav a { display: block; color: #999; text-decoration: none; padding: 0.8rem 0; transition: 0.3s; }
        .sidebar-nav a:hover, .sidebar-nav a.active { color: white; }
    </style>
</head>
<body class="admin-body">
    <div class="sidebar">
        <h2>BookHub Admin</h2>
        <nav class="sidebar-nav" style="margin-top: 3rem;">
            <a href="index.php" class="active">Dashboard</a>
            <a href="add_book.php">Ajouter un livre</a>
            <a href="membres.php">Membres</a>
            <a href="#">Emprunts</a>
            <a href="#">Réservations</a>
            <hr style="border: 0; border-top: 1px solid #333; margin: 1rem 0;">
            <a href="../index.php">Voir le site</a>
            <a href="logout.php">Déconnexion</a>
        </nav>
    </div>

    <main class="admin-main">
        <header class="page-header">
            <h1>Tableau de bord</h1>
            <p>Aperçu global de la bibliothèque</p>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Livres</h3>
                <div class="value"><?php echo $stats['total_livres']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Disponibles</h3>
                <div class="value" style="color: #27ae60;"><?php echo $stats['livres_disponibles']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Emprunts Actifs</h3>
                <div class="value" style="color: #3498db;"><?php echo $stats['emprunts_en_cours']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Membres</h3>
                <div class="value"><?php echo $stats['total_membres']; ?></div>
            </div>
            <div class="stat-card">
                <h3>En Retard</h3>
                <div class="value" style="color: #e74c3c;"><?php echo $stats['emprunts_en_retard']; ?></div>
            </div>
        </div>

        <?php if (!empty($retards)): ?>
            <section class="alert-retard">
                <h2>⚠️ Emprunts en retard</h2>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Livre</th>
                            <th>Membre</th>
                            <th>Tél</th>
                            <th>Prévu le</th>
                            <th>Retard</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($retards as $r): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($r['titre']); ?></td>
                                <td><?php echo htmlspecialchars($r['nom'] . ' ' . $r['prenom']); ?></td>
                                <td><?php echo htmlspecialchars($r['telephone']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($r['date_retour_prevue'])); ?></td>
                                <td style="color: red; font-weight: bold;"><?php echo $r['jours_retard']; ?> j</td>
                                <td>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                                        <input type="hidden" name="emprunt_id" value="<?php echo $r['id']; ?>">
                                        <button type="submit" name="action" value="marquer_rendu" class="btn btn-add">Rendu</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>

        <div class="dashboard-row">
            <div class="chart-container">
                <h3>Activité des emprunts (6 mois)</h3>
                <canvas id="empruntsChart"></canvas>
            </div>

            <div class="top-books">
                <h3>Top 5 Livres</h3>
                <?php
                $max_emprunts = !empty($stats['top_livres']) ? $stats['top_livres'][0]['nb_emprunts'] : 1;
                foreach ($stats['top_livres'] as $book):
                    $percent = ($book['nb_emprunts'] / $max_emprunts) * 100;
                ?>
                    <div style="margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.9rem;">
                            <span><?php echo htmlspecialchars($book['titre']); ?></span>
                            <strong><?php echo $book['nb_emprunts']; ?></strong>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $percent; ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <section>
            <h3>Dernières activités</h3>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Description</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($log['action']); ?></strong></td>
                            <td><?php echo htmlspecialchars($log['description']); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($log['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

    <script>
        const ctx = document.getElementById('empruntsChart').getContext('2d');
        const data = <?php echo json_encode($stats['emprunts_par_mois']); ?>;

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: Object.keys(data),
                datasets: [{
                    label: 'Emprunts',
                    data: Object.values(data),
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f0f0f0' } },
                    x: { grid: { display: false } }
                },
                plugins: { legend: { display: false } }
            }
        });
    </script>
</body>
</html>

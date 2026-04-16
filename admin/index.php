<?php
/**
 * BookHub Pro - Admin Dashboard (V2)
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

require_admin();

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) die("CSRF invalid");

    if ($_POST['action'] === 'marquer_rendu') {
        retourner_livre($pdo, (int)$_POST['emprunt_id']);
        header('Location: /admin?msg=Livre marqué comme rendu');
        exit;
    }
}

$stats = get_dashboard_stats($pdo);
$retards = get_emprunts_en_retard($pdo);
$logs = $pdo->query("SELECT * FROM logs ORDER BY created_at DESC LIMIT 20")->fetchAll();

// Charts specific data
$cat_data = $stats['categories_stats'];
$reg_data = $pdo->query("SELECT DATE(date_inscription) as d, COUNT(*) as nb FROM membres WHERE date_inscription >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY d ORDER BY d ASC")->fetchAll();

// Top 10 books
$top_books = $pdo->query("SELECT l.*, AVG(a.note) as avg_note, COUNT(a.id) as nb_avis
                          FROM livres l LEFT JOIN avis a ON l.id = a.livre_id
                          GROUP BY l.id ORDER BY avg_note DESC, nb_avis DESC LIMIT 10")->fetchAll();

// Latest members
$latest_members = $pdo->query("SELECT * FROM membres ORDER BY date_inscription DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - BookHub Pro</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .admin-layout { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background: #1a1a25; border-right: 1px solid var(--glass-border); position: fixed; height: 100vh; padding: 2rem; }
        .main-content { flex: 1; margin-left: 280px; padding: 3rem; background: #0b0b14; }

        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 3rem; }
        .kpi-card { padding: 1.5rem; border-left: 4px solid var(--primary); }
        .kpi-card h4 { color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase; }
        .kpi-card .value { font-size: 1.8rem; font-weight: bold; margin-top: 5px; }

        .chart-row { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 3rem; }
        .chart-card { background: var(--card-bg); padding: 2rem; border-radius: 15px; border: 1px solid var(--glass-border); }

        .admin-table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        .admin-table th { text-align: left; padding: 1rem; color: var(--primary); border-bottom: 1px solid var(--glass-border); }
        .admin-table td { padding: 1rem; border-bottom: 1px solid rgba(255,255,255,0.05); }

        .member-avatar { width: 35px; height: 35px; border-radius: 50%; background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: bold; }
    </style>
</head>
<body class="public-body">
    <div class="admin-layout">
        <aside class="sidebar">
            <h2 class="font-title" style="margin-bottom: 3rem; color: var(--primary);">BookHub Admin</h2>
            <nav class="sidebar-nav">
                <a href="index.php" style="display: block; padding: 1rem 0; color: white;">📊 Dashboard</a>
                <a href="#" style="display: block; padding: 1rem 0; color: var(--text-muted);">📚 Livres</a>
                <a href="membres.php" style="display: block; padding: 1rem 0; color: var(--text-muted);">👥 Membres</a>
                <a href="#" style="display: block; padding: 1rem 0; color: var(--text-muted);">💬 Avis</a>
                <hr style="border: 0; border-top: 1px solid var(--glass-border); margin: 2rem 0;">
                <a href="/" style="display: block; padding: 1rem 0; color: var(--accent);">⬅️ Retour au site</a>
                <a href="/public/logout.php" style="display: block; padding: 1rem 0; color: #ef4444;">🚪 Déconnexion</a>
            </nav>
        </aside>

        <main class="main-content">
            <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 3rem;">
                <h1 class="font-title">Tableau de bord</h1>
                <div style="display: flex; gap: 1rem;">
                    <button class="btn btn-primary">➕ Ajouter Livre</button>
                    <button class="btn btn-accent">📥 Export CSV</button>
                </div>
            </header>

            <div class="kpi-grid">
                <div class="glass-card kpi-card">
                    <h4>Total Livres</h4>
                    <div class="value"><?php echo $stats['total_livres']; ?></div>
                </div>
                <div class="glass-card kpi-card" style="border-left-color: #27ae60;">
                    <h4>Disponibles</h4>
                    <div class="value"><?php echo $stats['livres_disponibles']; ?></div>
                </div>
                <div class="glass-card kpi-card" style="border-left-color: #3498db;">
                    <h4>Emprunts Actifs</h4>
                    <div class="value"><?php echo $stats['emprunts_en_cours']; ?></div>
                </div>
                <div class="glass-card kpi-card" style="border-left-color: #e74c3c;">
                    <h4>En Retard</h4>
                    <div class="value"><?php echo $stats['emprunts_en_retard']; ?></div>
                </div>
            </div>

            <?php if (!empty($retards)): ?>
                <section class="glass-card" style="padding: 2rem; margin-bottom: 3rem; border-left: 4px solid #e74c3c;">
                    <h2 style="color: #e74c3c; margin-bottom: 1.5rem;">⚠️ Emprunts en retard</h2>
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
                                    <td style="color: #ef4444; font-weight: bold;"><?php echo $r['jours_retard']; ?> j</td>
                                    <td>
                                        <form method="POST">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                                            <input type="hidden" name="emprunt_id" value="<?php echo $r['id']; ?>">
                                            <button type="submit" name="action" value="marquer_rendu" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.8rem;">Rendu</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>

            <div class="chart-row">
                <div class="chart-card">
                    <h3>Livres par catégorie</h3>
                    <canvas id="catChart" style="margin-top: 2rem;"></canvas>
                </div>
                <div class="chart-card">
                    <h3>Inscriptions (30j)</h3>
                    <canvas id="regChart" style="margin-top: 2rem;"></canvas>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
                <div class="glass-card" style="padding: 2rem;">
                    <h3>Top 10 Livres les mieux notés</h3>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Auteur</th>
                                <th>Note</th>
                                <th>Avis</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($top_books as $book): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($book['titre']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($book['auteur']); ?></td>
                                    <td style="color: var(--accent); font-weight: bold;"><?php echo round($book['avg_note'], 1); ?> ★</td>
                                    <td><?php echo $book['nb_avis']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="glass-card" style="padding: 2rem; margin-bottom: 2rem;">
                    <h3>Dernières activités</h3>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Action</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($log['action']); ?></strong></td>
                                    <td><?php echo date('d/m H:i', strtotime($log['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="glass-card" style="padding: 2rem;">
                    <h3>Derniers inscrits</h3>
                    <div style="margin-top: 1.5rem;">
                        <?php foreach($latest_members as $m):
                            $init = strtoupper(substr($m['prenom'], 0, 1) . substr($m['nom'], 0, 1));
                        ?>
                            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                                <div class="member-avatar"><?php echo $init; ?></div>
                                <div style="flex: 1;">
                                    <div style="font-weight: bold;"><?php echo htmlspecialchars($m['prenom'] . ' ' . $m['nom']); ?></div>
                                    <small style="color: var(--text-muted);"><?php echo htmlspecialchars($m['email']); ?></small>
                                </div>
                                <span class="badge" style="background: rgba(124,58,237,0.1); color: var(--primary); font-size: 0.6rem;">
                                    <?php echo $m['role']; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="btn" style="width: 100%; background: var(--glass); margin-top: 1rem;">Voir tous les membres</button>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Cat Chart
        const catCtx = document.getElementById('catChart').getContext('2d');
        new Chart(catCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($cat_data, 'categorie')); ?>,
                datasets: [{
                    label: 'Livres',
                    data: <?php echo json_encode(array_column($cat_data, 'nb')); ?>,
                    backgroundColor: '#7c3aed',
                    borderRadius: 5
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } },
                    x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
                }
            }
        });

        // Reg Chart
        const regCtx = document.getElementById('regChart').getContext('2d');
        new Chart(regCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($reg_data, 'd')); ?>,
                datasets: [{
                    label: 'Inscriptions',
                    data: <?php echo json_encode(array_column($reg_data, 'nb')); ?>,
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245, 158, 11, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } },
                    x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
                }
            }
        });
    </script>
</body>
</html>

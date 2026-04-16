<?php
/**
 * BookHub Pro - Mon Compte
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth_membre.php';

require_membre_login();

$membre_id = $_SESSION['membre_id'];
$message = '';
$error = '';

// Traitement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        die("CSRF Token invalid");
    }

    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'retourner':
                if (retourner_livre($pdo, (int)$_POST['emprunt_id'])) {
                    $message = "Livre retourné.";
                }
                break;
            case 'prolonger':
                if (prolonger_emprunt($pdo, (int)$_POST['emprunt_id'])) {
                    $message = "Emprunt prolongé de 7 jours.";
                } else {
                    $error = "Prolongation impossible (livre peut-être réservé).";
                }
                break;
            case 'annuler_reservation':
                $stmt = $pdo->prepare("UPDATE reservations SET statut = 'annulee' WHERE id = ? AND membre_id = ?");
                $stmt->execute([(int)$_POST['res_id'], $membre_id]);
                $message = "Réservation annulée.";
                break;
            case 'update_profil':
                $res = update_profil_membre($pdo, $membre_id, $_POST);
                if ($res['success']) $message = "Profil mis à jour.";
                else $error = $res['error'];
                break;
        }
    }
}

// Récupérer données
$emprunts = get_emprunts_membre($pdo, $membre_id);
$stmt = $pdo->prepare("SELECT r.*, l.titre FROM reservations r JOIN livres l ON r.livre_id = l.id WHERE r.membre_id = ? AND r.statut IN ('en_attente', 'confirmee')");
$stmt->execute([$membre_id]);
$reservations = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM membres WHERE id = ?");
$stmt->execute([$membre_id]);
$user = $stmt->fetch();

$total_emprunts_historique = count($emprunts);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Compte - BookHub Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body.public-body { background: #0f0f13; color: #e0e0e0; font-family: 'DM Sans', sans-serif; }
        .account-tabs { display: flex; gap: 2rem; border-bottom: 1px solid #333; margin-bottom: 3rem; margin-top: 2rem; }
        .tab-btn { background: none; border: none; color: #999; padding: 1rem 0; cursor: pointer; font-size: 1.1rem; font-weight: 500; border-bottom: 2px solid transparent; transition: 0.3s; }
        .tab-btn.active { color: #bb86fc; border-bottom-color: #bb86fc; }

        .tab-content { display: none; animation: fadeIn 0.5s; }
        .tab-content.active { display: block; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .account-table { width: 100%; border-collapse: collapse; background: #1a1a20; border-radius: 10px; overflow: hidden; }
        .account-table th, .account-table td { padding: 1.5rem; text-align: left; border-bottom: 1px solid #2a2a35; }
        .account-table th { background: #252530; color: #bb86fc; }

        .retard { color: #e74c3c; font-weight: bold; }

        .profile-form { max-width: 500px; background: #1a1a20; padding: 2rem; border-radius: 15px; }
        .profile-form .form-group { margin-bottom: 1.5rem; }
        .profile-form input { background: #2a2a35; border: 1px solid #333; color: white; width: 100%; padding: 0.8rem; border-radius: 8px; }

        .stats-summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; margin-bottom: 3rem; }
        .stat-card { background: #1a1a20; padding: 2rem; border-radius: 15px; text-align: center; }
        .stat-card h4 { font-size: 0.9rem; color: #999; text-transform: uppercase; margin-bottom: 0.5rem; }
        .stat-card p { font-size: 2.5rem; font-weight: bold; color: #bb86fc; }
    </style>
</head>
<body class="public-body">
    <header class="main-header">
        <div class="container">
            <h1><a href="index.php" style="color: white; text-decoration: none;">BookHub Pro</a></h1>
            <nav>
                <a href="index.php">Catalogue</a>
                <a href="mon-compte.php" class="active">Mon Compte</a>
                <a href="logout.php">Déconnexion</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <h2>Bienvenue, <?php echo htmlspecialchars($user['prenom']); ?> !</h2>

        <?php if ($message): ?>
            <div class="alert success" style="margin-top: 1rem;"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error" style="margin-top: 1rem;"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="account-tabs">
            <button class="tab-btn active" onclick="showTab('emprunts')">Mes emprunts</button>
            <button class="tab-btn" onclick="showTab('reservations')">Réservations</button>
            <button class="tab-btn" onclick="showTab('historique')">Historique</button>
            <button class="tab-btn" onclick="showTab('profil')">Mon Profil</button>
        </div>

        <!-- Onglet Emprunts -->
        <div id="emprunts" class="tab-content active">
            <table class="account-table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Emprunté le</th>
                        <th>Retour prévu</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $active_loans = array_filter($emprunts, fn($e) => $e['statut'] !== 'rendu');
                    if (empty($active_loans)): ?>
                        <tr><td colspan="5">Aucun emprunt en cours.</td></tr>
                    <?php else: foreach ($active_loans as $e):
                        $is_late = strtotime($e['date_retour_prevue']) < time();
                        $diff = ceil((strtotime($e['date_retour_prevue']) - time()) / 86400);
                    ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <img src="../uploads/<?php echo $e['image'] ?: 'placeholder.jpg'; ?>" width="40" height="60" style="object-fit: cover;">
                                    <?php echo htmlspecialchars($e['titre']); ?>
                                </div>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($e['date_emprunt'])); ?></td>
                            <td class="<?php echo $is_late ? 'retard' : ''; ?>">
                                <?php echo date('d/m/Y', strtotime($e['date_retour_prevue'])); ?>
                                <br><small><?php echo $is_late ? 'Retard !' : "$diff jours restants"; ?></small>
                            </td>
                            <td><span class="badge <?php echo $is_late ? 'badge-indispo' : 'badge-dispo'; ?>"><?php echo $e['statut']; ?></span></td>
                            <td>
                                <form method="POST" style="display: flex; gap: 10px;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                                    <input type="hidden" name="emprunt_id" value="<?php echo $e['id']; ?>">
                                    <button type="submit" name="action" value="prolonger" class="btn-edit" style="font-size: 0.8rem;">Prolonger</button>
                                    <button type="submit" name="action" value="retourner" class="btn-add" style="font-size: 0.8rem; background: #27ae60;">Rendre</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Onglet Réservations -->
        <div id="reservations" class="tab-content">
            <table class="account-table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Date demande</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr><td colspan="4">Aucune réservation.</td></tr>
                    <?php else: foreach ($reservations as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['titre']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($r['date_reservation'])); ?></td>
                            <td><span class="badge <?php echo $r['statut'] === 'confirmee' ? 'badge-dispo' : ''; ?>"><?php echo $r['statut']; ?></span></td>
                            <td>
                                <?php if ($r['statut'] === 'en_attente'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                                        <input type="hidden" name="res_id" value="<?php echo $r['id']; ?>">
                                        <button type="submit" name="action" value="annuler_reservation" class="btn-delete" style="font-size: 0.8rem;">Annuler</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Onglet Historique -->
        <div id="historique" class="tab-content">
            <div style="margin-bottom: 2rem;">
                <label>Filtrer par année : </label>
                <select id="year-filter" onchange="filterHistory()">
                    <option value="all">Toutes</option>
                    <?php
                    $years = array_unique(array_map(fn($e) => date('Y', strtotime($e['date_emprunt'])), $emprunts));
                    foreach ($years as $y): ?>
                        <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <table class="account-table" id="history-table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Emprunt</th>
                        <th>Rendu le</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprunts as $e): ?>
                        <tr class="history-row" data-year="<?php echo date('Y', strtotime($e['date_emprunt'])); ?>">
                            <td><?php echo htmlspecialchars($e['titre']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($e['date_emprunt'])); ?></td>
                            <td><?php echo $e['date_retour_reelle'] ? date('d/m/Y', strtotime($e['date_retour_reelle'])) : '-'; ?></td>
                            <td><?php echo $e['statut']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Onglet Profil -->
        <div id="profil" class="tab-content">
            <div class="stats-summary">
                <div class="stat-card">
                    <h4>Total Emprunts</h4>
                    <p><?php echo $total_emprunts_historique; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Membre depuis</h4>
                    <p style="font-size: 1.5rem;"><?php echo date('M Y', strtotime($user['date_inscription'])); ?></p>
                </div>
                <div class="stat-card">
                    <h4>Statut</h4>
                    <p style="font-size: 1.5rem; color: #27ae60;">Actif</p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem;">
                <form method="POST" class="profile-form">
                    <h3>Informations personnelles</h3>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                    <input type="hidden" name="action" value="update_profil">
                    <div class="form-group">
                        <label>Nom</label>
                        <input type="text" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" name="telephone" value="<?php echo htmlspecialchars($user['telephone']); ?>">
                    </div>
                    <button type="submit" class="btn">Enregistrer les modifications</button>
                </form>

                <form method="POST" class="profile-form">
                    <h3>Sécurité</h3>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                    <input type="hidden" name="action" value="update_profil">
                    <input type="hidden" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>">
                    <input type="hidden" name="telephone" value="<?php echo htmlspecialchars($user['telephone']); ?>">
                    <div class="form-group">
                        <label>Ancien mot de passe</label>
                        <input type="password" name="ancien_mot_de_passe" required>
                    </div>
                    <div class="form-group">
                        <label>Nouveau mot de passe</label>
                        <input type="password" name="nouveau_mot_de_passe" required>
                    </div>
                    <button type="submit" class="btn btn-edit">Changer le mot de passe</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));

            document.getElementById(tabId).classList.add('active');
            event.currentTarget.classList.add('active');
        }

        function filterHistory() {
            const year = document.getElementById('year-filter').value;
            document.querySelectorAll('.history-row').forEach(row => {
                if (year === 'all' || row.dataset.year === year) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>

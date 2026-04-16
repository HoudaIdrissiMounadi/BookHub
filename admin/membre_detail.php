<?php
/**
 * BookHub Pro - Détail Membre (Admin)
 */
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

redirect_if_not_logged_in();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM membres WHERE id = ?");
$stmt->execute([$id]);
$membre = $stmt->fetch();

if (!$membre) {
    header('Location: membres.php');
    exit;
}

$message = '';
$error = '';

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) die("CSRF invalid");

    if ($_POST['action'] === 'add_emprunt') {
        $livre_id = (int)$_POST['livre_id'];
        if (emprunter_livre($pdo, $livre_id, $id)) {
            $message = "Emprunt ajouté avec succès.";
        } else {
            $error = "Impossible d'ajouter l'emprunt (livre peut-être indisponible).";
        }
    } elseif ($_POST['action'] === 'marquer_rendu') {
        if (retourner_livre($pdo, (int)$_POST['emprunt_id'])) {
            $message = "Livre marqué comme rendu.";
        }
    }
}

// Historique
$emprunts = get_emprunts_membre($pdo, $id);

// Livres disponibles pour nouvel emprunt
$livres_dispo = $pdo->query("SELECT id, titre FROM livres WHERE disponible = 1 ORDER BY titre ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail Membre - BookHub Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .admin-main { margin-left: 280px; padding: 2rem; }
        .sidebar { background: #1a1a20; color: white; width: 250px; min-height: 100vh; padding: 2rem; position: fixed; }
        .membre-header { background: white; padding: 2rem; border-radius: 10px; margin-bottom: 2rem; display: flex; justify-content: space-between; }
        .info-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; }
        .action-card { background: #f8f9fa; padding: 1.5rem; border-radius: 10px; margin-bottom: 2rem; }
    </style>
</head>
<body class="admin-body">
    <div class="sidebar">
        <h2>BookHub Admin</h2>
        <nav class="sidebar-nav" style="margin-top: 3rem;">
            <a href="index.php">Dashboard</a>
            <a href="add_book.php">Ajouter un livre</a>
            <a href="membres.php" class="active">Membres</a>
            <hr style="border: 0; border-top: 1px solid #333; margin: 1rem 0;">
            <a href="/public/logout.php">Déconnexion</a>
        </nav>
    </div>

    <main class="admin-main">
        <a href="membres.php" style="margin-bottom: 1rem; display: inline-block;">&larr; Retour à la liste</a>

        <div class="membre-header">
            <div>
                <h1><?php echo htmlspecialchars($membre['nom'] . ' ' . $membre['prenom']); ?></h1>
                <p><?php echo htmlspecialchars($membre['email']); ?> | <?php echo htmlspecialchars($membre['telephone']); ?></p>
            </div>
            <div style="text-align: right;">
                <span class="badge <?php echo $membre['actif'] ? 'badge-dispo' : 'badge-indispo'; ?>">
                    <?php echo $membre['actif'] ? 'Actif' : 'Bloqué'; ?>
                </span>
                <p style="margin-top: 10px; font-size: 0.8rem; color: #666;">Inscrit le <?php echo date('d/m/Y', strtotime($membre['date_inscription'])); ?></p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 1fr 350px; gap: 2rem;">
            <section>
                <h3>Historique des emprunts</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Livre</th>
                            <th>Date emprunt</th>
                            <th>Retour prévu</th>
                            <th>Rendu le</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($emprunts as $e): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($e['titre']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($e['date_emprunt'])); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($e['date_retour_prevue'])); ?></td>
                                <td><?php echo $e['date_retour_reelle'] ? date('d/m/Y', strtotime($e['date_retour_reelle'])) : '-'; ?></td>
                                <td><?php echo $e['statut']; ?></td>
                                <td>
                                    <?php if ($e['statut'] !== 'rendu'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                                            <input type="hidden" name="emprunt_id" value="<?php echo $e['id']; ?>">
                                            <button type="submit" name="action" value="marquer_rendu" class="btn btn-add" style="padding: 2px 8px; font-size: 0.8rem;">Rendre</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <aside>
                <div class="action-card">
                    <h3>Ajouter un emprunt</h3>
                    <form method="POST" style="margin-top: 1rem;">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION[CSRF_TOKEN_NAME]; ?>">
                        <input type="hidden" name="action" value="add_emprunt">
                        <div class="form-group">
                            <label>Choisir un livre disponible</label>
                            <select name="livre_id" required style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #ddd;">
                                <?php foreach ($livres_dispo as $l): ?>
                                    <option value="<?php echo $l['id']; ?>"><?php echo htmlspecialchars($l['titre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn" style="width: 100%; margin-top: 1rem;">Enregistrer l'emprunt</button>
                    </form>
                </div>
            </aside>
        </div>
    </main>
</body>
</html>

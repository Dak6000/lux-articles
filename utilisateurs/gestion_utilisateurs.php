<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer tous les utilisateurs
$sql = "SELECT * FROM utilisateurs ORDER BY id DESC";
$result = mysqli_query($conn, $sql);
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Actions sur les utilisateurs
if (isset($_POST['action'])) {
    $user_id = $_POST['user_id'];
    
    switch ($_POST['action']) {
        case 'delete':
            $delete_sql = "DELETE FROM utilisateurs WHERE id = ? AND id != ?"; // Empêche de se supprimer soi-même
            $stmt = mysqli_prepare($conn, $delete_sql);
            mysqli_stmt_bind_param($stmt, "ii", $user_id, $_SESSION['user_id']);
            mysqli_stmt_execute($stmt);
            break;
            
        case 'toggle_status':
            $current_status = $_POST['current_status'];
            $new_status = ($current_status == 'admin') ? 'user' : 'admin';
            $update_sql = "UPDATE utilisateurs SET status = ? WHERE id = ? AND id != ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "sii", $new_status, $user_id, $_SESSION['user_id']);
            mysqli_stmt_execute($stmt);
            break;
    }
    
    header("Location: gestion_utilisateurs.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - Sacs Togolais</title>
    <link rel="stylesheet" href="../css/gestion_utilisateurs.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../utilisateurs/ajouter_utilisateur.php" class="nav-btn">➕ Ajouter un Utilisateur</a>
            <a href="../articles/parametres.php" class="nav-btn">⚙️ Paramètres</a>
        </div>

        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo count($users); ?></div>
                <div class="stat-label">Utilisateurs Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👑</div>
                <div class="stat-number"><?php echo count(array_filter($users, fn($u) => $u['status'] == 'admin')); ?></div>
                <div class="stat-label">Administrateurs</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👤</div>
                <div class="stat-number"><?php echo count(array_filter($users, fn($u) => $u['status'] == 'user')); ?></div>
                <div class="stat-label">Utilisateurs</div>
            </div>
        </div>

        <div class="users-table">
            <div class="table-header">
                <h2>📋 Liste des Utilisateurs</h2>
                <div class="total-users"><?php echo count($users); ?> utilisateur(s)</div>
            </div>
            
            <?php if (count($users) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom & Prénom</th>
                                <th>Email</th>
                                <th>Téléphone</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr class="<?php echo $user['id'] == $_SESSION['user_id'] ? 'current-user' : ''; ?>">
                                    <td class="user-id">#<?php echo $user['id']; ?></td>
                                    <td class="user-name">
                                        <strong><?php echo htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?></strong>
                                        <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                            <span class="you-badge">(Vous)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="user-email"><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td class="user-phone"><?php echo htmlspecialchars($user['telephone']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $user['status'] == 'admin' ? 'status-admin' : 'status-user'; ?>">
                                            <?php echo $user['status'] == 'admin' ? '👑 Admin' : '👤 Utilisateur'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <form method="POST" class="inline-form">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <input type="hidden" name="current_status" value="<?php echo $user['status']; ?>">
                                                    <button type="submit" name="action" value="toggle_status" class="btn btn-warning" title="Changer le statut">
                                                        <?php echo $user['status'] == 'admin' ? '👤 Rétrograder' : '👑 Promouvoir'; ?>
                                                    </button>
                                                </form>
                                                <form method="POST" class="inline-form" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ? Cette action est irréversible.');">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" name="action" value="delete" class="btn btn-danger" title="Supprimer l'utilisateur">🗑️ Supprimer</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="current-user-text">Utilisateur actuel</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <div class="no-data-icon">👥</div>
                    <h3>Aucun utilisateur trouvé</h3>
                    <p>Il n'y a pas encore d'utilisateurs inscrits dans le système.</p>
                    <a href="ajouter_utilisateur.php" class="btn btn-primary">➕ Ajouter le premier utilisateur</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Animation pour les lignes du tableau
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
                row.classList.add('fade-in');
            });
        });

        // Confirmation pour les actions critiques
        document.querySelectorAll('.btn-danger').forEach(button => {
            button.addEventListener('click', function(e) {
                if (!confirm('⚠️ Attention ! Cette action supprimera définitivement l\'utilisateur. Continuer ?')) {
                    e.preventDefault();
                }
            });
        });

        // Tooltip pour les boutons
        document.querySelectorAll('.btn').forEach(button => {
            const title = button.getAttribute('title');
            if (title) {
                button.addEventListener('mouseenter', function(e) {
                    const tooltip = document.createElement('div');
                    tooltip.className = 'tooltip';
                    tooltip.textContent = title;
                    document.body.appendChild(tooltip);
                    
                    const rect = button.getBoundingClientRect();
                    tooltip.style.left = rect.left + 'px';
                    tooltip.style.top = (rect.top - tooltip.offsetHeight - 5) + 'px';
                });
                
                button.addEventListener('mouseleave', function() {
                    const tooltip = document.querySelector('.tooltip');
                    if (tooltip) {
                        tooltip.remove();
                    }
                });
            }
        });
    </script>
</body>
</html>
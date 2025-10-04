<?php
session_start();
include '../connexion/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer les données utilisateur
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM utilisateurs WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

// Récupérer les statistiques de l'utilisateur
$stats_sql = "SELECT 
    COUNT(*) as total_commandes,
    SUM(total) as total_depense,
    AVG(total) as moyenne_commande
    FROM commandes 
    WHERE utilisateur_id = ? AND statut != 'annulee'";
$stmt_stats = mysqli_prepare($conn, $stats_sql);
mysqli_stmt_bind_param($stmt_stats, "i", $user_id);
mysqli_stmt_execute($stmt_stats);
$stats = mysqli_stmt_get_result($stmt_stats)->fetch_assoc();

// Récupérer les commandes récentes
$commandes_sql = "SELECT * FROM commandes 
                  WHERE utilisateur_id = ? 
                  ORDER BY created_at DESC 
                  LIMIT 5";
$stmt_commandes = mysqli_prepare($conn, $commandes_sql);
mysqli_stmt_bind_param($stmt_commandes, "i", $user_id);
mysqli_stmt_execute($stmt_commandes);
$commandes_recentes = mysqli_stmt_get_result($stmt_commandes)->fetch_all(MYSQLI_ASSOC);

// Mise à jour du profil
if (isset($_POST['update_profile'])) {
    $nom = mysqli_real_escape_string($conn, $_POST['nom']);
    $prenom = mysqli_real_escape_string($conn, $_POST['prenom']);
    $telephone = mysqli_real_escape_string($conn, $_POST['telephone']);
    $adresse = mysqli_real_escape_string($conn, $_POST['adresse']);

    $update_sql = "UPDATE utilisateurs SET nom = ?, prenom = ?, telephone = ?, adresse = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($stmt, "ssssi", $nom, $prenom, $telephone, $adresse, $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        // Mettre à jour la session
        $_SESSION['user_nom'] = $nom;
        $_SESSION['user_prenom'] = $prenom;
        $_SESSION['user_telephone'] = $telephone;
        $_SESSION['user_adresse'] = $adresse;
        
        $success = "Profil mis à jour avec succès!";
        // Recharger les données
        $user = array_merge($user, ['nom' => $nom, 'prenom' => $prenom, 'telephone' => $telephone, 'adresse' => $adresse]);
    } else {
        $error = "Erreur lors de la mise à jour: " . mysqli_error($conn);
    }
}

// Changement de mot de passe
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (!password_verify($current_password, $user['password'])) {
        $password_error = "Mot de passe actuel incorrect.";
    } elseif ($new_password !== $confirm_password) {
        $password_error = "Les nouveaux mots de passe ne correspondent pas.";
    } elseif (strlen($new_password) < 6) {
        $password_error = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_sql = "UPDATE utilisateurs SET password = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $password_success = "Mot de passe changé avec succès!";
        } else {
            $password_error = "Erreur lors du changement de mot de passe.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - Mon Profil</title>
    <link rel="stylesheet" href="../css/profile.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="dashboard-container">
        <!-- En-tête du dashboard -->
        <div class="dashboard-header">
            <div class="welcome-section">
                <h1>👋 Bonjour, <?php echo htmlspecialchars($user['prenom']); ?> !</h1>
                <p>Bienvenue sur votre tableau de bord personnel</p>
            </div>
            <div class="user-avatar">
                <div class="avatar-circle">
                    <?php echo strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
                </div>
            </div>
        </div>

        <!-- Cartes de statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_commandes'] ?? 0; ?></h3>
                    <p>Commandes totales</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <h3><?php echo number_format($stats['total_depense'] ?? 0, 0, ',', ' '); ?> FCFA</h3>
                    <p>Total dépensé</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <h3><?php echo number_format($stats['moyenne_commande'] ?? 0, 0, ',', ' '); ?> FCFA</h3>
                    <p>Moyenne/commande</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div class="stat-content">
                    <h3><?php echo $user['status'] == 'admin' ? '👑 Admin' : '👤 Membre'; ?></h3>
                    <p>Statut du compte</p>
                </div>
            </div>
        </div>

        <div class="dashboard-content">
            <!-- Colonne gauche : Informations et actions -->
            <div class="left-column">
                <!-- Section informations personnelles -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>👤 Informations Personnelles</h2>
                        <span class="edit-toggle" onclick="toggleEdit('profile-form')">✏️ Modifier</span>
                    </div>
                    
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-error"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST" id="profile-form" class="profile-form" style="display: none;">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nom">Nom *</label>
                                <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="prenom">Prénom *</label>
                                <input type="text" id="prenom" name="prenom" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                <div class="info-text">L'email ne peut pas être modifié</div>
                            </div>

                            <div class="form-group">
                                <label for="telephone">Téléphone *</label>
                                <input type="tel" id="telephone" name="telephone" value="<?php echo htmlspecialchars($user['telephone']); ?>" required>
                            </div>

                            <div class="form-group full-width">
                                <label for="adresse">Adresse *</label>
                                <textarea id="adresse" name="adresse" rows="3" required><?php echo htmlspecialchars($user['adresse']); ?></textarea>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="button" onclick="toggleEdit('profile-form')" class="btn btn-secondary">❌ Annuler</button>
                            <button type="submit" name="update_profile" class="btn btn-primary">💾 Sauvegarder</button>
                        </div>
                    </form>

                    <div id="profile-display" class="profile-display">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Nom complet:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Email:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Téléphone:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['telephone']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Adresse:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['adresse']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Statut:</span>
                                <span class="info-value status-badge <?php echo $user['status']; ?>">
                                    <?php echo $user['status'] == 'admin' ? '👑 Administrateur' : '👤 Utilisateur'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section sécurité -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>🔒 Sécurité du Compte</h2>
                    </div>
                    
                    <?php if (isset($password_success)): ?>
                        <div class="alert alert-success"><?php echo $password_success; ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($password_error)): ?>
                        <div class="alert alert-error"><?php echo $password_error; ?></div>
                    <?php endif; ?>

                    <form method="POST" class="security-form">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="current_password">Mot de passe actuel *</label>
                                <input type="password" id="current_password" name="current_password" required>
                            </div>

                            <div class="form-group">
                                <label for="new_password">Nouveau mot de passe *</label>
                                <input type="password" id="new_password" name="new_password" required minlength="6">
                                <div class="info-text">Minimum 6 caractères</div>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Confirmer le mot de passe *</label>
                                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                            </div>
                        </div>

                        <button type="submit" name="change_password" class="btn btn-primary">🔄 Changer le mot de passe</button>
                    </form>
                </div>
            </div>

            <!-- Colonne droite : Commandes récentes et informations -->
            <div class="right-column">
                <!-- Commandes récentes -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>📦 Commandes Récentes</h2>
                        <a href="../articles/commandes.php" class="view-all">Voir tout →</a>
                    </div>
                    
                    <?php if (!empty($commandes_recentes)): ?>
                        <div class="recent-orders">
                            <?php foreach ($commandes_recentes as $commande): ?>
                                <div class="order-item">
                                    <div class="order-info">
                                        <h4>Commande #<?php echo $commande['numero_commande']; ?></h4>
                                        <span class="order-date"><?php echo date('d/m/Y', strtotime($commande['created_at'])); ?></span>
                                    </div>
                                    <div class="order-details">
                                        <span class="order-amount"><?php echo number_format($commande['total'], 0, ',', ' '); ?> FCFA</span>
                                        <span class="order-status status-<?php echo $commande['statut']; ?>">
                                            <?php 
                                            $statuts = [
                                                'en_attente' => '⏳',
                                                'confirmee' => '✅',
                                                'en_preparation' => '📦',
                                                'pret' => '🎯',
                                                'livree' => '🚚',
                                                'annulee' => '❌'
                                            ];
                                            echo $statuts[$commande['statut']] ?? '❓';
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">📦</div>
                            <p>Aucune commande passée</p>
                            <a href="../index.php" class="btn btn-outline">Découvrir nos articles</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Informations du compte -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>📊 Informations du Compte</h2>
                    </div>
                    <div class="account-info">
                        <div class="info-item">
                            <span class="info-label">Membre depuis:</span>
                            <span class="info-value"><?php echo date('d/m/Y', strtotime($user['created_at'] ?? 'now')); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Dernière connexion:</span>
                            <span class="info-value"><?php echo date('d/m/Y à H:i', strtotime($_SESSION['login_time'] ?? 'now')); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Statut du compte:</span>
                            <span class="info-value status-badge <?php echo $user['status']; ?>">
                                <?php echo $user['status'] == 'admin' ? 'Actif 👑' : 'Actif ✅'; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Actions rapides -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>⚡ Actions Rapides</h2>
                    </div>
                    <div class="quick-actions">
                        <a href="../index.php" class="quick-action">
                            <span class="action-icon">🛍️</span>
                            <span class="action-text">Nouvelle commande</span>
                        </a>
                        <a href="../articles/commandes.php" class="quick-action">
                            <span class="action-icon">📋</span>
                            <span class="action-text">Mes commandes</span>
                        </a>
                        <a href="../articles/panier.php" class="quick-action">
                            <span class="action-icon">🛒</span>
                            <span class="action-text">Mon panier</span>
                        </a>
                        <?php if ($user['status'] == 'admin'): ?>
                            <a href="../utilisateurs/admin_dashboard.php" class="quick-action">
                                <span class="action-icon">👑</span>
                                <span class="action-text">Administration</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleEdit(formId) {
            const form = document.getElementById(formId);
            const display = document.getElementById('profile-display');
            
            if (form.style.display === 'none') {
                form.style.display = 'block';
                display.style.display = 'none';
            } else {
                form.style.display = 'none';
                display.style.display = 'block';
            }
        }

        // Validation des mots de passe
        document.querySelector('.security-form').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas.');
                return false;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 6 caractères.');
                return false;
            }
        });

        // Animation des cartes de statistiques
        document.addEventListener('DOMContentLoaded', function() {
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('animate-in');
            });
        });
    </script>
</body>
</html>
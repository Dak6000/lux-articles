<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer les statistiques
$user_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM utilisateurs"))['count'];
$admin_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM utilisateurs WHERE status = 'admin'"))['count'];
$user_normal_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM utilisateurs WHERE status = 'user'"))['count'];
$articles_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM articles"))['count'];
$commandes_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM commandes"))['count'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Admin - Sacs Togolais</title>
    <link rel="stylesheet" href="../css/admin_dashboard.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo $user_count; ?></div>
                <div class="stat-label">Utilisateurs Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👑</div>
                <div class="stat-number"><?php echo $admin_count; ?></div>
                <div class="stat-label">Administrateurs</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👤</div>
                <div class="stat-number"><?php echo $user_normal_count; ?></div>
                <div class="stat-label">Utilisateurs Normaux</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👜</div>
                <div class="stat-number"><?php echo $articles_count; ?></div>
                <div class="stat-label">Articles en Stock</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-number"><?php echo $commandes_count; ?></div>
                <div class="stat-label">Commandes Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-number">0</div>
                <div class="stat-label">Chiffre d'Affaires</div>
            </div>
        </div>

        <div class="admin-menu">
            <h2>📋 Gestion de la Boutique</h2>
            <div class="menu-grid">
                <a href="gestion_utilisateurs.php" class="menu-card">
                    <div class="menu-icon">👥</div>
                    <h3>Gestion des Utilisateurs</h3>
                    <p>Gérer les comptes utilisateurs et administrateurs</p>
                </a>
                <a href="../articles/gestion_articles.php" class="menu-card">
                    <div class="menu-icon">👜</div>
                    <h3>Gestion des Articles</h3>
                    <p>Gérer le catalogue des sacs et accessoires</p>
                </a>
                <a href="../articles/gestion_categories.php" class="menu-card">
                    <div class="menu-icon">📁</div>
                    <h3>Gestion des Catégories</h3>
                    <p>Gérer les catégories d'articles de la boutique</p>
                </a>
                <a href="../articles/gestion_commandes.php" class="menu-card">
                    <div class="menu-icon">📊</div>
                    <h3>Gestion des Commandes</h3>
                    <p>Voir et gérer les commandes clients</p>
                </a>
                <a href="../utilisateurs/statistiques.php" class="menu-card">
                    <div class="menu-icon">📈</div>
                    <h3>Statistiques</h3>
                    <p>Analytiques et rapports de la boutique</p>
                </a>
                <a href="../connexion/parametres.php" class="menu-card">
                    <div class="menu-icon">⚙️</div>
                    <h3>Paramètres</h3>
                    <p>Configuration du système</p>
                </a>
                <a href="../index.php" class="menu-card">
                    <div class="menu-icon">🏠</div>
                    <h3>Voir la Boutique</h3>
                    <p>Accéder au site public</p>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer les articles avec leurs catégories
$sql = "SELECT a.*, c.nom as categorie_nom 
        FROM articles a 
        LEFT JOIN categories c ON a.categorie_id = c.id 
        ORDER BY a.created_at DESC";
$result = mysqli_query($conn, $sql);
$articles = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Récupérer les catégories pour les formulaires
$categories_result = mysqli_query($conn, "SELECT * FROM categories WHERE statut = 'actif'");
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

// Actions sur les articles
if (isset($_POST['action'])) {
    $article_id = $_POST['article_id'];
    
    switch ($_POST['action']) {
        case 'delete':
            $delete_sql = "DELETE FROM articles WHERE id = ?";
            $stmt = mysqli_prepare($conn, $delete_sql);
            mysqli_stmt_bind_param($stmt, "i", $article_id);
            mysqli_stmt_execute($stmt);
            break;
            
        case 'toggle_status':
            $current_status = $_POST['current_status'];
            $new_status = ($current_status == 'disponible') ? 'indisponible' : 'disponible';
            $update_sql = "UPDATE articles SET statut = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "si", $new_status, $article_id);
            mysqli_stmt_execute($stmt);
            break;
            
        case 'toggle_vedette':
            $current_vedette = $_POST['current_vedette'];
            $new_vedette = $current_vedette ? 0 : 1;
            $update_sql = "UPDATE articles SET en_vedette = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "ii", $new_vedette, $article_id);
            mysqli_stmt_execute($stmt);
            break;
    }
    
    header("Location: ../articles/gestion_articles.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Articles - Sacs Togolais</title>
    <link rel="stylesheet" href="../css/gestion_articles.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../articles/ajouter_article.php" class="nav-btn">👜 Ajouter Article</a>
            <a href="../articles/gestion_categories.php" class="nav-btn">📁 Gestion des Catégories</a>
            <a href="../connexion/parametres.php" class="nav-btn">⚙️ Paramètres</a>
        </div>

        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon">👜</div>
                <div class="stat-number"><?php echo count($articles); ?></div>
                <div class="stat-label">Articles Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?php echo count(array_filter($articles, fn($a) => $a['statut'] == 'disponible')); ?></div>
                <div class="stat-label">Articles Disponibles</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div class="stat-number"><?php echo count(array_filter($articles, fn($a) => $a['en_vedette'])); ?></div>
                <div class="stat-label">En Vedette</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-number"><?php echo array_sum(array_column($articles, 'stock')); ?></div>
                <div class="stat-label">Stock Total</div>
            </div>
        </div>

        <div class="articles-table">
            <div class="table-header">
                <h2>📋 Catalogue des Articles</h2>
                <a href="../articles/ajouter_article.php" class="btn-add">➕ Ajouter un Article</a>
            </div>
            
            <?php if (count($articles) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Nom & Description</th>
                                <th>Catégorie</th>
                                <th>Prix</th>
                                <th>Stock</th>
                                <th>Statut</th>
                                <th>Vedette</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($articles as $article): ?>
                                <tr class="<?php echo $article['stock'] == 0 ? 'out-of-stock' : ''; ?>">
                                    <td class="article-image">
                                        <?php if ($article['image']): ?>
                                            <img src="./images/articles/<?php echo $article['image']; ?>" alt="<?php echo htmlspecialchars($article['nom']); ?>">
                                        <?php else: ?>
                                            <div class="no-image">👜</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="article-info">
                                        <div class="article-name">
                                            <strong><?php echo htmlspecialchars($article['nom']); ?></strong>
                                            <?php if ($article['en_vedette']): ?>
                                                <span class="vedette-badge">⭐</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="article-description"><?php echo htmlspecialchars(substr($article['description'], 0, 80)) . '...'; ?></div>
                                        <?php if ($article['materiaux']): ?>
                                            <div class="article-materiaux">🛠️ <?php echo htmlspecialchars(substr($article['materiaux'], 0, 50)) . '...'; ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="categorie-badge"><?php echo htmlspecialchars($article['categorie_nom'] ?? 'Non catégorisé'); ?></span>
                                    </td>
                                    <td class="article-prix"><?php echo number_format($article['prix'], 2, ',', ' '); ?> FCFA</td>
                                    <td class="article-stock <?php echo $article['stock'] == 0 ? 'stock-zero' : ($article['stock'] <= 5 ? 'stock-low' : ''); ?>">
                                        <?php echo $article['stock']; ?>
                                        <?php if ($article['stock'] == 0): ?>
                                            <span class="stock-alert">⚠️</span>
                                        <?php elseif ($article['stock'] <= 5): ?>
                                            <span class="stock-warning">⚠️</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $article['statut'] == 'disponible' ? 'status-disponible' : 'status-indisponible'; ?>">
                                            <?php echo $article['statut'] == 'disponible' ? '🟢 Disponible' : '🔴 Indisponible'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="inline-form">
                                            <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                                            <input type="hidden" name="current_vedette" value="<?php echo $article['en_vedette']; ?>">
                                            <button type="submit" name="action" value="toggle_vedette" class="btn-vedette <?php echo $article['en_vedette'] ? 'active' : ''; ?>" title="<?php echo $article['en_vedette'] ? 'Retirer des vedettes' : 'Mettre en vedette'; ?>">
                                                <?php echo $article['en_vedette'] ? '⭐' : '☆'; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="modifier_article.php?id=<?php echo $article['id']; ?>" class="btn-action btn-edit" title="Modifier">✏️</a>
                                            <form method="POST" class="inline-form">
                                                <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $article['statut']; ?>">
                                                <button type="submit" name="action" value="toggle_status" class="btn-action btn-status" title="<?php echo $article['statut'] == 'disponible' ? 'Rendre indisponible' : 'Rendre disponible'; ?>">
                                                    <?php echo $article['statut'] == 'disponible' ? '⏸️' : '▶️'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" class="inline-form" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet article ? Cette action est irréversible.');">
                                                <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                                                <button type="submit" name="action" value="delete" class="btn-action btn-delete" title="Supprimer">🗑️</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <div class="no-data-icon">👜</div>
                    <h3>Aucun article trouvé</h3>
                    <p>Commencez par ajouter votre premier article au catalogue.</p>
                    <a href="../articles/ajouter_article.php" class="btn-add">➕ Ajouter un Article</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Animation des lignes du tableau
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
                row.classList.add('fade-in');
            });
        });

        // Confirmation pour les actions de suppression
        document.querySelectorAll('.btn-delete').forEach(button => {
            button.addEventListener('click', function(e) {
                if (!confirm('⚠️ Attention ! Cette action supprimera définitivement l\'article. Continuer ?')) {
                    e.preventDefault();
                }
            });
        });

        // Tooltip pour les boutons
        document.querySelectorAll('.btn-action, .btn-vedette').forEach(button => {
            const title = button.getAttribute('title');
            if (title) {
                button.addEventListener('mouseenter', function(e) {
                    const tooltip = document.createElement('div');
                    tooltip.className = 'tooltip';
                    tooltip.textContent = title;
                    document.body.appendChild(tooltip);
                    
                    const rect = button.getBoundingClientRect();
                    tooltip.style.left = (rect.left + rect.width / 2 - tooltip.offsetWidth / 2) + 'px';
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

        // Filtre rapide par statut
        function filterArticles(status) {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach(row => {
                if (status === 'all') {
                    row.style.display = '';
                } else {
                    const statusBadge = row.querySelector('.status-badge');
                    if (statusBadge) {
                        const isAvailable = statusBadge.textContent.includes('Disponible');
                        row.style.display = (status === 'available' && isAvailable) || 
                                          (status === 'unavailable' && !isAvailable) ? '' : 'none';
                    }
                }
            });
        }
    </script>
</body>
</html>
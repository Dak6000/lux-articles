<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Vérifier l'ID de l'article
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: gestion_articles.php");
    exit();
}

$article_id = intval($_GET['id']);

// Récupérer les informations de l'article
$sql = "SELECT a.*, c.nom as categorie_nom 
        FROM articles a 
        LEFT JOIN categories c ON a.categorie_id = c.id 
        WHERE a.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $article_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$article = mysqli_fetch_assoc($result);

if (!$article) {
    header("Location: gestion_articles.php");
    exit();
}

// Récupérer les catégories pour le select
$categories_sql = "SELECT * FROM categories WHERE statut = 'actif' ORDER BY nom";
$categories_result = mysqli_query($conn, $categories_sql);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

$success = '';
$error = '';

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['modifier'])) {
    $nom = mysqli_real_escape_string($conn, $_POST['nom']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $prix = floatval($_POST['prix']);
    $categorie_id = intval($_POST['categorie_id']);
    $materiaux = mysqli_real_escape_string($conn, $_POST['materiaux']);
    $stock = intval($_POST['stock']);
    $statut = mysqli_real_escape_string($conn, $_POST['statut']);
    $en_vedette = isset($_POST['en_vedette']) ? 1 : 0;

    // Validation
    $errors = [];

    if (empty($nom)) {
        $errors[] = "Le nom de l'article est obligatoire.";
    }

    if ($prix <= 0) {
        $errors[] = "Le prix doit être supérieur à 0.";
    }

    if ($stock < 0) {
        $errors[] = "Le stock ne peut pas être négatif.";
    }

    // Gestion de l'upload d'image
    $image_name = $article['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $file_type = $_FILES['image']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $image_name = uniqid() . '_' . $_FILES['image']['name'];
            $upload_dir = './images/articles/';
            
            // Créer le dossier s'il n'existe pas
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Supprimer l'ancienne image si elle existe
            if (!empty($article['image']) && file_exists($upload_dir . $article['image'])) {
                unlink($upload_dir . $article['image']);
            }
            
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
        } else {
            $errors[] = "Le format d'image n'est pas supporté. Utilisez JPEG, PNG ou GIF.";
        }
    }

    if (empty($errors)) {
        // Mise à jour
        $update_sql = "UPDATE articles SET 
                        nom = ?, 
                        description = ?, 
                        prix = ?, 
                        image = ?, 
                        categorie_id = ?, 
                        materiaux = ?, 
                        stock = ?, 
                        statut = ?, 
                        en_vedette = ?,
                        updated_at = NOW()
                      WHERE id = ?";
        
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "ssdsisissi", 
            $nom, $description, $prix, $image_name, $categorie_id, 
            $materiaux, $stock, $statut, $en_vedette, $article_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Article modifié avec succès!";
            // Mettre à jour les données affichées
            $article['nom'] = $nom;
            $article['description'] = $description;
            $article['prix'] = $prix;
            $article['categorie_id'] = $categorie_id;
            $article['materiaux'] = $materiaux;
            $article['stock'] = $stock;
            $article['statut'] = $statut;
            $article['en_vedette'] = $en_vedette;
            $article['image'] = $image_name;
            
            header("Location: gestion_articles.php");
            exit();
        } else {
            $errors[] = "Erreur lors de la modification: " . mysqli_error($conn);
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un Article - Sacs Togolais</title>
    <link rel="stylesheet" href="../css/ajouter_article.css">
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="gestion_articles.php" class="nav-btn">👜 Gestion des Articles</a>
            <a href="ajouter_article.php" class="nav-btn">➕ Ajouter Article</a>
            <a href="gestion_categories.php" class="nav-btn">📁 Catégories</a>
        </div>

        <div class="form-container">
            <?php if ($success): ?>
                <div class="success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error">❌ <?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="article-form">
                <h2>✏️ Modifier l'Article</h2>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom">Nom de l'article *</label>
                        <input type="text" id="nom" name="nom" required value="<?php echo htmlspecialchars($article['nom']); ?>" placeholder="Ex: Sac à main artisanal">
                    </div>

                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" rows="3" required placeholder="Décrivez l'article en détail..."><?php echo htmlspecialchars($article['description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="prix">Prix (FCFA) *</label>
                        <input type="number" id="prix" name="prix" step="0.01" min="0" required value="<?php echo number_format($article['prix'], 2, '.', ''); ?>" placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label for="categorie_id">Catégorie *</label>
                        <select id="categorie_id" name="categorie_id" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <?php foreach ($categories as $categorie): ?>
                                <option value="<?php echo $categorie['id']; ?>" <?php echo ($article['categorie_id'] == $categorie['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categorie['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="stock">Stock disponible *</label>
                        <input type="number" id="stock" name="stock" min="0" required value="<?php echo $article['stock']; ?>">
                        <div class="info-text">Nombre d'articles en stock</div>
                    </div>

                    <div class="form-group">
                        <label for="statut">Statut *</label>
                        <select id="statut" name="statut" required>
                            <option value="disponible" <?php echo ($article['statut'] == 'disponible') ? 'selected' : ''; ?>>🟢 Disponible</option>
                            <option value="indisponible" <?php echo ($article['statut'] == 'indisponible') ? 'selected' : ''; ?>>🔴 Indisponible</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="materiaux">Matériaux et Caractéristiques</label>
                        <textarea id="materiaux" name="materiaux" rows="4" placeholder="Listez les matériaux utilisés et les caractéristiques de l'article..."><?php echo htmlspecialchars($article['materiaux'] ?? ''); ?></textarea>
                        <div class="info-text">Ex: Cuir véritable, tissu wax, dimensions, etc.</div>
                    </div>

                    <div class="form-group full-width">
                        <label for="image">Image de l'article</label>
                        <div class="file-upload-container">
                            <input type="file" id="image" name="image" accept="image/*" class="file-input">
                            <label for="image" class="file-label">
                                <span class="file-icon">📷</span>
                                <span class="file-text">Changer l'image</span>
                            </label>
                        </div>
                        <div class="info-text">Formats supportés: JPEG, PNG, GIF (max 2MB). Laisser vide pour conserver l'image actuelle.</div>
                        
                        <!-- Aperçu de l'image actuelle -->
                        <?php if (!empty($article['image'])): ?>
                            <div class="current-image">
                                <p><strong>Image actuelle :</strong></p>
                                <div class="image-preview">
                                    <img src="./images/articles/<?php echo $article['image']; ?>" alt="<?php echo htmlspecialchars($article['nom']); ?>" style="max-width: 200px; max-height: 150px; border-radius: 8px; border: 2px solid #FFD700;">
                                    <div class="image-info">
                                        <small><?php echo $article['image']; ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Aperçu de la nouvelle image (sera ajouté par JavaScript) -->
                        <div id="new-image-preview" class="image-preview"></div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="en_vedette" value="1" <?php echo $article['en_vedette'] ? 'checked' : ''; ?>>
                            <span class="checkmark"></span>
                            Mettre en vedette ⭐
                        </label>
                        <div class="info-text">Cet article apparaîtra en tête de liste</div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="modifier" class="btn btn-primary">💾 Enregistrer les modifications</button>
                    <a href="gestion_articles.php" class="btn btn-secondary">↩️ Retour à la liste</a>
                </div>
            </form>

            <!-- Informations supplémentaires -->
            <div class="info-card" style="background: rgba(255, 248, 220, 0.8); padding: 20px; border-radius: 10px; margin-top: 30px; border: 2px solid #FFD700;">
                <h3 style="color: #8B4513; margin-bottom: 15px; border-bottom: 2px solid #FFD700; padding-bottom: 10px;">📊 Informations de l'Article</h3>
                <div class="info-item" style="margin-bottom: 10px; padding: 8px; background: rgba(255, 255, 255, 0.5); border-radius: 5px;">
                    <strong>ID :</strong> <?php echo $article['id']; ?>
                </div>
                <div class="info-item" style="margin-bottom: 10px; padding: 8px; background: rgba(255, 255, 255, 0.5); border-radius: 5px;">
                    <strong>Créé le :</strong> <?php echo date('d/m/Y à H:i', strtotime($article['created_at'])); ?>
                </div>
                <div class="info-item" style="margin-bottom: 10px; padding: 8px; background: rgba(255, 255, 255, 0.5); border-radius: 5px;">
                    <strong>Dernière modification :</strong> 
                    <?php echo isset($article['updated_at']) ? date('d/m/Y à H:i', strtotime($article['updated_at'])) : 'Jamais modifié'; ?>
                </div>
                <div class="info-item" style="margin-bottom: 10px; padding: 8px; background: rgba(255, 255, 255, 0.5); border-radius: 5px;">
                    <strong>Catégorie actuelle :</strong> 
                    <?php echo $article['categorie_nom'] ? htmlspecialchars($article['categorie_nom']) : 'Aucune'; ?>
                </div>
                <div class="info-item" style="margin-bottom: 10px; padding: 8px; background: rgba(255, 255, 255, 0.5); border-radius: 5px;">
                    <strong>Statut :</strong> 
                    <span style="padding: 4px 8px; border-radius: 4px; font-weight: bold; background: <?php echo $article['statut'] == 'disponible' ? 'rgba(34, 139, 34, 0.2)' : 'rgba(220, 20, 60, 0.2)'; ?>; color: <?php echo $article['statut'] == 'disponible' ? '#228B22' : '#DC143C'; ?>;">
                        <?php echo $article['statut'] == 'disponible' ? '🟢 Disponible' : '🔴 Indisponible'; ?>
                    </span>
                </div>
                <div class="info-item" style="margin-bottom: 10px; padding: 8px; background: rgba(255, 255, 255, 0.5); border-radius: 5px;">
                    <strong>En vedette :</strong> 
                    <?php echo $article['en_vedette'] ? '⭐ Oui' : '☆ Non'; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Aperçu de la nouvelle image
        document.getElementById('image').addEventListener('change', function(e) {
            const preview = document.getElementById('new-image-preview');
            preview.innerHTML = '';
            
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.maxWidth = '200px';
                    img.style.maxHeight = '200px';
                    img.style.borderRadius = '8px';
                    img.style.marginTop = '10px';
                    img.style.border = '2px solid #FFD700';
                    preview.appendChild(img);
                    
                    // Ajouter un label pour la nouvelle image
                    const label = document.createElement('div');
                    label.innerHTML = '<p style="margin-top: 10px; font-weight: bold; color: #8B4513;">Nouvelle image :</p>';
                    preview.insertBefore(label, preview.firstChild);
                }
                
                reader.readAsDataURL(this.files[0]);
            }
        });

        // Validation en temps réel
        document.getElementById('prix').addEventListener('input', function() {
            if (this.value < 0) {
                this.style.borderColor = '#DC143C';
                this.style.background = 'rgba(220, 20, 60, 0.05)';
            } else {
                this.style.borderColor = '#228B22';
                this.style.background = 'rgba(34, 139, 34, 0.05)';
            }
        });

        document.getElementById('stock').addEventListener('input', function() {
            if (this.value < 0) {
                this.style.borderColor = '#DC143C';
                this.style.background = 'rgba(220, 20, 60, 0.05)';
            } else {
                this.style.borderColor = '#228B22';
                this.style.background = 'rgba(34, 139, 34, 0.05)';
            }
        });

        // Animation des champs au focus
        document.querySelectorAll('input, textarea, select').forEach(element => {
            element.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            element.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
            });
        });

        // Confirmation avant envoi
        document.querySelector('form').addEventListener('submit', function(e) {
            const prix = document.getElementById('prix').value;
            const stock = document.getElementById('stock').value;
            
            if (prix <= 0) {
                e.preventDefault();
                alert('⚠️ Le prix doit être supérieur à 0.');
                return false;
            }
            
            if (stock < 0) {
                e.preventDefault();
                alert('⚠️ Le stock ne peut pas être négatif.');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>
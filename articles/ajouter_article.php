<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer les catégories
$categories_result = mysqli_query($conn, "SELECT * FROM categories WHERE statut = 'actif'");
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

$success = '';
$error = '';

if (isset($_POST['submit'])) {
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
    $image_name = '';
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
            
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
        } else {
            $errors[] = "Le format d'image n'est pas supporté. Utilisez JPEG, PNG ou GIF.";
        }
    }

    if (empty($errors)) {
        // Insertion
        $sql = "INSERT INTO articles (nom, description, prix, image, categorie_id, materiaux, stock, statut, en_vedette) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssdsisisi", $nom, $description, $prix, $image_name, $categorie_id, $materiaux, $stock, $statut, $en_vedette);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Article créé avec succès!";
            // Réinitialiser le formulaire
            $_POST = array();
            header("Location: gestion_articles.php");
            exit();
        } else {
            $errors[] = "Erreur lors de la création: " . mysqli_error($conn);
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
    
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Article - Sacs Togolais</title>
    <link rel="stylesheet" href="../css/ajouter_article.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../articles/gestion_articles.php" class="nav-btn">👜 Gestion des Articles</a>
            <a href="../articles/gestion_categories.php" class="nav-btn">📁 Gestion des Catégories</a>
            <a href="../connexion/parametres.php" class="nav-btn">⚙️ Paramètres</a>
        </div>

        <div class="form-container">
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="article-form">
                <h2>👜 Ajouter un Nouvel Article</h2>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom">Nom de l'article *</label>
                        <input type="text" id="nom" name="nom" required value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : ''; ?>" placeholder="Ex: Sac à main artisanal">
                    </div>

                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" rows="3" required placeholder="Décrivez l'article en détail..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="prix">Prix (FCFA) *</label>
                        <input type="number" id="prix" name="prix" step="0.01" min="0" required value="<?php echo isset($_POST['prix']) ? htmlspecialchars($_POST['prix']) : ''; ?>" placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label for="categorie_id">Catégorie *</label>
                        <select id="categorie_id" name="categorie_id" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <?php foreach ($categories as $categorie): ?>
                                <option value="<?php echo $categorie['id']; ?>" <?php echo (isset($_POST['categorie_id']) && $_POST['categorie_id'] == $categorie['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categorie['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="stock">Stock disponible *</label>
                        <input type="number" id="stock" name="stock" min="0" required value="<?php echo isset($_POST['stock']) ? htmlspecialchars($_POST['stock']) : '1'; ?>">
                        <div class="info-text">Nombre d'articles en stock</div>
                    </div>

                    <div class="form-group">
                        <label for="statut">Statut *</label>
                        <select id="statut" name="statut" required>
                            <option value="disponible" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'disponible') ? 'selected' : 'selected'; ?>>🟢 Disponible</option>
                            <option value="indisponible" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'indisponible') ? 'selected' : ''; ?>>🔴 Indisponible</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="materiaux">Matériaux et Caractéristiques</label>
                        <textarea id="materiaux" name="materiaux" rows="4" placeholder="Listez les matériaux utilisés et les caractéristiques de l'article..."><?php echo isset($_POST['materiaux']) ? htmlspecialchars($_POST['materiaux']) : ''; ?></textarea>
                        <div class="info-text">Ex: Cuir véritable, tissu wax, dimensions, etc.</div>
                    </div>

                    <div class="form-group full-width">
                        <label for="image">Image de l'article</label>
                        <div class="file-upload-container">
                            <input type="file" id="image" name="image" accept="image/*" class="file-input">
                            <label for="image" class="file-label">
                                <span class="file-icon">📷</span>
                                <span class="file-text">Choisir une image</span>
                            </label>
                        </div>
                        <div class="info-text">Formats supportés: JPEG, PNG, GIF (max 2MB)</div>
                        <div id="image-preview" class="image-preview"></div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="en_vedette" value="1" <?php echo (isset($_POST['en_vedette']) && $_POST['en_vedette']) ? 'checked' : ''; ?>>
                            <span class="checkmark"></span>
                            Mettre en vedette ⭐
                        </label>
                        <div class="info-text">Cet article apparaîtra en tête de liste</div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="submit" class="btn btn-primary">➕ Créer l'article</button>
                    <a href="../articles/gestion_articles.php" class="btn btn-secondary">↩️ Retour à la liste</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Aperçu de l'image
        document.getElementById('image').addEventListener('change', function(e) {
            const preview = document.getElementById('image-preview');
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
                    preview.appendChild(img);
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
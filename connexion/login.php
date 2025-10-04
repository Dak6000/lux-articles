<?php
include '../connexion/db.php';
session_start();

// Rediriger si déjà connecté
if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['user_status'] == 'admin' ? '../utilisateurs/admin_dashboard.php' : '../index.php'));
    exit();
}

if (isset($_POST['submit'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM utilisateurs WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            
            // Vérification du mot de passe
            if (password_verify($password, $row['password'])) {
                // Connexion réussie
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_nom'] = $row['nom'];
                $_SESSION['user_prenom'] = $row['prenom'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['user_telephone'] = $row['telephone'];
                $_SESSION['user_adresse'] = $row['adresse'];
                $_SESSION['user_status'] = $row['status'];
                
                // Redirection selon le statut
                if ($row['status'] == 'admin') {
                    header("Location: ../utilisateurs/admin_dashboard.php");
                } else {
                    header("Location: ../index.php");
                }
                exit();
            } else {
                $error = "Mot de passe incorrect.";
            }
        } else {
            $error = "Aucun utilisateur trouvé avec cet email.";
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = "Erreur de connexion.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sacs Togolais - Connexion</title>
    <link rel="stylesheet" href="../css/formulaire.css">
    <style>
        .error { 
            background: linear-gradient(135deg, #FFEBEE, #FFCDD2);
            color: #DC143C;
            padding: 12px 15px;
            border-radius: 8px;
            border-left: 4px solid #DC143C;
            margin: 15px 0;
            font-size: 14px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <form action="login.php" method="post" class="form form-login">
        <h2>👜 Connexion</h2>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="password">Mot de passe:</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <button type="submit" name="submit">Se Connecter</button>
        
        <p>Pas de compte: <a href="../connexion/register.php">Inscription</a></p>
    </form>
</body>
</html>
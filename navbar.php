<?php
// Démarrer la session si pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Déterminer le type d'utilisateur
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = $is_logged_in && $_SESSION['user_status'] == 'admin';
$user_name = $is_logged_in ? $_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom'] : '';
$panier_count = isset($_SESSION['panier']) ? count($_SESSION['panier']) : 0;
?>

<header class="header">
    <div class="container">
        <div class="logo">
            <a href="../index.php" style="text-decoration: none; color: inherit;">
                <h1>👜 LUX ARTICLES</h1>
            </a>
        </div>
        <nav class="nav">
            <!-- Liens communs à tous -->
            <a href="../index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                🏠 Accueil
            </a>
            
            <?php if ($is_logged_in): ?>
                <!-- Liens pour utilisateurs connectés -->
                <a href="../articles/commandes.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'commandes.php' ? 'active' : ''; ?>">
                    📦 Mes Commandes
                </a>
                <a href="../utilisateurs/profile.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                    👤 Mon Profil
                </a>
                
                <?php if ($is_admin): ?>
                    <!-- Liens réservés aux administrateurs -->
                    <a href="../utilisateurs/admin_dashboard.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : ''; ?>">
                        👑 Tableau de bord
                    </a>
                    <a href="../utilisateurs/gestion_commandes.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_commandes.php' ? 'active' : ''; ?>">
                        📊 Commandes
                    </a>
                    <a href="../articles/gestion_articles.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_articles.php' ? 'active' : ''; ?>">
                        👜 Articles
                    </a>
                    <a href="../articles/gestion_categories.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_categories.php' ? 'active' : ''; ?>">
                        📁 Catégories
                    </a>
                    <a href="../utilisateurs/gestion_utilisateurs.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_utilisateurs.php' ? 'active' : ''; ?>">
                        👥 Utilisateurs
                    </a>
                    <a href="../utilisateurs/statistiques.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'statistiques.php' ? 'active' : ''; ?>">
                        📈 Statistiques
                    </a>
                <?php endif; ?>
                
                <!-- Panier (visible pour tous les utilisateurs connectés) -->
                <a href="../articles/panier.php" class="nav-link panier <?php echo basename($_SERVER['PHP_SELF']) == 'panier.php' ? 'active' : ''; ?>">
                    🛒 Panier 
                    <?php if ($panier_count > 0): ?>
                        <span class="panier-count"><?php echo $panier_count; ?></span>
                    <?php endif; ?>
                </a>
                
                <!-- Déconnexion -->
                <a href="../connexion/logout.php" class="nav-link logout">
                    🚪 Déconnexion
                </a>
                
            <?php else: ?>
                <!-- Liens pour visiteurs non connectés -->
                <a href="../connexion/login.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : ''; ?>">
                    🔐 Connexion
                </a>
                <a href="../connexion/register.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : ''; ?>">
                    📝 Inscription
                </a>
            <?php endif; ?>
        </nav>
        
        <!-- Menu mobile -->
        <div class="mobile-menu-btn">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>
    
    <!-- Menu mobile -->
    <div class="mobile-menu">
        <a href="../index.php" class="mobile-nav-link">🏠 Accueil</a>
        
        <?php if ($is_logged_in): ?>
            <a href="../articles/commandes.php" class="mobile-nav-link">📦 Mes Commandes</a>
            <a href="../utilisateurs/profile.php" class="mobile-nav-link">👤 Mon Profil</a>

            <?php if ($is_admin): ?>
                <a href="../utilisateurs/admin_dashboard.php" class="mobile-nav-link admin">👑 Tableau de bord</a>
                <a href="../utilisateurs/gestion_commandes.php" class="mobile-nav-link admin">📊 Commandes</a>
                <a href="../articles/gestion_articles.php" class="mobile-nav-link admin">👜 Articles</a>
                <a href="../articles/gestion_categories.php" class="mobile-nav-link admin">📁 Catégories</a>
                <a href="../utilisateurs/gestion_utilisateurs.php" class="mobile-nav-link admin">👥 Utilisateurs</a>
                <a href="../utilisateurs/statistiques.php" class="mobile-nav-link admin">📈 Statistiques</a>
            <?php endif; ?>
            
            <a href="../articles/panier.php" class="mobile-nav-link panier">
                🛒 Panier 
                <?php if ($panier_count > 0): ?>
                    <span class="panier-count"><?php echo $panier_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="../connexion/logout.php" class="mobile-nav-link logout">🚪 Déconnexion</a>
        <?php else: ?>
            <a href="../connexion/login.php" class="mobile-nav-link">🔐 Connexion</a>
            <a href="../connexion/register.php" class="mobile-nav-link">📝 Inscription</a>
        <?php endif; ?>
    </div>
</header>

<style>
/* Styles de base pour la navbar */
.header {
    background: rgba(139, 69, 19, 0.95);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    position: relative;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    backdrop-filter: blur(10px);
    border-bottom: 2px solid #FFD700;
}

.header .container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 20px;
    max-width: 1200px;
    margin: 0 auto;
}

.logo h1 {
    color: #FFD700;
    font-size: 24px;
    margin: 0;
    font-weight: bold;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
}

.nav {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.nav-link {
    text-decoration: none;
    color: white;
    font-weight: 500;
    padding: 8px 16px;
    border-radius: 8px;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 14px;
    white-space: nowrap;
    border: 1px solid transparent;
}

.nav-link:hover,
.nav-link.active {
    background: #FFD700;
    color: #8B4513;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(255, 215, 0, 0.3);
    border-color: #D2691E;
}

.nav-link.admin {
    background: #228B22;
    color: white;
    border: 1px solid #32CD32;
}

.nav-link.admin:hover,
.nav-link.admin.active {
    background: #32CD32;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(34, 139, 34, 0.4);
}

.nav-link.panier {
    position: relative;
    background: #DC143C;
    color: white;
    border: 1px solid #FF6B8B;
}

.nav-link.panier:hover {
    background: #FF6B8B;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(220, 20, 60, 0.4);
}

.nav-link.logout {
    background: #696969;
    color: white;
    border: 1px solid #808080;
}

.nav-link.logout:hover {
    background: #808080;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(105, 105, 105, 0.4);
}

.panier-count {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #FFD700;
    color: #8B4513;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    border: 2px solid #8B4513;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

/* Menu mobile */
.mobile-menu-btn {
    display: none;
    flex-direction: column;
    cursor: pointer;
    gap: 4px;
    padding: 8px;
    border-radius: 4px;
    transition: background 0.3s;
}

.mobile-menu-btn:hover {
    background: rgba(255, 215, 0, 0.2);
}

.mobile-menu-btn span {
    width: 25px;
    height: 3px;
    background: #FFD700;
    transition: 0.3s;
    border-radius: 2px;
}

.mobile-menu-btn.active span:nth-child(1) {
    transform: rotate(45deg) translate(6px, 6px);
}

.mobile-menu-btn.active span:nth-child(2) {
    opacity: 0;
}

.mobile-menu-btn.active span:nth-child(3) {
    transform: rotate(-45deg) translate(6px, -6px);
}

.mobile-menu {
    display: none;
    flex-direction: column;
    background: #8B4513;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
    border-top: 2px solid #FFD700;
    border-bottom: 2px solid #FFD700;
}

.mobile-menu.active {
    display: flex;
}

.mobile-nav-link {
    padding: 16px 20px;
    text-decoration: none;
    color: white;
    border-bottom: 1px solid #D2691E;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: all 0.3s ease;
    font-weight: 500;
}

.mobile-nav-link:last-child {
    border-bottom: none;
}

.mobile-nav-link:hover {
    background: #D2691E;
    padding-left: 25px;
}

.mobile-nav-link.active {
    background: #FFD700;
    color: #8B4513;
    font-weight: bold;
}

.mobile-nav-link.admin {
    background: rgba(34, 139, 34, 0.2);
    border-left: 4px solid #228B22;
}

.mobile-nav-link.admin:hover {
    background: #228B22;
}

.mobile-nav-link.panier {
    background: rgba(220, 20, 60, 0.2);
    border-left: 4px solid #DC143C;
}

.mobile-nav-link.panier:hover {
    background: #DC143C;
}

.mobile-nav-link.logout {
    background: rgba(105, 105, 105, 0.2);
    border-left: 4px solid #696969;
}

.mobile-nav-link.logout:hover {
    background: #696969;
}

.mobile-nav-link .panier-count {
    position: static;
    margin-left: auto;
    width: 24px;
    height: 24px;
    font-size: 12px;
}

/* Responsive */
@media (max-width: 1024px) {
    .nav {
        gap: 8px;
    }
    
    .nav-link {
        padding: 6px 12px;
        font-size: 13px;
        gap: 4px;
    }
    
    .logo h1 {
        font-size: 22px;
    }
}

@media (max-width: 768px) {
    .nav {
        display: none;
    }
    
    .mobile-menu-btn {
        display: flex;
    }
    
    .header .container {
        padding: 0.8rem 15px;
    }
}

@media (max-width: 480px) {
    .header .container {
        padding: 0.6rem 10px;
    }
    
    .logo h1 {
        font-size: 18px;
    }
    
    .mobile-nav-link {
        padding: 14px 15px;
        font-size: 14px;
    }
    
    .mobile-menu-btn {
        padding: 6px;
    }
    
    .mobile-menu-btn span {
        width: 20px;
        height: 2px;
    }
}

/* Animation pour le header */
@keyframes slideDown {
    from {
        transform: translateY(-100%);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.header {
    animation: slideDown 0.5s ease-out;
}

/* Style pour la navigation active améliorée */
.nav-link.active {
    position: relative;
    font-weight: bold;
}

.nav-link.active::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 50%;
    transform: translateX(-50%);
    width: 80%;
    height: 2px;
    background: #FFD700;
    border-radius: 2px;
}

/* Effet de pulse pour le panier quand il y a des articles */
.nav-link.panier.has-items {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(255, 215, 0, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(255, 215, 0, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(255, 215, 0, 0);
    }
}
</style>

<script>
// Gestion du menu mobile
document.addEventListener('DOMContentLoaded', function() {
    const menuBtn = document.querySelector('.mobile-menu-btn');
    const mobileMenu = document.querySelector('.mobile-menu');
    
    if (menuBtn && mobileMenu) {
        menuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            mobileMenu.classList.toggle('active');
            menuBtn.classList.toggle('active');
        });
        
        // Fermer le menu en cliquant à l'extérieur
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.header')) {
                mobileMenu.classList.remove('active');
                menuBtn.classList.remove('active');
            }
        });
        
        // Empêcher la fermeture quand on clique dans le menu
        mobileMenu.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }

    // Ajouter l'animation pulse au panier s'il contient des articles
    const panierLink = document.querySelector('.nav-link.panier');
    const panierCount = document.querySelector('.panier-count');
    
    if (panierCount && parseInt(panierCount.textContent) > 0) {
        panierLink.classList.add('has-items');
    }

    // Smooth scroll pour les ancres
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});
</script>
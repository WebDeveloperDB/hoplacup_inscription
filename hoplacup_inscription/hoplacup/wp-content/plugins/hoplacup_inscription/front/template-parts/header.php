<div class="top-bar">
    <div class="top-bar-container">
      
        <div class="top-bar-left">
            
        </div>

        <div class="top-bar-right">
            <?php
            if (isset($_SESSION['hoplacup_user_id']) && !empty($_SESSION['hoplacup_user_id'])) :
            ?>
                <a href="javascript:void(0)" class="top-bar-icon" id="logoutBtn" title="Déconnexion" onclick="handleLogout()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>
                <span id="logoutMessage" style="display: none; color: white; font-size: 13px; margin-left: 10px; font-weight: bold; white-space: nowrap;">Déconnexion en cours...</span>
            <?php else : ?>
                <a href="<?php echo site_url('/inscription/login'); ?>" class="top-bar-icon" title="Connexion">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>
            <?php endif; ?>

            <a href="#" class="top-bar-icon cart-icon" title="Panier">

                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                <span class="cart-badge">0</span>
            </a>
            
            <a href="#" class="btn-boutique">BOUTIQUE</a>
        </div>
    </div>
</div>



<header class="site-header">
    <div class="header-container">
      
        <div class="site-logo">
            <a href="index.php">
                <img src="https://mulhousewaterpolo.com/wp-content/uploads/2022/04/logov5_500x500.webp" 
                     alt="Mulhouse Water-Polo" 
                     class="logo-img">
                <div class="logo-text">
                    <div class="logo-title">MULHOUSE WATER-POLO</div>
                    <div class="logo-tagline">Plus qu'un club, une passion !</div>
                </div>
            </a>
        </div>

     
        <nav class="main-nav">
            <ul class="nav-menu">
                <li><a href="hoplacup.php" class="nav-link active">HOPLACUP</a></li>
                <li><a href="activites.php" class="nav-link">ACTIVITÉS</a></li>
                <li><a href="competition.php" class="nav-link">COMPÉTITION</a></li>
                <li><a href="le-club.php" class="nav-link">LE CLUB</a></li>
                <li><a href="contact.php" class="nav-link">CONTACT</a></li>
            </ul>
            
            <button class="search-toggle" aria-label="Rechercher">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
            </button>
        </nav>
    </div>

    <div class="social-bar">
        <div class="social-container">
            <span class="social-text">Suivez-nous sur les réseaux sociaux !</span>
            <div class="social-buttons">
                <a href="https://www.facebook.com/mulhouse.waterpolo/" target="_blank" class="social-btn facebook-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    Facebook
                </a>
                <a href="https://www.instagram.com/mulhouse_waterpolo/" target="_blank" class="social-btn instagram-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                    </svg>
                    Instagram
                </a>
            </div>
        </div>
    </div>
</header>

<script>
async function handleLogout() {
    const btn = document.getElementById('logoutBtn');
    const message = document.getElementById('logoutMessage');

    if (btn) btn.style.opacity = '0.5';
    if (message) message.style.display = 'inline';

    try {
        const response = await fetch('<?php echo site_url(); ?>/wp-json/hoplacup/v3/logout', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' }
        });
        if (response.ok) {
            window.location.href = '<?php echo site_url(); ?>/inscription/login';
        }
    } catch (error) {
        console.error('Erreur de déconnexion:', error);
        if (btn) btn.style.opacity = '1';
        if (message) message.style.display = 'none';
    }
}
</script>

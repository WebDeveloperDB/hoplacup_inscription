<?php
global $wpdb;

# Ce ficher est l'ui de l'admin donc headers, footers, ... mais pas de contenu!!!
# Les contenus sont dans les views
?>



<main id="dashboard-hoplacup">
    <nav id="hoplacup-settings-menu">
        <div class="nav-container">
            <div class="nav-brand">
                <img src="<?= plugin_dir_url(__FILE__) . 'assets/imgs/logo-hoplacup.png' ?>" alt="HoplaCup Logo" style="max-height: 45px; width: auto; filter: brightness(1.2) drop-shadow(0 2px 8px rgba(37, 99, 235, 0.3));">
                <h2>Plugin HoplaCup - Inscription</h2>
            </div>
            <div class="left-side-nav">
                <ul class="nav-links">
                    <?php foreach ($this->get_menu_views() as $menu_view => $menu_title) :
                        $menu_link = esc_url(admin_url($this->settings_root . '&view=' . $menu_view));
                        ?>
                        <li>
                            <a class="<?= $this->view == $menu_view ? 'active' : '' ?>" href="<?= $menu_link ?>">
                                <?= $menu_title ?>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ul>
                <span class="separator"></span>
                <button class="notification-btn" onclick="openNotificationModal()"><i class="fa-solid fa-bell"></i></button>
            </div>
        </div>
    </nav>
    <section id="view-container">
        <?php require_once($this->get_view_html()); ?>
    </section>
    <div class="notification-modal-wrapper" id="notification-modal-wrapper">
        <div class="notification-modal">
            <div class="notification-modal-header">
                <span class="notification-modal-header-content">
                    <h1 class="notification-modal-title"><i class="fa-solid fa-bell"></i> - Notifications</h1>
                </span>
                <span class="close-button" onclick="closeNotificationModal()">&times;</span>
            </div>
            <div id="notification-modal-body" class="notification-modal-body"></div>
            <div class="notification-modal-footer"></div>
        </div>
    </div>
</main>

<style>
    /* Dashboard Hopla cup v2 btw */

    /*=================================================
          Dashboard principal
        =================================================*/
    #dashboard-hoplacup {
        min-height: 100vh;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
    }

    /*=================================================
      Navigation HoplaCup - Style moderne amélioré
    =================================================*/
    #hoplacup-settings-menu {
        background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
        border-bottom: 3px solid var(--primary);
        padding: var(--spacing-md) 0;
        margin: 0;
        box-shadow: var(--shadow-medium);
        position: relative;
        top: 0;
        z-index: 100;
        backdrop-filter: blur(10px);
    }

    .nav-container {
        display: flex;
        align-items: center;
        justify-content: space-between;
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 var(--spacing-lg);
        gap: var(--spacing-lg);
    }

    .nav-brand {
        display: flex;
        align-items: center;
        gap: var(--spacing-md);
        flex-shrink: 0;
    }

    .nav-brand h2 {
        margin: 0;
        font-weight: 700;
        font-size: 1.4rem;
        background: linear-gradient(135deg, #ffffff, #e2e8f0);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        white-space: nowrap;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    }

    .nav-links {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-wrap: wrap;
        gap: var(--spacing-sm);
    }

    #hoplacup-settings-menu li {
        margin: 0;
        position: relative;
    }

    .separator {
        border-left: 2px solid var(--gray-medium);
        border-radius: 2px;
    }

    .notification-btn {
        background-color: transparent;
        border: none;
    }

    .notification-btn:hover {
        cursor: pointer;
        background-color: transparent;
    }

    .notification-btn i {
        font-size: 18px;
        color: var(--primary-light);
        transition: color 0.1s;
    }

    .notification-btn:hover i {
        color: var(--primary-hover);
    }

    /*=================================================
      Modal notification
    =================================================*/

    .notification-modal-wrapper {
        display: none;
        position: fixed;
        inset: 0;
        background-color: rgba(0,0,0,0.7);
        justify-content: center;
        align-items: center;
        z-index: 9999;
    }

    .notification-modal {
        position: fixed;
        width: 90%;
        max-width: 500px;
        max-height: 70vh;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        border-radius: 12px;
        padding: 10px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        inset: 0px;
        margin: auto;
    }

    .close-button {
        background: none;
        border: none;
        font-size: 2rem;
        cursor: pointer;
        transition: color 0.3s ease;
        color: #666;
        padding: 0;
        line-height: 1;
    }

    .close-button:hover {
        color: var(--danger);
    }

    .notification-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px 24px 0px ;
    }

    .notification-modal-header-content {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 15px;

    }

    .notification-modal-body {
        padding: 12px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 10px;
        flex: 1 1 auto;
    }

    .notification-item {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 20px;
        border-radius: 8px;
        background: white;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        transition: background-color 0.3s ease;
        width: 100%;
    }

    .notification-item h2 {
        font-size: 18px
    }

    .notification-item small {
        font-size: 12px
    }

    .notification-item p {
        font-size: 14px;
    }

    .notification-item * {
        padding: 0;
        margin: 0;
    }

    .notification-item-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-direction: row;
    }

    .notification-modal-footer {
        padding: 12px 16px;
        border-top: 1px solid rgba(0,0,0,0.04);
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        background: linear-gradient(180deg, rgba(255,255,255,0.02), rgba(0,0,0,0.01));
    }

    .notification-pager {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        background: transparent;
    }

    .pager-btn {
        -webkit-font-smoothing:antialiased;
        appearance: none;
        background: #fff;
        border: 1px solid rgba(15,23,42,0.06);
        color: #0f172a;
        padding: 6px 10px;
        min-width: 38px;
        height: 36px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.9rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: box-shadow 0.12s ease, background 0.12s ease;
        box-shadow: 0 2px 6px rgba(16,24,40,0.04);
    }

    .pager-btn:hover:not([disabled]) {
        box-shadow: 0 8px 20px rgba(16,24,40,0.08);
        background: var(--primary-hover);
        color: white;
    }

    .pager-btn.active {
        background: var(--primary);
        color: #fff;
        border-color: transparent;
        box-shadow: 0 8px 24px rgba(79,70,229,0.12);
    }

    .pager-btn[disabled] {
        opacity: 0.45;
        cursor: default;
        transform: none;
        box-shadow: none;
    }

    .pager-btn.icon {
        padding: 6px 8px;
        min-width: 34px;
        height: 34px;
        border-radius: 8px;
    }

    .notification-pager .dots {
        padding: 6px 8px;
        color: #94a3b8;
        font-weight: 600;
    }

    .pager-btn:focus {
        outline: none;
        box-shadow: 0 0 0 3px rgba(79,70,229,0.12), 0 6px 18px rgba(16,24,40,0.06);
        transform: translateY(-2px);
    }

    /*=================================================
      Liens de navigation style underline moderne
    =================================================*/
    #hoplacup-settings-menu a {
        display: flex;
        align-items: center;
        gap: var(--spacing-sm);
        padding: var(--spacing-md) var(--spacing-lg);
        text-decoration: none;
        color: #e2e8f0;
        font-family: var(--font-family);
        font-weight: 500;
        font-size: 15px;
        transition: var(--transition);
        position: relative;
        overflow: visible;
        background: transparent;
        border: none;
        border-radius: 8px;
        letter-spacing: 0.02em;
    }

    .link-icon {
        font-size: 16px;
        opacity: 0.9;
        transition: var(--transition);
        margin-right: 2px;
    }

    .link-text {
        position: relative;
        font-weight: 500;
        transition: var(--transition);
    }

    .link-arrow {
        display: none;
    }

    /* Barre animée en dessous */
    #hoplacup-settings-menu a::after {
        content: '';
        position: absolute;
        bottom: -4px;
        left: 0;
        width: 0;
        height: 3px;
        background: linear-gradient(90deg, var(--primary-light), var(--primary), var(--danger));
        border-radius: 2px;
        transition: width 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        box-shadow: 0 0 8px rgba(255, 90, 95, 0.4);
    }

    /* Effet hover avec barre qui s'étend de gauche à droite */
    #hoplacup-settings-menu a:hover {
        color: #ffffff;
        transform: translateY(-2px);
        background: rgba(255, 255, 255, 0.05);
    }

    #hoplacup-settings-menu a:hover::after {
        width: 100%;
        box-shadow: 0 0 15px rgba(255, 90, 95, 0.6), 0 0 25px rgba(37, 99, 235, 0.3);
    }

    #hoplacup-settings-menu a:hover .link-icon {
        opacity: 1;
        transform: scale(1.1) translateY(-1px);
        filter: drop-shadow(0 2px 4px rgba(37, 99, 235, 0.4));
    }

    #hoplacup-settings-menu a:hover .link-text {
        font-weight: 600;
        text-shadow: 0 0 8px rgba(255, 255, 255, 0.3);
    }

    /* État actif avec barre permanente */
    #hoplacup-settings-menu a.active {
        color: #ffffff;
        font-weight: 600;
        background: rgba(255, 255, 255, 0.08);
        transform: translateY(-1px);
    }

    #hoplacup-settings-menu a.active::after {
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, var(--primary-light), var(--primary), var(--danger));
        box-shadow:
                0 0 12px rgba(255, 90, 95, 0.8),
                0 0 20px rgba(37, 99, 235, 0.4),
                0 2px 8px rgba(0, 0, 0, 0.2);
        animation: activeGlow 2s ease-in-out infinite alternate;
    }

    #hoplacup-settings-menu a.active .link-icon {
        opacity: 1;
        transform: scale(1.05);
        filter: drop-shadow(0 2px 6px rgba(37, 99, 235, 0.5));
    }

    #hoplacup-settings-menu a.active .link-text {
        text-shadow: 0 0 10px rgba(255, 255, 255, 0.4);
    }

    /* Animation de la barre active */
    @keyframes activeGlow {
        0% {
            box-shadow:
                    0 0 12px rgba(255, 90, 95, 0.8),
                    0 0 20px rgba(37, 99, 235, 0.4),
                    0 2px 8px rgba(0, 0, 0, 0.2);
        }
        100% {
            box-shadow:
                    0 0 20px rgba(255, 90, 95, 1),
                    0 0 30px rgba(37, 99, 235, 0.6),
                    0 2px 12px rgba(0, 0, 0, 0.3);
        }
    }

    /* Effet de survol actif */
    #hoplacup-settings-menu a.active:hover {
        transform: translateY(-3px);
        background: rgba(255, 255, 255, 0.12);
    }

    #hoplacup-settings-menu a.active:hover::after {
        height: 5px;
        box-shadow:
                0 0 25px rgba(255, 90, 95, 1),
                0 0 40px rgba(37, 99, 235, 0.7),
                0 4px 15px rgba(0, 0, 0, 0.3);
    }

    /* Effet de ondulation au clic */
    #hoplacup-settings-menu a:active {
        transform: translateY(0);
    }

    #hoplacup-settings-menu a:active::after {
        animation: ripple 0.3s ease-out;
    }

    @keyframes ripple {
        0% {
            width: 0;
            height: 6px;
        }
        50% {
            width: 100%;
            height: 2px;
        }
        100% {
            width: 100%;
            height: 3px;
        }
    }

    /* Double barre pour l'effet premium */
    #hoplacup-settings-menu a.active::before {
        content: '';
        position: absolute;
        bottom: -8px;
        left: 0;
        width: 100%;
        height: 1px;
        background: linear-gradient(90deg, transparent, var(--primary-light), var(--danger), transparent);
        opacity: 0.7;
    }


    /*=================================================
      Responsive Design amélioré
    =================================================*/
    @media (max-width: 1024px) {
        .nav-container {
            padding: 0 var(--spacing-md);
        }

        .nav-brand h2 {
            font-size: 1.2rem;
        }

        #hoplacup-settings-menu a {
            padding: var(--spacing-sm) var(--spacing-md);
        }
    }

    @media (max-width: 768px) {
        .nav-container {
            flex-direction: column;
            gap: var(--spacing-md);
            padding: var(--spacing-md);
        }

        .nav-brand {
            justify-content: center;
            text-align: center;
        }

        .nav-brand h2 {
            font-size: 1.1rem;
        }

        .nav-links {
            justify-content: center;
            flex-wrap: wrap;
            gap: var(--spacing-sm);
            width: 100%;
        }

        #hoplacup-settings-menu a {
            font-size: 13px;
        }

    }

    @media (max-width: 480px) {
        .nav-brand img {
            max-height: 35px;
        }

        .nav-brand h2 {
            font-size: 1rem;
        }

        .nav-links {
            flex-direction: column;
            width: 100%;
            gap: var(--spacing-xs);
        }

        #hoplacup-settings-menu a {
            width: 100%;
            justify-content: flex-start;
            padding: var(--spacing-md);
            border-radius: var(--spacing-sm);
        }

        .link-arrow {
            display: none;
        }

        #hoplacup-settings-menu a.active::after {
            display: none;
        }
    }
</style>
<?php
/**
 * Composant de sélecteur de langue
 */
function hoplacup_language_switcher() {
    // Récupérer la langue actuelle et les URLs de changement de langue
    $current_lang = hoplacup_get_current_lang();
    $lang_urls = hoplacup_get_language_urls();
    
    // Retourner le HTML du sélecteur de langue
    ob_start(); ?>
    
    <div id="lang-switch">
        <ul>
            <li>
                <a href="<?= esc_url($lang_urls['fr']) ?>" title="Français" aria-label="Changer la langue en Français">
                    <div class="icon-container<?= $current_lang === '' ? ' active' : '' ?>">
                        <img src="<?= plugins_url('images/icones_drapeaux/flag-fr.png', dirname(__FILE__)) ?>" alt="FR" class="icon">
                        <span class="lang-label">FR</span>
                    </div>
                </a>
            </li>
            <li>
                <a href="<?= esc_url($lang_urls['de']) ?>" title="Deutsch" aria-label="Sprache auf Deutsch umstellen">
                    <div class="icon-container<?= $current_lang === 'de' ? ' active' : '' ?>">
                        <img src="<?= plugins_url('images/icones_drapeaux/flag-de.png', dirname(__FILE__)) ?>" alt="DE" class="icon">
                        <span class="lang-label">DE</span>
                    </div>
                </a>
            </li>
            <li>
                <a href="<?= esc_url($lang_urls['en']) ?>" title="English" aria-label="Change language to English">
                    <div class="icon-container<?= $current_lang === 'en' ? ' active' : '' ?>">
                        <img src="<?= plugins_url('images/icones_drapeaux/flag-gb.png', dirname(__FILE__)) ?>" alt="EN" class="icon">
                        <span class="lang-label">EN</span>
                    </div>
                </a>
            </li>
        </ul>
    </div>
    
    <?php return ob_get_clean();
}

// Appel de la fonction pour afficher le sélecteur
echo hoplacup_language_switcher();
?>
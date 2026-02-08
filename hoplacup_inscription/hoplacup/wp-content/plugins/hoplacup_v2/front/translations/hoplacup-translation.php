<?php

/**
 * Initialisation de la gestion des langues
 */
function hoplacup_init_language() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    // Gestion du changement de langue via ?set_lang=en
    if (isset($_GET['set_lang']) && in_array($_GET['set_lang'], ['fr', 'en', 'de'])) {
        $new_lang = ($_GET['set_lang'] == 'fr') ? '' : $_GET['set_lang'];
        $_SESSION['hoplacup_lang'] = $new_lang;
        
        // Redirection vers une URL propre sans paramètre
        $redirect_url = remove_query_arg('set_lang');
        wp_redirect($redirect_url);
        exit;
    }
    
    // Définir la langue par défaut si non définie
    if (!isset($_SESSION['hoplacup_lang'])) {
        $_SESSION['hoplacup_lang'] = '';
    }
    
    // Définir une constante pour un accès facile
    if (!defined('HOPLACUP_CURRENT_LANG')) {
        define('HOPLACUP_CURRENT_LANG', $_SESSION['hoplacup_lang']);
    }
    
    // Charger le fichier de traduction approprié
    hoplacup_load_translation($_SESSION['hoplacup_lang']);
}
add_action('init', 'hoplacup_init_language', 5);

/**
 * Charge le fichier de traduction approprié
 */
function hoplacup_load_translation($lang = '') {
    $lang = !empty($lang) ? $lang : '';
    
    switch ($lang) {
        case 'de':
            $translation_path = plugin_dir_path(__FILE__) . '/text-de.php';
            if (!file_exists($translation_path)) {
                error_log('Fichier de traduction allemand introuvable: ' . $translation_path);
                require_once plugin_dir_path(__FILE__) . '/text-fr.php';
            } else {
                require_once $translation_path;
            }
            break;
            
        case 'en':
            $translation_path = plugin_dir_path(__FILE__) . '/text-en.php';
            if (!file_exists($translation_path)) {
                error_log('Fichier de traduction anglais introuvable: ' . $translation_path);
                require_once plugin_dir_path(__FILE__) . '/text-fr.php';
            } else {
                require_once $translation_path;
            }
            break;
            
        default:
            $translation_path = plugin_dir_path(__FILE__) . '/text-fr.php';
            if (!file_exists($translation_path)) {
                error_log('Fichier de traduction français introuvable: ' . $translation_path);
            } else {
                require_once $translation_path;
            }
            break;
    }
}

/**
 * Fonction pour obtenir les URLs de changement de langue
 */
function hoplacup_get_language_urls() {
    $current_url = $_SERVER['REQUEST_URI'];
    
    return [
        'fr' => add_query_arg('set_lang', 'fr', $current_url),
        'en' => add_query_arg('set_lang', 'en', $current_url),
        'de' => add_query_arg('set_lang', 'de', $current_url)
    ];
}

/**
 * Fonction pour obtenir la langue actuelle
 */
function hoplacup_get_current_lang() {
    return defined('HOPLACUP_CURRENT_LANG') ? HOPLACUP_CURRENT_LANG : 
          (isset($_SESSION['hoplacup_lang']) ? $_SESSION['hoplacup_lang'] : '');
}


/**
 * Fonction raccourcie pour traduire un texte
 */
function __h($text, $replacements = []) {
    return hoplacup_translate($text, $replacements);
}

/**
 * Affiche un texte traduit
 */
function _eh($text, $replacements = []) {
    echo hoplacup_translate($text, $replacements);
}

/**
 * Fonction pour traduire un texte selon la langue actuelle
 */
function hoplacup_translate($text, $replacements = []) {
    $const_name = strtoupper(str_replace([' ', '-', '.', ',', ':', ';', '!', '?'], '_', $text));
    
    if (defined($const_name)) {
        $translated = constant($const_name);
    } else {
        $translated = $text;
    }
    
    if (!empty($replacements) && is_array($replacements)) {
        foreach ($replacements as $key => $value) {
            $translated = str_replace('{' . $key . '}', $value, $translated);
        }
    }
    
    return $translated;
}
<?php
// Chemin vers times.php correctement construit
$times_path = dirname(dirname(plugin_dir_path(__FILE__))) . '/template-parts/times.php';
if (file_exists($times_path)) {
    require_once($times_path);
} else {
    error_log("Fichier times.php non trouvé à l'emplacement: " . $times_path);
}

// Désactivation de la mise en cache
define('DONOTCACHEPAGE', true);

// Initialisation du tableau des styles s'il n'existe pas
if (!isset($styles_head) || !is_array($styles_head)) {
    $styles_head = array();
}

// Ajout du CSS spécifique à cette vue
$styles_head[] = plugin_dir_url(__FILE__) . 'styles.css';

// Définir un titre de page
$page_title = 'Hopla Cup - TV Bassin';
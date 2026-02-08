<?php
// Désactivation de la mise en cache
define('DONOTCACHEPAGE', true);

// inclusion de la feuille de style
$styles_head[] = plugin_dir_url(__FILE__) . 'styles.css';

$id_tournoi = isset($_GET['id_tournoi']) ? intval($_GET['id_tournoi']) : 0;



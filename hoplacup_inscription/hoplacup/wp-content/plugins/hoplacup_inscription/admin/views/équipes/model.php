<?php

global $wpdb;

$clubs = $wpdb->prefix . 'hoplacup_clubs';
$equipes = $wpdb->prefix . 'hoplacup_equipes';

// pagination définir le nombre de clubs par page
$clubs_par_page = 2; 
$page_actuelle = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($page_actuelle - 1) * $clubs_par_page;


$table_clubs_exists = $wpdb->get_var("SHOW TABLES LIKE '$clubs'") == $clubs;
$table_equipes_exists = $wpdb->get_var("SHOW TABLES LIKE '$equipes'") == $equipes;

if (!$table_clubs_exists || !$table_equipes_exists) {
    $clubsResults = array();
    $equipesResults = array();
    $total_clubs = 0;
    $total_pages = 0;
} else {
    // compter le nombre total de clubs
    $total_clubs = $wpdb->get_var("SELECT COUNT(*) FROM $clubs");
    $total_pages = ceil($total_clubs / $clubs_par_page);
    
    // la liste des clubs avec le nombre d'équipes avec pagination
    $clubsResults = $wpdb->get_results($wpdb->prepare("
        SELECT c.id, c.nom, c.adresse_postale, c.pays, c.logo_url, 
               COUNT(e.id) AS nombre_equipes
        FROM $clubs AS c
        LEFT JOIN $equipes AS e ON c.id = e.club_id
        GROUP BY c.id
        ORDER BY c.nom ASC
        LIMIT %d OFFSET %d
    ", $clubs_par_page, $offset));

    // toutes les équipes pour affichage détaillé par club
    $equipesResults = $wpdb->get_results("
        SELECT e.id, e.nom_equipe, e.niveau, e.statut_inscription, e.club_id, e.droit_image_url, c.nom AS nom_club
        FROM $equipes AS e
        INNER JOIN $clubs AS c ON e.club_id = c.id
        ORDER BY c.nom, e.nom_equipe
    ");
}

?>

<?php

// inclusion de la feuille de style de la vue
$styles_head[] = plugin_dir_url(__FILE__) . 'styles.css';

// Title pour la page
$page_title = "Équipes $division_name";

// On affiche l'option pour switcher entre U13 / U9-11
$display_switch_division = true;

/*
Récupération des équipes de la division
*/

$equipes = array();

global $wpdb;

$table_poules = $wpdb->prefix . 'poules';
$table_poule_equipes = $wpdb->prefix . 'poules_equipes';
$table_equipes = $wpdb->prefix . 'equipes';
$table_clubs = $wpdb->prefix . 'clubs';

$id_tournoi = get_query_var('id_tournoi');

$equipes = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT DISTINCT e.id, e.Nom, c.Nom as Nom_Club, c.Logo
         FROM $table_poules p
         JOIN $table_poule_equipes pe ON p.ID = pe.Poules_id
         JOIN $table_equipes e ON pe.equipes_id = e.ID
         JOIN $table_clubs c ON e.Clubs_id = c.ID
         WHERE p.tournoi_id = %d",
        $id_tournoi
    )
);


?>

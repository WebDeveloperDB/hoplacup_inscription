<?php
global $wpdb;   

$db_clubs = $wpdb->prefix . 'hoplacup_clubs';
$db_equipe = $wpdb -> prefix . 'hoplacup_equipes';

//below : test si la table existe, if not : return un array vide, else return toutes les datas de la table clubs.

$table_clubs_exists = $wpdb->get_var("SHOW TABLES LIKE '$db_clubs'") == $db_clubs;

$page_actuelle = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$clubs_par_page = 10;
$offset = ($page_actuelle - 1) * $clubs_par_page;

if (!$table_clubs_exists){

   $clubs_result = array();

}else{

    $total_clubs = $wpdb->get_var("SELECT COUNT(*) FROM $db_clubs");
    
    $clubs_result = $wpdb->get_results(
    $wpdb->prepare(


        "SELECT 
        c.*,
        e.mode_transport
        FROM $db_clubs c
        LEFT JOIN $db_equipe e ON c.id = e.club_id
        GROUP BY c.id
        LIMIT %d OFFSET %d",
        $clubs_par_page,$offset
    ));
    $total_pages = ceil($total_clubs/$clubs_par_page);
}


 /*"SELECT * FROM $db_clubs LIMIT %d OFFSET %d",
        $clubs_par_page,$offset*/
<?php

// steps complétés
// 0 -> non traité
// 1 -> todo/en cours
// 2 -> done
$step1 = 0;
$step2 = 0;
$step3 = 0;
$step4 = 0;
$step5 = 0;


$tournoi_id   = isset($_GET['id']) ? intval($_GET['id']) : 0;

global $wpdb;

$phase_init_query = $wpdb->prepare("SELECT ID FROM {$wpdb->prefix}phases WHERE Tournoi_id = %d LIMIT 1", $tournoi_id);
$phase_init_ID = $wpdb->get_var($phase_init_query);


function get_tournoi($tournoi_id)
{
    global $wpdb;
    $table_tournoi = $wpdb->prefix . 'tournois';
    $query = $wpdb->prepare("SELECT * FROM $table_tournoi WHERE id = %d", $tournoi_id);
    $tournoi = $wpdb->get_row($query);
    if ($tournoi) {
        return $tournoi;
    } else {
        return false;
    }
}
$tournoi      = get_tournoi($tournoi_id);
$tournoi_name = isset($tournoi->Nom) ? $tournoi->Nom : '';
if (!isset($tournoi->ID)) {
    echo "L'élément n'existe pas";
    wp_die();
}


?>

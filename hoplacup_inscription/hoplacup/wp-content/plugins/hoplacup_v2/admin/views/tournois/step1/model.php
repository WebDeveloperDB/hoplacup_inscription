<?php
global $wpdb;

$tournoi_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$current_page = isset($_GET['pages']) ? intval($_GET['pages']) : 1;
function get_tournoi($tournoi_id)
{
    global $wpdb;
    $table_tournoi = $wpdb->prefix . 'tournois';
    $query = $wpdb->prepare("SELECT * FROM $table_tournoi WHERE id = %d", $tournoi_id);
    return $wpdb->get_row($query);
}

$tournoi = get_tournoi($tournoi_id);
$tournoi_name = $tournoi->Nom;


?>
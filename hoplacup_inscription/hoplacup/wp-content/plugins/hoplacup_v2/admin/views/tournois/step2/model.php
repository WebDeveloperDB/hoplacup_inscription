<?php
// Récupérer l'ID du tournoi
$tournoi_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

global $wpdb;

// Fonction pour récupérer les informations du tournoi
function get_tournoi($tournoi_id)
{
    global $wpdb;
    $table_tournoi = $wpdb->prefix . 'tournois';
    $query = $wpdb->prepare("SELECT * FROM $table_tournoi WHERE id = %d", $tournoi_id);
    return $wpdb->get_row($query);
}

// Récupérer le tournoi
$tournoi = get_tournoi($tournoi_id);
$tournoi_name = $tournoi->Nom;

?>
<?php
// Empêche la mise en cache de la page
define('DONOTCACHEPAGE', true);

$styles_head[] = plugin_dir_url(__FILE__) . 'styles.css';

global $wpdb;


$tournoi_id = intval($_GET['id_tournoi'] ?? 0);

$mode = $wpdb->get_var( $wpdb->prepare(
    "SELECT display_mode FROM {$wpdb->prefix}tournois WHERE id = %d",
    $tournoi_id
) ) ?: 'cup';
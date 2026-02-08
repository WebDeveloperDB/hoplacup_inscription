<?php


global $wpdb;

// CSS - inclure home/styles.css pour les styles de modal
$styles_head[] = plugin_dir_url(__FILE__) . '../../home/styles.css';
$styles_head[] = plugin_dir_url(__FILE__) . 'styles.css';
$styles_head[] = plugin_dir_url(__FILE__) . '../../joueur/styles.css';
$styles_head[] = plugin_dir_url(__FILE__) . '../../coach/styles.css';
$styles_head[] = plugin_dir_url(__FILE__) . '../../accompagnateur/styles.css';

$scripts_head[] = plugin_dir_url(__FILE__) . 'script.js';
$scripts_head[] = plugin_dir_url(__FILE__) . '../../joueur/script.js';
$scripts_head[] = plugin_dir_url(__FILE__) . '../../coach/script.js';
$scripts_head[] = plugin_dir_url(__FILE__) . '../../accompagnateur/script.js';

$page_title = "Détails équipe - HoplaCup Inscription";

$equipe_id = intval($_GET['id'] ?? 0);

if (!$equipe_id) {
    wp_redirect(site_url('/inscription/equipes'));
    exit;
}

$equipe = $wpdb->get_row($wpdb->prepare(
    "SELECT e.*, c.nom as club_nom
     FROM {$wpdb->prefix}hoplacup_equipes e
     LEFT JOIN {$wpdb->prefix}hoplacup_clubs c ON e.club_id = c.id
     WHERE e.id = %d",
    $equipe_id
));

if (!$equipe) {
    wp_redirect(site_url('/inscription/equipes'));
    exit;
}

$participants = $wpdb->get_results($wpdb->prepare(
    "SELECT p.*, a.allergies 
     FROM {$wpdb->prefix}hoplacup_participants p
     LEFT JOIN {$wpdb->prefix}hoplacup_allergies a ON p.id = a.participant_id
     WHERE p.equipe_id = %d 
     ORDER BY p.type_participant, p.nom, p.prenom",
    $equipe_id
));

$joueurs = array_filter($participants, function($p) {
    return $p->type_participant === 'joueur';
});

$coachs = array_filter($participants, function($p) {
    return $p->type_participant === 'coach';
});

$accompagnateurs = array_filter($participants, function($p) {
    return $p->type_participant === 'accompagnateur';
});

// Récupérer l'URL du PDF droit à l'image
$droit_image_url = $equipe->droit_image_url ?? null;
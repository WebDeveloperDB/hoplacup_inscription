<?php

global $wpdb;

// Récupérer les paramètres de l'URL
$equipe_id = isset($_GET['equipe_id']) ? intval($_GET['equipe_id']) : 0;
$type_participant = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : 'joueur';
$participant_id = isset($_GET['participant_id']) ? intval($_GET['participant_id']) : 0;
$mode = $participant_id > 0 ? 'edit' : 'create';

// Tables
$equipes_table = $wpdb->prefix . 'hoplacup_equipes';
$clubs_table = $wpdb->prefix . 'hoplacup_clubs';
$participants_table = $wpdb->prefix . 'hoplacup_participants';
$allergies_table = $wpdb->prefix . 'hoplacup_allergies';

// Récupérer les infos de l'équipe
$equipe = null;
if ($equipe_id > 0) {
    $equipe = $wpdb->get_row($wpdb->prepare("
        SELECT e.*, c.nom as nom_club
        FROM $equipes_table AS e
        INNER JOIN $clubs_table AS c ON e.club_id = c.id
        WHERE e.id = %d
    ", $equipe_id));
}

// En mode édition, récupérer les données du participant
$participant = null;
$participant_allergies = '';

if ($mode === 'edit' && $participant_id > 0) {
    // Récupérer le participant
    $participant = $wpdb->get_row($wpdb->prepare("
        SELECT * FROM $participants_table WHERE id = %d
    ", $participant_id));
    
    // Récupérer les allergies
    $allergy_row = $wpdb->get_row($wpdb->prepare("
        SELECT allergies FROM $allergies_table WHERE participant_id = %d
    ", $participant_id));
    
    if ($allergy_row) {
        $participant_allergies = $allergy_row->allergies;
    }
    
    // Si le participant existe, mettre à jour les variables
    if ($participant) {
        $equipe_id = $participant->equipe_id;
        $type_participant = $participant->type_participant;
    }
}

?>

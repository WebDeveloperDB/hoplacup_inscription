<?php

global $wpdb;

// Récupérer l'ID de l'équipe depuis l'URL
$equipe_id = isset($_GET['equipe_id']) ? intval($_GET['equipe_id']) : 0;

// Récupérer les informations de l'équipe
$equipes_table = $wpdb->prefix . 'hoplacup_equipes';
$clubs_table = $wpdb->prefix . 'hoplacup_clubs';
$participants_table = $wpdb->prefix . 'hoplacup_participants';

if ($equipe_id > 0) {
    // Récupérer les infos de l'équipe et du club
    $equipe = $wpdb->get_row($wpdb->prepare("
        SELECT e.*, c.nom as nom_club
        FROM $equipes_table AS e
        INNER JOIN $clubs_table AS c ON e.club_id = c.id
        WHERE e.id = %d
    ", $equipe_id));
    
    // Récupérer tous les participants de cette équipe
    $participants = $wpdb->get_results($wpdb->prepare("
        SELECT * FROM $participants_table 
        WHERE equipe_id = %d
        ORDER BY 
            CASE type_participant
                WHEN 'coach' THEN 1
                WHEN 'accompagnateur' THEN 2
                WHEN 'joueur' THEN 3
                ELSE 4
            END,
            nom, prenom
    ", $equipe_id));
    
    // Grouper les participants par type
    $coaches = array_filter($participants, fn($p) => $p->type_participant === 'coach');
    $accompagnateurs = array_filter($participants, fn($p) => $p->type_participant === 'accompagnateur');
    $joueurs = array_filter($participants, fn($p) => $p->type_participant === 'joueur');
    
} else {
    $equipe = null;
    $participants = [];
    $coaches = [];
    $accompagnateurs = [];
    $joueurs = [];
}

?>

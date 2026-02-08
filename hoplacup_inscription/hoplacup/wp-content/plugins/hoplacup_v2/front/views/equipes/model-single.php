<?php

// Désactivation de la mise en cache
define('DONOTCACHEPAGE', true);

$styles_head[] = plugin_dir_url(__FILE__) . 'styles-details.css';

$page_title = "Équipes $division_name";

global $wpdb;

$id_tournoi = get_query_var('id_tournoi');
$id_equipe = get_query_var('id_equipe');



$table_matchs = $wpdb->prefix . 'matchs';
$table_poules = $wpdb->prefix . 'poules';
$table_terrains = $wpdb->prefix . 'terrains';
$table_equipes = $wpdb->prefix . 'equipes';
$table_clubs = $wpdb->prefix . 'clubs';
$table_phases = $wpdb->prefix . 'phases';

$table_equipes = $wpdb->prefix . 'equipes';

$query = $wpdb->prepare("
    SELECT e.Nom AS Nom_equipe, 
    c.Logo AS Logo_Club
    FROM $table_equipes e
    JOIN $table_clubs c ON e.Clubs_id = c.ID
    WHERE e.ID = %d
", $id_equipe);

$equipe = $wpdb->get_row($query);

$query = $wpdb->prepare("
    SELECT 
        m.ID AS match_id,
        m.Id_eq1,
        eq1.Nom AS Nom_Equipe1,
        m.Id_eq2,
        eq2.Nom AS Nom_Equipe2,
        m.Score_e1,
        m.Score_e2,
        m.Horaire_depart,
        p.ID AS poule_id,
        p.Nom AS poule_nom,
        p.Type AS poule_type,
        ph.ID AS phase_id,         -- <<== ajout ici
        ph.Type AS phase_type,
        ph.Nom AS phase_nom,
        t.Nom AS Terrain,
        c1.Logo AS Logo_Club1,
        c2.Logo AS Logo_Club2,
        tp1.classement_origin AS classement_origin1,
        p1.Nom AS poule_origin_nom1,
        tp2.classement_origin AS classement_origin2,
        p2.Nom AS poule_origin_nom2
    FROM $table_matchs m
    INNER JOIN $table_poules p ON m.Poules_ID = p.ID
    INNER JOIN $table_equipes eq1 ON m.Id_eq1 = eq1.ID
    LEFT JOIN $table_equipes eq2 ON m.Id_eq2 = eq2.ID
    LEFT JOIN $table_terrains t ON m.Terrains_id = t.ID
    LEFT JOIN $table_clubs c1 ON eq1.Clubs_id = c1.ID
    LEFT JOIN $table_clubs c2 ON eq2.Clubs_id = c2.ID
    LEFT JOIN $table_phases ph ON p.Phase_id = ph.ID
    LEFT JOIN {$wpdb->prefix}matchs_transferts_phases AS mtp1
        ON mtp1.id_match = m.ID
    LEFT JOIN {$wpdb->prefix}transferts_phases AS tp1
        ON tp1.ID = mtp1.id_transfert
    LEFT JOIN {$table_poules} AS p1
        ON p1.ID = tp1.id_poule_origin
    LEFT JOIN {$wpdb->prefix}matchs_transferts_phases AS mtp2
        ON mtp2.id_match = m.ID
       AND mtp2.id_transfert != tp1.ID
    LEFT JOIN {$wpdb->prefix}transferts_phases AS tp2
        ON tp2.ID = mtp2.id_transfert
    LEFT JOIN {$table_poules} AS p2
        ON p2.ID = tp2.id_poule_origin
    WHERE p.Tournoi_id = %d
    AND (%d IN (m.Id_eq1, m.Id_eq2))
    GROUP BY m.ID
    ORDER BY m.Horaire_depart ASC
", $id_tournoi, $id_equipe);

$matchs = $wpdb->get_results($query);

$grouped_matches = [];
foreach ($matchs as $match) {
    $poule_nom = $match->poule_nom;
    $grouped_matches[$poule_nom]['matches'][] = $match;
    $grouped_matches[$poule_nom]['phase_nom'] = $match->phase_nom;
    $grouped_matches[$poule_nom]['poule_id'] = $match->poule_id;
    $grouped_matches[$poule_nom]['phase_id'] = $match->phase_id;
}

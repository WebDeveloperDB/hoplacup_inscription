<?php

global $wpdb;
$poule_filter = isset($_GET['poules_id']) ? intval($_GET['poules_id']) : null;
$equipe_filter = isset($_GET['equipes_id']) ? intval($_GET['equipes_id']) : null;
$phase_filter = isset($_GET['phases_id']) ? intval($_GET['phases_id']) : null;
$tournoi_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Noms des tables
$terrains_table = $wpdb->prefix . 'terrains';
$tournois_terrains_table = $wpdb->prefix . 'tournois_terrains';
$matchs_table = $wpdb->prefix . 'matchs';
$equipes_table = $wpdb->prefix . 'equipes';
$poules_table = $wpdb->prefix . 'poules';
$matchs_transferts_phases = $wpdb->prefix . 'matchs_transferts_phases';
$transferts_phases = $wpdb->prefix . 'transferts_phases';
$phase_table = $wpdb->prefix . 'phases';

function get_tournoi($tournoi_id)
{
    global $wpdb;
    $table_tournoi = $wpdb->prefix . 'tournois';
    $query = $wpdb->prepare("SELECT * FROM $table_tournoi WHERE id = %d", $tournoi_id);
    return $wpdb->get_row($query);
}

$tournoi = get_tournoi($tournoi_id);
$tournoi_name = $tournoi->Nom;

$terrains = $wpdb->get_results(
    $wpdb->prepare(
        "
            SELECT t.id, t.nom
            FROM $terrains_table AS t
            INNER JOIN $tournois_terrains_table AS tt ON t.id = tt.terrain_id
            WHERE tt.tournoi_id = %d
            ",
        $tournoi_id
    )
);




$poules = $wpdb->get_results(
    $wpdb->prepare("
        SELECT `id`, `Nom`, `Phase_id`
        FROM $poules_table
        WHERE Tournoi_id = %d
        " . ($phase_filter && $phase_filter !== 'all' ? " AND Phase_id = %d" : ""),
        $tournoi_id,
        ...($phase_filter && $phase_filter !== 'all' ? [$phase_filter] : [])
    )
);


$phases = $wpdb->get_results($wpdb->prepare("
    SELECT DISTINCT phase.ID, phase.Nom
    FROM $phase_table AS phase
    JOIN $poules_table AS p ON phase.ID = p.Phase_id
    WHERE p.Tournoi_id = %d
", $tournoi_id));

$equipes_query = "
    SELECT DISTINCT eq.ID, eq.Nom 
    FROM (
        SELECT eq1.ID, eq1.Nom 
        FROM $matchs_table AS m
        JOIN $equipes_table AS eq1 ON m.Id_eq1 = eq1.ID
        JOIN $poules_table AS p ON m.Poules_ID = p.ID
        WHERE p.Tournoi_id = %d
";
$params = [$tournoi_id];

// Cas 1 : filtre par poule
if ($poule_filter && $poule_filter !== 'all') {
    $equipes_query .= " AND p.ID = %d";
    $params[] = $poule_filter;
}
// Cas 2 : pas de poule mais une phase sélectionnée
elseif ($phase_filter && $phase_filter !== 'all') {
    $equipes_query .= " AND p.Phase_id = %d";
    $params[] = $phase_filter;
}

$equipes_query .= "
        UNION
        SELECT eq2.ID, eq2.Nom 
        FROM $matchs_table AS m
        JOIN $equipes_table AS eq2 ON m.Id_eq2 = eq2.ID
        JOIN $poules_table AS p ON m.Poules_ID = p.ID
        WHERE p.Tournoi_id = %d
";

$params[] = $tournoi_id;

if ($poule_filter && $poule_filter !== 'all') {
    $equipes_query .= " AND p.ID = %d";
    $params[] = $poule_filter;
} elseif ($phase_filter && $phase_filter !== 'all') {
    $equipes_query .= " AND p.Phase_id = %d";
    $params[] = $phase_filter;
}

$equipes_query .= "
    ) AS eq
";

$equipes = $wpdb->get_results($wpdb->prepare($equipes_query, ...$params));


function queryGenerator($tournoi_id, $poule_filter, $equipe_filter, $phase_filter) {
    global $wpdb;

    $_SESSION['configstep'] = 1;
    
    $matchs_table = $wpdb->prefix . 'matchs';
    $equipes_table = $wpdb->prefix . 'equipes';
    $poules_table = $wpdb->prefix . 'poules';
    $terrains_table = $wpdb->prefix . 'terrains';
    $phase_table = $wpdb->prefix . 'phases';
    $matchs_transferts_phases = $wpdb->prefix . 'matchs_transferts_phases';
    $transferts_phases = $wpdb->prefix . 'transferts_phases';

    $where_conditions = ["p.Tournoi_id = %d"];
    $params = [$tournoi_id];

    if (!empty($poule_filter)) {
        $where_conditions[] = "p.id = %d";
        $params[] = $poule_filter;
    }

    if (!empty($equipe_filter)) {
        $where_conditions[] = "(eq1.id = %d OR eq2.id = %d)";
        $params[] = $equipe_filter;
        $params[] = $equipe_filter;
    }

    if (!empty($phase_filter)) {
        $where_conditions[] = "phase.ID = %d";
        $params[] = $phase_filter;
    }

    $where_sql = implode(" AND ", $where_conditions);

    $query = $wpdb->prepare("
        SELECT 
            m.id AS id,
            m.Temps AS duree,
            eq1.Nom AS equipe1, 
            eq2.Nom AS equipe2, 
            t.Nom AS terrain,
            t.id AS terrainId,
            p.Nom AS poule,
            m.horaire_depart,
            tp1.id_poule_origin AS id_poule_origin1,
            tp1.classement_origin AS classement_origin1,
            p_origin1.Nom AS poule_origin_nom1,
            p_origin1.Type AS poule_origin_type1,
            tp2.id_poule_origin AS id_poule_origin2,
            tp2.classement_origin AS classement_origin2,
            p_origin2.Nom AS poule_origin_nom2,
            p_origin2.Type AS poule_origin_type2,
            phase.Nom AS nom_phase
        FROM $matchs_table AS m
        LEFT JOIN $equipes_table AS eq1 ON m.Id_eq1 = eq1.id
        LEFT JOIN $equipes_table AS eq2 ON m.Id_eq2 = eq2.id
        LEFT JOIN $terrains_table AS t ON m.Terrains_id = t.id
        JOIN $poules_table AS p ON m.Poules_ID = p.id
        LEFT JOIN $matchs_transferts_phases AS mtp1 ON mtp1.id_match = m.id
        LEFT JOIN $transferts_phases AS tp1 ON mtp1.id_transfert = tp1.ID
        LEFT JOIN $poules_table AS p_origin1 ON tp1.id_poule_origin = p_origin1.id
        LEFT JOIN $matchs_transferts_phases AS mtp2 ON mtp2.id_match = m.id AND mtp2.id_transfert != tp1.ID
        LEFT JOIN $transferts_phases AS tp2 ON mtp2.id_transfert = tp2.ID
        LEFT JOIN $poules_table AS p_origin2 ON tp2.id_poule_origin = p_origin2.id
        LEFT JOIN $phase_table AS phase ON phase.ID = p.Phase_id
        WHERE $where_sql
        GROUP BY m.id, phase.Nom
    ", ...$params);  

    return $query;
}

$matchsToDisplay = $wpdb->get_results(queryGenerator($tournoi_id, $poule_filter, $equipe_filter, $phase_filter));


?>
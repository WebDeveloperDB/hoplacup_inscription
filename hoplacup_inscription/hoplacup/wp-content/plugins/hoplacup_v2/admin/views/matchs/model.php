<?php

global $wpdb;
$selected_tournoi_id = isset($_GET['tournois_id']) && is_numeric($_GET['tournois_id']) ? intval($_GET['tournois_id']) : null;

$phase_filter   = (isset($_GET['phases_id']) && $_GET['phases_id'] !== 'all') ? intval($_GET['phases_id']) : null;
$poule_filter   = (isset($_GET['poules_id']) && $_GET['poules_id'] !== 'all') ? intval($_GET['poules_id']) : null;
$terrain_filter = (isset($_GET['terrains_id']) && $_GET['terrains_id'] !== 'all') ? intval($_GET['terrains_id']) : null;
$team_filter    = (isset($_GET['equipes_id']) && $_GET['equipes_id'] !== 'all') ? intval($_GET['equipes_id']) : null;
$matchs_table = $wpdb->prefix . 'matchs';
  
$points = $wpdb->get_row(
    $wpdb->prepare("SELECT Points_Victoire, Points_Égalité, Points_Défaite 
                        FROM {$wpdb->prefix}points 
                        WHERE Tournoi_ID = %d", $selected_tournoi_id)
);



$points_victoire = $points->Points_Victoire ?? 3;
$points_egalite = $points->Points_Égalité ?? 1;
$points_defaite = $points->Points_Défaite ?? 0;

$poules = [];
$scores = [];


// Récupérer la liste des terrains depuis la base de données
$terrains_table = $wpdb->prefix . 'terrains';
$tournois_terrains_table = $wpdb->prefix . 'tournois_terrains';
$matchs_table = $wpdb->prefix . 'matchs';
$equipes_table = $wpdb->prefix . 'equipes';
$poules_table = $wpdb->prefix . 'poules';
$club_table = $wpdb->prefix . 'clubs';
$phase_table = $wpdb->prefix . 'phases';

function get_tournoi($selected_tournoi_id)
{
    global $wpdb;
    $table_tournoi = $wpdb->prefix . 'tournois';
    $query = $wpdb->prepare("SELECT * FROM $table_tournoi WHERE id = %d", $selected_tournoi_id);
    return $wpdb->get_row($query);
}

$tournoi = get_tournoi($selected_tournoi_id);
$tournoi_name = $tournoi->Nom ?? '';
$tournoi_isFairplay = $tournoi->isFairplay ?? 0;

$tournois = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}tournois WHERE Archive = 0");

// 1. Récupérer la liste des poules  
// Si une phase est sélectionnée, on ne récupère que les poules de cette phase ; sinon, toutes
$poules_sql = "SELECT id, Nom, Phase_id FROM $poules_table WHERE Tournoi_id = %d";
$params = [$selected_tournoi_id];
if ($phase_filter) {
    $poules_sql .= " AND Phase_id = %d";
    $params[] = $phase_filter;
}
$poules = $wpdb->get_results($wpdb->prepare($poules_sql, ...$params));

if (!$phase_filter && !$poule_filter) {
    // Cas par défaut : aucun filtre de phase ou de poule, alors on récupère tous les terrains du tournoi.
    $terrains = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT DISTINCT t.id, t.Nom
            FROM {$matchs_table} AS m
            LEFT JOIN {$terrains_table} AS t ON m.Terrains_id = t.id
            JOIN {$poules_table}   AS p ON m.Poules_ID     = p.id
            WHERE p.Tournoi_id = %d
            ORDER BY LENGTH(t.Nom), t.Nom
            ",
            $selected_tournoi_id
        )
    );
} else {
    // Cas avec filtres de phase et/ou poule : récupérer tous les terrains disponibles pour ces filtres
    $terrains_sql = "
        SELECT DISTINCT t.id, t.Nom
        FROM {$matchs_table} AS m
        LEFT JOIN {$terrains_table} AS t ON m.Terrains_id = t.id
        JOIN {$poules_table}   AS p ON m.Poules_ID     = p.id
        WHERE p.Tournoi_id = %d
    ";
    $params = [ $selected_tournoi_id ];
    
    // Filtrer par phase si défini
    if ($phase_filter) {
        $terrains_sql .= " AND p.Phase_id = %d";
        $params[] = $phase_filter;
    }
    
    // Filtrer par poule si défini
    if ($poule_filter) {
        $terrains_sql .= " AND p.id = %d";
        $params[] = $poule_filter;
    }
    
    // IMPORTANT : Ne pas filtrer par terrain ici car on veut TOUS les terrains disponibles dans le select
    // Le filtre terrain sera appliqué plus tard lors de la récupération des matchs
    
    $terrains_sql .= " ORDER BY LENGTH(t.Nom), t.Nom";
    
    $terrains = $wpdb->get_results($wpdb->prepare($terrains_sql, ...$params));
}


// 3. Récupérer la liste des phases
$phases = $wpdb->get_results($wpdb->prepare("
    SELECT DISTINCT phase.ID, phase.Nom
    FROM $phase_table AS phase
    JOIN $poules_table AS p ON phase.ID = p.Phase_id
    WHERE p.Tournoi_id = %d
", $selected_tournoi_id));


// 4. Récupérer la liste des équipes pour les filtres  
// On utilise une requête en deux parties (UNION) pour récupérer les équipes apparaissant en tant qu'équipe 1 ou équipe 2 dans les matchs.
// On applique d'abord le filtre par poule s'il est défini, sinon par phase.
$equipes_query = "
    SELECT DISTINCT eq.ID, eq.Nom 
    FROM (
        SELECT eq1.ID, eq1.Nom 
        FROM {$matchs_table} AS m
        JOIN {$equipes_table} AS eq1 ON m.Id_eq1    = eq1.ID
        JOIN {$poules_table}   AS p   ON m.Poules_ID = p.ID
        WHERE p.Tournoi_id = %d
";
$params = [ $selected_tournoi_id ];

// filtre poule ou phase
if ( $poule_filter ) {
    $equipes_query .= " AND p.ID = %d";
    $params[]       = $poule_filter;
} elseif ( $phase_filter ) {
    $equipes_query .= " AND p.Phase_id = %d";
    $params[]       = $phase_filter;
}

$equipes_query .= "
        UNION
        SELECT eq2.ID, eq2.Nom 
        FROM {$matchs_table} AS m
        JOIN {$equipes_table} AS eq2 ON m.Id_eq2    = eq2.ID
        JOIN {$poules_table}   AS p   ON m.Poules_ID = p.ID
        WHERE p.Tournoi_id = %d
";
$params[] = $selected_tournoi_id;

if ( $poule_filter ) {
    $equipes_query .= " AND p.ID = %d";
    $params[]       = $poule_filter;
} elseif ( $phase_filter ) {
    $equipes_query .= " AND p.Phase_id = %d";
    $params[]       = $phase_filter;
}

// **Ajout du tri alphabétique** sur le nom
$equipes_query .= "
    ) AS eq
    ORDER BY eq.Nom ASC
";

$equipes_filters = $wpdb->get_results(
    $wpdb->prepare( $equipes_query, ...$params )
);



// Récupérer la liste des matchs depuis la base de données
$matchs_table = $wpdb->prefix . 'matchs';

// Pagination
$perPage = 10;
$currentPage = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($currentPage - 1) * $perPage;
$query = "SELECT * FROM $matchs_table";
$matchs = $wpdb->get_results($query);

function queryGenerator($selected_tournoi_id, $poule_filter, $terrain_filter, $phase_filter, $team_filter)
{
    global $wpdb;
    $matchs_table = $wpdb->prefix . 'matchs';
    $equipes_table = $wpdb->prefix . 'equipes';
    $poules_table = $wpdb->prefix . 'poules';
    $club_table = $wpdb->prefix . 'clubs';
    $terrains_table = $wpdb->prefix . 'terrains';
    $phase_table = $wpdb->prefix . 'phases';
    $fairplay_table = $wpdb->prefix . 'fairplay';
    $matchs_transferts_phases = $wpdb->prefix . 'matchs_transferts_phases';
    $transferts_phases = $wpdb->prefix . 'transferts_phases';

    $query = "
        SELECT
            m.id as id,
            m.Score_e1 as score_eq1,
            m.Score_e2 as score_eq2,
            COALESCE(f1.Points_Fairplay, 0) as fairplay_e1,
            COALESCE(f2.Points_Fairplay, 0) as fairplay_e2,
            eq1.Nom AS equipe1,
            eq1.ID AS id_equipe1,
            club1.Logo AS logo1,
            eq2.Nom AS equipe2,
            eq2.ID AS id_equipe2,
            club2.Logo AS logo2,
            t.Nom AS terrain,
            t.id AS terrainId,
            p.Nom AS poule,
            p.id AS poule_id,     
            p.Tournoi_id AS selected_tournoi_id,
            p.Valide AS valide,
            p.Type AS Type, 
            m.Horaire_depart AS horaire_depart,
            tp1.id_poule_origin AS id_poule_origin1,
            tp1.id_poule_destination AS id_poule_destination1,
            tp1.classement_origin AS classement_origin1,
            p_origin1.Nom AS poule_origin_nom1,
            tp2.id_poule_origin AS id_poule_origin2,
            tp2.id_poule_destination AS id_poule_destination2,
            tp2.classement_origin AS classement_origin2,
            p_origin2.Nom AS poule_origin_nom2,
            m.Temps AS temps,
            phase.Nom AS nom_phase,
            IF(phase.Type = 'playoff', true, false) AS is_playoff
        FROM $matchs_table as m
        LEFT JOIN $equipes_table as eq1 ON m.Id_eq1 = eq1.id
        LEFT JOIN $fairplay_table as f1 ON eq1.ID = f1.equipe_ID AND f1.Tournoi_ID = %d AND f1.Match_ID = m.id
        LEFT JOIN $club_table as club1 ON eq1.clubs_id = club1.id
        LEFT JOIN $equipes_table as eq2 ON m.Id_eq2 = eq2.id
        LEFT JOIN $fairplay_table as f2 ON eq2.ID = f2.equipe_ID AND f2.Tournoi_ID = %d AND f2.Match_ID = m.id
        LEFT JOIN $club_table as club2 ON eq2.clubs_id = club2.id
        LEFT JOIN $terrains_table as t ON m.Terrains_id = t.id
        JOIN $poules_table as p ON m.Poules_ID = p.id
        LEFT JOIN $matchs_transferts_phases AS mtp1 ON mtp1.id_match = m.id
        LEFT JOIN $transferts_phases AS tp1 ON mtp1.id_transfert = tp1.ID
        LEFT JOIN $poules_table AS p_origin1 ON tp1.id_poule_origin = p_origin1.id
        LEFT JOIN $matchs_transferts_phases AS mtp2 ON mtp2.id_match = m.id AND mtp2.id_transfert != tp1.ID
        LEFT JOIN $transferts_phases AS tp2 ON mtp2.id_transfert = tp2.ID
        LEFT JOIN $poules_table AS p_origin2 ON tp2.id_poule_origin = p_origin2.id
        LEFT JOIN $phase_table AS phase ON phase.ID = p.Phase_id
        WHERE p.Tournoi_id = %d
    ";

    // setup filters
    $filters = [];
    $params = [$selected_tournoi_id, $selected_tournoi_id, $selected_tournoi_id];

    if ($poule_filter) {
        $filters[] = "p.id = %d";
        $params[] = $poule_filter;
    }

    if ($terrain_filter) {
        $filters[] = "t.id = %d";
        $params[] = $terrain_filter;
    }

    if ($phase_filter) {
        $filters[] = "phase.ID = %d";
        $params[] = $phase_filter;
    }

    if ($team_filter) {
        $filters[] = "(eq1.ID = %d OR eq2.ID = %d)";
        $params[] = $team_filter;
        $params[] = $team_filter;
    }

    // add filters to the query
    if (!empty($filters)) {
        $query .= " AND " . implode(" AND ", $filters);
    }

    $query .= " GROUP BY m.id, phase.Nom";

    
    return call_user_func_array([$wpdb, 'prepare'], array_merge([$query], $params));
}
$query .= " ORDER BY eq1.Nom ASC"; // This will order the first team alphabetically

$query .= " GROUP BY m.id, phase.Nom";
$matchs = $wpdb->get_results(queryGenerator($selected_tournoi_id, $poule_filter, $terrain_filter, $phase_filter, $team_filter));



$matches = $wpdb->get_results(
    $wpdb->prepare("SELECT Id_eq1, Id_eq2, Score_e1, Score_e2 
                        FROM {$wpdb->prefix}matchs 
                        WHERE Poules_ID IN (
                            SELECT ID FROM {$wpdb->prefix}poules WHERE Tournoi_ID = %d
                        )", $selected_tournoi_id)
);



?>
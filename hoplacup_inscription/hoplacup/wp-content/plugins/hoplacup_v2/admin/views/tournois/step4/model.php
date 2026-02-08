<?php

global $wpdb;
$tournoi_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$phase_filter   = (isset($_GET['phases_id']) && $_GET['phases_id'] !== 'all') ? intval($_GET['phases_id']) : null;
$poule_filter   = (isset($_GET['poules_id']) && $_GET['poules_id'] !== 'all') ? intval($_GET['poules_id']) : null;
$terrain_filter = (isset($_GET['terrains_id']) && $_GET['terrains_id'] !== 'all') ? intval($_GET['terrains_id']) : null;
$team_filter    = (isset($_GET['equipes_id']) && $_GET['equipes_id'] !== 'all') ? intval($_GET['equipes_id']) : null;
$matchs_table = $wpdb->prefix . 'matchs';
  
$points = $wpdb->get_row(
    $wpdb->prepare("SELECT Points_Victoire, Points_Égalité, Points_Défaite 
                        FROM {$wpdb->prefix}points 
                        WHERE Tournoi_ID = %d", $tournoi_id)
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

function get_tournoi($tournoi_id)
{
    global $wpdb;
    $table_tournoi = $wpdb->prefix . 'tournois';
    $query = $wpdb->prepare("SELECT * FROM $table_tournoi WHERE id = %d", $tournoi_id);
    return $wpdb->get_row($query);
}

$tournoi_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$tournoi = get_tournoi($tournoi_id);
$tournoi_name = $tournoi->Nom;
$tournoi_isFairplay = $tournoi->isFairplay;


// 1. Récupérer la liste des poules  
// Si une phase est sélectionnée, on ne récupère que les poules de cette phase ; sinon, toutes
$poules_sql = "SELECT id, Nom, Phase_id FROM $poules_table WHERE Tournoi_id = %d";
$params = [$tournoi_id];
if ($phase_filter) {
    $poules_sql .= " AND Phase_id = %d";
    $params[] = $phase_filter;
}
$poules = $wpdb->get_results($wpdb->prepare($poules_sql, ...$params));


// 2. Récupérer la liste des terrains  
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
            $tournoi_id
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
    $params = [ $tournoi_id ];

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
", $tournoi_id));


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
$params = [ $tournoi_id ];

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
$params[] = $tournoi_id;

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

function queryGenerator($tournoi_id, $poule_filter, $terrain_filter, $phase_filter, $team_filter)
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
            p.Tournoi_id AS tournoi_id,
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
    $params = [$tournoi_id, $tournoi_id, $tournoi_id];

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
$matchs = $wpdb->get_results(queryGenerator($tournoi_id, $poule_filter, $terrain_filter, $phase_filter, $team_filter));

// Fetch classement data
$classement_data = [];
if ($tournoi_id > 0) {
    // Récupérer les données des poules avec les informations des phases
    $query_result = $wpdb->prepare(
        "
        SELECT 
            pl.ID AS poule_id,
            pl.Nom AS poule_nom,
            pl.Valide AS Valide,
            pl.Type AS Type,
            ph.ID AS phase_id,
            ph.Nom AS phase_nom,
            ph.Type AS phase_type,
            ph.Date_debut AS phase_date_debut,
            ph.Date_fin AS phase_date_fin,
            e.Nom AS equipe_nom,
            e.ID AS equipe_id,
            pe.Classement AS classement,
            SUM(
                CASE 
                    WHEN m.Score_e1 > m.Score_e2 AND m.Id_eq1 = e.ID THEN p.Points_Victoire
                    WHEN m.Score_e2 > m.Score_e1 AND m.Id_eq2 = e.ID THEN p.Points_Victoire
                    WHEN m.Score_e1 = m.Score_e2 THEN p.Points_Égalité
                    ELSE p.Points_Défaite
                END
            ) AS points,
            SUM(
                CASE 
                    WHEN m.Score_e1 IS NOT NULL AND m.Score_e2 IS NOT NULL 
                         AND (m.Id_eq1 = e.ID OR m.Id_eq2 = e.ID)
                         AND m.Poules_ID = pl.ID THEN 1
                END
            ) AS Matchs,
            COUNT(
                CASE WHEN m.Score_e1 IS NOT NULL AND m.Score_e2 IS NOT NULL THEN 1 END
            ) AS total_matches_played,
            COUNT(m.ID) AS total_matches_in_poule
        FROM 
            {$wpdb->prefix}poules pl
        LEFT JOIN 
            {$wpdb->prefix}poules_equipes pe ON pe.Poules_ID = pl.ID    
        LEFT JOIN 
            {$wpdb->prefix}phases ph ON pl.Phase_id = ph.ID 
        LEFT JOIN 
            {$wpdb->prefix}equipes e ON pe.Equipes_ID = e.ID
        LEFT JOIN 
            {$wpdb->prefix}matchs m ON (m.Id_eq1 = e.ID OR m.Id_eq2 = e.ID) AND m.Poules_ID = pl.ID
        LEFT JOIN 
            {$wpdb->prefix}points p ON p.Tournoi_ID = pl.Tournoi_ID
        WHERE 
            pl.Tournoi_ID = %d
        GROUP BY 
            pl.ID, pl.Nom, pl.Valide, pl.Type, ph.ID, ph.Nom, ph.Type, ph.Date_debut, ph.Date_fin, e.Nom, e.ID, pe.Classement
        ORDER BY 
            ph.Date_debut ASC, ph.ID, pl.ID, classement ASC, points DESC
        ",
        $tournoi_id
    );

    $resultats = $wpdb->get_results($query_result);

    // Organiser les résultats par phase et par poule
    $grouped_phases = [];
    foreach ($resultats as $row) {
        if (!isset($grouped_phases[$row->phase_id])) {
            $grouped_phases[$row->phase_id] = [
                'id' => $row->phase_id,
                'nom' => $row->phase_nom,
                'type' => $row->phase_type,
                'date_debut' => $row->phase_date_debut,
                'date_fin' => $row->phase_date_fin,
                'poules' => []
            ];
        }

        if (!isset($grouped_phases[$row->phase_id]['poules'][$row->poule_id])) {
            $grouped_phases[$row->phase_id]['poules'][$row->poule_id] = [
                'nom' => $row->poule_nom,
                'phase_nom' => $row->phase_nom,
                'phase_type' => $row->phase_type,
                'Valide' => $row->Valide,
                'Type' => $row->Type,
                'equipes' => []
            ];
        }

        if ($row->equipe_id) {
            $grouped_phases[$row->phase_id]['poules'][$row->poule_id]['equipes'][] = [
                'equipe_id' => $row->equipe_id,
                'equipe_nom' => $row->equipe_nom,
                'classement' => $row->classement,
                'points' => $row->points,
                'Matchs' => $row->Matchs,
            ];
        }

        $total_matches_played = $row->total_matches_played;
        $total_matches_in_poule = $row->total_matches_in_poule;
        $Valide = (int) $row->Valide;
        $equipe_id = $row->equipe_id;

        // vérifier si tous les matchs dans une poule ont été joués
        $all_matches_played = ($total_matches_played == $total_matches_in_poule && ($Valide == 0) && $equipe_id != null);

        // ajouter la clé all_matches_played à chaque poule
        $grouped_phases[$row->phase_id]['poules'][$row->poule_id]['all_matches_played'] = $all_matches_played;
        $grouped_phases[$row->phase_id]['poules'][$row->poule_id]['Valide'] = $Valide;
    }

    // Calculer les buts marqués et encaissés pour toutes les équipes
    $buts_marques_par_poule = $wpdb->get_results("
        SELECT m.Poules_ID, e.ID AS equipe_id, 
            SUM(CASE WHEN m.Id_eq1 = e.ID THEN m.Score_e1 ELSE 0 END) +
            SUM(CASE WHEN m.Id_eq2 = e.ID THEN m.Score_e2 ELSE 0 END) AS buts_marques
        FROM {$wpdb->prefix}equipes e
        JOIN {$wpdb->prefix}matchs m ON (e.ID = m.Id_eq1 OR e.ID = m.Id_eq2)
        GROUP BY m.Poules_ID, e.ID
    ", ARRAY_A);

    $buts_encaisses_par_poule = $wpdb->get_results("
        SELECT m.Poules_ID, e.ID AS equipe_id, 
            SUM(CASE WHEN m.Id_eq1 = e.ID THEN m.Score_e2 ELSE 0 END) +
            SUM(CASE WHEN m.Id_eq2 = e.ID THEN m.Score_e1 ELSE 0 END) AS buts_encaisses
        FROM {$wpdb->prefix}equipes e
        JOIN {$wpdb->prefix}matchs m ON (e.ID = m.Id_eq1 OR e.ID = m.Id_eq2)
        GROUP BY m.Poules_ID, e.ID
    ", ARRAY_A);

    // Mapper les buts marqués et encaissés par poule et équipe
    $buts_par_poule_map = [];
    foreach ($buts_marques_par_poule as $buts) {
        $poule_id = $buts['Poules_ID'];
        $equipe_id = $buts['equipe_id'];
        $buts_par_poule_map[$poule_id][$equipe_id] = $buts['buts_marques'];
    }

    $buts_encaisses_par_poule_map = [];
    foreach ($buts_encaisses_par_poule as $buts) {
        $poule_id = $buts['Poules_ID'];
        $equipe_id = $buts['equipe_id'];
        $buts_encaisses_par_poule_map[$poule_id][$equipe_id] = $buts['buts_encaisses'];
    }

    // Associer les buts aux équipes et calculer le goal average
    foreach ($grouped_phases as $phase_id => &$phase) {
        foreach ($phase['poules'] as $poule_id => &$poule) {
            // Ajouter les buts marqués, encaissés et goal average
            foreach ($poule['equipes'] as &$equipe) {
                $equipe_id = $equipe['equipe_id'];
                $equipe['buts_marques'] = $buts_par_poule_map[$poule_id][$equipe_id] ?? 0;
                $equipe['buts_encaisses'] = $buts_encaisses_par_poule_map[$poule_id][$equipe_id] ?? 0;
                $equipe['goal_average'] = $equipe['buts_marques'] - $equipe['buts_encaisses'];
            }
        }
    }
    unset($phase, $poule, $equipe);
}


$matches = $wpdb->get_results(
    $wpdb->prepare("SELECT Id_eq1, Id_eq2, Score_e1, Score_e2 
                        FROM {$wpdb->prefix}matchs 
                        WHERE Poules_ID IN (
                            SELECT ID FROM {$wpdb->prefix}poules WHERE Tournoi_ID = %d
                        )", $tournoi_id)
);

foreach ($matches as $match) {
    $equipe1 = $match->Id_eq1;
    $equipe2 = $match->Id_eq2;
    $score1 = $match->Score_e1;
    $score2 = $match->Score_e2;

    if (!isset($scores[$equipe1]))
        $scores[$equipe1] = 0;
    if (!isset($scores[$equipe2]))
        $scores[$equipe2] = 0;

    if ($score1 === null || $score2 === null) {

    } elseif ($score1 > $score2) {
    } elseif ($score1 < $score2) {
        $scores[$equipe2] += $points_victoire;
    } else {
        $scores[$equipe1] += $points_egalite;
        $scores[$equipe2] += $points_egalite;
    }
}


?>
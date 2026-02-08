<?php
global $wpdb;

$tournoi_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$poules_table = $wpdb->prefix . 'poules';
$equipes_table = $wpdb->prefix . 'equipes';
$poules_equipes_table = $wpdb->prefix . 'poules_equipes';
$fairplay_table = $wpdb->prefix . 'fairplay';
$phases_table = $wpdb->prefix . 'phases';
$matchs_table = $wpdb->prefix . 'matchs';
$points = $wpdb->get_row(
    $wpdb->prepare("SELECT Points_Victoire, Points_Égalité, Points_Défaite 
                        FROM {$wpdb->prefix}points 
                        WHERE Tournoi_ID = %d", $tournoi_id)
);


$mode = $wpdb->get_var( $wpdb->prepare(
    "SELECT display_mode FROM {$wpdb->prefix}tournois WHERE id = %d",
    $tournoi_id
) ) ?: 'cup';


$points_victoire = $points->Points_Victoire ?? 3;
$points_egalite = $points->Points_Égalité ?? 1;
$points_defaite = $points->Points_Défaite ?? 0;


function get_tournoi($tournoi_id)
{
    global $wpdb;
    $table_tournoi = $wpdb->prefix . 'tournois';
    $query = $wpdb->prepare("SELECT * FROM $table_tournoi WHERE id = %d", $tournoi_id);
    return $wpdb->get_row($query);
}

$tournoi = get_tournoi($tournoi_id);
$tournoi_name = $tournoi->Nom;
$tournoi_isFairplay = $tournoi->isFairplay;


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



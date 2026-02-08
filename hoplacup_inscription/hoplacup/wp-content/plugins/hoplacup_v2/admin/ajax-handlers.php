<?php

/**
 * Définition des fonctions ajax et de leur fichier
 * nom_fonction => path/vers/son/fichier
 */
return array(
    // nom_fonction => path/vers/son/fichier
    //poules_équipes
    'ajax_poule_equipe_remove' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_poule_equipe_add_update' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    // tournois
    'tournois_test_function' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_check_DateTournoi' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    //transferts_équipes
    'ajax_transfer_placeholder' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_reset_placeholder' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_check_transfer_phase' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    //résultats
    'ajax_save_match_result' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_save_match_fairplay_eq1' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_save_match_fairplay_eq2' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    //classement
    'ajax_update_classement' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_ajouter_points_fairplay' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_get_fairplay_data' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    //matchs
        'ajax_update_match_fictif' =>plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    //Database
    'hopla_cup_delete_tables' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    //Save
    'ajax_modifier_horaire' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_assign_terrain' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    //calcul
    'ajax_calculate_direct_goals' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_calculate_direct_goal_average' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_calculer_mini_league' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',

    //Vérification
    'ajax_check_all_matches_played' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_check_tournament_status'  => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
    'ajax_get_phases_details_tournament' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',

    //Récupération des données
    'ajax_get_matchs_by_poule' => plugin_dir_path(__FILE__) . 'views/tournois/ajax-functions.php',
);

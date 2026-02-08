<?php

/**
 * 
 * Fonctions ajax
 * 
 */

// Enregistrer toutes les actions AJAX
add_action('wp_ajax_get_tournoi', 'ajax_get_tournoi');
add_action('wp_ajax_nopriv_get_tournoi', 'ajax_get_tournoi');

add_action('wp_ajax_add_tournoi', 'ajax_add_tournoi');
add_action('wp_ajax_get_tournois', 'ajax_get_tournois');
add_action('wp_ajax_update_tournoi', 'ajax_update_tournoi');
add_action('wp_ajax_delete_tournoi', 'ajax_delete_tournoi');
add_action('wp_ajax_bulk_delete_tournois', 'ajax_bulk_delete_tournois');
add_action('wp_ajax_toggle_publish_tournoi', 'ajax_toggle_publish_tournoi');

function ajax_get_tournoi() {
    if (!isset($_POST['tournoi_id']) || !is_numeric($_POST['tournoi_id'])) {
        wp_send_json_error('ID de tournoi invalide');
    }

    $tournoi_id = intval($_POST['tournoi_id']);
    global $wpdb;
    $table_tournoi = $wpdb->prefix . 'tournois';

    $query = $wpdb->prepare("SELECT * FROM $table_tournoi WHERE ID = %d", $tournoi_id);
    $tournoi = $wpdb->get_row($query);

    if ($tournoi) {
        wp_send_json_success($tournoi);
    } else {
        wp_send_json_error('Tournoi introuvable');
    }
}

/**
 * Ajouter un nouveau tournoi
 */
function ajax_add_tournoi() {
    global $wpdb;
    $default_name = "Nouveau tournoi";
    
    $inserted = $wpdb->insert(
        $wpdb->prefix . 'tournois',
        array(
            'Nom' => $default_name,
            'Archive' => 0,
            'Publie' => 0,
            'Duree_matchs' => 20,
            'isFairplay' => 0,
            'display_mode' => 'cup'
        ),
        array('%s', '%d', '%d', '%d', '%d', '%s')
    );

    if ($inserted !== false) {
        $new_tournoi_id = $wpdb->insert_id;
        
        // Redirection directe au lieu de retourner les données
        wp_send_json_success([
            'message' => 'Tournoi créé avec succès',
            'redirect_url' => admin_url('admin.php?page=hoplacup-v2-settings&view=tournois&subview=item&id=' . $new_tournoi_id)
        ]);
    } else {
        wp_send_json_error(['message' => 'Erreur lors de la création du tournoi: ' . $wpdb->last_error]);
    }
}

/**
 * Mettre à jour un tournoi
 */
function ajax_update_tournoi() {
    if (!isset($_POST['tournoi_id']) || !is_numeric($_POST['tournoi_id'])) {
        wp_send_json_error(['message' => 'ID de tournoi invalide']);
    }

    $tournoi_id = intval($_POST['tournoi_id']);
    $tournoi_name = sanitize_text_field($_POST['tournoi_name']);
    $duree_matchs = intval($_POST['duree_matchs']) ?: 20;
    $date_debut = !empty($_POST['date_debut']) ? sanitize_text_field($_POST['date_debut']) : null;
    $date_fin = !empty($_POST['date_fin']) ? sanitize_text_field($_POST['date_fin']) : null;
    $is_fairplay = isset($_POST['is_fairplay']) ? 1 : 0;
    $display_mode = in_array($_POST['display_mode'], ['cup', 'general']) ? $_POST['display_mode'] : 'cup';

    global $wpdb;
    $updated = $wpdb->update(
        $wpdb->prefix . 'tournois',
        array(
            'Nom' => $tournoi_name,
            'Duree_matchs' => $duree_matchs,
            'Date_debut' => $date_debut,
            'Date_fin' => $date_fin,
            'isFairplay' => $is_fairplay,
            'display_mode' => $display_mode
        ),
        array('ID' => $tournoi_id),
        array('%s', '%d', '%s', '%s', '%d', '%s'),
        array('%d')
    );

    if ($updated !== false) {
        wp_send_json_success([
            'message' => 'Tournoi mis à jour avec succès',
            'tournoi_id' => $tournoi_id
        ]);
    } else {
        wp_send_json_error(['message' => 'Erreur lors de la mise à jour du tournoi: ' . $wpdb->last_error]);
    }
}

/**
 * Supprimer un tournoi
 */
function ajax_delete_tournoi() {
    if (!isset($_POST['tournoi_id']) || !is_numeric($_POST['tournoi_id'])) {
        wp_send_json_error(['message' => 'ID de tournoi invalide']);
    }

    $tournoi_id = intval($_POST['tournoi_id']);

    global $wpdb;
    
    // Récupérer les IDs de toutes les poules associées au tournoi
    $poule_ids = $wpdb->get_col($wpdb->prepare("
        SELECT ID FROM {$wpdb->prefix}poules
        WHERE Tournoi_id = %d
    ", $tournoi_id));

    // Supprimer les matchs
    if (!empty($poule_ids)) {
        $poule_ids_placeholders = implode(',', array_fill(0, count($poule_ids), '%d'));
        $wpdb->query($wpdb->prepare("
            DELETE FROM {$wpdb->prefix}matchs 
            WHERE Poules_ID IN ($poule_ids_placeholders)
        ", $poule_ids));

        // Supprimer les associations equipes_poules
        $wpdb->query($wpdb->prepare("
            DELETE FROM {$wpdb->prefix}poules_equipes 
            WHERE Poules_ID IN ($poule_ids_placeholders)
        ", $poule_ids));

        // Supprimer les poules
        $wpdb->query($wpdb->prepare("
            DELETE FROM {$wpdb->prefix}poules 
            WHERE Tournoi_id = %d
        ", $tournoi_id));
    }

    // Supprimer le tournoi lui-même
    $deleted = $wpdb->delete($wpdb->prefix . 'tournois', array('ID' => $tournoi_id), array('%d'));

    if ($deleted !== false) {
        wp_send_json_success(['message' => 'Tournoi supprimé avec succès']);
    } else {
        wp_send_json_error(['message' => 'Erreur lors de la suppression du tournoi: ' . $wpdb->last_error]);
    }
}

/**
 * Supprimer plusieurs tournois
 */
function ajax_bulk_delete_tournois() {
    if (!isset($_POST['tournoi_ids']) || !is_array($_POST['tournoi_ids'])) {
        wp_send_json_error(['message' => 'Aucun tournoi sélectionné']);
    }

    $tournoi_ids = array_map('intval', $_POST['tournoi_ids']);
    $tournoi_ids = array_filter($tournoi_ids); // Supprimer les valeurs vides ou nulles

    if (empty($tournoi_ids)) {
        wp_send_json_error(['message' => 'Aucun tournoi valide sélectionné']);
    }

    global $wpdb;
    $deleted_count = 0;

    foreach ($tournoi_ids as $tournoi_id) {
        // Récupérer les IDs de toutes les poules associées au tournoi
        $poule_ids = $wpdb->get_col($wpdb->prepare("
            SELECT ID FROM {$wpdb->prefix}poules
            WHERE Tournoi_id = %d
        ", $tournoi_id));

        // Supprimer les matchs et associations si des poules existent
        if (!empty($poule_ids)) {
            $poule_ids_placeholders = implode(',', array_fill(0, count($poule_ids), '%d'));
            
            $wpdb->query($wpdb->prepare("
                DELETE FROM {$wpdb->prefix}matchs 
                WHERE Poules_ID IN ($poule_ids_placeholders)
            ", $poule_ids));

            $wpdb->query($wpdb->prepare("
                DELETE FROM {$wpdb->prefix}poules_equipes 
                WHERE Poules_ID IN ($poule_ids_placeholders)
            ", $poule_ids));

            $wpdb->query($wpdb->prepare("
                DELETE FROM {$wpdb->prefix}poules 
                WHERE Tournoi_id = %d
            ", $tournoi_id));
        }

        // Supprimer le tournoi lui-même
        $deleted = $wpdb->delete($wpdb->prefix . 'tournois', array('ID' => $tournoi_id), array('%d'));
        if ($deleted !== false) {
            $deleted_count++;
        }
    }

    wp_send_json_success([
        'message' => $deleted_count . ' tournoi(s) supprimé(s) avec succès',
        'deleted_count' => $deleted_count
    ]);
}


// Dans votre plugin ou functions.php
add_action('wp_ajax_archive_tournoi',   'ajax_toggle_archive_tournoi');
add_action('wp_ajax_unarchive_tournoi', 'ajax_toggle_archive_tournoi');

function ajax_toggle_archive_tournoi() {
    // Vérification basique du paramètre
    if ( empty($_POST['tournoi_id']) || ! is_numeric($_POST['tournoi_id']) ) {
        wp_send_json_error(['message' => 'ID de tournoi invalide']);
    }
    $tournoi_id = intval($_POST['tournoi_id']);

    // Détermine la nouvelle valeur d'archive selon l'action appelée
    // Si l'action est "archive_tournoi" => archive = 1, sinon => archive = 0
    $archive_value = ( $_POST['action'] === 'archive_tournoi' ) ? 1 : 0;

    global $wpdb;
    $updated = $wpdb->update(
        $wpdb->prefix . 'tournois',
        [ 'Archive' => $archive_value ],
        [ 'ID'      => $tournoi_id ],
        [ '%d' ],
        [ '%d' ]
    );

    if ( $updated !== false ) {
        $msg = $archive_value
            ? 'Tournoi archivé avec succès'
            : 'Tournoi désarchivé avec succès';
        wp_send_json_success(['message' => $msg]);
    } else {
        wp_send_json_error([
            'message' => 'Erreur lors de la mise à jour : ' . $wpdb->last_error
        ]);
    }
}

/**
 * Publier/Dépublier un tournoi
 */
function ajax_toggle_publish_tournoi() {
    if (!isset($_POST['tournoi_id']) || !is_numeric($_POST['tournoi_id'])) {
        wp_send_json_error(['message' => 'ID de tournoi invalide']);
    }

    $tournoi_id = intval($_POST['tournoi_id']);
    $publish = intval($_POST['publish']); // 1 pour publier, 0 pour dépublier

    global $wpdb;
    $updated = $wpdb->update(
        $wpdb->prefix . 'tournois',
        array('Publie' => $publish),
        array('ID' => $tournoi_id),
        array('%d'),
        array('%d')
    );

    if ($updated !== false) {
        $message = $publish ? 'Tournoi publié avec succès' : 'Tournoi dépublié avec succès';
        wp_send_json_success(['message' => $message, 'published' => $publish]);
    } else {
        wp_send_json_error(['message' => 'Erreur lors de la mise à jour du statut: ' . $wpdb->last_error]);
    }
}

/**
 * Récupérer la liste des tournois (avec compteurs équipes / matchs)
 */
function ajax_get_tournois() {
    $archived = isset($_POST['archived']) ? intval($_POST['archived']) : 0;
    global $wpdb;

    // Requête principale avec deux sous-requêtes pour les compteurs
    $sql = $wpdb->prepare("
        SELECT 
            t.*,
            -- Nombre d'équipes inscrites pour ce tournoi
            (
                SELECT COUNT(*) 
                FROM {$wpdb->prefix}tournois_equipes te 
                WHERE te.tournoi_id = t.ID
            ) AS nb_equipes,
            -- Nombre de matchs prévus pour ce tournoi
            (
                SELECT COUNT(*) 
                FROM {$wpdb->prefix}matchs m
                INNER JOIN {$wpdb->prefix}poules p 
                    ON m.Poules_ID = p.ID
                WHERE p.Tournoi_id = t.ID
            ) AS nb_matchs
        FROM {$wpdb->prefix}tournois t
        WHERE t.Archive = %d
        ORDER BY t.ID DESC
    ", $archived);

    $tournois = $wpdb->get_results($sql);

    if ($tournois === false) {
        wp_send_json_error([
            'message' => 'Erreur lors de la récupération des tournois: ' . $wpdb->last_error
        ]);
    }

    wp_send_json_success([
        'tournois' => $tournois ?: []
    ]);
}



/**
 * Handler AJAX pour la mise à jour du nom du tournoi.
 */
function ajax_update_tournoi_name() {
    global $wpdb;

    // 1) Vérifier que l’ensemble des paramètres est présent
    if (
        ! isset( $_POST['tournoi_id'] ) ||
        ! isset( $_POST['nouveau_nom'] )
    ) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Paramètres manquants.'
        ]);
    }

    $tournoi_id = intval( $_POST['tournoi_id'] );
    // Échapper/sanitizer le nouveau nom
    $nouveau_nom = sanitize_text_field( $_POST['nouveau_nom'] );

    if ( $tournoi_id <= 0 ) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Identifiant de tournoi invalide.'
        ]);
    }
    if ( empty( $nouveau_nom ) ) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Le nom ne peut pas être vide.'
        ]);
    }

    // 2) Vérifier que le tournoi existe (facultatif mais conseillé)
    $table_tournois = $wpdb->prefix . 'tournois';
    $exists = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) 
             FROM {$table_tournois} 
             WHERE ID = %d",
            $tournoi_id
        )
    );
    if ( ! $exists ) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Ce tournoi n’existe pas.'
        ]);
    }

    // 3) Mettre à jour la colonne `Nom`
    $updated = $wpdb->update(
        $table_tournois,
        [ 'Nom' => $nouveau_nom ],
        [ 'ID'  => $tournoi_id ],
        [ '%s' ],
        [ '%d' ]
    );

    if ( $updated === false ) {
        // Erreur SQL
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Échec lors de la mise à jour en base.'
        ]);
    }

    // 4) OK
    wp_send_json_success([
        'status'  => 'success',
        'message' => 'Nom du tournoi mis à jour avec succès.'
    ]);
}
// Enregistrer les hooks AJAX pour utilisateurs connectés
add_action( 'wp_ajax_ajax_update_tournoi_name', 'ajax_update_tournoi_name' );

// Fonction AJAX pour récupérer toutes les données du dashboard d'un tournoi
add_action('wp_ajax_get_tournoi_dashboard', 'ajax_get_tournoi_dashboard');
add_action('wp_ajax_nopriv_get_tournoi_dashboard', 'ajax_get_tournoi_dashboard');

function ajax_get_tournoi_dashboard() {
    if (!isset($_POST['tournoi_id']) || !is_numeric($_POST['tournoi_id'])) {
        wp_send_json_error('ID de tournoi invalide');
    }

    $tournoi_id = intval($_POST['tournoi_id']);
    global $wpdb;
    
    // Tables
    $table_tournoi = $wpdb->prefix . 'tournois';
    $table_equipes = $wpdb->prefix . 'equipes';
    $table_matchs = $wpdb->prefix . 'matchs';
    $table_poules = $wpdb->prefix . 'poules';
    $table_phases = $wpdb->prefix . 'phases';

    // 1. Récupérer les informations du tournoi
    $tournoi = $wpdb->get_row($wpdb->prepare(
        "SELECT *, DATE(Date_debut) as date_debut, DATE(Date_fin) as date_fin 
         FROM $table_tournoi 
         WHERE id = %d AND Publie = 1",
        $tournoi_id
    ));

    if (!$tournoi) {
        wp_send_json_error('Tournoi introuvable');
    }

    // 2. Générer les jours du tournoi avec traductions
    $jours_tournoi = [];
    if ($tournoi) {
        $start_date = new DateTime($tournoi->date_debut);
        $end_date = new DateTime($tournoi->date_fin);
        $interval = new DateInterval('P1D');
        $date_range = new DatePeriod($start_date, $interval, $end_date->modify('+1 day'));

        // Récupération de la langue courante
        $lang = hoplacup_get_current_lang();
        
        // Traductions des jours selon la langue
        $jours_traduits = [
            'fr' => [
                'Monday'    => 'Lundi',
                'Tuesday'   => 'Mardi',
                'Wednesday' => 'Mercredi',
                'Thursday'  => 'Jeudi',
                'Friday'    => 'Vendredi',
                'Saturday'  => 'Samedi',
                'Sunday'    => 'Dimanche'
            ],
            'en' => [
                'Monday'    => 'Monday',
                'Tuesday'   => 'Tuesday',
                'Wednesday' => 'Wednesday',
                'Thursday'  => 'Thursday',
                'Friday'    => 'Friday',
                'Saturday'  => 'Saturday',
                'Sunday'    => 'Sunday'
            ],
            'de' => [
                'Monday'    => 'Montag',
                'Tuesday'   => 'Dienstag',
                'Wednesday' => 'Mittwoch',
                'Thursday'  => 'Donnerstag',
                'Friday'    => 'Freitag',
                'Saturday'  => 'Samstag',
                'Sunday'    => 'Sonntag'
            ]
        ];

        $jours_localises = $jours_traduits[$lang] ?? $jours_traduits['fr'];

        foreach ($date_range as $date) {
            $jour_anglais = $date->format('l');
            $jour_abreviation = strtolower($date->format('D'));
            $jour_num = $date->format('d');
            $jour_date = $date->format('d-m-Y');
            $jour_date_court = $date->format('d-m');

            $jours_tournoi[] = [
                'nom_jour' => $jours_localises[$jour_anglais],
                'abreviation' => $jour_abreviation,
                'date' => $jour_date,
                'date_court' => $jour_date_court,
                'jour_num' => $jour_num,
                'url' => site_url() . '/home-division/programme/?jour=' . $jour_abreviation . '&jour_num=' . $jour_date_court . '&id_tournoi=' . $tournoi_id,
            ];
        }
    }

    // 3. Compter les équipes inscrites
    $nb_equipes = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(DISTINCT e.ID) 
         FROM $table_equipes e
         INNER JOIN {$wpdb->prefix}poules_equipes pe ON e.ID = pe.Equipes_ID
         INNER JOIN $table_poules p ON pe.Poules_ID = p.ID
         WHERE p.Tournoi_id = %d",
        $tournoi_id
    ));

    // 4. Compter les matchs prévus
    $nb_matchs = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(m.ID) 
         FROM $table_matchs m
         INNER JOIN $table_poules p ON m.Poules_ID = p.ID
         WHERE p.Tournoi_id = %d",
        $tournoi_id
    ));

    // 5. Récupérer les phases (utile pour navigation)
    $phases = $wpdb->get_results($wpdb->prepare(
        "SELECT ID, Nom, Type, Date_debut, Date_fin
         FROM $table_phases 
         WHERE Tournoi_id = %d 
         ORDER BY Date_debut ASC",
        $tournoi_id
    ), ARRAY_A);

    // 6. Compter les poules par type
    $poules_stats = $wpdb->get_results($wpdb->prepare(
        "SELECT 
            ph.Type as phase_type,
            COUNT(p.ID) as nb_poules
         FROM $table_poules p
         INNER JOIN $table_phases ph ON p.Phase_ID = ph.ID
         WHERE p.Tournoi_id = %d
         GROUP BY ph.Type",
        $tournoi_id
    ), ARRAY_A);

    // Organiser les stats des poules
    $stats_poules = [
        'qualification' => 0,
        'playoff' => 0,
        'total' => 0
    ];

    foreach ($poules_stats as $stat) {
        if (empty($stat['phase_type']) || $stat['phase_type'] === '') {
            $stats_poules['qualification'] += intval($stat['nb_poules']);
        } else {
            $stats_poules['playoff'] += intval($stat['nb_poules']);
        }
        $stats_poules['total'] += intval($stat['nb_poules']);
    }

    // 7. Données de navigation
    $nav_links = [
        'equipes' => '/home-division/equipes?id_tournoi=' . $tournoi_id,
        'poules' => '/home-division/poules?id_tournoi=' . $tournoi_id,
        'playoffs' => '/home-division/playoffs?id_tournoi=' . $tournoi_id,
        'classement' => '/home-division/classement-final?id_tournoi=' . $tournoi_id
    ];

    // Retourner toutes les données
    wp_send_json_success([
        'tournoi' => $tournoi,
        'jours_tournoi' => $jours_tournoi,
        'statistiques' => [
            'nb_jours' => count($jours_tournoi),
            'nb_equipes' => intval($nb_equipes),
            'nb_matchs' => intval($nb_matchs),
            'nb_phases' => count($phases),
            'poules' => $stats_poules
        ],
        'phases' => $phases,
        'navigation' => $nav_links
    ]);
}

// Fonction simplifiée pour récupérer seulement la liste des tournois
add_action('wp_ajax_get_tournois_list', 'ajax_get_tournois_list');
add_action('wp_ajax_nopriv_get_tournois_list', 'ajax_get_tournois_list');

function ajax_get_tournois_list() {
    global $wpdb;
    
    $tournois = $wpdb->get_results(
        "SELECT id, nom, Date_debut, Date_fin, Publie 
         FROM {$wpdb->prefix}tournois 
         WHERE Publie = 1 
         ORDER BY nom ASC"
    );

    if ($tournois) {
        wp_send_json_success($tournois);
    } else {
        wp_send_json_error('Aucun tournoi disponible');
    }
}

// Handler pour initialiser les données du tournoi au chargement
add_action('wp_ajax_init_tournament_data', 'ajax_init_tournament_data');
function ajax_init_tournament_data() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    
    // Initialiser les points par défaut si nécessaire
    $table_points = $wpdb->prefix . 'points';
    $points_exist = $wpdb->get_var(
        $wpdb->prepare("SELECT COUNT(*) FROM $table_points WHERE Tournoi_ID = %d", $tournoi_id)
    );
    
    if (!$points_exist) {
        $wpdb->insert(
            $table_points,
            [
                'Tournoi_ID' => $tournoi_id,
                'Points_Victoire' => 3,
                'Points_Égalité' => 1,
                'Points_Défaite' => 0,
            ],
            ['%d', '%d', '%d', '%d']
        );
    }
    
    // Initialiser la phase initiale si nécessaire
    $phase_exist = $wpdb->get_var(
        $wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}phases WHERE Tournoi_id = %d", $tournoi_id)
    );
    
    if (!$phase_exist) {
        $wpdb->insert(
            "{$wpdb->prefix}phases",
            [
                'Nom' => 'Phase initiale',
                'Tournoi_id' => $tournoi_id
            ],
            ['%s', '%d']
        );
    }
    
    wp_send_json_success('Tournament initialized');
}

// Handler pour récupérer les données de pagination des équipes
add_action('wp_ajax_get_teams_data', 'ajax_get_teams_data');
function ajax_get_teams_data() {
    global $wpdb;

    // Récupération des paramètres envoyés en POST
    $tournoi_id      = intval($_POST['tournoi_id']);
    $current_page    = max(1, intval($_POST['current_page']));
    $per_page        = 20;
    $offset          = ($current_page - 1) * $per_page;

    $club_filter     = sanitize_text_field($_POST['club_filter']);
    $division_filter = sanitize_text_field($_POST['division_filter']);
    $pays_filter     = sanitize_text_field($_POST['pays_filter']);
    $ville_filter    = sanitize_text_field($_POST['ville_filter']);

    // Construction des conditions WHERE
    $where_conditions = array();
    $where_params     = array();

    // 1) Exclure les équipes déjà inscrites au tournoi
    $where_conditions[] = "e.ID NOT IN (
        SELECT equipe_id 
        FROM {$wpdb->prefix}tournois_equipes 
        WHERE tournoi_id = %d
    )";
    $where_params[] = $tournoi_id;

    // 2) Filtre par club (colonne Clubs_id dans la table equipes)
    if (!empty($club_filter)) {
        $where_conditions[] = "e.Clubs_id = %d";
        $where_params[]     = intval($club_filter);
    }

    // 3) Filtre par division (colonne Divisions_id dans la table equipes)
    if (!empty($division_filter)) {
        $where_conditions[] = "e.Divisions_id = %d";
        $where_params[]     = intval($division_filter);
    }

    // 4) Filtre sur le pays du club (table clubs, colonne Pays)
    if (!empty($pays_filter)) {
        $where_conditions[] = "c.Pays = %s";
        $where_params[]     = $pays_filter;
    }

    // 5) Filtre sur la ville du club (table clubs, colonne Ville)
    if (!empty($ville_filter)) {
        $where_conditions[] = "c.Ville = %s";
        $where_params[]     = $ville_filter;
    }

    // Construction de la clause WHERE finale
    $where_clause = '';
    if (!empty($where_conditions)) {
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    }

    /**
     * 1) Requête pour compter le nombre total d'équipes (distinctes)
     *    qui ne figurent pas déjà dans le tournoi, et qui répondent aux filtres.
     */
    $count_query = "
        SELECT COUNT(DISTINCT e.ID) 
        FROM {$wpdb->prefix}equipes e
        LEFT JOIN {$wpdb->prefix}clubs c ON e.Clubs_id = c.ID
        LEFT JOIN {$wpdb->prefix}divisions d ON e.Divisions_id = d.ID
        $where_clause
    ";

    $total_teams = $wpdb->get_var($wpdb->prepare($count_query, $where_params));
    $total_pages = ceil($total_teams / $per_page);

    /**
     * 2) Requête pour récupérer les données paginées des équipes
     *    (ID, nom, nom du club et nom de la division)
     */
    $teams_query = "
        SELECT 
            e.ID            AS id,
            e.Nom           AS NomEquipe,
            c.Nom           AS NomClub,
            d.Division      AS NomDivision
        FROM {$wpdb->prefix}equipes e
        LEFT JOIN {$wpdb->prefix}clubs c ON e.Clubs_id = c.ID
        LEFT JOIN {$wpdb->prefix}divisions d ON e.Divisions_id = d.ID
        $where_clause
        ORDER BY e.Nom ASC
        LIMIT %d OFFSET %d
    ";

    // On ajoute les paramètres de pagination (per_page et offset) au tableau $where_params
    $where_params[] = $per_page;
    $where_params[] = $offset;

    // Exécution de la requête principale
    $teams = $wpdb->get_results($wpdb->prepare($teams_query, $where_params));

    // On peut également récupérer les équipes déjà dans les poules si besoin
    $equipesInPoules = array();

    wp_send_json_success(array(
        'teams'          => $teams,
        'current_page'   => $current_page,
        'total_pages'    => $total_pages,
        'total_teams'    => $total_teams,
        'equipesInPoules'=> $equipesInPoules
    ));
}

// Handler pour récupérer les filtres (clubs, divisions, pays, villes)
add_action('wp_ajax_get_filter_options', 'ajax_get_filter_options');
function ajax_get_filter_options() {
    global $wpdb;
    
    $clubs = $wpdb->get_results("SELECT id, Nom FROM {$wpdb->prefix}clubs");
    $divisions = $wpdb->get_results("SELECT id, Division FROM {$wpdb->prefix}divisions");
    $countries = $wpdb->get_col("SELECT DISTINCT Pays FROM {$wpdb->prefix}clubs");
    $cities = $wpdb->get_col("SELECT DISTINCT Ville FROM {$wpdb->prefix}clubs");
    
    wp_send_json_success([
        'clubs' => $clubs,
        'divisions' => $divisions,
        'countries' => $countries,
        'cities' => $cities
    ]);
}

// Handler pour sauvegarder les dates du tournoi (et redistribuer les dates des phases)
add_action('wp_ajax_save_tournament_dates', 'ajax_save_tournament_dates');
function ajax_save_tournament_dates() {
    global $wpdb;

    // Récupération et sanitation des paramètres
    $tournoi_id = intval($_POST['tournoi_id']);
    $start_date = sanitize_text_field($_POST['start_date']);
    $end_date   = sanitize_text_field($_POST['end_date']);

    // Mise à jour du tournoi avec les nouvelles dates
    $result = $wpdb->update(
        "{$wpdb->prefix}tournois",
        [
            'Date_debut' => $start_date,
            'Date_fin'   => $end_date,
        ],
        ['id' => $tournoi_id],
        ['%s', '%s'],
        ['%d']
    );

    if ($result === false) {
        wp_send_json_error('Erreur lors de la sauvegarde des dates');
        return;
    }

    // Récupérer les nouvelles bornes temporelles du tournoi
    $tournoi = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT Date_debut, Date_fin 
             FROM {$wpdb->prefix}tournois 
             WHERE id = %d",
            $tournoi_id
        )
    );

    if (! $tournoi) {
        wp_send_json_error('Impossible de récupérer les dates du tournoi après mise à jour');
        return;
    }

    $tournament_start = strtotime($tournoi->Date_debut);
    $tournament_end   = strtotime($tournoi->Date_fin);
    if ($tournament_start === false || $tournament_end === false || $tournament_end <= $tournament_start) {
        wp_send_json_error('Dates du tournoi invalides pour redistribuer les phases');
        return;
    }

    // Table des phases
    $table_phases = $wpdb->prefix . 'phases';

    // Récupération de toutes les phases liées à ce tournoi, triées par ID croissant
    $phases = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * 
             FROM {$table_phases} 
             WHERE Tournoi_id = %d 
             ORDER BY ID ASC",
            $tournoi_id
        )
    );

    // Si pas de phases, rien d'autre à faire (on envoie juste le succès)
    if (empty($phases)) {
        wp_send_json_success('Dates du tournoi mises à jour (pas de phases à redistribuer).');
        return;
    }

    // Nombre de phases existantes
    $nb_phases = count($phases);

    // Calcul de la durée totale du tournoi en secondes puis de l'intervalle par phase
    $total_seconds   = $tournament_end - $tournament_start;
    $interval_seconds = floor($total_seconds / $nb_phases);

    // Répartition des intervalles
    $start = $tournament_start;
    foreach ($phases as $index => $phase) {
        $end = ($index === $nb_phases - 1)
            ? $tournament_end
            : ($start + $interval_seconds);

        // Mise à jour de la phase courante
        $updated = $wpdb->update(
            $table_phases,
            [
                'Date_debut' => date('Y-m-d H:i:s', $start),
                'Date_fin'   => date('Y-m-d H:i:s', $end),
            ],
            ['ID' => $phase->ID],
            ['%s', '%s'],
            ['%d']
        );

        // Même si une mise à jour échoue, on continue pour tenter les autres
        $start = $end;
    }

    wp_send_json_success('Dates sauvegardées et phases redistribuées avec succès');
}

// Handler pour sauvegarder les points
add_action('wp_ajax_save_points', 'ajax_save_points');
function ajax_save_points() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    $points_win = intval($_POST['points_win']);
    $points_draw = intval($_POST['points_draw']);
    $points_loss = intval($_POST['points_loss']);
    
    $table_points = $wpdb->prefix . 'points';
    
    $result = $wpdb->update(
        $table_points,
        [
            'Points_Victoire' => $points_win,
            'Points_Égalité' => $points_draw,
            'Points_Défaite' => $points_loss
        ],
        ['Tournoi_ID' => $tournoi_id],
        ['%d', '%d', '%d'],
        ['%d']
    );
    
    if ($result !== false) {
        wp_send_json_success('Points sauvegardés avec succès');
    } else {
        wp_send_json_error('Erreur lors de la sauvegarde des points');
    }
}

// Handler pour sauvegarder la durée des matchs
add_action('wp_ajax_save_match_duration', 'ajax_save_match_duration');
function ajax_save_match_duration() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    $duree_match = intval($_POST['duree_match']);
    
    if ($duree_match <= 0) {
        wp_send_json_error('Durée invalide');
        return;
    }
    
    $result = $wpdb->update(
        "{$wpdb->prefix}tournois",
        ['Duree_matchs' => $duree_match],
        ['ID' => $tournoi_id],
        ['%d'],
        ['%d']
    );
    
    if ($result !== false) {
        wp_send_json_success(['message' => 'Durée mise à jour avec succès', 'duration' => $duree_match]);
    } else {
        wp_send_json_error('Erreur lors de la mise à jour');
    }
}

// Handler pour sauvegarder l'option Fair-Play
add_action('wp_ajax_save_fairplay', 'ajax_save_fairplay');
function ajax_save_fairplay() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    $is_fairplay = intval($_POST['is_fairplay']);
    
    $result = $wpdb->update(
        "{$wpdb->prefix}tournois",
        ['isFairplay' => $is_fairplay],
        ['id' => $tournoi_id],
        ['%d'],
        ['%d']
    );
    
    if ($result !== false) {
        wp_send_json_success('Option Fair-Play mise à jour');
    } else {
        wp_send_json_error('Erreur lors de la mise à jour');
    }
}

// Handler pour ajouter un terrain
add_action('wp_ajax_add_terrain_tournoi', 'ajax_add_terrain_tournoi');
function ajax_add_terrain_tournoi() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    $terrain_id = intval($_POST['terrain_id']);
    
    // Vérifier si l'association existe déjà
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}tournois_terrains WHERE tournoi_id = %d AND terrain_id = %d",
        $tournoi_id,
        $terrain_id
    ));
    
    if ($exists) {
        wp_send_json_error('Ce terrain est déjà associé à ce tournoi');
        return;
    }
    
    $result = $wpdb->insert(
        "{$wpdb->prefix}tournois_terrains",
        [
            'tournoi_id' => $tournoi_id,
            'terrain_id' => $terrain_id
        ],
        ['%d', '%d']
    );
    
    if ($result) {
        wp_send_json_success('Terrain associé avec succès');
    } else {
        wp_send_json_error('Erreur lors de l\'association du terrain');
    }
}

// Handler pour récupérer les terrains disponibles
add_action('wp_ajax_get_terrains', 'ajax_get_terrains');
function ajax_get_terrains() {
    global $wpdb;
    
    $terrains = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}terrains");
    wp_send_json_success($terrains ?: []);
}

// Handler pour récupérer les terrains associés au tournoi
add_action('wp_ajax_get_tournament_terrains', 'ajax_get_tournament_terrains');
function ajax_get_tournament_terrains() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    
    $terrains = $wpdb->get_results($wpdb->prepare(
        "SELECT t.* FROM {$wpdb->prefix}tournois_terrains tt
         JOIN {$wpdb->prefix}terrains t ON tt.terrain_id = t.ID
         WHERE tt.tournoi_id = %d",
        $tournoi_id
    ));
    
    wp_send_json_success($terrains ?: []);
}

// Handler pour supprimer un terrain du tournoi
add_action('wp_ajax_remove_terrain', 'ajax_remove_terrain');
function ajax_remove_terrain() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    $terrain_id = intval($_POST['terrain_id']);
    
    $result = $wpdb->delete(
        "{$wpdb->prefix}tournois_terrains",
        [
            'tournoi_id' => $tournoi_id,
            'terrain_id' => $terrain_id
        ],
        ['%d', '%d']
    );
    
    if ($result) {
        wp_send_json_success('Terrain retiré avec succès');
    } else {
        wp_send_json_error('Erreur lors du retrait du terrain');
    }
}

// Handler pour récupérer les données initiales du tournoi
add_action('wp_ajax_get_tournament_initial_data', 'ajax_get_tournament_initial_data');
function ajax_get_tournament_initial_data() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    
    // Récupérer les données du tournoi
    $tournoi = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}tournois WHERE id = %d",
        $tournoi_id
    ));
    
    // Récupérer les points
    $points = $wpdb->get_row($wpdb->prepare(
        "SELECT Points_Victoire, Points_Égalité, Points_Défaite 
         FROM {$wpdb->prefix}points WHERE Tournoi_ID = %d",
        $tournoi_id
    ));
    
    // Récupérer le nom de la phase
    $phase_nom = $wpdb->get_var($wpdb->prepare(
        "SELECT Nom FROM {$wpdb->prefix}phases WHERE Tournoi_id = %d LIMIT 1",
        $tournoi_id
    ));
    
    wp_send_json_success([
        'tournoi' => $tournoi,
        'points' => $points ?: ['Points_Victoire' => 3, 'Points_Égalité' => 1, 'Points_Défaite' => 0],
        'phase_nom' => $phase_nom ?: 'Phase initiale',
        'duree_match' => $tournoi->Duree_matchs ?: 20
    ]);
}

/**
 * Fonctions AJAX pour la gestion des phases du tournoi
 */

// Ajouter toutes nos actions AJAX
add_action('wp_ajax_add_phase_ajax', 'add_phase_ajax');
add_action('wp_ajax_update_phase_name_ajax', 'update_phase_name_ajax');
add_action('wp_ajax_delete_phase_ajax', 'delete_phase_ajax');
add_action('wp_ajax_update_phase_afficher_avant_ajax', 'update_phase_afficher_avant_ajax');
add_action('wp_ajax_update_phase_end_date_ajax', 'update_phase_end_date_ajax');
add_action('wp_ajax_update_phase_type_ajax', 'update_phase_type_ajax');


// Fonction AJAX pour récupérer les équipes participantes d'un tournoi
function get_equipes_participantes() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    
    $query = "
        SELECT 
            te.equipe_id,
            te.date_inscription,
            e.Nom as NomEquipe,
            c.Nom as NomClub,
            d.Division as NomDivision
        FROM {$wpdb->prefix}tournois_equipes te
        LEFT JOIN {$wpdb->prefix}equipes e ON te.equipe_id = e.ID
        LEFT JOIN {$wpdb->prefix}clubs c ON e.Clubs_id = c.ID
        LEFT JOIN {$wpdb->prefix}divisions d ON e.Divisions_id = d.ID
        WHERE te.tournoi_id = %d
        ORDER BY te.date_inscription DESC
    ";
    
    $equipes = $wpdb->get_results($wpdb->prepare($query, $tournoi_id));
    
    wp_send_json_success($equipes);
}
add_action('wp_ajax_get_equipes_participantes', 'get_equipes_participantes');
add_action('wp_ajax_nopriv_get_equipes_participantes', 'get_equipes_participantes');

// Fonction AJAX pour ajouter une équipe participante à un tournoi
function add_equipe_participante() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    $equipe_id = intval($_POST['equipe_id']);
    
    // Vérifier si l'équipe n'est pas déjà inscrite
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}tournois_equipes 
         WHERE tournoi_id = %d AND equipe_id = %d",
        $tournoi_id, $equipe_id
    ));
    
    if ($exists > 0) {
        wp_send_json_error('Cette équipe est déjà inscrite au tournoi');
        return;
    }
    
    // Ajouter l'équipe au tournoi
    $result = $wpdb->insert(
        $wpdb->prefix . 'tournois_equipes',
        array(
            'tournoi_id' => $tournoi_id,
            'equipe_id' => $equipe_id,
            'date_inscription' => current_time('mysql')
        ),
        array('%d', '%d', '%s')
    );
    
    if ($result === false) {
        wp_send_json_error('Erreur lors de l\'ajout de l\'équipe');
    } else {
        wp_send_json_success('Équipe ajoutée avec succès');
    }
}
add_action('wp_ajax_add_equipe_participante', 'add_equipe_participante');
add_action('wp_ajax_nopriv_add_equipe_participante', 'add_equipe_participante');

// Fonction AJAX pour retirer une équipe participante d'un tournoi
function remove_equipe_participante() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    $equipe_id = intval($_POST['equipe_id']);
    
    // Supprimer l'équipe du tournoi
    $result = $wpdb->delete(
        $wpdb->prefix . 'tournois_equipes',
        array(
            'tournoi_id' => $tournoi_id,
            'equipe_id' => $equipe_id
        ),
        array('%d', '%d')
    );
    
    if ($result === false) {
        wp_send_json_error('Erreur lors du retrait de l\'équipe');
    } else {
        wp_send_json_success('Équipe retirée avec succès');
    }
}
add_action('wp_ajax_remove_equipe_participante', 'remove_equipe_participante');
add_action('wp_ajax_nopriv_remove_equipe_participante', 'remove_equipe_participante');

/**
 * Fonction AJAX pour ajouter une nouvelle phase au tournoi
 */
function add_phase_ajax() {
    global $wpdb;
    $table_phases = $wpdb->prefix . 'phases';
    
    // Vérifier que l'ID du tournoi est présent
    if (!isset($_POST['tournoi_id'])) {
        wp_send_json_error('ID du tournoi manquant');
        return;
    }
    
    $tournoi_id = intval($_POST['tournoi_id']);
    
    // Compter le nombre de phases existantes
    $total_phases = (int) $wpdb->get_var(
        $wpdb->prepare("SELECT COUNT(*) FROM $table_phases WHERE Tournoi_id = %d", $tournoi_id)
    );
    
    if ($total_phases >= 10) {
        wp_send_json_error('Vous ne pouvez pas ajouter plus de 10 phases.');
        return;
    }
    
    // Ajouter une nouvelle phase vide avec des dates par défaut
    $inserted = $wpdb->insert(
        $table_phases,
        ['Nom' => '', 'Tournoi_id' => $tournoi_id, 'Date_debut' => '0000-00-00 00:00:00', 'Date_fin' => '0000-00-00 00:00:00'],
        ['%s', '%d', '%s', '%s']
    );
    
    if ($inserted === false) {
        wp_send_json_error('Impossible d\'ajouter une nouvelle phase.');
        return;
    }
    
    $new_phase_id = $wpdb->insert_id;
    $phase_name = 'Phase ' . ($total_phases + 1);
    
    // Mise à jour du nom de la phase
    $wpdb->update(
        $table_phases,
        ['Nom' => $phase_name],
        ['id' => $new_phase_id],
        ['%s'],
        ['%d']
    );
    
    // Récupération des données du tournoi
    $tournoi = $wpdb->get_row(
        $wpdb->prepare("SELECT Date_debut, Date_fin FROM {$wpdb->prefix}tournois WHERE id = %d", $tournoi_id)
    );
    
    $tournament_start = strtotime($tournoi->Date_debut);
    $tournament_end   = strtotime($tournoi->Date_fin);
    
    // Récupération de toutes les phases
    $phases = $wpdb->get_results(
        $wpdb->prepare("SELECT * FROM $table_phases WHERE Tournoi_id = %d ORDER BY id ASC", $tournoi_id)
    );
    
    // Cas où on répartit les phases sur la durée totale du tournoi
    $nb_phases = count($phases);
    $total_seconds = $tournament_end - $tournament_start;
    $interval_seconds = floor($total_seconds / $nb_phases); // On arrondit à la seconde inférieure
    
    $start = $tournament_start;
    
    foreach ($phases as $index => $phase) {
        $end = ($index === $nb_phases - 1)
            ? $tournament_end // Pour être sûr que la dernière phase finit *exactement* à la fin du tournoi
            : $start + $interval_seconds;
        
        $update_success = $wpdb->update(
            $table_phases,
            [
                'Date_debut' => date('Y-m-d H:i:s', $start),
                'Date_fin'   => date('Y-m-d H:i:s', $end)
            ],
            ['ID' => $phase->ID], // Changé 'id' en 'ID' pour correspondre au code PHP
            ['%s', '%s'],
            ['%d']
        );
        
        $start = $end;
    }
    
    wp_send_json_success('Phase ajoutée avec succès : ' ); 
}

/**
 * Fonction AJAX pour mettre à jour le nom d'une phase
 */
function update_phase_name_ajax() {
    global $wpdb;
    
    // Vérifier que les paramètres sont présents
    if (!isset($_POST['phase_id']) || !isset($_POST['nom_phase'])) {
        wp_send_json_error('Paramètres manquants');
    }
    
    $phase_id = intval($_POST['phase_id']);
    $nouveau_nom_phase = sanitize_text_field($_POST['nom_phase']);
    
    $update_query = $wpdb->prepare(
        "UPDATE {$wpdb->prefix}phases SET Nom = %s WHERE ID = %d",
        $nouveau_nom_phase,
        $phase_id
    );
    
    if ($wpdb->query($update_query)) {
        wp_send_json_success('Nom de la phase mis à jour avec succès.');
    } else {
        wp_send_json_error('Erreur lors de la mise à jour du nom de la phase.');
    }
}

/**
 * Fonction AJAX pour supprimer une phase
 */
function delete_phase_ajax() {
    global $wpdb;
    $table_phases = $wpdb->prefix . 'phases';
    
    // Vérifier que les paramètres sont présents
    if (!isset($_POST['phase_id']) || !isset($_POST['tournoi_id'])) {
        wp_send_json_error('Paramètres manquants');
        return;
    }
    
    $del_phase_id = intval($_POST['phase_id']);
    $tournoi_id = intval($_POST['tournoi_id']);
    
    // Vérifier si le tournoi est valide
    if (!$tournoi_id) {
        wp_send_json_error('Erreur : ID du tournoi invalide.');
        return;
    }
    
    // Récupérer les informations du tournoi
    $tournoi = $wpdb->get_row(
        $wpdb->prepare("SELECT Date_fin FROM {$wpdb->prefix}tournois WHERE id = %d", $tournoi_id)
    );
    
    // Récupérer la phase à supprimer pour connaître sa date de début
    $deleted_phase = $wpdb->get_row(
        $wpdb->prepare("SELECT Date_debut FROM $table_phases WHERE ID = %d", $del_phase_id)
    );
    
    if (!$deleted_phase || $deleted_phase->Date_debut === '0000-00-00 00:00:00') {
        wp_send_json_error('Phase invalide ou non trouvée.');
        return;
    }
    
    $deleted_phase_start = $deleted_phase->Date_debut;
    
    // Récupérer la phase suivante (celle qui vient après la supprimée)
    $next_phase = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT Date_debut FROM $table_phases WHERE Tournoi_id = %d AND Date_debut > %s ORDER BY Date_debut ASC LIMIT 1",
            $tournoi_id,
            $deleted_phase_start
        )
    );
    
    // Récupérer la phase précédente
    $prev_phase = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT ID FROM $table_phases WHERE Tournoi_id = %d AND Date_debut < %s ORDER BY Date_debut DESC LIMIT 1",
            $tournoi_id,
            $deleted_phase_start
        )
    );
    
    // Supprimer la phase
    $wpdb->delete(
        $table_phases,
        array('ID' => $del_phase_id),
        array('%d')
    );
    
    // Mettre à jour la date de fin de la phase précédente
    if ($prev_phase) {
        $nouvelle_date_fin = $next_phase ? $next_phase->Date_debut : $tournoi->Date_fin;
        
        $wpdb->update(
            $table_phases,
            array('Date_fin' => $nouvelle_date_fin),
            array('ID' => $prev_phase->ID),
            array('%s'),
            array('%d')
        );
    }
    
    wp_send_json_success('Phase supprimée avec succès.');
}
/**
 * Fonction AJAX pour mettre à jour le paramètre "Afficher avant minutes" d'une phase
 */
function update_phase_afficher_avant_ajax() {
    global $wpdb;
    
    // Vérifier que les paramètres sont présents
    if (!isset($_POST['phase_id'])) {
        wp_send_json_error('ID de phase manquant');
    }
    
    $phase_id = intval($_POST['phase_id']);
    
    // Si le champ est vide, on met NULL, sinon on vérifie que c'est bien une des valeurs autorisées
    $valeurs_valides = [15, 30, 45, 60];
    $afficher_avant = $_POST['afficher_avant_minutes'] !== '' ? intval($_POST['afficher_avant_minutes']) : null;
    
    if (is_null($afficher_avant) || in_array($afficher_avant, $valeurs_valides)) {
        $table_phases = $wpdb->prefix . 'phases';
        $wpdb->update(
            $table_phases,
            ['Afficher_avant_minutes' => $afficher_avant],
            ['ID' => $phase_id],
            ['%d'],
            ['%d']
        );
        
        wp_send_json_success('Paramètre d\'affichage mis à jour avec succès.');
    } else {
        wp_send_json_error('Valeur non valide pour le paramètre d\'affichage.');
    }
}

/**
 * Fonction AJAX pour mettre à jour la date de fin d'une phase
 */
function update_phase_end_date_ajax() {
    global $wpdb;
    
    // Vérifier que les paramètres sont présents
    if (!isset($_POST['phase_id']) || !isset($_POST['phase_fin']) || !isset($_POST['tournoi_id'])) {
        wp_send_json_error('Paramètres manquants');
    }
    
    $phase_id = intval($_POST['phase_id']);
    $tournoi_id = intval($_POST['tournoi_id']);
    $nouvelle_date_fin = sanitize_text_field($_POST['phase_fin']);
    $nouvelle_ts = strtotime($nouvelle_date_fin);
    
    if (!$nouvelle_ts) {
        wp_send_json_error('Date invalide.');
        return;
    }
    
    // Récupérer la phase actuelle
    $current_phase = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM {$wpdb->prefix}phases WHERE id = %d", $phase_id)
    );
    
    if (!$current_phase) {
        wp_send_json_error('Phase non trouvée.');
        return;
    }
    
    $date_debut_ts = strtotime($current_phase->Date_debut);
    if ($nouvelle_ts - $date_debut_ts < 1800) {
        wp_send_json_error('Une phase doit durer au moins 30 minutes.');
        return;
    }
    
    // Récupérer la date de fin du tournoi
    $tournoi = $wpdb->get_row(
        $wpdb->prepare("SELECT Date_fin FROM {$wpdb->prefix}tournois WHERE id = %d", $tournoi_id)
    );
    $tournament_end_ts = strtotime($tournoi->Date_fin);
    
    // Récupérer toutes les phases suivantes
    $next_phases = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, Date_debut, Date_fin FROM {$wpdb->prefix}phases 
            WHERE Tournoi_id = %d AND Date_debut > %s 
            ORDER BY Date_debut ASC",
            $tournoi_id,
            $current_phase->Date_debut
        )
    );
    
    // Vérifier s'il y a suffisamment de temps pour les phases restantes
    $remaining_time = $tournament_end_ts - $nouvelle_ts;
    $num_next_phases = count($next_phases);
    
    if ($num_next_phases > 0 && $remaining_time < $num_next_phases * 1800) {
        wp_send_json_error('Il n\'y a pas assez de temps pour les ' . $num_next_phases . ' phase(s) suivante(s). Chaque phase doit durer au moins 30 minutes.');
        return;
    }
    
    // Mise à jour de la date de fin de la phase actuelle
    $wpdb->update(
        $wpdb->prefix . 'phases',
        array('Date_fin' => $nouvelle_date_fin),
        array('id' => $phase_id),
        array('%s'),
        array('%d')
    );
    
    // Redistribuer les phases suivantes
    if ($num_next_phases > 0) {
        // Calculer l'intervalle de temps pour chaque phase restante
        $interval_seconds = floor($remaining_time / $num_next_phases);
        
        $start_ts = $nouvelle_ts;
        
        foreach ($next_phases as $index => $phase) {
            $end_ts = ($index === $num_next_phases - 1) 
                ? $tournament_end_ts 
                : $start_ts + $interval_seconds;
            
            // Mettre à jour la date de début et de fin de cette phase
            $wpdb->update(
                $wpdb->prefix . 'phases',
                array(
                    'Date_debut' => date('Y-m-d H:i:s', $start_ts),
                    'Date_fin' => date('Y-m-d H:i:s', $end_ts)
                ),
                array('id' => $phase->id),
                array('%s', '%s'),
                array('%d')
            );
            
            $start_ts = $end_ts;
        }
    }
    
    wp_send_json_success('Date mise à jour avec succès et phases suivantes redistribuées.');
}

function update_phase_type_ajax() {
    global $wpdb;
         
    // Vérifier que les paramètres sont présents
    if ( empty($_POST['phase_id']) || ! isset($_POST['phase_type']) ) {
        wp_send_json_error('Paramètres manquants');
    }
         
    $phase_id   = intval( $_POST['phase_id'] );
    $phase_type = sanitize_text_field( $_POST['phase_type'] );
         
    // Valider la valeur
    if ( $phase_type !== 'playoff' && $phase_type !== '' ) {
        wp_send_json_error('Type de phase non valide.');
    }
         
    // Définir le type de poule en fonction du type de phase
    $poule_type = ($phase_type === 'playoff') ? 'Match' : '';
         
    // Démarrer une transaction
    $wpdb->query('START TRANSACTION');
         
    try {
        // 1) Mise à jour de la phase
        $updated_phase = $wpdb->update(
            "{$wpdb->prefix}phases",
            [ 'Type' => $phase_type ],
            [ 'ID'   => $phase_id ],
            [ '%s' ],
            [ '%d' ]
        );
        if ( $updated_phase === false ) {
            throw new Exception('Erreur lors de la mise à jour du type de phase.');
        }

        // 2) Mise à jour des poules : inclure Type IS NULL
        $sql = "
            UPDATE {$wpdb->prefix}poules
               SET Type = %s
             WHERE Phase_id = %d
               AND (Type != 'Classement' OR Type IS NULL)
        ";
        $poules_updated = $wpdb->query(
            $wpdb->prepare( $sql, $poule_type, $phase_id )
        );
        if ( $poules_updated === false ) {
            throw new Exception('Erreur lors de la mise à jour du type des poules.');
        }
                 
        // Commit
        $wpdb->query('COMMIT');
                 
        // Réponse
        $message = 'Type de phase mis à jour avec succès.';
        if ( $poules_updated > 0 ) {
            $message .= " {$poules_updated} poule(s) mise(s) à jour.";
        }
        wp_send_json_success($message);
             
    } catch (Exception $e) {
        $wpdb->query('ROLLBACK');
        wp_send_json_error($e->getMessage());
    }
}


/**
 * Fonction pour récupérer les positions des équipes de toutes les phases précédentes
 * @param int $current_phase_id ID de la phase actuelle
 * @param int $tournoi_id ID du tournoi
 * @return array Positions des équipes de toutes les phases précédentes
 */
function get_positions_from_previous_phases($current_phase_id, $tournoi_id)
{
    global $wpdb;

    // Récupérer toutes les phases pour le tournoi
    $phases = $wpdb->get_results($wpdb->prepare(
        "SELECT id, Nom FROM {$wpdb->prefix}phases WHERE Tournoi_id = %d ORDER BY id ASC",
        $tournoi_id
    ));

    // Trouver l'index de la phase actuelle
    $current_index = null;
    foreach ($phases as $index => $phase) {
        if ($phase->id == $current_phase_id) {
            $current_index = $index;
            break;
        }
    }

    // Vérifier si des phases précédentes existent
    if ($current_index === null || $current_index === 0) {
        return [];
    }

    $positions = [];
    
    // Parcourir toutes les phases précédentes
    for ($phase_index = 0; $phase_index < $current_index; $phase_index++) {
        $previous_phase = $phases[$phase_index];
        $previous_phase_id = $previous_phase->id;
        $previous_phase_name = $previous_phase->Nom;

        // Récupérer les poules, leur nombre d'équipes et leur type pour la phase précédente
        $results = $wpdb->get_results($wpdb->prepare(
            "
                SELECT 
                    p.id AS poule_id, 
                    p.Nom AS poule_nom,
                    p.Type AS poule_type,
                    COUNT(pe.Equipes_id) AS equipes_count
                FROM 
                    {$wpdb->prefix}poules AS p
                LEFT JOIN 
                    {$wpdb->prefix}poules_equipes AS pe ON pe.Poules_id = p.id
                WHERE 
                    p.Phase_id = %d
                GROUP BY 
                    p.id
                ORDER BY 
                    p.id ASC",
            $previous_phase_id
        ));

        foreach ($results as $result) {
            // Déterminer le type d'affichage selon le type de poule
            $is_match_or_classement = (strtolower($result->poule_type) === 'match' || strtolower($result->poule_type) === 'classement');
            
            for ($position = 1; $position <= $result->equipes_count; $position++) {
                // Vérifier si l'équipe à cette position est déjà affectée
                $already_assigned = $wpdb->get_var($wpdb->prepare(
                    "
                        SELECT COUNT(*) 
                        FROM {$wpdb->prefix}transferts_phases 
                        WHERE id_poule_origin = %d AND classement_origin = %d AND id_poule_destination IS NOT NULL",
                    $result->poule_id,
                    $position
                ));

                // Si l'équipe est déjà assignée, la sauter
                if ($already_assigned > 0) {
                    continue;
                }

                // Générer l'affichage en fonction du type de poule
                if ($is_match_or_classement) {
                    // Pour les poules de type "match" ou "classement", utiliser V/P
                    $position_display = ($position == 1) ? "V" : "P";
                } else {
                    // Pour les autres types, utiliser le format classique
                    $suffix = ($position == 1) ? "er" : "ème";
                    $position_display = $position . $suffix;
                }

                $positions[] = [
                    'phase_id' => $previous_phase_id,
                    'phase_nom' => $previous_phase_name,
                    'poule_nom' => $result->poule_nom,
                    'position' => $position_display,
                    'poule_id' => $result->poule_id,
                    'poule_type' => $result->poule_type,
                    'position_numeric' => $position, // Garder la valeur numérique pour le tri
                    'order_index' => $phase_index // Pour le tri par phase
                ];
            }
        }

        // Gérer les transferts si ce n'est pas la première phase
        if ($phase_index > 0) {
            $transfer_results = $wpdb->get_results($wpdb->prepare(
                "
                    SELECT 
                        p.id AS poule_id,
                        p.Nom AS poule_nom,
                        p.Type AS poule_type,
                        COUNT(tp.id_poule_destination) AS transfer_count
                    FROM 
                        {$wpdb->prefix}poules AS p
                    LEFT JOIN 
                        {$wpdb->prefix}transferts_phases AS tp ON tp.id_poule_destination = p.id
                    WHERE 
                        p.Phase_id = %d
                    GROUP BY 
                        p.id
                    ORDER BY 
                        p.id ASC",
                $previous_phase_id
            ));

            foreach ($transfer_results as $transfer) {
                // Déterminer le type d'affichage selon le type de poule
                $is_match_or_classement = (strtolower($transfer->poule_type) === 'match' || strtolower($transfer->poule_type) === 'classement');
                
                // Créer une entrée pour chaque position dans la poule
                for ($position = 1; $position <= $transfer->transfer_count; $position++) {
                    $already_assigned = $wpdb->get_var($wpdb->prepare(
                        "
                            SELECT COUNT(*) 
                            FROM {$wpdb->prefix}transferts_phases 
                            WHERE id_poule_origin = %d AND classement_origin = %d AND id_poule_destination IS NOT NULL",
                        $transfer->poule_id,
                        $position
                    ));
                    
                    // Si l'équipe est déjà assignée, la sauter
                    if ($already_assigned > 0) {
                        continue;
                    }
                    
                    // Générer l'affichage en fonction du type de poule
                    if ($is_match_or_classement) {
                        // Pour les poules de type "match" ou "classement", utiliser V/P
                        $position_display = ($position == 1) ? "V" : "P";
                    } else {
                        // Pour les autres types, utiliser le format classique
                        $suffix = ($position === 1) ? "er" : "ème";
                        $position_display = $position . $suffix;
                    }

                    // Ajouter la position dans la liste
                    $positions[] = [
                        'phase_id' => $previous_phase_id,
                        'phase_nom' => $previous_phase_name,
                        'poule_nom' => $transfer->poule_nom,
                        'position' => $position_display,
                        'poule_id' => $transfer->poule_id,
                        'poule_type' => $transfer->poule_type,
                        'position_numeric' => $position, // Garder la valeur numérique pour le tri
                        'order_index' => $phase_index // Pour le tri par phase
                    ];
                }
            }
        }
    }
    
    // Trier les équipes par phase (de la plus ancienne à la plus récente)
    usort($positions, function($a, $b) {
        if ($a['order_index'] === $b['order_index']) {
            // Si même phase, trier par poule
            $poule_compare = strcmp($a['poule_nom'], $b['poule_nom']);
            if ($poule_compare === 0) {
                // Si même poule, trier par position numérique
                return $a['position_numeric'] - $b['position_numeric'];
            }
            return $poule_compare;
        }
        return $a['order_index'] - $b['order_index'];
    });
    
    return $positions;
}

add_action('wp_ajax_get_poules_for_phase_ajax',    'get_poules_for_phase_ajax');
add_action('wp_ajax_nopriv_get_poules_for_phase_ajax', 'get_poules_for_phase_ajax');

function get_poules_for_phase_ajax() {
    global $wpdb;
    
    if ( empty($_POST['phase_id']) || empty($_POST['tournoi_id']) ) {
        wp_send_json_error('Paramètres manquants');
    }
    
    $phase_id   = intval($_POST['phase_id']);
    $tournoi_id = intval($_POST['tournoi_id']);
    
    // Récupérer la phase
    $phase = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}phases WHERE ID = %d",
            $phase_id
        )
    );
    if ( ! $phase ) {
        wp_send_json_error('Phase non trouvée');
    }
    
    // Première phase par date
    $first_phase = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT ID FROM {$wpdb->prefix}phases 
             WHERE Tournoi_id = %d 
             ORDER BY Date_debut ASC 
             LIMIT 1",
            $tournoi_id
        )
    );
    $is_first_phase = ( $first_phase && intval($first_phase->ID) === $phase_id );
    
    // Phase initiale par ID
    $phase_init = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT ID FROM {$wpdb->prefix}phases 
             WHERE Tournoi_id = %d 
             ORDER BY ID ASC 
             LIMIT 1",
            $tournoi_id
        )
    );
    $is_initial_phase = ( $phase_init && intval($phase_init->ID) === $phase_id );
    
    // Récupérer les poules
    $poules = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * 
             FROM {$wpdb->prefix}poules 
             WHERE Phase_id = %d 
             ORDER BY ID ASC",
            $phase_id
        ), 
        ARRAY_A
    );
    
    $organized_poules = [];
    foreach ( $poules as $poule ) {
        $data = [
            'id_poule'   => intval( $poule['ID'] ),
            'nom_poule'  => $poule['Nom'],
            'type_poule' => $poule['Type'],
            'equipes'    => [],
            'transferts' => [],
        ];
        
        if ( $is_first_phase ) {
            $equipes = $wpdb->get_results(
                $wpdb->prepare(
                    "
                    SELECT 
                    e.ID            AS equipe_id,
                    e.Nom           AS equipe_nom
                    FROM {$wpdb->prefix}equipes AS e
                    INNER JOIN {$wpdb->prefix}poules_equipes AS pe 
                    ON e.ID = pe.Equipes_ID
                    WHERE pe.Poules_ID = %d
                    ",
                    $poule['ID']
                ),
                ARRAY_A
            );
            // $equipes est maintenant un tableau d'array( 'equipe_id' => ..., 'equipe_nom' => ... )
            $data['equipes'] = $equipes;
        } else {
            // Transferts
            $transferts = $wpdb->get_results(
                $wpdb->prepare(
                    "
                    SELECT 
                    tp.classement_origin, 
                    tp.id_poule_origin, 
                    p.Nom  AS poule_nom_origin,
                    p.Type AS poule_type_origin
                    FROM {$wpdb->prefix}transferts_phases AS tp
                    INNER JOIN {$wpdb->prefix}poules AS p 
                    ON p.ID = tp.id_poule_origin
                    WHERE tp.id_poule_destination = %d
                    ORDER BY tp.classement_origin ASC
                    ",
                    $poule['ID']
                ), 
                ARRAY_A
            );
            $data['transferts'] = $transferts;
        }
        
        $organized_poules[] = $data;
    }
    
    wp_send_json_success([
        'poules'           => $organized_poules,
        'phaseName'        => $phase->Nom,
        'phaseType'        => $phase->Type,       // ← ajouté : type de la phase
        'isFirstPhase'     => $is_first_phase,
        'isInitialPhase'   => $is_initial_phase,
    ]);
}


/**
 * Met à jour le nom d'une poule
 */
add_action('wp_ajax_modifier_poule_ajax', 'modifier_poule_ajax');
add_action('wp_ajax_nopriv_modifier_poule_ajax', 'modifier_poule_ajax');

function modifier_poule_ajax() {
    global $wpdb;

    // 1) Vérifier les paramètres
    $poule_id    = isset($_POST['poule_id'])    ? intval( $_POST['poule_id'] )       : 0;
    $nouveau_nom = isset($_POST['nom_poule'])   ? sanitize_text_field( $_POST['nom_poule'] ) : '';
    $num_poule   = isset($_POST['num_poule'])   ? sanitize_text_field( $_POST['num_poule'] ) : '';
    $type_poule  = isset($_POST['type_poule'])  ? sanitize_text_field( $_POST['type_poule'] ) : '';

    if ( $poule_id <= 0 || $nouveau_nom === '' ) {
        wp_send_json_error('ID ou nom invalide.');
    }

    // 2) Construire le nom complet selon le type de poule
    if ( $type_poule === 'Classement' && $num_poule !== '' ) {
        $nom_complet = "{$nouveau_nom} ({$num_poule})";
    } else {
        $nom_complet = $nouveau_nom;
    }

    // 3) Mettre à jour la base
    $updated = $wpdb->update(
        $wpdb->prefix . 'poules',
        [ 'Nom' => $nom_complet ],
        [ 'ID'  => $poule_id ],
        [ '%s' ],
        [ '%d' ]
    );

    if ( $updated !== false ) {
        wp_send_json_success('Nom de la poule mis à jour avec succès.');
    } else {
        wp_send_json_error('Erreur lors de la mise à jour.');
    }
}


add_action('wp_ajax_add_poule_ajax',        'add_poule_ajax');
add_action('wp_ajax_nopriv_add_poule_ajax', 'add_poule_ajax');

function add_poule_ajax() {
    global $wpdb;

    // Vérifier les paramètres
    if ( empty($_POST['phaseId']) || empty($_POST['nomPoule']) ) {
        wp_send_json_error('Paramètres manquants');
    }

    $phase_id  = intval( $_POST['phaseId'] );
    $nom_poule = sanitize_text_field( $_POST['nomPoule'] );

    // Déterminer le type : 'classement' ou NULL
    $type = (isset($_POST['type']) && $_POST['type'] === 'Match')
            ? 'Match'
            : null;

    // Récupérer le tournoi_id depuis la phase
    $phase = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT Tournoi_id FROM {$wpdb->prefix}phases WHERE ID = %d",
            $phase_id
        ),
        ARRAY_A
    );
    if ( ! $phase ) {
        wp_send_json_error('Phase introuvable');
    }
    $tournoi_id = intval( $phase['Tournoi_id'] );

    // Préparer les données à insérer
    $insert_data = [
        'Nom'        => $nom_poule,
        'Phase_id'   => $phase_id,
        'Tournoi_id' => $tournoi_id,
        'Type'       => $type,
    ];
    $insert_formats = [
        '%s', // Nom
        '%d', // Phase_id
        '%d', // Tournoi_id
        '%s', // Type (NULL acceptable)
    ];

    // Exécuter l'insertion
    $result = $wpdb->insert(
        $wpdb->prefix . 'poules',
        $insert_data,
        $insert_formats
    );

    if ( $result ) {
        wp_send_json_success('Poule ajoutée avec succès');
    } else {
        wp_send_json_error('Erreur lors de l\'ajout de la poule');
    }
}


add_action('wp_ajax_add_classement_match_ajax',    'add_classement_match_ajax');
add_action('wp_ajax_nopriv_add_classement_match_ajax', 'add_classement_match_ajax');

function add_classement_match_ajax() {
    global $wpdb;

    // Vérifier les paramètres
    if ( empty($_POST['phaseId']) ) {
        wp_send_json_error('Paramètres manquants');
    }

    $phase_id   = intval( $_POST['phaseId'] );
    $playoff    = isset($_POST['playoff']) && $_POST['playoff'] == '1';
    $table_poules  = $wpdb->prefix . 'poules';
    $table_phases  = $wpdb->prefix . 'phases';
    $table_pe      = $wpdb->prefix . 'poules_equipes';

    // Récupérer le tournoi_id depuis la phase
    $phase = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT Tournoi_id
             FROM {$table_phases}
             WHERE ID = %d",
            $phase_id
        ),
        ARRAY_A
    );
    if ( ! $phase ) {
        wp_send_json_error('Phase introuvable');
    }
    $tournoi_id = intval( $phase['Tournoi_id'] );

    // 1) Mettre la phase en playoff si demandé
    if ( $playoff ) {
        $wpdb->update(
            $table_phases,
            ['Type' => 'playoff'],
            ['ID'   => $phase_id],
            ['%s'],
            ['%d']
        );
    }

    // 2) Compter le nombre total d'équipes liées aux poules de ce tournoi
    $total_teams = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(pe.Equipes_ID)
             FROM {$table_pe} AS pe
             INNER JOIN {$wpdb->prefix}poules AS p
               ON pe.Poules_ID = p.ID
             WHERE p.Tournoi_id = %d",
            $tournoi_id
        )
    );
    $total_teams = intval( $total_teams );

    if ( $total_teams < 2 ) {
        wp_send_json_error('Le tournoi doit avoir au moins 2 équipes pour générer des poules de classement.');
    }

    // 3) Calculer le nombre de poules de classement à créer
    $num_poules = intdiv( $total_teams, 2 );

    // 4) Générer et insérer chaque poule "(1/2)", "(3/4)", …
    for ( $i = 1; $i <= $num_poules; $i++ ) {
        $p1 = ($i * 2) - 1;
        $p2 = $i * 2;
        $nom = "($p1/$p2)";

        $res = $wpdb->insert(
            $table_poules,
            [
                'Nom'        => $nom,
                'Phase_id'   => $phase_id,
                'Tournoi_id' => $tournoi_id,
                'Type'       => 'Classement',
                'Valide'     => 0
            ],
            ['%s','%d','%d','%s','%d']
        );
        if ( $res === false ) {
            wp_send_json_error("Erreur lors de l'ajout de la poule {$nom} : " . $wpdb->last_error);
        }
    }

    wp_send_json_success('Poule(s) de classement ajoutée(s) avec succès.');
}



/**
 * Supprime une poule
 */
function delete_poule_ajax() {
    global $wpdb;

    // Vérifier les paramètres
    if (!isset($_POST['poule_id'])) {
        wp_send_json_error('Paramètres manquants');
        return;
    }

    $poule_id = intval($_POST['poule_id']);

    // Vérifier si la poule existe
    $poule = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}poules WHERE ID = %d",
        $poule_id
    ));

    if (!$poule) {
        wp_send_json_error('Poule non trouvée');
        return;
    }

    // Supprimer la poule
    $result = $wpdb->delete(
        $wpdb->prefix . 'poules',
        ['ID' => $poule_id],
        ['%d']
    );

    if ($result !== false) {
        // Supprimer les relations associées dans poules_equipes (si applicable)
        $wpdb->delete(
            $wpdb->prefix . 'poules_equipes',
            ['Poules_id' => $poule_id],
            ['%d']
        );

        // Supprimer les transferts associés (si applicable)
        $wpdb->delete(
            $wpdb->prefix . 'transferts_phases',
            ['id_poule_destination' => $poule_id],
            ['%d']
        );

        wp_send_json_success('Poule supprimée avec succès');
    } else {
        wp_send_json_error('Erreur lors de la suppression de la poule');
    }
}
add_action('wp_ajax_delete_poule_ajax', 'delete_poule_ajax');


/**
 * Fonction AJAX pour récupérer les équipes de toutes les phases précédentes
 * ou, si c'est la première phase, pour lister toutes les équipes inscrites au tournoi.
 */
function get_teams_for_phase_ajax() {
    global $wpdb;

    // Vérifier les paramètres indispensables
    if ( ! isset( $_POST['tournoi_id'] ) || ! isset( $_POST['phase_id'] ) ) {
        wp_send_json_error( 'Paramètres manquants' );
        return;
    }

    $tournoi_id        = intval( $_POST['tournoi_id'] );
    $phaseId           = intval( $_POST['phase_id'] );
    $poule_filter      = isset( $_POST['poule_filter'] )      ? intval( $_POST['poule_filter'] )      : 0;
    $classement_filter = isset( $_POST['classement_filter'] ) ? intval( $_POST['classement_filter'] ) : 0;
    $phase_filter      = isset( $_POST['phase_filter'] )      ? intval( $_POST['phase_filter'] )      : 0;
    $current_page      = isset( $_POST['page_num'] )          ? max( 1, intval( $_POST['page_num'] ) ) : 1;

    // 1) Récupérer la première phase du tournoi par date de début
    $first_phase = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT ID 
             FROM {$wpdb->prefix}phases 
             WHERE Tournoi_id = %d 
             ORDER BY Date_debut ASC 
             LIMIT 1",
            $tournoi_id
        )
    );
    $is_first_phase = ( $first_phase && intval( $first_phase->ID ) === $phaseId );

    // 2) Si c'est la première phase, remonter uniquement les équipes inscrites
    //    qui ne figurent pas encore dans poules_equipes pour ce tournoi
    if ( $is_first_phase ) {
        $tournoisEquipes_table  = $wpdb->prefix . 'tournois_equipes';
        $equipes_table          = $wpdb->prefix . 'equipes';
        $poules_equipes_table   = $wpdb->prefix . 'poules_equipes';
        $poules_table           = $wpdb->prefix . 'poules';

        // Requête SQL : on sélectionne toutes les équipes inscrites (table tournois_equipes)
        // uniquement si leur ID n'apparaît pas dans poules_equipes du même tournoi.
        $sql = "
            SELECT e.ID AS equipe_id,
                   e.Nom AS equipe_nom
            FROM {$tournoisEquipes_table} te
            INNER JOIN {$equipes_table} e
                ON te.equipe_id = e.ID
            WHERE te.tournoi_id = %d
              AND e.ID NOT IN (
                  SELECT pe.Equipes_ID
                  FROM {$poules_equipes_table} pe
                  INNER JOIN {$poules_table} p
                    ON pe.Poules_ID = p.ID
                  WHERE p.Tournoi_id = %d
              )
            ORDER BY e.Nom ASC
        ";

        $registered_teams = $wpdb->get_results(
            $wpdb->prepare( $sql, $tournoi_id, $tournoi_id ),
            ARRAY_A
        );

        // Pagination (20 équipes par page)
        $teams_per_page = 20;
        $total_teams    = count( $registered_teams );
        $total_pages    = ( $total_teams > 0 ) ? ceil( $total_teams / $teams_per_page ) : 1;
        $offset         = ( $current_page - 1 ) * $teams_per_page;
        $paged_teams    = array_slice( $registered_teams, $offset, $teams_per_page );

        // Construction du HTML pour lister ces équipes non encore affectées
        ob_start();
        ?>
        <h2>Équipes inscrites</h2>
        <?php if ( ! empty( $paged_teams ) ): ?>
            <div class="team-list">
                <?php foreach ( $paged_teams as $team ): ?>
                    <div class="equipe"
                         data-equipe-id="<?= intval( $team['equipe_id'] ); ?>"
                         data-id-poule-origin="0"
                         data-phase-id="<?= intval( $phaseId ); ?>"
                         data-position-equipe="0">
                        <?= htmlspecialchars( $team['equipe_nom'] ); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="team-list">
                <p>Aucune équipe à afficher (toutes les équipes inscrites sont déjà assignées). </p>
            </div>
        <?php endif; ?>

        <?php if ( $total_pages > 1 ): ?>
            <div class="pagination" style="display: flex; justify-content: center;">
                <?php for ( $i = 1; $i <= $total_pages; $i++ ): ?>
                    <a href="#" class="page-link" data-page="<?= $i; ?>">
                        <button class="button button-primary <?= ( $i == $current_page ) ? 'active' : ''; ?>">
                            <?= $i; ?>
                        </button>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

        <?php
        $html = ob_get_clean();

        wp_send_json_success( [
            'html'          => $html,
            'total_teams'   => $total_teams,
            'current_page'  => $current_page,
            'total_pages'   => $total_pages,
            'is_first_phase'=> true,
        ] );
        return;
    }

    // 3) Sinon, ce n'est pas la première phase : on applique le comportement existant
    //    (récupération des positions des équipes dans les phases précédentes, etc.)
    $positions = get_positions_from_previous_phases( $phaseId, $tournoi_id ) ?? [];

    // Filtrer les positions selon poule / classement / phase (comme avant)
    // MODIFICATION : Pour le filtre de classement, on doit gérer les cas V/P
    $filtered_positions = array_filter( $positions, function ( $position ) use ( $poule_filter, $classement_filter, $phase_filter ) {
        $match_poule      = ( $poule_filter === 0 )      || intval( $position['poule_id'] )      === $poule_filter;
        $match_phase      = ( $phase_filter === 0 )      || intval( $position['phase_id'] )      === $phase_filter;
        
        // Gérer le filtre de classement pour V/P et positions numériques
        $match_classement = true;
        if ($classement_filter !== 0) {
            if ($classement_filter === 1) {
                // Filtre pour "1er" ou "V"
                $match_classement = ($position['position_numeric'] === 1);
            } else {
                // Filtre pour autres positions numériques
                $match_classement = (intval($position['position_numeric']) === $classement_filter);
            }
        }
        
        return $match_poule && $match_classement && $match_phase;
    } );

    // Pagination pour la suite
    $teams_per_page   = 20;
    $total_teams      = count( $filtered_positions );
    $total_pages      = ( $total_teams > 0 ) ? ceil( $total_teams / $teams_per_page ) : 1;
    $offset           = ( $current_page - 1 ) * $teams_per_page;
    $paged_positions  = array_slice( $filtered_positions, $offset, $teams_per_page );

    // Construction du HTML pour les phases suivantes
    $unique_phases = [];
    foreach ( $positions as $position ) {
        $pid = $position['phase_id'];
        if ( ! isset( $unique_phases[ $pid ] ) ) {
            $unique_phases[ $pid ] = $position['phase_nom'];
        }
    }
    $phase_count = count( $unique_phases );

    ob_start();
    ?>
    <h2>Équipes</h2>
    <div class="filter-form">
        <h3>Filtrer les équipes</h3>
        <form id="team-filter-form">
            <?php if ( $phase_count > 1 ): ?>
                <!-- Filtre par phase -->
                <label for="phase">Phase :</label>
                <select name="phase" id="phase">
                    <option value="0" <?= $phase_filter === 0 ? 'selected' : ''; ?>>Toutes les phases</option>
                    <?php foreach ( $unique_phases as $pid => $pnom ): ?>
                        <option value="<?= intval( $pid ); ?>"
                            <?= $phase_filter === intval( $pid ) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars( $pnom ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <!-- Filtre par poule -->
            <label for="poule">Poule :</label>
            <select name="poule" id="poule">
                <option value="0" <?= $poule_filter === 0 ? 'selected' : ''; ?>>Toutes les poules</option>
                <?php
                $seen_poules = [];
                foreach ( $positions as $position ) {
                    $poule_key = $position['phase_id'] . '-' . $position['poule_id'];
                    if ( ! isset( $seen_poules[ $poule_key ] ) ) :
                        $seen_poules[ $poule_key ] = true;
                        ?>
                        <option value="<?= intval( $position['poule_id'] ); ?>"
                            <?= $poule_filter === intval( $position['poule_id'] ) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars( $position['phase_nom'] . ' - ' . $position['poule_nom'] ); ?>
                        </option>
                    <?php endif;
                } ?>
            </select>

            <!-- Filtre par classement -->
            <label for="classement">Classement :</label>
            <select name="classement" id="classement">
                <option value="0" <?= $classement_filter === 0 ? 'selected' : ''; ?>>Tous les classements</option>
                <?php
                $classement_options = [];
                foreach ( $positions as $position ) {
                    $position_numeric = intval( $position['position_numeric'] );
                    if ( ! in_array( $position_numeric, $classement_options, true ) ) {
                        $classement_options[] = $position_numeric;
                    }
                }
                sort( $classement_options );
                foreach ( $classement_options as $pos_num ) {
                    // Déterminer l'affichage en fonction des types de poules présents
                    $has_match_classement = false;
                    foreach ($positions as $pos) {
                        if ($pos['position_numeric'] === $pos_num && 
                            (strtolower($pos['poule_type']) === 'match' || strtolower($pos['poule_type']) === 'classement')) {
                            $has_match_classement = true;
                            break;
                        }
                    }
                    
                    if ($has_match_classement && $pos_num === 1) {
                        $textePos = "V/1er";
                    } elseif ($has_match_classement && $pos_num > 1) {
                        $suffix = ($pos_num === 2) ? 'ème' : 'ème';
                        $textePos = "P/" . $pos_num . $suffix;
                    } else {
                        $suffix = ($pos_num === 1) ? 'er' : 'ème';
                        $textePos = $pos_num . $suffix;
                    }
                    
                    $selected = ( $classement_filter === $pos_num ) ? 'selected' : '';
                    echo "<option value='$pos_num' $selected>" . htmlspecialchars( $textePos ) . "</option>";
                }
                ?>
            </select>
        </form>
    </div>

    <?php if ( ! empty( $paged_positions ) ): ?>
        <div class="team-list">
            <?php
            // Regrouper par phase
            $equipes_par_phase = [];
            foreach ( $paged_positions as $position ) {
                $pid = $position['phase_id'];
                if ( ! isset( $equipes_par_phase[ $pid ] ) ) {
                    $equipes_par_phase[ $pid ] = [
                        'nom'    => $position['phase_nom'],
                        'equipes'=> []
                    ];
                }
                $equipes_par_phase[ $pid ]['equipes'][] = $position;
            }

            if ( $phase_count > 1 ) {
                foreach ( $equipes_par_phase as $pid => $data_phase ): ?>
                    <h4 class="phase-title"><?= htmlspecialchars( $data_phase['nom'] ); ?></h4>
                    <div class="phase-equipes">
                        <?php foreach ( $data_phase['equipes'] as $position ): ?>
                            <div class="equipe"
                                 data-equipe-id="<?= isset($position['equipe_id']) ? intval($position['equipe_id']) : ''; ?>"
                                 data-phase-id="<?= intval( $position['phase_id'] ); ?>"
                                 data-position-equipe="<?= intval( $position['position_numeric'] ); ?>"
                                 data-id-poule-origin="<?= intval( $position['poule_id'] ); ?>">
                                <?= htmlspecialchars( $position['poule_nom'] . ' - ' . $position['position'] ); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach;
            } else {
                foreach ( $paged_positions as $position ): ?>
                    <div class="equipe"
                         data-equipe-id="<?= isset($position['equipe_id']) ? intval($position['equipe_id']) : ''; ?>"
                         data-phase-id="<?= intval( $position['phase_id'] ); ?>"
                         data-position-equipe="<?= intval( $position['position_numeric'] ); ?>"
                         data-id-poule-origin="<?= intval( $position['poule_id'] ); ?>">
                        <?= htmlspecialchars( $position['poule_nom'] . ' - ' . $position['position'] ); ?>
                    </div>
                <?php endforeach;
            }
            ?>
        </div>
    <?php else: ?>
        <div class="team-list">
            <p>Aucune équipe disponible dans les phases précédentes.</p>
        </div>
    <?php endif; ?>

    <?php if ( $total_pages > 1 ): ?>
        <div class="pagination" style="display: flex; justify-content: center;">
            <?php for ( $i = 1; $i <= $total_pages; $i++ ): ?>
                <a href="#" class="page-link" data-page="<?= $i; ?>">
                    <button class="button button-primary <?= ( $i == $current_page ) ? 'active' : ''; ?>">
                        <?= $i; ?>
                    </button>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
    <?php

    $html = ob_get_clean();

    wp_send_json_success( [
        'html'          => $html,
        'total_teams'   => $total_teams,
        'current_page'  => $current_page,
        'total_pages'   => $total_pages,
        'is_first_phase'=> false,
    ] );
}
add_action( 'wp_ajax_get_teams_for_phase_ajax', 'get_teams_for_phase_ajax' );




add_action('wp_ajax_check_DateTournoi', 'ajax_check_DateTournoi');

function ajax_check_DateTournoi() {
    if (!isset($_POST['tournoi_id'])) {
        wp_send_json_error(array('status' => 'error', 'message' => 'Missing parameters.'));
    }

    global $wpdb; // Accès à la base de données WordPress

    $tournoi_id = intval($_POST['tournoi_id']);
    $query = "SELECT Date_debut, Date_fin FROM {$wpdb->prefix}tournois WHERE id = %d";
    $dates = $wpdb->get_row($wpdb->prepare($query, $tournoi_id));

    if (is_null($dates->Date_debut) || is_null($dates->Date_fin)) {
        wp_send_json_error(array('status' => 'error', 'message' => 'One or both dates are null'));
    } else {
        wp_send_json_success(array('status' => 'success', 'message' => 'Both dates exist'));
    }
}

function ajax_save_match_result() {
    if (!isset($_POST['match_id']) || !isset($_POST['score_eq1']) || !isset($_POST['score_eq2'])) {
        wp_send_json_error(array('status' => 'error', 'message' => 'Missing parameters.'));
    }
    $match_id = intval($_POST['match_id']);
    $score_eq1 = intval($_POST['score_eq1']);
    $score_eq2 = intval($_POST['score_eq2']);

    global $wpdb;

    $result = $wpdb->update(
        "{$wpdb->prefix}matchs",
        array(
            'Score_e1' => $score_eq1,
            'Score_e2' => $score_eq2
        ),
        array(
            'id' => $match_id
        ),
        array(
            '%d',
            '%d'
        ),
        array(
            '%d'
        )
    );

    if ($result !== false) {
        wp_send_json_success(array('status' => 'success', 'message' => 'Match results saved successfully.'));
    } else {
        wp_send_json_error(array('status' => 'error', 'message' => 'Error saving match results.'));
    }
}

add_action('wp_ajax_modifier_is_aller_retour', 'modifier_is_aller_retour_callback');

function modifier_is_aller_retour_callback() {
    global $wpdb;

    $phase_id = intval($_POST['phase_id']);
    $is_aller_retour = intval($_POST['is_aller_retour']);

    if (!in_array($is_aller_retour, [0, 1], true)) {
        wp_send_json_error('Valeur invalide pour is_aller_retour');
    }

    $table_phases = $wpdb->prefix . 'phases'; // Change si ton nom est différent
    $result = $wpdb->update(
        $table_phases,
        ['is_aller_retour' => $is_aller_retour],
        ['ID' => $phase_id],
        ['%d'],
        ['%d']
    );

    if ($result !== false) {
        wp_send_json_success("Phase ID $phase_id mise à jour.");
    } else {
        wp_send_json_error('Échec de la mise à jour.');
    }

    wp_die(); // Toujours terminer une action AJAX
}


/**
 * AJAX : Vérifier s’il existe déjà des matchs pour une phase donnée.
 */
function ajax_check_matches() {
    global $wpdb;

    // 1) Validation des paramètres
    if ( ! isset($_POST['tournoi_id']) ) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Paramètres manquants.',
        ]);
    }

    $tournoi_id = intval($_POST['tournoi_id']);
    $phase_id   = isset($_POST['phase_id']) ? intval($_POST['phase_id']) : 0;

    if ($tournoi_id <= 0) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'ID de tournoi invalide.',
        ]);
    }

    // 2) Construire la requête selon que phase_id soit spécifié (>0) ou non (0)
    if ($phase_id > 0) {
        // Compter les matchs pour cette phase précise
        $count = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT COUNT(m.ID)
                FROM {$wpdb->prefix}matchs AS m
                INNER JOIN {$wpdb->prefix}poules AS p
                  ON m.Poules_ID = p.ID
                WHERE p.Phase_id   = %d
                  AND p.Tournoi_id = %d
                ",
                $phase_id,
                $tournoi_id
            )
        );
        $message = ($count > 0)
            ? "Des matchs existent déjà pour la phase {$phase_id}."
            : "Aucun match trouvé pour la phase {$phase_id}.";
    } else {
        // Compter tous les matchs du tournoi (toutes phases confondues)
        $count = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT COUNT(m.ID)
                FROM {$wpdb->prefix}matchs AS m
                INNER JOIN {$wpdb->prefix}poules AS p
                  ON m.Poules_ID = p.ID
                WHERE p.Tournoi_id = %d
                ",
                $tournoi_id
            )
        );
        $message = ($count > 0)
            ? "Des matchs existent déjà pour le tournoi."
            : "Aucun match trouvé pour le tournoi.";
    }

    // 3) Réponse JSON : matchesCount = nombre de matchs
    wp_send_json_success([
        'status'       => 'success',
        'matchesCount' => intval($count),
        'message'      => $message,
    ]);
}
add_action('wp_ajax_ajax_check_matches',    'ajax_check_matches');
add_action('wp_ajax_nopriv_ajax_check_matches', 'ajax_check_matches');




/**
 * AJAX : Générer les matchs pour toutes les phases d'un tournoi
 * Version corrigée pour traiter les transferts phase par phase avec support aller-retour
 */
function ajax_generate_phase_matches() {
    global $wpdb;

    // 1) Validation des paramètres
    if (!isset($_POST['tournoi_id'])) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Paramètre manquant (tournoi_id requis).',
        ]);
    }

    $tournoi_id = intval($_POST['tournoi_id']);

    if ($tournoi_id <= 0) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'ID de tournoi invalide.',
        ]);
    }

    // 2) Vérification de l'existence du tournoi
    $tournoi = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tournois WHERE ID = %d",
            $tournoi_id
        )
    );

    if (!$tournoi) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Tournoi introuvable.',
        ]);
    }

    // 3) Vérification si des matchs existent déjà pour ce tournoi
    $existing_matches = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(m.ID) 
             FROM {$wpdb->prefix}matchs AS m 
             INNER JOIN {$wpdb->prefix}poules AS p ON m.Poules_ID = p.ID
             WHERE p.Tournoi_id = %d",
            $tournoi_id
        )
    );

    if ($existing_matches > 0) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Des matchs existent déjà pour ce tournoi.',
            'existing_matches' => intval($existing_matches)
        ]);
    }

    // 4) Récupération de toutes les phases du tournoi ORDONNÉES
    $phases = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}phases 
             WHERE Tournoi_id = %d 
             ORDER BY ID ASC",  // Important : ordre chronologique
            $tournoi_id
        )
    );

    if (empty($phases)) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Aucune phase trouvée pour ce tournoi.',
        ]);
    }

    // Variables pour le suivi global
    $total_matches_created = 0;
    $phases_processed = [];

    try {
        // Début de transaction globale
        $wpdb->query('START TRANSACTION');

        // 5) Traitement séquentiel de chaque phase
        foreach ($phases as $phase) {
            $phase_result = processPhaseMatchesWithTransfers($wpdb, $phase, $tournoi);
            
            if (!$phase_result['success']) {
                $wpdb->query('ROLLBACK');
                wp_send_json_error([
                    'status'  => 'error',
                    'message' => "Erreur phase '{$phase->Nom}': " . $phase_result['message'],
                ]);
            }

            $phases_processed[] = [
                'phase_id' => $phase->ID,
                'phase_name' => $phase->Nom,
                'matches_created' => $phase_result['matches_created'],
                'is_aller_retour' => $phase_result['is_aller_retour'],
                'transfers_processed' => $phase_result['transfers_processed']
            ];

            $total_matches_created += $phase_result['matches_created'];
        }

        // Validation de la transaction
        $wpdb->query('COMMIT');

        wp_send_json_success([
            'status'  => 'success',
            'message' => 'Matchs créés avec succès pour toutes les phases !',
            'total_matches_created' => $total_matches_created,
            'phases_count' => count($phases_processed),
            'phases_details' => $phases_processed,
            'tournoi_name' => $tournoi->Nom
        ]);

    } catch (Exception $e) {
        $wpdb->query('ROLLBACK');
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Erreur lors de la génération des matchs: ' . $e->getMessage(),
        ]);
    }
}

/**
 * Traite les matchs d'une phase spécifique ET ses transferts immédiatement
 */
function processPhaseMatchesWithTransfers($wpdb, $phase, $tournoi) {
    $table_matchs = $wpdb->prefix . 'matchs';
    $table_matchs_transferts = $wpdb->prefix . 'matchs_transferts_phases';
    
    // Récupération des poules de la phase avec leurs équipes et transferts
    $poules = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT 
                p.ID AS id_poule, 
                p.Nom AS nom_poule, 
                GROUP_CONCAT(DISTINCT e.ID ORDER BY e.ID SEPARATOR ',') AS equipes,
                GROUP_CONCAT(DISTINCT tp.ID ORDER BY tp.ID SEPARATOR ',') AS transferts
            FROM 
                {$wpdb->prefix}poules AS p
            LEFT JOIN 
                {$wpdb->prefix}poules_equipes AS pe ON pe.Poules_ID = p.ID AND pe.transfere = 0
            LEFT JOIN 
                {$wpdb->prefix}equipes AS e ON pe.Equipes_ID = e.ID
            LEFT JOIN
                {$wpdb->prefix}transferts_phases AS tp ON p.ID = tp.id_poule_destination
            WHERE 
                p.Phase_id = %d AND p.Tournoi_id = %d
            GROUP BY 
                p.ID, p.Nom
            ORDER BY p.ID",
            $phase->ID,
            $tournoi->ID
        )
    );

    if (empty($poules)) {
        return [
            'success' => false,
            'message' => "Aucune poule trouvée pour la phase {$phase->Nom}."
        ];
    }

    // Arrays pour stocker les matchs à insérer
    $matchesToSave = [];
    $poulesIds = [];
    $is_aller_retour = intval($phase->is_aller_retour);
    $transferMatchesData = []; // Pour stocker les données de matchs de transferts

    // Génération des matchs pour chaque poule
    foreach ($poules as $poule) {
        $poulesIds[] = $poule->id_poule;
        
        // Création des tableaux d'équipes et de transferts
        $teams = $poule->equipes ? explode(',', $poule->equipes) : [];
        $transfers = $poule->transferts ? explode(',', $poule->transferts) : [];

        // Génération des matchs avec équipes connues
        if (!empty($teams)) {
            $matchesToSave = array_merge(
                $matchesToSave, 
                generateTeamMatches($teams, $poule->id_poule, $tournoi->Duree_matchs, $is_aller_retour, $wpdb)
            );
        }
        
        // Génération des matchs de transferts (sans équipes définies)
        if (!empty($transfers)) {
            $transferMatches = generateTransferMatches($transfers, $poule->id_poule, $tournoi->Duree_matchs, $is_aller_retour, $wpdb);
            $matchesToSave = array_merge($matchesToSave, $transferMatches);
            
            // Stocker les données pour les liaisons de transferts
            $transferMatchesData[] = [
                'poule_id' => $poule->id_poule,
                'transfers' => $transfers,
                'match_count' => count($transferMatches),
                'is_aller_retour' => $is_aller_retour
            ];
        }
    }

    if (empty($matchesToSave)) {
        return [
            'success' => true,
            'message' => "Aucun match à générer pour la phase {$phase->Nom}.",
            'matches_created' => 0,
            'is_aller_retour' => $is_aller_retour,
            'transfers_processed' => 0
        ];
    }

    // Insertion des matchs de cette phase
    $matchesQuery = "INSERT INTO $table_matchs (Poules_ID, Temps, Id_eq1, Id_eq2) VALUES " . implode(', ', $matchesToSave);
    $matchesQuery = str_replace("'NULL'", 'NULL', $matchesQuery);
    
    $matchesResult = $wpdb->query($matchesQuery);

    if ($matchesResult === false) {
        return [
            'success' => false,
            'message' => "Erreur lors de la création des matchs pour la phase {$phase->Nom}: " . $wpdb->last_error
        ];
    }

    // Traitement immédiat des transferts pour cette phase
    $transfers_processed = 0;
    if (!empty($transferMatchesData)) {
        $transferResult = processPhaseTransfers($wpdb, $transferMatchesData, $poulesIds, $table_matchs_transferts);
        if (!$transferResult['success']) {
            return [
                'success' => false,
                'message' => "Erreur transferts phase {$phase->Nom}: " . $transferResult['message']
            ];
        }
        $transfers_processed = $transferResult['transfers_count'];
    }

    return [
        'success' => true,
        'matches_created' => count($matchesToSave),
        'is_aller_retour' => $is_aller_retour,
        'transfers_processed' => $transfers_processed
    ];
}

/**
 * Traite les transferts pour une phase spécifique - VERSION CORRIGÉE
 */
function processPhaseTransfers($wpdb, $transferMatchesData, $poulesIds, $table_matchs_transferts) {
    // Récupération des matchs sans équipes (matchs de transferts) pour cette phase uniquement
    $poulesIdsString = implode(',', array_map('intval', $poulesIds));
    
    $matchesWithoutTeams = $wpdb->get_results(
        "SELECT m.ID as match_id, m.Poules_ID as poule_id
         FROM {$wpdb->prefix}matchs as m
         WHERE m.Id_eq1 IS NULL AND m.Id_eq2 IS NULL
         AND m.Poules_ID IN ($poulesIdsString)
         ORDER BY m.ID"
    );

    if (empty($matchesWithoutTeams)) {
        return ['success' => true, 'message' => 'Aucun match de transfert à traiter.', 'transfers_count' => 0];
    }

    $transfersToSave = [];

    // Traitement par poule de destination
    foreach ($transferMatchesData as $pouleData) {
        $transfers = $pouleData['transfers'];
        $is_aller_retour = $pouleData['is_aller_retour'];
        
        // Récupération des matchs pour cette poule spécifique
        $pouleMatches = array_filter($matchesWithoutTeams, function($match) use ($pouleData) {
            return $match->poule_id == $pouleData['poule_id'];
        });
        
        $pouleMatchesIds = array_column($pouleMatches, 'match_id');
        $matchIndex = 0;
        
        // Récupération des informations détaillées des transferts pour cette poule
        $transfersDetails = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}transferts_phases 
                 WHERE id_poule_destination = %d 
                 ORDER BY ID",
                $pouleData['poule_id']
            )
        );
        
        // Génération des combinaisons de transferts pour cette poule
        $transfersCopy = $transfersDetails;
        
        while (count($transfersCopy) > 1 && $matchIndex < count($pouleMatchesIds)) {
            $transfer1 = array_shift($transfersCopy);
            
            foreach ($transfersCopy as $transfer2) {
                if ($matchIndex >= count($pouleMatchesIds)) break;
                
                $currentMatchId = $pouleMatchesIds[$matchIndex];
                
                // Pour le match aller
                $transfersToSave[] = $wpdb->prepare("(%d, %d)", $transfer1->ID, $currentMatchId);
                $transfersToSave[] = $wpdb->prepare("(%d, %d)", $transfer2->ID, $currentMatchId);
                
                $matchIndex++;
                
                // Pour le match retour si aller-retour activé
                if ($is_aller_retour && $matchIndex < count($pouleMatchesIds)) {
                    $currentRetourMatchId = $pouleMatchesIds[$matchIndex];
                    
                    // IMPORTANT: Pour le match retour, on inverse l'ordre des transferts
                    // pour que le 2ème transfert joue à domicile au retour
                    $transfersToSave[] = $wpdb->prepare("(%d, %d)", $transfer2->ID, $currentRetourMatchId);
                    $transfersToSave[] = $wpdb->prepare("(%d, %d)", $transfer1->ID, $currentRetourMatchId);
                    
                    $matchIndex++;
                }
            }
        }
    }

    // Insertion des liaisons de transferts
    if (!empty($transfersToSave)) {
        $transfersQuery = "INSERT INTO $table_matchs_transferts (id_transfert, id_match) VALUES " . implode(', ', $transfersToSave);
        
        $result = $wpdb->query($transfersQuery);
        
        if ($result === false) {
            return ['success' => false, 'message' => 'Erreur lors de la création des liaisons de transferts: ' . $wpdb->last_error];
        }
        
        return ['success' => true, 'message' => 'Transferts traités avec succès.', 'transfers_count' => count($transfersToSave)];
    }

    return ['success' => true, 'message' => 'Aucun transfert à traiter.', 'transfers_count' => 0];
}

/**
 * Génère les matchs entre équipes (avec IDs connus)
 */
function generateTeamMatches($teams, $poule_id, $duree_match, $is_aller_retour, $wpdb) {
    $matches = [];
    $teamsCopy = $teams;

    while (count($teamsCopy) > 1) {
        $team1 = array_shift($teamsCopy);
        
        foreach ($teamsCopy as $team2) {
            // Match aller
            $matches[] = $wpdb->prepare(
                "(%d, %d, %d, %d)",
                $poule_id,
                $duree_match,
                $team1,
                $team2
            );

            // Match retour si nécessaire
            if ($is_aller_retour) {
                $matches[] = $wpdb->prepare(
                    "(%d, %d, %d, %d)",
                    $poule_id,
                    $duree_match,
                    $team2,
                    $team1
                );
            }
        }
    }

    return $matches;
}

/**
 * Génère les matchs de transferts (sans équipes définies)
 */
function generateTransferMatches($transfers, $poule_id, $duree_match, $is_aller_retour, $wpdb) {
    $matches = [];
    $transfersCopy = $transfers;

    while (count($transfersCopy) > 1) {
        $transfer1 = array_shift($transfersCopy);
        
        foreach ($transfersCopy as $transfer2) {
            // Match aller
            $matches[] = $wpdb->prepare(
                "(%d, %d, %s, %s)",
                $poule_id,
                $duree_match,
                'NULL',
                'NULL'
            );

            // Match retour si nécessaire
            if ($is_aller_retour) {
                $matches[] = $wpdb->prepare(
                    "(%d, %d, %s, %s)",
                    $poule_id,
                    $duree_match,
                    'NULL',
                    'NULL'
                );
            }
        }
    }

    return $matches;
}

// Enregistrement des hooks AJAX
add_action('wp_ajax_ajax_generate_phase_matches', 'ajax_generate_phase_matches');
add_action('wp_ajax_nopriv_ajax_generate_phase_matches', 'ajax_generate_phase_matches');



function ajax_poule_equipe_remove() {
    global $wpdb;

    // Validation minimale
    if ( ! isset($_POST['equipe_id']) || ! isset($_POST['tournoi_id']) ) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Paramètres manquants.'
        ]);
    }

    $equipe_id  = intval( $_POST['equipe_id'] );
    $tournoi_id = intval( $_POST['tournoi_id'] );

    // Pour debug en PHP (dans le log), utilisez error_log, pas echo
    error_log( "ajax_poule_equipe_remove() – tournoi_id={$tournoi_id}, equipe_id={$equipe_id}" );

    // Vérifier si l’équipe est bien dans une poule de ce tournoi
    $existing_entry = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT pe.*
            FROM {$wpdb->prefix}poules_equipes AS pe
            INNER JOIN {$wpdb->prefix}poules AS p
              ON pe.Poules_ID = p.ID
            WHERE pe.Equipes_ID = %d
              AND p.Tournoi_id = %d
            ",
            $equipe_id,
            $tournoi_id
        )
    );

    if ( $existing_entry ) {
        // Suppression dans la table poules_equipes
        $deleted = $wpdb->delete(
            "{$wpdb->prefix}poules_equipes",
            [
                'Equipes_ID' => $equipe_id,
                'Poules_ID'  => $existing_entry->Poules_ID,
            ],
            [ '%d', '%d' ]
        );

        if ( $deleted === false ) {
            wp_send_json_error([
                'status'  => 'error',
                'message' => 'Erreur lors de la suppression en base.'
            ]);
        }

        wp_send_json_success([
            'status'  => 'success',
            'message' => "L'équipe a été retirée de la poule avec succès."
        ]);
    } else {
        wp_send_json_error([
            'status'  => 'error',
            'message' => "L'équipe n'est pas dans une poule de ce tournoi."
        ]);
    }
}
// Ne surtout pas faire d'echo AVANT ou APRES wp_send_json_*()
add_action('wp_ajax_ajax_poule_equipe_remove',    'ajax_poule_equipe_remove');
add_action('wp_ajax_nopriv_ajax_poule_equipe_remove', 'ajax_poule_equipe_remove');



function ajax_poule_equipe_add_update() {
    global $wpdb;

    // Vérification des paramètres envoyés
    if (
        ! isset($_POST['equipe_id']) ||
        ! isset($_POST['poule_destination_id']) ||
        ! isset($_POST['tournois_id'])
    ) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => 'Paramètres manquants.'
        ]);
    }

    $equipe_id  = intval( $_POST['equipe_id'] );
    $poule_id   = intval( $_POST['poule_destination_id'] );
    $tournoi_id = intval( $_POST['tournois_id'] );

    // 🔹 Debug log pour vérifier ce qui est reçu
    error_log("🔍 AJAX REÇU (inscription première phase) - Equipe: $equipe_id | Poule: $poule_id | Tournoi: $tournoi_id");

    // 1) Vérifier si la poule existe et appartient bien à ce tournoi
    $poule_exists = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) 
             FROM {$wpdb->prefix}poules 
             WHERE ID = %d 
               AND Tournoi_id = %d",
            $poule_id,
            $tournoi_id
        )
    );

    if ( ! $poule_exists ) {
        wp_send_json_error([
            'status'  => 'error',
            'message' => "La poule sélectionnée n'appartient pas à ce tournoi."
        ]);
    }

    // 2) Vérifier si l'équipe est déjà associée à une poule pour ce tournoi
    $existing_entry = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT pe.* 
             FROM {$wpdb->prefix}poules_equipes pe
             INNER JOIN {$wpdb->prefix}poules p 
               ON pe.Poules_ID = p.ID
             WHERE pe.Equipes_ID = %d 
               AND p.Tournoi_id = %d",
            $equipe_id,
            $tournoi_id
        )
    );

    // 3) Début de transaction pour sécuriser l'opération
    $wpdb->query('START TRANSACTION');

    if ( $existing_entry ) {
        // 3a) Si l'équipe était déjà inscrite dans une poule de ce tournoi, on la déplace
        $update_result = $wpdb->update(
            "{$wpdb->prefix}poules_equipes",
            [ 'Poules_ID' => $poule_id ],
            [ 
                'Equipes_ID' => $equipe_id,
                'Poules_ID'  => intval( $existing_entry->Poules_ID )
            ],
            [ '%d' ],
            [ '%d', '%d' ]
        );

        if ( $update_result === false ) {
            $wpdb->query('ROLLBACK');
            error_log("❌ ERREUR: Impossible de mettre à jour la poule pour l'équipe $equipe_id");
            wp_send_json_error([
                'status'  => 'error',
                'message' => "Erreur lors de la mise à jour de l'association équipe↔poule."
            ]);
        }
    } else {
        // 3b) Sinon, on insère une nouvelle association équipe↔poule↔tournoi
        $insert_result = $wpdb->insert(
            "{$wpdb->prefix}poules_equipes",
            [
                'Equipes_ID' => $equipe_id,
                'Poules_ID'  => $poule_id,
                'Classement' => null,  // Si vous souhaitez laisser le classement à NULL par défaut
                'transfere'  => 0      // Ou toute autre valeur par défaut
            ],
            [ '%d', '%d', '%d', '%d' ]
        );

        if ( $insert_result === false ) {
            $wpdb->query('ROLLBACK');
            error_log("❌ ERREUR: Impossible d'insérer l'équipe $equipe_id dans la poule $poule_id");
            wp_send_json_error([
                'status'  => 'error',
                'message' => "Erreur lors de l'insertion de l'équipe en poule."
            ]);
        }
    }

    // 4) Valider la transaction
    $wpdb->query('COMMIT');

    wp_send_json_success([
        'status'  => 'success',
        'message' => 'Équipe ajoutée ou mise à jour en première phase avec succès.'
    ]);
}

/**
 * Fonction AJAX unifiée pour gérer les transferts (système simplifié sans equipe_id)
 */
function ajax_transfer_placeholder_unified() {
    global $wpdb;
    
    // Vérifier les paramètres de base
    if (!isset($_POST['poule_destination_id']) || !isset($_POST['tournois_id'])) {
        wp_send_json_error([
            'status' => 'error',
            'message' => 'Paramètres de base manquants.'
        ]);
    }
    
    $poule_destination_id = intval($_POST['poule_destination_id']);
    $tournoi_id = intval($_POST['tournois_id']);
    $poule_origin_id = isset($_POST['poule_origin_id']) ? intval($_POST['poule_origin_id']) : 0;
    $classement_origin = isset($_POST['classement_origin']) ? intval($_POST['classement_origin']) : 0;
    
    // Debug log
    error_log("🔍 AJAX UNIFIÉ - Poule dest: $poule_destination_id | Poule origin: $poule_origin_id | Classement: $classement_origin | Tournoi: $tournoi_id");
    
    // Vérifier que la poule de destination existe et appartient au bon tournoi
    $poule_exists = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}poules WHERE ID = %d AND Tournoi_id = %d",
            $poule_destination_id,
            $tournoi_id
        )
    );
    
    if (!$poule_exists) {
        wp_send_json_error([
            'status' => 'error',
            'message' => 'La poule de destination n\'appartient pas à ce tournoi.'
        ]);
    }
    
    $wpdb->query('START TRANSACTION');
    
    // Vérifier si une entrée existe déjà pour ce classement et cette poule d'origine
    $existing_transfer = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}transferts_phases 
             WHERE id_poule_origin = %d AND classement_origin = %d",
            $poule_origin_id,
            $classement_origin
        )
    );
    
    if ($existing_transfer) {
        // Mettre à jour l'entrée existante
        $update_result = $wpdb->update(
            "{$wpdb->prefix}transferts_phases",
            ['id_poule_destination' => $poule_destination_id],
            [
                'id_poule_origin' => $poule_origin_id,
                'classement_origin' => $classement_origin
            ],
            ['%d'],
            ['%d', '%d']
        );
        
        if ($update_result === false) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error([
                'status' => 'error',
                'message' => 'Erreur lors de la mise à jour du transfert.'
            ]);
        }
    } else {
        // Créer une nouvelle entrée de transfert
        $insert_result = $wpdb->insert(
            "{$wpdb->prefix}transferts_phases",
            [
                'id_poule_origin' => $poule_origin_id,
                'classement_origin' => $classement_origin,
                'id_poule_destination' => $poule_destination_id
            ],
            ['%d', '%d', '%d']
        );
        
        if ($insert_result === false) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error([
                'status' => 'error',
                'message' => 'Erreur lors de la création du transfert.'
            ]);
        }
    }
    
    $wpdb->query('COMMIT');
    
    wp_send_json_success([
        'status' => 'success',
        'message' => 'Transfert enregistré avec succès.'
    ]);
}

/**
 * Fonction AJAX unifiée pour retirer un transfert
 */
function ajax_reset_placeholder_unified() {
    global $wpdb;
    
    $poule_origin_id = isset($_POST['poule_origin_id']) ? intval($_POST['poule_origin_id']) : 0;
    $classement_origin = isset($_POST['classement_origin']) ? intval($_POST['classement_origin']) : 0;
    $tournoi_id = isset($_POST['tournois_id']) ? intval($_POST['tournois_id']) : 0;
    
    // Debug log
    error_log("🔍 RETRAIT UNIFIÉ - Poule origin: $poule_origin_id | Classement: $classement_origin | Tournoi: $tournoi_id");
    
    if (!$poule_origin_id || !$classement_origin) {
        wp_send_json_error([
            'status' => 'error',
            'message' => 'Paramètres manquants pour le retrait.'
        ]);
    }
    
    $delete_result = $wpdb->delete(
        "{$wpdb->prefix}transferts_phases",
        [
            'id_poule_origin' => $poule_origin_id,
            'classement_origin' => $classement_origin
        ],
        ['%d', '%d']
    );
    
    if ($delete_result === false) {
        wp_send_json_error([
            'status' => 'error',
            'message' => 'Erreur lors de la suppression du transfert.'
        ]);
    }
    
    wp_send_json_success([
        'status' => 'success',
        'message' => 'Transfert supprimé avec succès.'
    ]);
}

// Enregistrer les actions AJAX
add_action('wp_ajax_ajax_transfer_placeholder_unified', 'ajax_transfer_placeholder_unified');
add_action('wp_ajax_ajax_reset_placeholder_unified', 'ajax_reset_placeholder_unified');

function ajax_check_transfer_phase() {
    global $wpdb;

    // Récupération des données transmises via AJAX
    $poule_destination_id = isset($_POST['poule_destination_id']) ? intval($_POST['poule_destination_id']) : 0;
    $classement_origin = isset($_POST['classement_origin']) ? intval($_POST['classement_origin']) : 0;
    $poule_origin_id = isset($_POST['poule_origin_id']) ? intval($_POST['poule_origin_id']) : 0;

    $table_name = $wpdb->prefix . 'transferts_phases';
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name 
         WHERE id_poule_destination = %d 
           AND classement_origin = %d 
           AND id_poule_origin = %d",
        $poule_destination_id, $classement_origin, $poule_origin_id
    ));

    if ($exists) {
        $deleted = $wpdb->delete(
            $table_name,
            [
                'id_poule_destination' => $poule_destination_id,
                'classement_origin' => $classement_origin,
                'id_poule_origin' => $poule_origin_id,
            ],
            ['%d', '%d', '%d']
        );

        if ($deleted) {
            wp_send_json_success('Entry successfully deleted.');
        } else {
            wp_send_json_error('Error deleting entry.');
        }
    } else {
        wp_send_json_error('No matching entry found.');
    }
}


function ajax_modifier_horaire() {
    if ( isset($_POST['match_id']) && isset($_POST['horaire_depart']) ) {
        $match_id = intval($_POST['match_id']);
        $nouvel_horaire = sanitize_text_field($_POST['horaire_depart']);
        
        global $wpdb;
        $table_matchs = $wpdb->prefix . 'matchs';
        
        $result = $wpdb->update(
            $table_matchs,
            ['Horaire_depart' => $nouvel_horaire],
            ['ID' => $match_id],
            ['%s'],
            ['%d']
        );
        
        if ( $result !== false ) {
            wp_send_json_success(['message' => 'Horaire mis à jour avec succès.']);
        } else {
            wp_send_json_error(['message' => 'Erreur lors de la mise à jour de l\'horaire.']);
        }
    } else {
        wp_send_json_error(['message' => 'Données manquantes.']);
    }
    wp_die();
}

function ajax_assign_terrain() {
    global $wpdb;
    
    if ( isset($_POST['terrain_id'], $_POST['match_id'], $_POST['tournoi_id']) ) {
        $match_id = intval($_POST['match_id']);
        $tournoi_id = intval($_POST['tournoi_id']);
        // Si terrain_id est vide ou "NULL", on le considère comme NULL
        $terrain_id = ($_POST['terrain_id'] === '' || $_POST['terrain_id'] === 'NULL') ? NULL : intval($_POST['terrain_id']);

        if ( $match_id <= 0 || $tournoi_id <= 0 ) {
            wp_send_json_error(['message' => 'Erreur : Match ou tournoi invalide.']);
            wp_die();
        }

        $table_matchs = $wpdb->prefix . 'matchs';
        $result = $wpdb->update(
            $table_matchs,
            ['Terrains_id' => $terrain_id],
            ['ID' => $match_id],
            ['%d'],
            ['%d']
        );
        
        if ( $result !== false ) {
            wp_send_json_success(['message' => 'Le terrain a été assigné au match avec succès.']);
        } else {
            wp_send_json_error(['message' => 'Erreur lors de la mise à jour du terrain.']);
        }
    } else {
        wp_send_json_error(['message' => 'Données manquantes.']);
    }
    
    wp_die();
}


function ajax_save_match_fairplay() {
    if (!isset($_POST['match_id']) || !isset($_POST['fairplay_value']) || !isset($_POST['equipe_id']) || !isset($_POST['tournoi_id'])) {
        wp_send_json_error(array('status' => 'error', 'message' => 'Missing parameters.'));
        return;
    }
    
    $match_id = intval($_POST['match_id']);
    $fairplay_value = intval($_POST['fairplay_value']);
    $equipe_id = intval($_POST['equipe_id']);
    $tournoi_id = intval($_POST['tournoi_id']);
    
    global $wpdb;
    
    // On récupère d'abord l'enregistrement correspondant pour cet équipe, tournoi et match
    $existing_points = $wpdb->get_var($wpdb->prepare(
        "SELECT Points_Fairplay FROM {$wpdb->prefix}fairplay 
         WHERE equipe_ID = %d AND Tournoi_ID = %d AND Match_ID = %d",
        $equipe_id,
        $tournoi_id,
        $match_id
    ));
    
    if ($existing_points !== null) {
        // Mise à jour de l'enregistrement existant
        $result = $wpdb->update(
            "{$wpdb->prefix}fairplay",
            array(
                'Points_Fairplay' => $fairplay_value,
            ),
            array(
                'equipe_ID'  => $equipe_id,
                'Tournoi_ID' => $tournoi_id,
                'Match_ID'   => $match_id,
            ),
            array('%d'),
            array('%d', '%d', '%d')
        );
    } else {
        // Insertion d'un nouvel enregistrement
        $result = $wpdb->insert(
            "{$wpdb->prefix}fairplay",
            array(
                'equipe_ID'      => $equipe_id,
                'Tournoi_ID'     => $tournoi_id,
                'Match_ID'       => $match_id,
                'Points_Fairplay'=> $fairplay_value,
            ),
            array('%d', '%d', '%d', '%d')
        );
    }
    
    if ($result !== false) {
        wp_send_json_success(array('status' => 'success', 'message' => 'Fairplay points updated.'));
    } else {
        wp_send_json_error(array('status' => 'error', 'message' => 'Database error.'));
    }
}

// Enregistrer les actions AJAX
add_action('wp_ajax_ajax_save_match_fairplay', 'ajax_save_match_fairplay');


global $wpdb;

// Vérifier et mettre à jour ou insérer dans la table "fairplay"
$existing_points = $wpdb->get_var($wpdb->prepare(
"SELECT Points_Fairplay FROM {$wpdb->prefix}fairplay WHERE Equipe_id = %d AND Tournoi_id = %d",
$id_equipe2,
$tournoi_id
));


/**
 * Calcule le nombre de buts marqués par $equipe1 lors des confrontations directes contre $equipe2.
 */
function ajax_calculate_direct_goals($equipe1_id, $equipe2_id, $wpdb) {
    $query = $wpdb->prepare(
        "SELECT 
            COALESCE(SUM(
                CASE 
                    WHEN m.Id_eq1 = %d AND m.Id_eq2 = %d THEN m.Score_e1
                    WHEN m.Id_eq2 = %d AND m.Id_eq1 = %d THEN m.Score_e2
                    ELSE 0
                END
            ), 0) AS direct_goals
         FROM {$wpdb->prefix}matchs m
         WHERE (m.Id_eq1 = %d AND m.Id_eq2 = %d) OR (m.Id_eq2 = %d AND m.Id_eq1 = %d)",
        $equipe1_id, $equipe2_id,
        $equipe1_id, $equipe2_id,
        $equipe1_id, $equipe2_id,
        $equipe1_id, $equipe2_id
    );
    $result = $wpdb->get_var($query);
    return $result ? (int)$result : 0;
}

/**
 * Retourne la différence de buts en confrontation directe entre deux équipes.
 */
function ajax_calculate_direct_goal_average($equipe1_id, $equipe2_id, $wpdb) {
    $score_equipe1 = ajax_calculate_direct_goals($equipe1_id, $equipe2_id, $wpdb);
    $score_equipe2 = ajax_calculate_direct_goals($equipe2_id, $equipe1_id, $wpdb);
    return $score_equipe1 - $score_equipe2;
}

/**
 * Calcule les statistiques des confrontations directes (mini‑league) entre équipes à égalité.
 * Pour chaque équipe du groupe, on cumule :
 *  - points obtenus (3 pour victoire, 1 pour match nul)
 *  - différence de buts lors des confrontations directes
 *  - buts marqués lors de ces matchs.
 */
function ajax_calculer_mini_league($equipes, $wpdb) {

    foreach ($equipes as &$equipe) {
        $equipe['mini_points'] = 0;
        $equipe['mini_goal_diff'] = 0;
        $equipe['mini_scored'] = 0;
        // Comparaison de chaque équipe avec toutes les autres dans le groupe d'égalité
        foreach ($equipes as $opposant) {
            if ($equipe['equipe_id'] === $opposant['equipe_id']) {
                continue;
            }
            $score_equipe = ajax_calculate_direct_goals($equipe['equipe_id'], $opposant['equipe_id'], $wpdb);
            $score_opposant = ajax_calculate_direct_goals($opposant['equipe_id'], $equipe['equipe_id'], $wpdb);
            if ($score_equipe > $score_opposant) {
                $points = 3;
            } elseif ($score_equipe == $score_opposant) {
                $points = 1;
            } else {
                $points = 0;
            }
            $equipe['mini_points'] += $points;
            $equipe['mini_goal_diff'] += ($score_equipe - $score_opposant);
            $equipe['mini_scored'] += $score_equipe;
        }
    }
    return $equipes;
}

function ajax_update_classement() {
    global $wpdb;

    $tournoi_id = intval($_POST['tournoi_id']);
    $poule_id = isset($_POST['poule_id']) ? intval($_POST['poule_id']) : null;

    // Déclaration des tables utilisées
    $poules_table         = $wpdb->prefix . 'poules';
    $equipes_table        = $wpdb->prefix . 'equipes';
    $poules_equipes_table = $wpdb->prefix . 'poules_equipes';
    $fairplay_table       = $wpdb->prefix . 'fairplay';

    // Récupération des barèmes de points du tournoi
    $pointsData = $wpdb->get_row(
        $wpdb->prepare("SELECT Points_Victoire, Points_Égalité, Points_Défaite FROM {$wpdb->prefix}points WHERE Tournoi_ID = %d", $tournoi_id)
    );
    $points_victoire = $pointsData->Points_Victoire ?? 3;
    $points_egalite  = $pointsData->Points_Égalité ?? 1;
    $points_defaite  = $pointsData->Points_Défaite ?? 0;

    // Condition WHERE pour filtrer par poule si spécifiée
    $where_poule = $poule_id ? $wpdb->prepare(" AND pl.ID = %d", $poule_id) : "";

    // Requête principale : récupération des statistiques par équipe dans chaque poule
    $query = $wpdb->prepare(
        "SELECT 
            pl.ID AS poule_id,
            pl.Nom AS poule_nom,
            ph.Nom AS phase_nom,
            e.Nom AS equipe_nom,
            e.ID AS equipe_id,
            pe.Classement AS classement,
            SUM(
                CASE 
                    WHEN m.Score_e1 > m.Score_e2 AND m.Id_eq1 = e.ID THEN %d
                    WHEN m.Score_e2 > m.Score_e1 AND m.Id_eq2 = e.ID THEN %d
                    WHEN m.Score_e1 = m.Score_e2 THEN %d
                    ELSE %d
                END
            ) AS points,
            COALESCE(SUM(
                CASE 
                    WHEN m.Id_eq1 = e.ID THEN m.Score_e1 
                    WHEN m.Id_eq2 = e.ID THEN m.Score_e2 
                    ELSE 0 
                END
            ), 0) AS buts_marques,
            (
                COALESCE(SUM(
                    CASE 
                        WHEN m.Id_eq1 = e.ID THEN m.Score_e1 
                        WHEN m.Id_eq2 = e.ID THEN m.Score_e2 
                        ELSE 0 
                    END
                ), 0) -
                COALESCE(SUM(
                    CASE 
                        WHEN m.Id_eq1 = e.ID THEN m.Score_e2 
                        WHEN m.Id_eq2 = e.ID THEN m.Score_e1 
                        ELSE 0 
                    END
                ), 0)
            ) AS goal_average
        FROM 
            {$wpdb->prefix}poules pl
        LEFT JOIN {$wpdb->prefix}poules_equipes pe ON pe.Poules_ID = pl.ID    
        LEFT JOIN {$wpdb->prefix}phases ph ON pl.Phase_id = ph.ID 
        LEFT JOIN {$wpdb->prefix}equipes e ON pe.Equipes_ID = e.ID
        LEFT JOIN {$wpdb->prefix}matchs m ON (m.Id_eq1 = e.ID OR m.Id_eq2 = e.ID) AND m.Poules_ID = pl.ID
        LEFT JOIN {$wpdb->prefix}points p ON p.Tournoi_ID = pl.Tournoi_ID
        WHERE pl.Tournoi_ID = %d $where_poule
        GROUP BY pl.ID, e.ID
        ORDER BY pl.ID, pe.Classement ASC, points DESC",
        $points_victoire, $points_victoire, $points_egalite, $points_defaite,
        $tournoi_id
    );
    $results = $wpdb->get_results($query);

    // Organisation des résultats par poule
    $grouped_poules = [];
    foreach ($results as $row) {
        $poule_id_result = $row->poule_id;
        if (!isset($grouped_poules[$poule_id_result])) {
            $grouped_poules[$poule_id_result] = [
                'nom'       => $row->poule_nom,
                'phase_nom' => $row->phase_nom,
                'equipes'   => []
            ];
        }
        $grouped_poules[$poule_id_result]['equipes'][] = [
            'equipe_id'    => $row->equipe_id,
            'equipe_nom'   => $row->equipe_nom,
            'classement'   => $row->classement,
            'points'       => (int)$row->points,
            'buts_marques' => (int)$row->buts_marques,
            'goal_average' => (int)$row->goal_average
        ];
    }

    // Traitement pour chaque poule (maintenant filtré si poule_id spécifié)
    foreach ($grouped_poules as $poule_id_current => $poule_data) {
        $equipes = $poule_data['equipes'];

        // 1. Tri global sur le nombre de points décroissants
        usort($equipes, function ($a, $b) {
            return $b['points'] - $a['points'];
        });
        
        $nouveau_classement = [];
        $i = 0;
        $n = count($equipes);
        while ($i < $n) {
            $groupe = [$equipes[$i]];
            $j = $i + 1;
            while ($j < $n && $equipes[$j]['points'] === $equipes[$i]['points']) {
                $groupe[] = $equipes[$j];
                $j++;
            }
            
            // Si le groupe comporte plusieurs équipes, appliquer le mini‑classement
            if (count($groupe) > 1) {
                $groupe = ajax_calculer_mini_league($groupe, $wpdb);
                usort($groupe, function ($a, $b) {
                    // Règle a) à c) : mini_points, mini_goal_diff et mini_scored
                    if ($b['mini_points'] !== $a['mini_points']) {
                        return $b['mini_points'] - $a['mini_points'];
                    }
                    if ($b['mini_goal_diff'] !== $a['mini_goal_diff']) {
                        return $b['mini_goal_diff'] - $a['mini_goal_diff'];
                    }
                    if ($b['mini_scored'] !== $a['mini_scored']) {
                        return $b['mini_scored'] - $a['mini_scored'];
                    }
                    // Règles d) et e) : goal_average global et buts_marques global
                    if ($b['goal_average'] !== $a['goal_average']) {
                        return $b['goal_average'] - $a['goal_average'];
                    }
                    if ($b['buts_marques'] !== $a['buts_marques']) {
                        return $b['buts_marques'] - $a['buts_marques'];
                    }
                    // Règle f) : en cas d'égalité persistante, retomber sur le classement initial
                    return $a['classement'] - $b['classement'];
                });
            }

            $nouveau_classement = array_merge($nouveau_classement, $groupe);
            $i = $j;
        }
        
        // Mise à jour du classement dans la table poules_equipes
        $classement = 1;
        foreach ($nouveau_classement as $equipe) {
            $wpdb->update(
                $poules_equipes_table,
                ['Classement' => $classement],
                ['Equipes_ID' => $equipe['equipe_id'], 'Poules_ID' => $poule_id_current],
                ['%d'],
                ['%d', '%d']
            );
            $classement++;
        }
    }
    
    wp_send_json_success(array('status' => 'success', 'message' => 'Classement mis à jour.','classement' => $grouped_poules));
    wp_die();
}

function ajax_get_fairplay_data() {
    global $wpdb;
    $critere    = sanitize_text_field($_POST['critere']);
    $tournoi_id = intval($_POST['tournoi_id']);

    if ($critere === 'points_moyenne') {
        // Tri principal par moyenne
        $order_by = "
            ROUND(
                (COALESCE(SUM(fp.Points_Fairplay), 0)
                + COALESCE(SUM(fp.Points_Bonus), 0))
                / NULLIF(COUNT(DISTINCT fp.Match_ID), 0),
            2) DESC,
            (COALESCE(SUM(fp.Points_Fairplay), 0) + COALESCE(SUM(fp.Points_Bonus), 0)) DESC,
            COALESCE(SUM(fp.Points_Bonus), 0) ASC
        ";
    } else {
        // Tri principal par points totaux
        $order_by = "
            (COALESCE(SUM(fp.Points_Fairplay), 0) + COALESCE(SUM(fp.Points_Bonus), 0)) DESC,
            ROUND(
                (COALESCE(SUM(fp.Points_Fairplay), 0)
                + COALESCE(SUM(fp.Points_Bonus), 0))
                / NULLIF(COUNT(DISTINCT fp.Match_ID), 0),
            2) DESC,
            COALESCE(SUM(fp.Points_Bonus), 0) ASC
        ";
    }

    $sql = $wpdb->prepare("
        SELECT 
            e.Nom AS equipe_nom,
            MAX(fp.ID) AS fairplay_id,
            e.ID AS equipe_id,
            COALESCE(SUM(fp.Points_Fairplay), 0) AS points_fairplay,
            COALESCE(SUM(fp.Points_Bonus), 0) AS points_bonus,
            (COALESCE(SUM(fp.Points_Fairplay), 0) + COALESCE(SUM(fp.Points_Bonus), 0)) AS points_totaux,
            COUNT(fp.ID) AS matchs_joues,  -- modification ici
            CASE 
                WHEN COUNT(fp.ID) > 0 THEN
                    ROUND(
                        (COALESCE(SUM(fp.Points_Fairplay), 0)
                        + COALESCE(SUM(fp.Points_Bonus), 0))
                        / COUNT(fp.ID), 2
                    )
                ELSE 0
            END AS point_moyenne_par_match
        FROM {$wpdb->prefix}equipes e
        INNER JOIN {$wpdb->prefix}fairplay fp 
            ON e.ID = fp.equipe_ID 
            AND fp.Tournoi_ID = %d
        GROUP BY e.ID
        ORDER BY $order_by
    ", $tournoi_id);

    $classement = $wpdb->get_results($sql);
    wp_send_json_success($classement);
    wp_die();
}

// Ajout de points bonus uniquement dans la colonne Points_Bonus
function ajax_ajouter_points_fairplay() {
    global $wpdb;

    if (!isset($_POST['fairplay_id'], $_POST['points_ajouter'])) {
        wp_send_json_error(['message' => 'Données manquantes.']);
    }

    $fairplay_id    = intval($_POST['fairplay_id']);
    $points_ajouter = intval($_POST['points_ajouter']);

    // Récupérer les points actuels
    $row = $wpdb->get_row($wpdb->prepare("
        SELECT Points_Bonus
        FROM {$wpdb->prefix}fairplay
        WHERE ID = %d
    ", $fairplay_id));

    if (!$row) {
        wp_send_json_error(['message' => 'Équipe introuvable.', 'fairplay_id' => $fairplay_id]);
    }

    $points_bonus = intval($row->Points_Bonus);

    // Ajout des nouveaux points bonus
    $nouveaux_bonus = $points_bonus + $points_ajouter;

    // Mise à jour en BDD
    $updated = $wpdb->update(
        "{$wpdb->prefix}fairplay",
        ['Points_Bonus' => $nouveaux_bonus],
        ['ID' => $fairplay_id],
        ['%d'],
        ['%d']
    );

    if ($updated === false) {
        wp_send_json_error(['message' => 'Erreur lors de la mise à jour.', 'fairplay_id' => $fairplay_id]);
    }

    wp_send_json_success([
        'message'      => 'Points bonus mis à jour.',
        'fairplay_id'  => $fairplay_id,
        'points_bonus' => $nouveaux_bonus
    ]);

    wp_die();
}



function ajax_update_match_fictif() {
    global $wpdb;

    $poule_valide = $wpdb->get_results(
        "SELECT ID FROM {$wpdb->prefix}poules WHERE Valide = 1"
    );

    if (empty($poule_valide)) {
        wp_send_json_error('Aucune poule validée trouvée.');
    }

    foreach ($poule_valide as $poule) {
        $poule_id = $poule->ID;

        $classements = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT Equipes_ID, Classement 
                 FROM {$wpdb->prefix}poules_equipes 
                 WHERE Poules_ID = %d AND transfere = 0
                 ORDER BY Classement ASC",
                $poule_id
            )
        );

        if (empty($classements)) {
            continue;
        }

        $transferts = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT ID, id_poule_origin, classement_origin, id_poule_destination 
                 FROM {$wpdb->prefix}transferts_phases 
                 WHERE id_poule_origin = %d",
                $poule_id
            )
        );

        if (empty($transferts)) {
            continue;
        }

        foreach ($transferts as $transfert) {
            $classement_origin = $transfert->classement_origin;
            $poule_destination = $transfert->id_poule_destination;

            $equipe = null;
            foreach ($classements as $c) {
                if ($c->Classement == $classement_origin) {
                    $equipe = $c;
                    break;
                }
            }

            if (!$equipe) {
                error_log("⚠ Aucune équipe trouvée pour le transfert (Classement : $classement_origin, Poule : $poule_id)");
                continue;
            }

            $equipe_deja_transferee = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) 
                     FROM {$wpdb->prefix}poules_equipes 
                     WHERE Poules_ID = %d 
                     AND Equipes_ID = %d",
                    $poule_destination,
                    $equipe->Equipes_ID
                )
            );

            if ($equipe_deja_transferee) {
                error_log("⚠ L'équipe ID {$equipe->Equipes_ID} est déjà transférée dans la poule $poule_destination");
                continue;
            }

            $result = $wpdb->insert(
                "{$wpdb->prefix}poules_equipes", 
                [
                    'Equipes_ID' => $equipe->Equipes_ID,
                    'Poules_ID' => $poule_destination,
                    'transfere' => 0
                ],
                ['%d', '%d', '%d']
            );            

            if (!$result) {
                error_log("❌ Erreur d'insertion de l'équipe ID {$equipe->Equipes_ID} dans la poule $poule_destination");
                continue;
            }

            $wpdb->update(
                "{$wpdb->prefix}poules_equipes",
                ['transfere' => 1],
                ['Poules_ID' => $poule_id, 'Equipes_ID' => $equipe->Equipes_ID],
                ['%d'],
                ['%d', '%d']
            );

            error_log("✅ Équipe ID {$equipe->Equipes_ID} transférée de la poule $poule_id vers $poule_destination");

            $matchs_transferts = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT mt.id_match, m.Id_eq1, m.Id_eq2 
                     FROM {$wpdb->prefix}matchs_transferts_phases mt
                     INNER JOIN {$wpdb->prefix}matchs m ON mt.id_match = m.ID
                     WHERE mt.id_transfert = %d",
                    $transfert->ID
                )
            );

            if (empty($matchs_transferts)) {
                continue;
            }

            foreach ($matchs_transferts as $match) {
                if (is_null($match->Id_eq1)) {
                    $wpdb->update(
                        "{$wpdb->prefix}matchs",
                        ['Id_eq1' => $equipe->Equipes_ID],
                        ['ID' => $match->id_match],
                        ['%d'],
                        ['%d']
                    );
                } elseif (is_null($match->Id_eq2)) {
                    $wpdb->update(
                        "{$wpdb->prefix}matchs",
                        ['Id_eq2' => $equipe->Equipes_ID],
                        ['ID' => $match->id_match],
                        ['%d'],
                        ['%d']
                    );
                }
            }
        }
    }

    wp_send_json_success('Transferts et matchs mis à jour avec succès.');
}


add_action('wp_ajax_update_isValid', 'update_isValid_function');
add_action('wp_ajax_nopriv_update_isValid', 'update_isValid_function');


function update_isValid_function() {

    if (isset($_POST['poule_id'])) {
        global $wpdb;
        $poule_id = intval($_POST['poule_id']);
        $table_name = $wpdb->prefix . 'poules';

        // update the Validé column to 1
        $updated = $wpdb->update(
            $table_name,
            array('Valide' => 1),  
            array('ID' => $poule_id),  
            array('%d'),  
            array('%d')   
        );
        ajax_update_match_fictif();
        if ($updated !== false) {
            wp_send_json_success();
        } else {
            wp_send_json_error('Erreur lors de la mise à jour de la poule.');  
        }
    } else {
        wp_send_json_error('Paramètres manquants.');
    }
}

add_action('wp_ajax_update_UnValid', 'update_UnValid_function');
add_action('wp_ajax_nopriv_update_UnValid', 'update_UnValid_function');

function update_UnValid_function() {
    if (isset($_POST['poule_id'])) {
        global $wpdb;
        $poule_id = intval($_POST['poule_id']);
        $table_name = $wpdb->prefix . 'poules';
        $updated = $wpdb->update(
            $table_name,
            array('Valide' => 0),
            array('ID' => $poule_id),
            array('%d'),
            array('%d')
        );

        if ($updated === false) {
            wp_send_json_error('Erreur lors de la mise à jour de la poule.');
            return;
        }

        $transferts = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT tf.ID AS transfert_id, tf.id_poule_origin, tf.id_poule_destination, tf.classement_origin,
                        meq.Equipes_ID 
                 FROM {$wpdb->prefix}transferts_phases AS tf
                 JOIN {$wpdb->prefix}poules_equipes AS meq ON meq.Poules_ID = tf.id_poule_origin
                 WHERE tf.id_poule_origin = %d",
                $poule_id
            )
        );

        if (empty($transferts)) {
            wp_send_json_success('Aucun transfert à annuler.');
            return;
        }

        foreach ($transferts as $transfert) {
            $poule_destination = $transfert->id_poule_destination;
            $classement_origin = $transfert->classement_origin;
            $poule_origin = $transfert->id_poule_origin;
            $equipe_id = $transfert->Equipes_ID;

            $equipe = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT Equipes_ID 
                     FROM {$wpdb->prefix}poules_equipes 
                     WHERE Poules_ID = %d 
                     AND Equipes_ID = %d 
                     AND transfere = 0",
                    $poule_destination, $equipe_id
                )
            );

            if ($equipe) {
                $wpdb->delete(
                    "{$wpdb->prefix}poules_equipes",
                    ['Poules_ID' => $poule_destination, 'Equipes_ID' => $equipe_id],
                    ['%d', '%d']
                );

                $wpdb->query(
                    $wpdb->prepare(
                        "UPDATE {$wpdb->prefix}matchs 
                         SET id_eq1 = NULL 
                         WHERE id_eq1 = %d 
                         AND ID IN (SELECT id_match FROM {$wpdb->prefix}matchs_transferts_phases WHERE id_transfert = %d)",
                        $equipe_id, $transfert->transfert_id
                    )
                );

                $wpdb->query(
                    $wpdb->prepare(
                        "UPDATE {$wpdb->prefix}matchs 
                         SET id_eq2 = NULL 
                         WHERE id_eq2 = %d 
                         AND ID IN (SELECT id_match FROM {$wpdb->prefix}matchs_transferts_phases WHERE id_transfert = %d)",
                        $equipe_id, $transfert->transfert_id
                    )
                );

                $wpdb->update(
                    "{$wpdb->prefix}poules_equipes",
                    ['transfere' => 0, 'Classement' => $classement_origin],
                    ['Poules_ID' => $poule_origin, 'Equipes_ID' => $equipe_id],
                    ['%d', '%d'],
                    ['%d', '%d']
                );

                error_log("✅ Transfert annulé : équipe ID $equipe_id réintégrée dans la poule $poule_origin");
            }
        }

        wp_send_json_success('Annulation des transferts réussie.');
    } else {
        wp_send_json_error('Paramètres manquants.');
    }
}

// verifier si une poule a des matchs
add_action('wp_ajax_check_matches', 'check_matches');
add_action('wp_ajax_nopriv_check_matches', 'check_matches');

function check_matches() {
    global $wpdb;

    $tournoi_id = intval($_POST['tournoi_id']); // Récupérer l'ID du tournoi
    $matches = $wpdb->get_var(
        $wpdb->prepare("
            SELECT COUNT(m.id) 
            FROM {$wpdb->prefix}matchs as m 
            JOIN {$wpdb->prefix}poules as p ON m.Poules_ID = p.id
            JOIN {$wpdb->prefix}tournois as t ON p.Tournoi_id = t.id
            WHERE t.id = %d
        ", $tournoi_id)
    );

    // Si des matchs existent pour ce tournoi
    if ($matches > 0) {
        wp_send_json_success(['matchesExist' => true]);
    } else {
        wp_send_json_success(['matchesExist' => false]);
    }
}


add_action('wp_ajax_hopla_cup_delete_tables', 'hopla_cup_delete_tables');
/**
 * Fonction améliorée de suppression et recréation des tables du plugin
 * Gère les contraintes de clés étrangères et fournit un feedback détaillé
 */
function hopla_cup_delete_tables() {
    global $wpdb;

    // Ordre de suppression respectant les contraintes de clés étrangères
    // Les tables avec des clés étrangères doivent être supprimées avant leurs tables de référence
    $tables_order = [
        // Tables de liaison (dépendent d'autres tables)
        'poules_equipes',
        'matchs_transferts_phases', 
        'tournois_equipes',
        'tournois_terrains',
        
        // Tables avec contraintes multiples
        'fairplay',
        'transferts_phases',
        'matchs',
        
        // Tables intermédiaires
        'poules',
        'phases',
        'points',
        'logos',
        
        // Tables principales
        'tournois',
        'equipes',
        'terrains',
        'divisions',
        'clubs'
    ];

    $results = [
        'success' => [],
        'errors' => [],
        'warnings' => []
    ];

    // Désactiver temporairement les vérifications de clés étrangères
    $wpdb->query('SET foreign_key_checks = 0');

    // Phase 1: Suppression des tables
    foreach ($tables_order as $table) {
        $table_name = $wpdb->prefix . $table;
        $escaped_table_name = esc_sql($table_name);
        
        // Vérifier si la table existe avant de la supprimer
        $table_exists = $wpdb->get_var($wpdb->prepare(
            "SHOW TABLES LIKE %s", 
            $table_name
        ));
        
        if ($table_exists) {
            $result = $wpdb->query("DROP TABLE IF EXISTS `$escaped_table_name`");
            
            if ($result === false) {
                $results['errors'][] = [
                    'table' => $table,
                    'action' => 'suppression',
                    'error' => $wpdb->last_error ?: 'Erreur inconnue'
                ];
            } else {
                $results['success'][] = [
                    'table' => $table,
                    'action' => 'suppression'
                ];
            }
        } else {
            $results['warnings'][] = [
                'table' => $table,
                'message' => 'Table inexistante (ignorée)'
            ];
        }
    }

    // Réactiver les vérifications de clés étrangères
    $wpdb->query('SET foreign_key_checks = 1');

    // Phase 2: Recréation des tables
    $init_tables_path = plugin_dir_path(__DIR__) . '../init-tables.php';
    $recreation_success = false;
    
    if (file_exists($init_tables_path)) {
        // Capturer les erreurs potentielles de la recréation
        ob_start();
        $error_before = error_get_last();
        
        try {
            include_once($init_tables_path);
            $recreation_success = true;
            $results['success'][] = [
                'action' => 'recréation',
                'message' => 'Tables recréées avec succès'
            ];
        } catch (Exception $e) {
            $results['errors'][] = [
                'action' => 'recréation',
                'error' => $e->getMessage()
            ];
        } catch (Error $e) {
            $results['errors'][] = [
                'action' => 'recréation', 
                'error' => $e->getMessage()
            ];
        }
        
        $error_after = error_get_last();
        if ($error_after && $error_after !== $error_before) {
            $results['errors'][] = [
                'action' => 'recréation',
                'error' => $error_after['message']
            ];
            $recreation_success = false;
        }
        
        ob_end_clean();
    } else {
        $results['errors'][] = [
            'action' => 'recréation',
            'error' => 'Fichier init-tables.php introuvable à: ' . $init_tables_path
        ];
    }

    // Phase 3: Vérification post-recréation
    if ($recreation_success) {
        $verification_errors = verify_tables_structure($wpdb, $tables_order);
        if (!empty($verification_errors)) {
            $results['warnings'] = array_merge($results['warnings'], $verification_errors);
        }
    }

    // Préparation de la réponse
    $response = prepare_response($results, $recreation_success);
    
    if ($response['success']) {
        wp_send_json_success($response);
    } else {
        wp_send_json_error($response);
    }
}

/**
 * Vérifie que les tables ont été correctement recréées
 */
function verify_tables_structure($wpdb, $expected_tables) {
    $verification_errors = [];
    
    foreach ($expected_tables as $table) {
        $table_name = $wpdb->prefix . $table;
        $table_exists = $wpdb->get_var($wpdb->prepare(
            "SHOW TABLES LIKE %s", 
            $table_name
        ));
        
        if (!$table_exists) {
            $verification_errors[] = [
                'table' => $table,
                'message' => 'Table non recréée après suppression'
            ];
        }
    }
    
    return $verification_errors;
}

/**
 * Prépare la réponse finale avec un résumé détaillé
 */
function prepare_response($results, $recreation_success) {
    $total_success = count($results['success']);
    $total_errors = count($results['errors']);
    $total_warnings = count($results['warnings']);
    
    // Déterminer le statut global
    $is_success = ($total_errors === 0 && $recreation_success);
    
    // Construire le message principal
    $message_parts = [];
    
    if ($total_success > 0) {
        $message_parts[] = "$total_success opération(s) réussie(s)";
    }
    
    if ($total_errors > 0) {
        $message_parts[] = "$total_errors erreur(s)";
    }
    
    if ($total_warnings > 0) {
        $message_parts[] = "$total_warnings avertissement(s)";
    }
    
    $main_message = implode(', ', $message_parts);
    
    // Construire les détails
    $details = [];
    
    // Succès
    if (!empty($results['success'])) {
        $success_details = [];
        foreach ($results['success'] as $success) {
            if (isset($success['table'])) {
                $success_details[] = "✓ {$success['table']} ({$success['action']})";
            } else {
                $success_details[] = "✓ {$success['message']}";
            }
        }
        $details[] = "<strong>Succès:</strong><br>" . implode('<br>', $success_details);
    }
    
    // Erreurs
    if (!empty($results['errors'])) {
        $error_details = [];
        foreach ($results['errors'] as $error) {
            if (isset($error['table'])) {
                $error_details[] = "✗ {$error['table']} ({$error['action']}): {$error['error']}";
            } else {
                $error_details[] = "✗ {$error['action']}: {$error['error']}";
            }
        }
        $details[] = "<strong>Erreurs:</strong><br>" . implode('<br>', $error_details);
    }
    
    // Avertissements
    if (!empty($results['warnings'])) {
        $warning_details = [];
        foreach ($results['warnings'] as $warning) {
            if (isset($warning['table'])) {
                $warning_details[] = "⚠ {$warning['table']}: {$warning['message']}";
            } else {
                $warning_details[] = "⚠ {$warning['message']}";
            }
        }
        $details[] = "<strong>Avertissements:</strong><br>" . implode('<br>', $warning_details);
    }
    
    return [
        'success' => $is_success,
        'message' => $main_message,
        'details' => implode('<br><br>', $details),
        'summary' => [
            'total_operations' => $total_success + $total_errors,
            'successful' => $total_success,
            'errors' => $total_errors,
            'warnings' => $total_warnings,
            'recreation_success' => $recreation_success
        ]
    ];
}

/**
 * Version alternative pour usage en ligne de commande ou debugging
 */
function hopla_cup_delete_tables_debug() {
    global $wpdb;
    
    // Version simplifiée pour tests/debug sans wp_send_json
    // Utilise la même logique mais retourne directement les résultats
    
    $tables_order = [
        'poules_equipes', 'matchs_transferts_phases', 'tournois_equipes',
        'tournois_terrains', 'fairplay', 'transferts_phases', 'matchs',
        'poules', 'phases', 'points', 'logos', 'tournois', 'equipes',
        'terrains', 'divisions', 'clubs'
    ];
    
    $results = ['success' => [], 'errors' => [], 'warnings' => []];
    
    $wpdb->query('SET foreign_key_checks = 0');
    
    foreach ($tables_order as $table) {
        $table_name = $wpdb->prefix . $table;
        $result = $wpdb->query("DROP TABLE IF EXISTS `" . esc_sql($table_name) . "`");
        
        if ($result === false) {
            $results['errors'][] = "Erreur suppression $table: " . $wpdb->last_error;
        } else {
            $results['success'][] = "Suppression $table: OK";
        }
    }
    
    $wpdb->query('SET foreign_key_checks = 1');
    
    return $results;
}



function ajax_check_all_matches_played() {
    // Vérifier la présence des paramètres poule_id et tournoi_id
    if ( !isset($_POST['poule_id'], $_POST['tournoi_id']) ) {
        wp_send_json_error('Requête invalide.');
    }

    global $wpdb;
    $poule_id  = intval($_POST['poule_id']);
    $tournoi_id = intval($_POST['tournoi_id']);

    // Requête SQL basée sur la structure de votre base de données
    $sql = $wpdb->prepare(
        "SELECT 
            COUNT(m.ID) AS total_matches_in_poule,
            SUM(CASE WHEN m.Score_e1 IS NOT NULL AND m.Score_e2 IS NOT NULL THEN 1 ELSE 0 END) AS total_matches_played
         FROM {$wpdb->prefix}matchs m
         INNER JOIN {$wpdb->prefix}poules pl ON m.Poules_ID = pl.ID
         WHERE pl.ID = %d AND pl.Tournoi_id = %d",
         $poule_id, $tournoi_id
    );

    $result = $wpdb->get_row($sql);

    if ($result) {
        $total_matches_in_poule = intval($result->total_matches_in_poule);
        $total_matches_played   = intval($result->total_matches_played);

        // Considérons que tous les matchs sont joués si la somme des matchs joués est égale au total
        $all_matches_played = ($total_matches_in_poule > 0 && $total_matches_in_poule === $total_matches_played);

        wp_send_json_success(['all_matches_played' => $all_matches_played]);
    } else {
        wp_send_json_error('Poule non trouvée.');
    }
}

add_action('wp_ajax_check_all_matches_played', 'ajax_check_all_matches_played');
add_action('wp_ajax_nopriv_check_all_matches_played', 'ajax_check_all_matches_played');


function ajax_get_phases() {
    global $wpdb;

    // Vérification de l’ID du tournoi
    if ( empty( $_POST['tournoi_id'] ) ) {
        wp_send_json_error( "L'ID du tournoi n'est pas fourni." );
    }
    $tournoi_id = intval( $_POST['tournoi_id'] );

    // Paramètre is_playoff : true (seulement playoff), false (que les non-playoff), 'all' (toutes)
    $raw = isset( $_POST['is_playoff'] ) ? $_POST['is_playoff'] : 'all';
    if ( $raw === 'true' || $raw === '1' || $raw === true ) {
        $filter = 'playoff';
    } elseif ( $raw === 'false' || $raw === '0' || $raw === false ) {
        $filter = 'group';  // non-playoff
    } else {
        $filter = 'all';
    }

    $table_phases = $wpdb->prefix . 'phases';
    $table_poules = $wpdb->prefix . 'poules';

    // Construction de la condition WHERE sur le champ Type
    switch ( $filter ) {
        case 'playoff':
            $where_type = "Type = 'playoff'";
            break;
        case 'group':
            $where_type = "(Type IS NULL OR Type = '')";
            break;
        case 'all':
        default:
            $where_type = "1=1";
            break;
    }

    // Récupération des phases avec toutes les colonnes importantes
    $sql = "
        SELECT 
            ID,
            Nom,
            Date_debut,
            Date_fin,
            Afficher_avant_minutes,
            Type,
            is_aller_retour
        FROM {$table_phases}
        WHERE Tournoi_id = %d
          AND {$where_type}
        ORDER BY Date_debut ASC
    ";
    $phases = $wpdb->get_results( $wpdb->prepare( $sql, $tournoi_id ), ARRAY_A );

    // Comptage des poules par phase
    $counts_sql = "
        SELECT Phase_ID, COUNT(*) AS nb
        FROM {$table_poules}
        WHERE Tournoi_id = %d
        GROUP BY Phase_ID
    ";
    $raw_counts = $wpdb->get_results( $wpdb->prepare( $counts_sql, $tournoi_id ), ARRAY_A );
    $phase_counts = [];
    foreach ( $raw_counts as $row ) {
        $phase_counts[ intval( $row['Phase_ID'] ) ] = intval( $row['nb'] );
    }

    wp_send_json_success([
        'phases'       => $phases,
        'phase_counts' => $phase_counts,
    ]);
}
add_action( 'wp_ajax_get_phases',    'ajax_get_phases' );
add_action( 'wp_ajax_nopriv_get_phases', 'ajax_get_phases' );

/**
 * Fonction AJAX pour récupérer les poules en fonction de la phase et du type
 */
function ajax_get_poules() {
    global $wpdb;
    
    // Vérifier la présence des paramètres
    if (empty($_POST['tournoi_id'])) {
        wp_send_json_error("L'ID du tournoi n'est pas fourni.");
        exit;
    }
    
    $tournoi_id = intval($_POST['tournoi_id']);
    $phase_id = !empty($_POST['phase_id']) ? intval($_POST['phase_id']) : 0;
    $is_playoff = isset($_POST['is_playoff']) ? filter_var($_POST['is_playoff'], FILTER_VALIDATE_BOOLEAN) : true;
    
    $table_poules = $wpdb->prefix . 'poules';
    $table_phases = $wpdb->prefix . 'phases';
    
    // Construire la requête SQL
    $poules_sql = "
        SELECT p.ID, p.Nom
        FROM {$table_poules} AS p
        INNER JOIN {$table_phases} AS ph ON p.Phase_ID = ph.ID
        WHERE p.Tournoi_id = %d
    ";
    
    $poules_params = [$tournoi_id];
    
    if ($is_playoff) {
        $poules_sql .= " AND (ph.Type IS NOT NULL OR p.Type = 'Classement')";
    } else {
        $poules_sql .= " AND (ph.Type IS NULL OR ph.Type = '')";
    }
    
    if ($phase_id > 0) {
        $poules_sql .= " AND p.Phase_ID = %d";
        $poules_params[] = $phase_id;
    }
    
    $poules_sql .= " ORDER BY p.Nom ASC";
    
    $poules = $wpdb->get_results($wpdb->prepare($poules_sql, ...$poules_params));
    
    wp_send_json_success(['poules' => $poules]);
}

add_action('wp_ajax_get_poules', 'ajax_get_poules');
add_action('wp_ajax_nopriv_get_poules', 'ajax_get_poules');

/**
 * Fonction AJAX pour récupérer les matchs en fonction des filtres
 */
function ajax_get_matchs() {
    global $wpdb;
    
    // Vérifier la présence des paramètres
    if (empty($_POST['tournoi_id'])) {
        wp_send_json_error("L'ID du tournoi n'est pas fourni.");
        exit;
    }
    
    $tournoi_id = intval($_POST['tournoi_id']);
    $phase_id = !empty($_POST['phase_id']) ? intval($_POST['phase_id']) : 0;
    $poule_id = !empty($_POST['poule_id']) ? intval($_POST['poule_id']) : 0;
    $is_playoff = isset($_POST['is_playoff']) ? filter_var($_POST['is_playoff'], FILTER_VALIDATE_BOOLEAN) : true;
    
    $table_matchs   = $wpdb->prefix . 'matchs';
    $table_poules   = $wpdb->prefix . 'poules';
    $table_phases   = $wpdb->prefix . 'phases';
    $table_terrains = $wpdb->prefix . 'terrains';
    $table_equipes  = $wpdb->prefix . 'equipes';
    $table_clubs    = $wpdb->prefix . 'clubs';
    
    // Déterminer les poules à inclure
    if ($poule_id > 0) {
        // Une poule spécifique
        $poule_ids = [$poule_id];
    } else {
        // Trouver toutes les poules correspondant aux critères
        $poules_sql = "
            SELECT p.ID
            FROM {$table_poules} AS p
            INNER JOIN {$table_phases} AS ph ON p.Phase_ID = ph.ID
            WHERE p.Tournoi_id = %d
        ";
        
        $poules_params = [$tournoi_id];
        
        if ($is_playoff) {
            $poules_sql .= " AND (ph.Type IS NOT NULL OR p.Type = 'Classement')";
        } else {
            $poules_sql .= " AND (ph.Type IS NULL OR ph.Type = '')";
        }
        
        if ($phase_id > 0) {
            $poules_sql .= " AND p.Phase_ID = %d";
            $poules_params[] = $phase_id;
        }
        
        $poules = $wpdb->get_results($wpdb->prepare($poules_sql, ...$poules_params));
        $poule_ids = array_map(function($p){ return $p->ID; }, $poules);
    }
    
    // Si aucune poule n'est trouvée, retourner un tableau vide
    if (empty($poule_ids)) {
        wp_send_json_success([
            'matchs' => [],
            'poule_names' => []
        ]);
        return;
    }
    
    // Préparer la clause IN pour les poules
    $placeholders = implode(',', array_fill(0, count($poule_ids), '%d'));
    
    // Récupérer les matchs
    $matchs_sql = "
        SELECT
          m.ID,
          t.Nom           AS Terrain_Nom,
          m.Id_eq1, m.Id_eq2,
          m.Score_e1, m.Score_e2,
          m.Horaire_depart,
          m.Poules_ID,
          p.Phase_ID,      
          ph.Nom          AS Phase_Nom,
          e1.Nom          AS Nom_Equipe1,
          e2.Nom          AS Nom_Equipe2,
          c1.Logo         AS Logo_Club1,
          c2.Logo         AS Logo_Club2,
          tp1.classement_origin AS classement_origin1,
          p1.Nom                AS poule_origin_nom1,
          tp2.classement_origin AS classement_origin2,
          p2.Nom                AS poule_origin_nom2
        FROM {$table_matchs} AS m
        LEFT JOIN {$table_terrains} AS t ON m.Terrains_id = t.ID
        LEFT JOIN {$table_poules} AS p ON m.Poules_ID = p.ID
        LEFT JOIN {$table_phases} AS ph ON p.Phase_ID = ph.ID
        LEFT JOIN {$table_equipes} AS e1  ON m.Id_eq1    = e1.ID
        LEFT JOIN {$table_equipes} AS e2  ON m.Id_eq2    = e2.ID
        LEFT JOIN {$table_clubs}   AS c1  ON e1.Clubs_id = c1.ID
        LEFT JOIN {$table_clubs}   AS c2  ON e2.Clubs_id = c2.ID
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
        WHERE m.Poules_ID IN ($placeholders)
        GROUP BY m.ID
        ORDER BY 
            (m.Horaire_depart IS NULL) ASC,   -- d’abord toutes les dates non-null  
            m.Horaire_depart      ASC,
            t.Nom                 ASC
    ";
    
    // Préparer les paramètres pour la requête
    $params = array_values($poule_ids);
    $matchs = $wpdb->get_results($wpdb->prepare($matchs_sql, ...$params));
    
    // Récupérer les noms des poules
    $poule_names = [];
    foreach ($poule_ids as $pid) {
        $name = $wpdb->get_var($wpdb->prepare(
            "SELECT Nom FROM {$table_poules} WHERE ID = %d",
            $pid
        ));
        if ($name) {
            $poule_names[$pid] = $name;
        }
    }
    
    wp_send_json_success([
        'matchs' => $matchs,
        'poule_names' => $poule_names
    ]);
}

add_action('wp_ajax_get_matchs', 'ajax_get_matchs');
add_action('wp_ajax_nopriv_get_matchs', 'ajax_get_matchs');

function ajax_get_matchs_non_finalises() {
    global $wpdb;

    // 1. Vérification du paramètre obligatoire
    if ( empty( $_POST['tournoi_id'] ) ) {
        wp_send_json_error( "L'ID du tournoi n'est pas fourni." );
    }
    $tournoi_id  = intval( $_POST['tournoi_id'] );
    $phase_id    = ! empty( $_POST['phase_id'] )   ? intval( $_POST['phase_id'] )   : 0;
    $poule_id    = ! empty( $_POST['poule_id'] )   ? intval( $_POST['poule_id'] )   : 0;
    $terrain_id  = ! empty( $_POST['terrain_id'] ) ? intval( $_POST['terrain_id'] ) : 0;
    $equipe_id   = ! empty( $_POST['equipe_id'] )  ? intval( $_POST['equipe_id'] )  : 0;

    // 2. Noms de tables
    $t_matchs  = $wpdb->prefix . 'matchs';
    $t_poules  = $wpdb->prefix . 'poules';
    $t_phases  = $wpdb->prefix . 'phases';
    $t_terrains= $wpdb->prefix . 'terrains';
    $t_equipes = $wpdb->prefix . 'equipes';
    $t_clubs   = $wpdb->prefix . 'clubs';
    $t_mtp     = $wpdb->prefix . 'matchs_transferts_phases';
    $t_tp      = $wpdb->prefix . 'transferts_phases';

    // 3. Construction du WHERE dynamique
    $where  = [ "p.Tournoi_id = %d" ];
    $params = [ $tournoi_id ];

    if ( $phase_id > 0 ) {
        $where[]  = "p.Phase_id = %d";
        $params[] = $phase_id;
    }
    if ( $poule_id > 0 ) {
        $where[]  = "m.Poules_ID = %d";
        $params[] = $poule_id;
    }
    if ( $terrain_id > 0 ) {
        $where[]  = "m.Terrains_id = %d";
        $params[] = $terrain_id;
    }
    if ( $equipe_id > 0 ) {
        $where[] = "( m.Id_eq1 = %d OR m.Id_eq2 = %d )";
        $params[] = $equipe_id;
        $params[] = $equipe_id;
    }

    // match « non finalisé » → l’une des deux équipes n’a pas de nom
    $where[] = "(
        eq1.Nom    IS NULL OR eq1.Nom = '' OR
        eq2.Nom    IS NULL OR eq2.Nom = ''
    )";

    $where_sql = implode( ' AND ', $where );

    // 4. Requête SQL mise à jour
    $sql = "
        SELECT
            m.ID,
            t.Nom                   AS terrain_nom,
            m.Id_eq1, m.Id_eq2,
            m.Score_e1, m.Score_e2,
            m.Horaire_depart,
            p.ID                    AS poule_id,
            p.Nom                   AS poule_nom,
            ph.ID                   AS phase_id,
            ph.Nom                  AS phase_nom,
            eq1.Nom                 AS equipe1_nom,
            eq2.Nom                 AS equipe2_nom,
            c1.Logo                 AS equipe1_logo,
            c2.Logo                 AS equipe2_logo,

            /* --- Transferts phase : origine équipe 1 --- */
            tp1.id_poule_origin     AS id_poule_origin1,
            tp1.classement_origin   AS classement_origin1,
            p1.Nom                  AS poule_origin_nom1,
            p1.Type                 AS poule_origin_type1,

            /* --- Transferts phase : origine équipe 2 --- */
            tp2.id_poule_origin     AS id_poule_origin2,
            tp2.classement_origin   AS classement_origin2,
            p2.Nom                  AS poule_origin_nom2,
            p2.Type                 AS poule_origin_type2

        FROM {$t_matchs} AS m
        LEFT JOIN {$t_poules}   AS p   ON m.Poules_ID     = p.ID
        LEFT JOIN {$t_phases}   AS ph  ON p.Phase_id      = ph.ID
        LEFT JOIN {$t_terrains} AS t   ON m.Terrains_id  = t.ID
        LEFT JOIN {$t_equipes}  AS eq1 ON m.Id_eq1        = eq1.ID
        LEFT JOIN {$t_equipes}  AS eq2 ON m.Id_eq2        = eq2.ID
        LEFT JOIN {$t_clubs}    AS c1  ON eq1.Clubs_id     = c1.ID
        LEFT JOIN {$t_clubs}    AS c2  ON eq2.Clubs_id     = c2.ID

        /* Transferts de phase pour origine des équipes */
        LEFT JOIN {$t_mtp}      AS mtp1
            ON mtp1.id_match      = m.ID
        LEFT JOIN {$t_tp}       AS tp1
            ON tp1.ID            = mtp1.id_transfert
        LEFT JOIN {$t_poules}   AS p1
            ON p1.ID             = tp1.id_poule_origin

        /* Second transfert (différent du premier) */
        LEFT JOIN {$t_mtp}      AS mtp2
            ON mtp2.id_match     = m.ID
           AND mtp2.id_transfert != mtp1.id_transfert
        LEFT JOIN {$t_tp}       AS tp2
            ON tp2.ID            = mtp2.id_transfert
        LEFT JOIN {$t_poules}   AS p2
            ON p2.ID             = tp2.id_poule_origin

        WHERE {$where_sql}
        ORDER BY
            ( m.Horaire_depart IS NULL ) ASC,
            m.Horaire_depart       ASC,
            t.Nom                  ASC
    ";

    // 5. Exécution sécurisée
    $matchs = $wpdb->get_results( $wpdb->prepare( $sql, ...$params ) );

    // 6. Retour JSON
    wp_send_json_success([
        'matchs' => $matchs,
        'count'  => count( $matchs ),
    ]);
}


add_action('wp_ajax_get_matchs_non_finalises', 'ajax_get_matchs_non_finalises');
add_action('wp_ajax_nopriv_get_matchs_non_finalises', 'ajax_get_matchs_non_finalises');

// 1. Modification de la fonction ajax_check_tournament_status()
function ajax_check_tournament_status() {
    global $wpdb;
    $now = current_time('mysql');
    $now_ts = strtotime($now);
    
    // Récupérer tous les tournois publiés
    $tournois = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}tournois WHERE publie = 1");
    
    $activeTournois = [];
    foreach ($tournois as $tournoi) {
        $start = strtotime($tournoi->Date_debut);
        $end   = strtotime($tournoi->Date_fin);
    
        // On considère actif si l'heure actuelle est entre 5 minutes avant le début et la fin du tournoi
        if ($now_ts >= $start - (7 * 24 * 60 * 60) && $now_ts < $end + (7 * 24 * 60 * 60)) {
            $activeTournois[] = $tournoi;
        }
    }
    
    $response = ['status' => 'no-active'];
    
    if (count($activeTournois) > 1) {
        // Nouvelle logique: retourner tous les tournois actifs pour permettre la sélection
        $response = [
            'status' => 'multiple-active',
            'tournois' => $activeTournois
        ];
    } elseif (count($activeTournois) === 1) {
        $tournoi = $activeTournois[0];
        $start_ts = strtotime($tournoi->Date_debut);
        $end_ts   = strtotime($tournoi->Date_fin);
    
        if ($now_ts < $start_ts) {
            $remaining_seconds = $start_ts - $now_ts;
            $time_remaining = sprintf(
                "%d jour(s) %d heure(s) %d minute(s)",
                floor($remaining_seconds / (60 * 60 * 24)),
                floor(($remaining_seconds % (60 * 60 * 24)) / (60 * 60)),
                floor(($remaining_seconds % (60 * 60)) / 60)
            );
            $response = [
                'status' => 'starting_soon',
                'time_remaining' => $time_remaining,
                'remaining_seconds' => $remaining_seconds,
                'tournoi' => $tournoi
            ];
        } elseif ($now_ts >= $start_ts && $now_ts <= $end_ts) {
            $response = [
                'status' => 'in_progress',
                'tournoi' => $tournoi
            ];
        }
        // Ajout de la condition pour considérer le tournoi comme "finished"
        elseif ($now_ts > $end_ts && $now_ts <= $end_ts + (7 * 24 * 60 * 60)) { // 7 jours au lieu de 4 heures
            $response = [
                'status' => 'finished',
                'message' => "Il a eu lieu du " .
                            date('d/m/Y H:i', $start_ts) . " au " . date('d/m/Y H:i', $end_ts),
                'tournoi' => $tournoi
            ];
        } else {
            // Au-delà de 7 jours après la fin, on considère qu'il n'y a pas de tournoi actif
            $response = [
                'status' => 'no-active'
            ];
        }
    }
    
    wp_send_json($response);
}
add_action('wp_ajax_check_tournament_status', 'ajax_check_tournament_status');
add_action('wp_ajax_nopriv_check_tournament_status', 'ajax_check_tournament_status');

// 2. Nouvelle fonction AJAX pour obtenir les détails d'un tournoi spécifique
add_action( 'wp_ajax_get_tournament_details',      'ajax_get_tournament_details' );
add_action( 'wp_ajax_nopriv_get_tournament_details','ajax_get_tournament_details' );

function ajax_get_tournament_details() {
    global $wpdb;
    $tournoi_id = isset($_POST['tournoi_id']) ? intval($_POST['tournoi_id']) : 0;
    
    if (!$tournoi_id) {
        wp_send_json_error('ID de tournoi non fourni');
        return;
    }
    
    $tournoi = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}tournois WHERE ID = %d AND publie = 1",
        $tournoi_id
    ));
    
    if (!$tournoi) {
        wp_send_json_error('Tournoi non trouvé');
        return;
    }
    
    $now = current_time('mysql');
    $now_ts = strtotime($now);
    $start_ts = strtotime($tournoi->Date_debut);
    $end_ts = strtotime($tournoi->Date_fin);
    
    $response = [];
    
    if ($now_ts < $start_ts) {
        $remaining_seconds = $start_ts - $now_ts;
        $time_remaining = sprintf(
            "%d jour(s) %d heure(s) %d minute(s)",
            floor($remaining_seconds / (60 * 60 * 24)),
            floor(($remaining_seconds % (60 * 60 * 24)) / (60 * 60)),
            floor(($remaining_seconds % (60 * 60)) / 60)
        );
        $response = [
            'status' => 'starting_soon',
            'time_remaining' => $time_remaining,
            'remaining_seconds' => $remaining_seconds,
            'tournoi' => $tournoi
        ];
    } elseif ($now_ts >= $start_ts && $now_ts <= $end_ts) {
        $response = [
            'status' => 'in_progress',
            'tournoi' => $tournoi
        ];
    } elseif ($now_ts > $end_ts && $now_ts <= $end_ts + (7 * 24 * 60 * 60)) { // 7 jours au lieu de 4 heures
        $response = [
            'status' => 'finished',
            'message' => "Le tournoi \"{$tournoi->Nom}\" est terminé. Il a eu lieu du " .
                        date('d/m/Y H:i', $start_ts) . " au " . date('d/m/Y H:i', $end_ts),
            'tournoi' => $tournoi
        ];
    } else {
        $response = [
            'status' => 'not_active',
            'tournoi' => $tournoi
        ];
    }
    
    wp_send_json_success($response);
}


add_action('wp_ajax_get_server_time', 'hoplacup_get_server_time');
add_action('wp_ajax_nopriv_get_server_time', 'hoplacup_get_server_time'); 

function hoplacup_get_server_time() {
    global $wpdb;

    date_default_timezone_set("Europe/Paris");

    $simulation = $wpdb->get_var("SELECT option_value
                                    FROM {$wpdb->prefix}options
                                    WHERE option_name = 'hoplacup_plugin_enable_date_simulation'");

    if ($simulation != 'on') {
        $datetime = current_time('mysql'); // Ex: "2025-04-10 15:32:00"
    } else {
        $day = $wpdb->get_var("SELECT option_value
                                    FROM {$wpdb->prefix}options
                                    WHERE option_name = 'hoplacup_plugin_simulation_day'");

        $time = $wpdb->get_var("SELECT option_value
                                    FROM {$wpdb->prefix}options
                                    WHERE option_name = 'hoplacup_plugin_simulation_time'");

        if (!$day || !$time) {
            wp_send_json_error("Les options de simulation ne sont pas définies.");
        }

        // Format simulé : yyyy-mm-dd HH:ii:ss
        $today = current_time('Y-m-d');
        $hour = substr($time, 0, 2);
        $minute = substr($time, 2, 2);
        $datetime = "$today $hour:$minute:00";
    }

    wp_send_json_success([
        'datetime' => $datetime,
    ]);
}


/**
 * Fonction AJAX pour récupérer les phases et poules associées
 * pour un tournoi actif identifié par son ID.
 *
 * Le statut de chaque phase est défini comme suit :
 *   - active: l’heure actuelle est comprise entre Date_debut et Date_fin
 *   - semi-active: l’heure actuelle est avant Date_debut, mais dans le délai d'affichage 
 *                   (moins de 'Afficher_avant_minutes' minutes avant le début)
 *   - inactive: la phase n’est ni active ni semi-active.
 *
 * La fonction attend un paramètre POST 'tournoi_id' (l'ID du tournoi actif).
 */
function ajax_get_phases_details_tournament() {
    global $wpdb;
    
    $tournoi_id = intval($_POST['tournoi_id']);
    
    // Récupérer le tournoi actif
    $tournoi = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}tournois WHERE ID = %d AND publie = 1",
        $tournoi_id
    ));
    
    // Récupérer l'heure actuelle
    $now = current_time('mysql');
    $now_ts = strtotime($now);
    
    // Récupérer les phases du tournoi, triées par date de début
    $phases = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}phases WHERE Tournoi_id = %d ORDER BY Date_debut ASC",
        $tournoi->ID
    ));
    
    $result_phases = [];
    
    foreach ($phases as $phase) {
        $phase_start_ts = strtotime($phase->Date_debut);
        $phase_end_ts   = strtotime($phase->Date_fin);
        $phase_status   = '';
        
        // Déterminer le statut de la phase
        if ($now_ts >= $phase_start_ts && $now_ts < $phase_end_ts) {
            $phase_status = 'active';
        } elseif ($now_ts < $phase_start_ts) {
            if (!empty($phase->Afficher_avant_minutes) 
                && ($phase_start_ts - $now_ts) <= ($phase->Afficher_avant_minutes * 60)) {
                $phase_status = 'semi-active';
            } else {
                $phase_status = 'inactive';
            }
        } else {
            $phase_status = 'inactive';
        }
        
        // Récupérer les poules associées à la phase pour les phases actives ou semi-actives
        $phase_poules = [];
        if (in_array($phase_status, ['active', 'semi-active'])) {
            $poules = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}poules WHERE Phase_id = %d AND Tournoi_id = %d",
                $phase->ID, $tournoi->ID
            ));
            if ($poules) {
                foreach ($poules as $poule) {
                    // Ici, on ne récupère pas encore les matchs.
                    // Le client pourra appeler une seconde fonction AJAX pour charger les matchs
                    $phase_poules[] = $poule;
                }
            }
        }
        
        $result_phases[] = [
            'ID'                    => $phase->ID,
            'Nom'                   => $phase->Nom,
            'Date_debut'            => $phase->Date_debut,
            'Date_fin'              => $phase->Date_fin,
            'Afficher_avant_minutes'=> $phase->Afficher_avant_minutes,
            'Type'                  => $phase->Type,
            'status'                => $phase_status,
            'poules'                => in_array($phase_status, ['active', 'semi-active']) ? $phase_poules : null,
            'now'                  => $now,
            'now_ts'               => $now_ts,
        ];
    }
    
    $response = [
        'tournoi' => $tournoi,
        'phases'  => $result_phases,
    ];
    
    wp_send_json_success($response);
}

// BOTH hooks use the exact same action name
add_action('wp_ajax_get_phases_details_tournament',      'ajax_get_phases_details_tournament');
add_action('wp_ajax_nopriv_get_phases_details_tournament','ajax_get_phases_details_tournament');




/**
 * Fonction AJAX pour récupérer le classement d'une poule enrichi des statistiques,
 * strictement ordonné par la position (pe.Classement).
 */
function ajax_get_classement_by_poule() {
    global $wpdb;
    
    // Vérifier que l'ID de la poule est présent dans le POST
    if ( empty($_POST['poule_id']) ) {
        wp_send_json_error("L'ID de la poule n'est pas fourni.");
        exit;
    }
    
    // Sécuriser et convertir l'ID en entier
    $poule_id = intval($_POST['poule_id']);
    
    // Requête SQL : on récupère les stats de chaque équipe dans la poule,
    // puis on trie UNIQUEMENT par la colonne pe.Classement (ordre ASC).
    $classement = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT 
                pe.Classement,
                pe.Equipes_ID,
                e.Nom AS Nom_Equipe,
                e.Clubs_id,
                cl.Logo AS Logo_Club,
                COUNT(
                    DISTINCT CASE 
                        WHEN m.Score_e1 IS NOT NULL 
                         AND m.Score_e2 IS NOT NULL 
                        THEN m.ID 
                    END
                ) AS matchs_joues,
                COALESCE(
                    SUM(
                        CASE 
                            WHEN m.Id_eq1 = e.ID THEN m.Score_e1 
                            WHEN m.Id_eq2 = e.ID THEN m.Score_e2 
                            ELSE 0 
                        END
                    ), 
                    0
                ) AS buts_marques,
                COALESCE(
                    SUM(
                        CASE 
                            WHEN m.Id_eq1 = e.ID THEN m.Score_e2 
                            WHEN m.Id_eq2 = e.ID THEN m.Score_e1 
                            ELSE 0 
                        END
                    ), 
                    0
                ) AS buts_encaisses,
                COALESCE(
                    SUM(
                        CASE 
                            WHEN m.Score_e1 > m.Score_e2 AND m.Id_eq1 = e.ID THEN 3
                            WHEN m.Score_e2 > m.Score_e1 AND m.Id_eq2 = e.ID THEN 3
                            WHEN m.Score_e1 = m.Score_e2 THEN 1
                            ELSE 0
                        END
                    ), 
                    0
                ) AS points,
                (
                    COALESCE(
                        SUM(
                            CASE 
                                WHEN m.Id_eq1 = e.ID THEN m.Score_e1 
                                WHEN m.Id_eq2 = e.ID THEN m.Score_e2 
                                ELSE 0 
                            END
                        ), 
                        0
                    )
                    -
                    COALESCE(
                        SUM(
                            CASE 
                                WHEN m.Id_eq1 = e.ID THEN m.Score_e2 
                                WHEN m.Id_eq2 = e.ID THEN m.Score_e1 
                                ELSE 0 
                            END
                        ), 
                        0
                    )
                ) AS goal_average
            FROM {$wpdb->prefix}poules_equipes AS pe
            LEFT JOIN {$wpdb->prefix}equipes AS e 
                ON pe.Equipes_ID = e.ID
            LEFT JOIN {$wpdb->prefix}clubs AS cl 
                ON e.Clubs_id = cl.ID
            LEFT JOIN {$wpdb->prefix}matchs AS m 
                ON (e.ID = m.Id_eq1 OR e.ID = m.Id_eq2) 
               AND m.Poules_ID = pe.Poules_ID
            WHERE pe.Poules_ID = %d
            GROUP BY 
                pe.Equipes_ID,
                pe.Classement,
                e.Nom,
                e.Clubs_id,
                cl.Logo
            ORDER BY pe.Classement ASC
            ",
            $poule_id
        )
    );
    
    // Retourner le résultat sous forme de JSON
    wp_send_json_success(['classement' => $classement]);
}

// Déclarer les hooks AJAX pour utilisateurs connectés et non-connectés
add_action('wp_ajax_get_classement_by_poule', 'ajax_get_classement_by_poule');
add_action('wp_ajax_nopriv_get_classement_by_poule', 'ajax_get_classement_by_poule');



function get_matchs_ajax_callback() {
    // TODO : Vérifier le nonce pour la sécurité
    
    $id_tournoi = isset($_POST['id_tournoi'])   ? intval($_POST['id_tournoi'])   : 0;
    $jour_num    = isset($_POST['jour_num'])    ? intval($_POST['jour_num'])      : 0;
    
    if (! $id_tournoi || ! $jour_num) {
        wp_send_json_error(['message' => 'Paramètres invalides']);
        wp_die();
    }

    global $wpdb;
    $M = $wpdb->prefix . 'matchs';
    $T = $wpdb->prefix . 'terrains';
    $E = $wpdb->prefix . 'equipes';
    $C = $wpdb->prefix . 'clubs';
    $P = $wpdb->prefix . 'poules';
    $PH= $wpdb->prefix . 'phases';

    // On rejoint directement la table poules (P) et phases (PH)
    $sql = $wpdb->prepare(
        "
        SELECT 
            m.ID,
            t.Nom                                  AS Terrain_Nom,
            m.Id_eq1,
            m.Id_eq2,
            m.Score_e1,
            m.Score_e2,
            m.Horaire_depart,
            m.Poules_ID,
            p.Nom                                  AS Poule_Nom,
            p.Phase_id                             AS Phase_id,
            ph.Nom                                 AS Phase_nom,
            ph.Type                                AS Phase_type,
            (CASE WHEN ph.Type = 'playoff' THEN 1 ELSE 0 END) AS is_playoff,
            e1.Nom                                 AS Nom_Equipe1,
            e2.Nom                                 AS Nom_Equipe2,
            c1.Logo                                AS Logo_Club1,
            c2.Logo                                AS Logo_Club2
        FROM {$M} AS m
        LEFT JOIN {$T}  AS t  ON m.Terrains_id = t.ID
        LEFT JOIN {$P}  AS p  ON m.Poules_ID    = p.ID
        LEFT JOIN {$PH} AS ph ON p.Phase_id     = ph.ID
        LEFT JOIN {$E}  AS e1 ON m.Id_eq1       = e1.ID
        LEFT JOIN {$E}  AS e2 ON m.Id_eq2       = e2.ID
        LEFT JOIN {$C}  AS c1 ON e1.Clubs_id    = c1.ID
        LEFT JOIN {$C}  AS c2 ON e2.Clubs_id    = c2.ID
        WHERE p.Tournoi_id = %d
        AND DAY(m.Horaire_depart) = %d
        ORDER BY m.Horaire_depart ASC, t.Nom ASC
        ",
        $id_tournoi,
        $jour_num
    );

    $matchs = $wpdb->get_results($sql);

    wp_send_json_success([
        'matchs'     => $matchs,
        'tournoi_id' => $id_tournoi,
        'jour_num'   => $jour_num
    ]);
    wp_die();
}

// Enregistrer la fonction AJAX pour les utilisateurs connectés et non connectés
add_action('wp_ajax_get_matchs_ajax', 'get_matchs_ajax_callback');
add_action('wp_ajax_nopriv_get_matchs_ajax', 'get_matchs_ajax_callback');

// Fonction pour ajouter les scripts dans le footer
function add_programme_matchs_scripts() {
    ?>
    <script>
    // Fonction pour animer les transitions entre les jours
    function animateMatchContainerTransition() {
        jQuery(document).ready(function($) {
            $('#jour').on('change', function() {
                $('#matches-container').addClass('loading');
                
                setTimeout(function() {
                    $('#matches-container').removeClass('loading');
                }, 500);
            });
        });
    }
    
    // Exécuter l'animation au chargement de la page
    document.addEventListener('DOMContentLoaded', animateMatchContainerTransition);
    </script>
    <?php
}

add_action('wp_footer', 'add_programme_matchs_scripts');


/**
 * Fonction AJAX pour récupérer les matchs associés à une poule.
 *
 * La fonction attend un paramètre POST 'poule_id' (l'ID de la poule concernée).
 */
function ajax_get_matchs_by_poule() {
    global $wpdb;
    
    // Vérifier la présence de l'ID de la poule
    if (empty($_POST['poule_id'])) {
        wp_send_json_error("L'ID de la poule n'est pas fourni.");
        exit;
    }
    $poule_id = intval($_POST['poule_id']);
    
    // Ici, définissez ou récupérez les noms de vos tables additionnelles
    // Par exemple, si elles ne sont pas déjà définies globalement, vous pouvez les définir ici :
    $table_terrains = $wpdb->prefix . 'terrains';
    $table_equipes  = $wpdb->prefix . 'equipes';
    $table_clubs    = $wpdb->prefix . 'clubs';
    
    // Requête pour récupérer les matchs avec les jointures nécessaires
    $matchs = $wpdb->get_results($wpdb->prepare(
        "SELECT m.ID, t.Nom AS Terrain_Nom, m.Id_eq1, m.Id_eq2, m.Score_e1, m.Score_e2, 
                m.Horaire_depart, m.Poules_ID, e1.Nom AS Nom_Equipe1, e2.Nom AS Nom_Equipe2, 
                c1.Logo AS Logo_Club1, c2.Logo AS Logo_Club2,
                tp1.classement_origin AS classement_origin1, p_origin1.Nom AS poule_origin_nom1,
                tp2.classement_origin AS classement_origin2, p_origin2.Nom AS poule_origin_nom2
         FROM {$wpdb->prefix}matchs AS m 
         LEFT JOIN $table_terrains AS t ON m.Terrains_id = t.ID
         LEFT JOIN $table_equipes AS e1 ON m.Id_eq1 = e1.ID
         LEFT JOIN $table_equipes AS e2 ON m.Id_eq2 = e2.ID
         LEFT JOIN $table_clubs AS c1 ON e1.Clubs_id = c1.ID
         LEFT JOIN $table_clubs AS c2 ON e2.Clubs_id = c2.ID
         LEFT JOIN {$wpdb->prefix}matchs_transferts_phases AS mtp1 ON mtp1.id_match = m.ID
         LEFT JOIN {$wpdb->prefix}transferts_phases AS tp1 ON mtp1.id_transfert = tp1.ID
         LEFT JOIN {$wpdb->prefix}poules AS p_origin1 ON tp1.id_poule_origin = p_origin1.ID
         LEFT JOIN {$wpdb->prefix}matchs_transferts_phases AS mtp2 ON mtp2.id_match = m.ID 
            AND mtp2.id_transfert != tp1.ID
         LEFT JOIN {$wpdb->prefix}transferts_phases AS tp2 ON mtp2.id_transfert = tp2.ID
         LEFT JOIN {$wpdb->prefix}poules AS p_origin2 ON tp2.id_poule_origin = p_origin2.ID
         WHERE m.Poules_ID = %d
         GROUP BY m.ID
         ORDER BY m.Horaire_depart ASC, t.Nom ASC",
        $poule_id
    ));
    
    wp_send_json_success(['matchs' => $matchs]);
}

add_action('wp_ajax_get_matchs_by_poule', 'ajax_get_matchs_by_poule');
add_action('wp_ajax_nopriv_get_matchs_by_poule', 'ajax_get_matchs_by_poule');


add_action('wp_ajax_get_classement_par_poule', 'get_classement_par_poule');
add_action('wp_ajax_nopriv_get_classement_par_poule', 'get_classement_par_poule');

function get_classement_par_poule() {
    global $wpdb;

    $tournoi_id = intval($_GET['tournoi_id']);

    // Récupérer les poules du tournoi
    $poules = $wpdb->get_results($wpdb->prepare(
        "SELECT ID, Nom FROM {$wpdb->prefix}poules WHERE Tournoi_id = %d",
        $tournoi_id
    ));

    $classements = [];

    foreach ($poules as $poule) {
        $poule_id = $poule->ID;

        $resultats = $wpdb->get_results($wpdb->prepare(
            "
            SELECT 
                pe.Classement,
                pe.Equipes_ID,
                e.Nom AS Nom_Equipe,
                e.Clubs_id,
                cl.Logo AS Logo_Club,

                COUNT(DISTINCT CASE WHEN m.Score_e1 IS NOT NULL AND m.Score_e2 IS NOT NULL THEN m.ID END) AS MJ,

                COALESCE(SUM(
                    CASE 
                        WHEN m.Id_eq1 = e.ID THEN m.Score_e1 
                        WHEN m.Id_eq2 = e.ID THEN m.Score_e2 
                        ELSE 0 
                    END
                ), 0) AS BM,

                COALESCE(SUM(
                    CASE 
                        WHEN m.Id_eq1 = e.ID THEN m.Score_e2 
                        WHEN m.Id_eq2 = e.ID THEN m.Score_e1 
                        ELSE 0 
                    END
                ), 0) AS BE,

                COALESCE(SUM(
                    CASE 
                        WHEN m.Score_e1 > m.Score_e2 AND m.Id_eq1 = e.ID THEN 3
                        WHEN m.Score_e2 > m.Score_e1 AND m.Id_eq2 = e.ID THEN 3
                        WHEN m.Score_e1 = m.Score_e2 THEN 1
                        ELSE 0
                    END
                ), 0) AS points,

                (
                    COALESCE(SUM(
                        CASE 
                            WHEN m.Id_eq1 = e.ID THEN m.Score_e1 
                            WHEN m.Id_eq2 = e.ID THEN m.Score_e2 
                            ELSE 0 
                        END
                    ), 0) - 
                    COALESCE(SUM(
                        CASE 
                            WHEN m.Id_eq1 = e.ID THEN m.Score_e2 
                            WHEN m.Id_eq2 = e.ID THEN m.Score_e1 
                            ELSE 0 
                        END
                    ), 0)
                ) AS goal_average

            FROM {$wpdb->prefix}poules_equipes AS pe
            LEFT JOIN {$wpdb->prefix}equipes AS e ON pe.Equipes_ID = e.ID
            LEFT JOIN {$wpdb->prefix}clubs AS cl ON e.Clubs_id = cl.ID
            LEFT JOIN {$wpdb->prefix}matchs AS m ON (e.ID = m.Id_eq1 OR e.ID = m.Id_eq2) AND m.Poules_ID = pe.Poules_ID
            WHERE pe.Poules_ID = %d
            GROUP BY pe.Equipes_ID, pe.Classement, e.Nom, e.Clubs_id, cl.Logo
            ORDER BY pe.Classement ASC, points DESC
            ",
            $poule_id
        ));

        $classements[] = [
            'poule_nom' => $poule->Nom,
            'equipes' => $resultats
        ];
    }

    wp_send_json_success(['classements' => $classements]);
}


add_action('wp_ajax_ajax_get_upcoming_matchs', 'ajax_get_upcoming_matchs');
add_action('wp_ajax_nopriv_ajax_get_upcoming_matchs', 'ajax_get_upcoming_matchs');

function ajax_get_upcoming_matchs() {
    // Vérification de l'ID tournoi
    if ( empty($_POST['tournoi_id']) ) {
        wp_send_json_error('ID de tournoi manquant');
    }
    $tournoi_id = intval( $_POST['tournoi_id'] );
    global $wpdb;
    $p = $wpdb->prefix;

    // Préparation des noms de tables
    $matchs_table                  = "{$p}matchs";
    $equipes_table                 = "{$p}equipes";
    $club_table                    = "{$p}clubs";
    $terrains_table                = "{$p}terrains";
    $poules_table                  = "{$p}poules";
    $matchs_transferts_phases      = "{$p}matchs_transferts_phases";
    $transferts_phases             = "{$p}transferts_phases";
    $phase_table                   = "{$p}phases";
    $fairplay_table                = "{$p}fairplay";

    // Requête : on sélectionne tous les matchs dont au moins un score est NULL (non-joué)
    // On joint équipes, terrains, poules, transferts/phases, fairplay, clubs
    // On trie par terrain puis par date/heure
    $sql = "
        SELECT
            m.ID                        AS id,
            m.Score_e1                  AS score_eq1,
            m.Score_e2                  AS score_eq2,
            COALESCE(f1.Points_Fairplay, 0) AS fairplay_e1,
            COALESCE(f2.Points_Fairplay, 0) AS fairplay_e2,
            eq1.Nom                     AS equipe1,
            eq1.ID                      AS id_equipe1,
            club1.Logo                  AS logo1,
            eq2.Nom                     AS equipe2,
            eq2.ID                      AS id_equipe2,
            club2.Logo                  AS logo2,
            t.Nom                       AS terrain,
            t.ID                        AS terrainId,
            p.Nom                       AS poule,
            p.ID                        AS poule_id,
            p.Tournoi_id                AS tournoi_id,
            p.Valide                    AS valide,
            p.Type                      AS Type,
            m.Horaire_depart            AS horaire_depart,
            tp1.id_poule_origin         AS id_poule_origin1,
            tp1.id_poule_destination    AS id_poule_destination1,
            tp1.classement_origin       AS classement_origin1,
            p_origin1.Nom               AS poule_origin_nom1,
            tp2.id_poule_origin         AS id_poule_origin2,
            tp2.id_poule_destination    AS id_poule_destination2,
            tp2.classement_origin       AS classement_origin2,
            p_origin2.Nom               AS poule_origin_nom2,
            m.Temps                     AS temps,
            phase.Nom                   AS nom_phase,
            (phase.Type = 'playoff')    AS is_playoff
        FROM {$matchs_table} AS m
        LEFT JOIN {$equipes_table}    AS eq1  ON m.Id_eq1 = eq1.ID
        LEFT JOIN {$fairplay_table}   AS f1   ON f1.equipe_ID = eq1.ID 
                                               AND f1.Tournoi_ID = %d 
                                               AND f1.Match_ID = m.ID
        LEFT JOIN {$club_table}       AS club1 ON eq1.Clubs_id = club1.ID
        LEFT JOIN {$equipes_table}    AS eq2  ON m.Id_eq2 = eq2.ID
        LEFT JOIN {$fairplay_table}   AS f2   ON f2.equipe_ID = eq2.ID 
                                               AND f2.Tournoi_ID = %d 
                                               AND f2.Match_ID = m.ID
        LEFT JOIN {$club_table}       AS club2 ON eq2.Clubs_id = club2.ID
        LEFT JOIN {$terrains_table}   AS t    ON m.Terrains_id = t.ID
        JOIN  {$poules_table}         AS p    ON m.Poules_ID = p.ID
        LEFT JOIN {$matchs_transferts_phases} AS mtp1 
                                               ON mtp1.id_match = m.ID
        LEFT JOIN {$transferts_phases}       AS tp1  
                                               ON tp1.ID = mtp1.id_transfert
        LEFT JOIN {$poules_table}            AS p_origin1 
                                               ON p_origin1.ID = tp1.id_poule_origin
        LEFT JOIN {$matchs_transferts_phases} AS mtp2 
                                               ON mtp2.id_match = m.ID 
                                              AND mtp2.id_transfert <> mtp1.id_transfert
        LEFT JOIN {$transferts_phases}       AS tp2  
                                               ON tp2.ID = mtp2.id_transfert
        LEFT JOIN {$poules_table}            AS p_origin2 
                                               ON p_origin2.ID = tp2.id_poule_origin
        LEFT JOIN {$phase_table}             AS phase
                                               ON phase.ID = p.Phase_id
        WHERE p.Tournoi_id = %d
          AND (m.Score_e1 IS NULL OR m.Score_e2 IS NULL)
        GROUP BY m.ID, phase.Nom
        ORDER BY 
            CASE 
                WHEN terrain IS NULL THEN 2
                ELSE 1 
            END,
            terrain ASC,
            horaire_depart ASC
    ";

    // On prépare en injectant 3 fois l'ID du tournoi pour f1, f2 et la condition p.Tournoi_id
    $prepared = $wpdb->prepare($sql, $tournoi_id, $tournoi_id, $tournoi_id);
    $matchs = $wpdb->get_results($prepared, ARRAY_A);

    if ( $matchs === null ) {
        wp_send_json_error('Erreur de requête SQL');
    }

    wp_send_json_success([ 'matchs' => $matchs ]);
}


function ajax_update_playoff_phase() {
    global $wpdb;
    
    $phaseId = isset($_POST['phaseId']) ? intval($_POST['phaseId']) : null;
    $isPlayoff = isset($_POST['playoff']) && $_POST['playoff'] == 1 ? 'playoff' : null;
    
    if ($phaseId) {
        $table_phase = $wpdb->prefix . 'phases';
        
        $result = $wpdb->update(
            $table_phase,
            array('Type' => $isPlayoff),
            array('id' => $phaseId),
            array('%s'),
            array('%d')
        );
        
        if ($result !== false) {
            wp_send_json_success('Phase mise à jour avec succès');
        } else {
            wp_send_json_error('Erreur lors de la mise à jour de la phase');
        }
    } else {
        wp_send_json_error('ID de phase non valide');
    }
    
    wp_die(); // Terminer la requête AJAX proprement
}

// Enregistrer les hooks pour AJAX avec le nom correct de la fonction
add_action('wp_ajax_update_phase_ajax', 'ajax_update_playoff_phase');
add_action('wp_ajax_nopriv_update_phase_ajax', 'ajax_update_playoff_phase');



/**
 * Retourne en JSON le classement (et met à jour le display_mode en base)
 */
function ajax_get_classement_tournoi() {
    global $wpdb;

    // 1) Récupère et valide
    if ( empty( $_POST['tournoi_id'] ) ) {
        wp_send_json_error( 'Missing tournoi_id' );
    }
    $tournoi_id    = intval( $_POST['tournoi_id'] );
    $mode_post     = sanitize_text_field( $_POST['display_mode'] ?? 'cup' );
    $display_mode  = in_array( $mode_post, [ 'cup', 'general' ], true ) 
                   ? $mode_post 
                   : 'cup';

    // 2) Vérifier si des poules de classement sont validées
    $has_poules_classement = has_poules_classement($tournoi_id);
    
    // 3) Génère le classement final ou partiel
    if ( ! function_exists( 'generer_classement_final' ) ) {
        wp_send_json_error( 'Missing fonction generer_classement_final()' );
    }
    try {
        $tournoi_finalise = is_tournoi_finalise($tournoi_id);
        
        // MODIFICATION: Si pas de poules de classement, pas de classement final
        if (!$has_poules_classement) {
            wp_send_json_success([
                'classement_final' => [],
                'display_mode' => $display_mode,
                'tournoi_finalise' => false,
                'classement_partiel' => false,
                'poules_en_attente' => []
            ]);
            return;
        }
        
        $classement_general = generer_classement_final($tournoi_id);
        $poules_en_attente = get_poules_en_attente($tournoi_id);
    } catch ( \Throwable $e ) {
        wp_send_json_error( 'Erreur interne : ' . $e->getMessage() );
    }

    // 4) Prépare la réponse de base
    $result = [
        'classement_final'   => $classement_general,
        'display_mode'       => $display_mode,
        'tournoi_finalise'   => $tournoi_finalise,
        'classement_partiel' => $has_poules_classement && !$tournoi_finalise,
        'poules_en_attente'  => $poules_en_attente
    ];

    // 5) En mode "cup", on découpe en 3 groupes et on gère les positions pour les équipes en attente
    if ( $display_mode === 'cup' && ($tournoi_finalise || $has_poules_classement) ) {
        // Filtrer les équipes avec position 0 ou non classées
        $classement_valide = array_filter($classement_general, function($item) {
            return $item['position'] > 0 || $item['etat'] !== 'en_attente_classement';
        });
        
        // Filtrer et trier par position (avec un traitement spécial pour les équipes en attente)
        usort($classement_valide, function($a, $b) {
            // Si une équipe a une position à 0, utiliser sa position_estimee ou une valeur très grande
            $pos_a = ($a['position'] > 0) ? $a['position'] : ($a['position_estimee'] ?? 999);
            $pos_b = ($b['position'] > 0) ? $b['position'] : ($b['position_estimee'] ?? 999);
            return $pos_a <=> $pos_b;
        });
        
        $total = count($classement_valide);
        if ($total === 0) {
            // Si aucune équipe valide, ne rien afficher dans les cups
            $result['classement_hopla_table'] = [];
            $result['classement_castor_table'] = [];
            $result['classement_hamster_table'] = [];
        } else {
            // Répartition en 3 groupes
            $base = intdiv($total, 3);
            $remainder = $total % 3;

            // Détermine la taille de chaque slice
            $sizes = array_fill(0, 3, $base);
            for ($i = 0; $i < $remainder; $i++) {
                $sizes[$i]++;
            }

            // Découpage en 3 cups
            $offset = 0;
            $cup_names = ['classement_hopla_table', 'classement_castor_table', 'classement_hamster_table'];
            
            foreach ($sizes as $idx => $size) {
                if ($size === 0) {
                    $result[$cup_names[$idx]] = [];
                    continue;
                }
                
                // Extraire la tranche
                $slice = array_slice($classement_valide, $offset, $size);
                
                // Recalculer les positions dans chaque cup
                foreach ($slice as $localRank => &$entry) {
                    $entry['position_cup'] = $localRank + 1;
                    $entry['position_general'] = $offset + $localRank + 1;
                }
                unset($entry);
                
                // Assigner à la bonne cup
                $result[$cup_names[$idx]] = $slice;
                
                $offset += $size;
            }
        }
    }

    wp_send_json_success($result);
}
add_action( 'wp_ajax_ajax_get_classement_tournoi',      'ajax_get_classement_tournoi' );
add_action( 'wp_ajax_nopriv_ajax_get_classement_tournoi','ajax_get_classement_tournoi' );


/**
 * Récupère les poules de classement en attente (matches non joués)
 * 
 * @param int $tournoi_id
 * @return array Liste des plages de positions en attente au format "1-2", "3-4", etc.
 */
function get_poules_en_attente($tournoi_id) {
    global $wpdb;
    
    // Récupérer les poules de classement
    $poules = $wpdb->get_results($wpdb->prepare(
        "SELECT ID, Nom, Type
         FROM {$wpdb->prefix}poules
         WHERE Tournoi_id = %d
           AND (Type = 'Classement' OR Nom REGEXP '^\([0-9]+/[0-9]+\)$')",
        $tournoi_id
    ));
    
    $poules_en_attente = array();
    
    foreach ($poules as $poule) {
        // Vérifier si cette poule a des matches non joués
        $matches_pending = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*)
             FROM {$wpdb->prefix}matchs
             WHERE Poules_ID = %d
               AND (Score_e1 IS NULL OR Score_e2 IS NULL)",
            $poule->ID
        ));
        
        // Si des matches sont en attente et qu'il s'agit d'une poule de classement
        if ($matches_pending > 0) {
            // Extraire la plage de classement depuis le nom de la poule
            $plage = extraire_plage_classement($poule->Nom);
            if ($plage) {
                $poules_en_attente[] = $plage;
            }
        }
    }
    
    return $poules_en_attente;
}

/**
 * Vérifie si un tournoi est finalisé (a tous les matchs de classement joués)
 */
function is_tournoi_finalise($tournoi_id) {
    global $wpdb;
    
    // Vérifie s'il existe des poules de type "Classement" ou avec un nom de format (X/Y)
    $poules_classement = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*)
         FROM {$wpdb->prefix}poules
         WHERE Tournoi_id = %d
           AND Valide = 1
           AND (Type = 'Classement' OR Nom REGEXP '^\([0-9]+/[0-9]+\)$')",
        $tournoi_id
    ));
    
    // Si pas de poules de classement, le tournoi n'est pas finalisé
    if ($poules_classement == 0) {
        return false;
    }
    
    // Vérifier si tous les matches de classement sont joués
    $matches_non_joues = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*)
         FROM {$wpdb->prefix}matchs m
         JOIN {$wpdb->prefix}poules p ON m.Poules_ID = p.ID
         WHERE p.Tournoi_id = %d
           AND p.Valide = 1
           AND (p.Type = 'Classement' OR p.Nom REGEXP '^\([0-9]+/[0-9]+\)$')
           AND (m.Score_e1 IS NULL OR m.Score_e2 IS NULL)",
        $tournoi_id
    ));
    
    // Le tournoi est finalisé seulement si tous les matches sont joués
    return $matches_non_joues == 0;
}

/**
 * Vérifie si un tournoi a au moins une poule de classement validée
 */
function has_poules_classement($tournoi_id) {
    global $wpdb;
    
    // Vérifie s'il existe au moins une poule de classement validée
    $poules_classement = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*)
         FROM {$wpdb->prefix}poules
         WHERE Tournoi_id = %d
           AND Valide = 1
           AND (Type = 'Classement' OR Nom REGEXP '^\([0-9]+/[0-9]+\)$')",
        $tournoi_id
    ));
    
    return $poules_classement > 0;
}

/*--------------------------------------------------------------------------------------
 *                    FONCTIONS DE GÉNÉRATION DU CLASSEMENT
 *-------------------------------------------------------------------------------------*/

/**
 * Génère le classement final du tournoi
 *
 * @param int $tournoi_id
 * @return array
 */
function generer_classement_final($tournoi_id) {
    global $wpdb;

    // 1) Phases
    $phases = $wpdb->get_results($wpdb->prepare(
        "SELECT ID, Nom, Type
         FROM {$wpdb->prefix}phases
         WHERE Tournoi_id = %d
         ORDER BY CAST(Nom AS UNSIGNED)",
        $tournoi_id
    ));

    // 2) Points config
    $pts = $wpdb->get_row($wpdb->prepare(
        "SELECT Points_Victoire, Points_Égalité, Points_Défaite
         FROM {$wpdb->prefix}points
         WHERE Tournoi_ID = %d",
        $tournoi_id
    ));
    $pv = $pts->Points_Victoire ?? 3;
    $pe = $pts->Points_Égalité ?? 1;
    $pd = $pts->Points_Défaite ?? 0;

    // 3) Équipes + init stats
    $equipes = $wpdb->get_results($wpdb->prepare(
        "SELECT DISTINCT 
            e.ID AS equipe_id,
            e.Nom AS equipe_nom,
            d.Division AS division_nom,
            c.Nom AS club_nom,
            c.Logo AS club_logo
         FROM {$wpdb->prefix}equipes e
         LEFT JOIN {$wpdb->prefix}divisions d ON e.Divisions_id = d.ID
         LEFT JOIN {$wpdb->prefix}clubs c ON e.Clubs_id = c.ID
         JOIN {$wpdb->prefix}poules_equipes pe ON pe.Equipes_ID = e.ID
         JOIN {$wpdb->prefix}poules p ON pe.Poules_ID = p.ID
         WHERE p.Tournoi_id = %d",
        $tournoi_id
    ));
    $stats_glob = [];
    foreach ($equipes as $e) {
        $stats_glob[$e->equipe_id] = [
            'id' => $e->equipe_id,
            'nom' => $e->equipe_nom,
            'division' => $e->division_nom,
            'club_nom' => $e->club_nom,
            'club_logo' => $e->club_logo,
            'matchs_joues' => 0,
            'points' => 0,
            'buts_marques' => 0,
            'buts_encaisses' => 0,
            'goal_average' => 0,
            'position' => 0,
            'resultats' => [],
            'victoires' => 0,
            'defaites' => 0,
            'nuls' => 0,
            'etat' => 'classé',
        ];
    }

    // 4) Traite chaque phase
    $res = ['poules_regulieres' => [], 'poules_classement' => []];
    foreach ($phases as $phase) {
        process_phase($phase, $tournoi_id, $pv, $pe, $pd, $res, $stats_glob);
    }
    
    // 5) Identifier les équipes en attente de match de classement
    marquer_equipes_en_attente($tournoi_id, $stats_glob);

    // 6) Retourne le classement
    return generer_classement($res, $stats_glob);
}

/**
 * Marque les équipes qui sont en attente de matchs de classement
 */
function marquer_equipes_en_attente($tournoi_id, &$stats_glob) {
    global $wpdb;
    
    // Récupérer les équipes impliquées dans des matches de classement non joués
    $equipes_en_attente = $wpdb->get_results($wpdb->prepare(
        "SELECT DISTINCT 
            CASE WHEN m.Score_e1 IS NULL OR m.Score_e2 IS NULL THEN 
                IF(m.Score_e1 IS NULL AND m.Score_e2 IS NULL, 
                   CONCAT(m.Id_eq1, ',', m.Id_eq2), 
                   IF(m.Score_e1 IS NULL, m.Id_eq1, m.Id_eq2)) 
            END AS equipe_ids,
            p.Nom AS poule_nom,
            p.Type AS poule_type
         FROM {$wpdb->prefix}matchs m
         JOIN {$wpdb->prefix}poules p ON m.Poules_ID = p.ID
         WHERE p.Tournoi_id = %d
           AND p.Valide = 1
           AND (p.Type = 'Classement' OR p.Nom REGEXP '^\([0-9]+/[0-9]+\)$')
           AND (m.Score_e1 IS NULL OR m.Score_e2 IS NULL)",
        $tournoi_id
    ));
    
    foreach ($equipes_en_attente as $item) {
        if (!empty($item->equipe_ids)) {
            $ids = explode(',', $item->equipe_ids);
            foreach ($ids as $equipe_id) {
                if (isset($stats_glob[$equipe_id])) {
                    $stats_glob[$equipe_id]['etat'] = 'en_attente_match';
                    
                    // Extraire la plage de positions concernée
                    $plage = extraire_plage_classement($item->poule_nom);
                    if ($plage) {
                        $stats_glob[$equipe_id]['plage_classement'] = $plage;
                        
                        // Attribuer une position provisoire basée sur la plage
                        $plage_parts = explode('-', $plage);
                        if (count($plage_parts) == 2) {
                            // Utiliser le début de la plage comme position estimée
                            $stats_glob[$equipe_id]['position_estimee'] = intval($plage_parts[0]);
                            
                            // Si la position est à 0, utiliser position_estimee
                            if ($stats_glob[$equipe_id]['position'] == 0) {
                                $stats_glob[$equipe_id]['position'] = intval($plage_parts[0]);
                            }
                        }
                    }
                }
            }
        }
    }
    
    // Marquer les équipes qui ne sont pas encore dans des poules de classement
    // mais qui devraient y être (tout en leur donnant une position estimée)
    $position_max = 0;
    foreach ($stats_glob as $id => $equipe) {
        if ($equipe['position'] > $position_max) {
            $position_max = $equipe['position'];
        }
    }
    
    // Attribuer des positions estimées aux équipes sans position
    $next_position = $position_max + 1;
    foreach ($stats_glob as $id => &$equipe) {
        if ($equipe['etat'] === 'classé' && $equipe['position'] === 0) {
            $equipe['etat'] = 'en_attente_classement';
            $equipe['position_estimee'] = $next_position++;
        }
    }
}

/**
 * Processus d'une phase
 */
function process_phase( $phase, $tournoi_id, $pv, $pe, $pd, &$res, &$stats_glob ) {
    global $wpdb;
    $poules = $wpdb->get_results( $wpdb->prepare(
        "SELECT ID, Nom, Type, Valide
         FROM {$wpdb->prefix}poules
         WHERE Phase_id = %d
           AND Tournoi_id = %d
           AND Valide = 1",
        $phase->ID, $tournoi_id
    ));
    foreach ( $poules as $p ) {
        $stats = calculer_resultats_poule( $p->ID, $pv, $pe, $pd );
        mettre_a_jour_stats_globales( $p->ID, $stats_glob, $pv, $pe, $pd );
        if ( empty( $stats ) ) {
            continue;
        }
        if (
            'Classement' === $p->Type
            || preg_match(
                '/\([^\d]*\d+[\/-]\d+[^\d]*\)/',
                $p->Nom
            )
        ) {
            $key = extraire_plage_classement($p->Nom) ?: 'autres';
            $res['poules_classement'][$key][] = $stats;
        } else {
            $res['poules_regulieres'][ $phase->ID ][ $p->ID ] = $stats;
        }
    }
}

/**
 * Met à jour les stats globales pour chaque équipe d'une poule
 */
function mettre_a_jour_stats_globales( $poule_id, &$stats_glob, $pv, $pe, $pd ) {
    global $wpdb;

    // 1) Récupération des matchs triés par horaire croissant
    $matchs = $wpdb->get_results( $wpdb->prepare(
        "SELECT ID, Id_eq1, Id_eq2, Score_e1, Score_e2, Horaire_depart
         FROM {$wpdb->prefix}matchs
         WHERE Poules_ID = %d
           AND Score_e1 IS NOT NULL
           AND Score_e2 IS NOT NULL
           AND Horaire_depart IS NOT NULL
         ORDER BY Horaire_depart ASC, ID ASC",
        $poule_id
    ) );

    // 2) Tri de secours en PHP (au cas où)
    usort( $matchs, function( $a, $b ) {
        return strtotime( $a->Horaire_depart )
             <=> strtotime( $b->Horaire_depart );
    } );

    // 3) Traitement de chaque match dans l'ordre chronologique
    foreach ( $matchs as $match ) {
        // Équipe 1
        $team1_id = (int) $match->Id_eq1;
        $score1   = (int) $match->Score_e1;
        $score2   = (int) $match->Score_e2;

        if ( isset( $stats_glob[ $team1_id ] ) ) {
            $stats_glob[ $team1_id ] = mettre_a_jour_equipe_stats(
                $stats_glob[ $team1_id ],
                $score1,
                $score2,
                $pv,
                $pe,
                $pd
            );
        }

        // Équipe 2
        $team2_id = (int) $match->Id_eq2;
        if ( isset( $stats_glob[ $team2_id ] ) ) {
            $stats_glob[ $team2_id ] = mettre_a_jour_equipe_stats(
                $stats_glob[ $team2_id ],
                $score2,
                $score1,
                $pv,
                $pe,
                $pd
            );
        }
    }

    // 4) Calcul final du goal average pour toutes les équipes
    foreach ( $stats_glob as &$stats ) {
        $stats['goal_average'] = $stats['buts_marques'] - $stats['buts_encaisses'];
    }
}

/**
 * Met à jour les stats d'une seule équipe pour un match donné
 */
function mettre_a_jour_equipe_stats( $stats, $buts_pour, $buts_contre, $pv, $pe, $pd ) {
    $stats['matchs_joues']++;
    $stats['buts_marques']   += $buts_pour;
    $stats['buts_encaisses'] += $buts_contre;

    if ( $buts_pour > $buts_contre ) {
        $stats['resultats'][] = 'V';
        $stats['victoires']++;
        $stats['points']    += $pv;
    } elseif ( $buts_pour < $buts_contre ) {
        $stats['resultats'][] = 'D';
        $stats['defaites']++;
        $stats['points']    += $pd;
    } else {
        $stats['resultats'][] = 'N';
        $stats['nuls']++;
        $stats['points']    += $pe;
    }

    return $stats;
}

/**
 * Calcule le classement d'une poule, avec résultats chronologiques
 */
function calculer_resultats_poule( $poule_id, $pv, $pe, $pd ) {
    global $wpdb;

    // 1) Récupération des équipes de la poule
    $equ = $wpdb->get_results( $wpdb->prepare(
        "SELECT pe.Equipes_ID, pe.Classement,
                e.Nom AS equipe_nom,
                d.Division AS division_nom,
                c.Nom AS club_nom,
                c.Logo AS club_logo
         FROM {$wpdb->prefix}poules_equipes pe
         JOIN {$wpdb->prefix}equipes   e ON pe.Equipes_ID = e.ID
         LEFT JOIN {$wpdb->prefix}divisions d ON e.Divisions_id = d.ID
         LEFT JOIN {$wpdb->prefix}clubs     c ON e.Clubs_id     = c.ID
         WHERE pe.Poules_ID = %d
         ORDER BY pe.Classement ASC",
        $poule_id
    ) );

    // 2) Récupération des matchs (chronologique)
    $matchs = $wpdb->get_results( $wpdb->prepare(
        "SELECT ID, Id_eq1, Id_eq2, Score_e1, Score_e2, Horaire_depart
         FROM {$wpdb->prefix}matchs
         WHERE Poules_ID = %d
           AND Score_e1 IS NOT NULL
           AND Score_e2 IS NOT NULL
           AND Horaire_depart IS NOT NULL
         ORDER BY Horaire_depart ASC, ID ASC",
        $poule_id
    ) );

    // Tri de secours en PHP
    usort( $matchs, function( $a, $b ) {
        return strtotime( $a->Horaire_depart )
             <=> strtotime( $b->Horaire_depart );
    } );

    // 3) Si pas de matchs, on renvoie le classement existant
    if ( empty( $matchs ) ) {
        return calculer_classement_par_positions_existantes( $equ );
    }

    // 4) Initialisation des stats
    $stats = [];
    foreach ( $equ as $e ) {
        $stats[ $e->Equipes_ID ] = [
            'id'             => $e->Equipes_ID,
            'nom'            => $e->equipe_nom,
            'division'       => $e->division_nom,
            'club_nom'       => $e->club_nom,
            'club_logo'      => $e->club_logo,
            'matchs_joues'   => 0,
            'points'         => 0,
            'buts_marques'   => 0,
            'buts_encaisses' => 0,
            'goal_average'   => 0,
            'position'       => $e->Classement,
            'resultats'      => [],
            'victoires'      => 0,
            'defaites'       => 0,
            'nuls'           => 0,
            'etat'           => 'classé',
        ];
    }

    // 5) Traitement des matchs dans l'ordre
    foreach ( $matchs as $m ) {
        if ( isset( $stats[ $m->Id_eq1 ] ) ) {
            $stats[ $m->Id_eq1 ] = mettre_a_jour_equipe_stats(
                $stats[ $m->Id_eq1 ],
                $m->Score_e1,
                $m->Score_e2,
                $pv, $pe, $pd
            );
        }
        if ( isset( $stats[ $m->Id_eq2 ] ) ) {
            $stats[ $m->Id_eq2 ] = mettre_a_jour_equipe_stats(
                $stats[ $m->Id_eq2 ],
                $m->Score_e2,
                $m->Score_e1,
                $pv, $pe, $pd
            );
        }
    }

    // 6) Calcul des goal average
    foreach ( $stats as &$s ) {
        $s['goal_average'] = $s['buts_marques'] - $s['buts_encaisses'];
    }

    // 7) Tri final du classement
    usort( $stats, function( $a, $b ) {
        return [ $b['points'], $b['goal_average'], $b['buts_marques'] ]
             <=> [ $a['points'], $a['goal_average'], $a['buts_marques'] ];
    } );

    // 8) Réattribution des positions
    $pos = 1;
    foreach ( $stats as &$s ) {
        $s['position'] = $pos++;
    }

    return $stats;
}

/**
 * Classement si aucun match n'a été joué
 */
function calculer_classement_par_positions_existantes( $equ ) {
    $out = [];
    foreach ( $equ as $e ) {
        $out[] = [
            'id'             => $e->Equipes_ID,
            'nom'            => $e->equipe_nom,
            'division'       => $e->division_nom,
            'club_nom'       => $e->club_nom,
            'club_logo'      => $e->club_logo,
            'matchs_joues'   => 0,
            'points'         => 0,
            'buts_marques'   => 0,
            'buts_encaisses' => 0,
            'goal_average'   => 0,
            'position'       => $e->Classement,
            'resultats'      => [],
            'victoires'      => 0,
            'defaites'       => 0,
            'nuls'           => 0,
            'etat'           => 'classé',
        ];
    }
    usort( $out, fn($a,$b) => $a['position'] - $b['position'] );
    return $out;
}

/**
 * Extrait la plage "(1/2)" → "1-2"
 */
function extraire_plage_classement( string $nom ): ?string {
    // \([^\d]*  : une parenthèse ouvrante puis zéro ou plusieurs caractères non-chiffres
    // (\d+)     : on capture le premier nombre
    // [\/-]     : slash ou tiret
    // (\d+)     : on capture le deuxième nombre
    // [^\d]*\)  : zéro ou plusieurs caractères non-chiffres puis parenthèse fermante
    if ( preg_match('/\([^\d]*(\d+)[\/-](\d+)[^\d]*\)/', $nom, $m) ) {
        return "{$m[1]}-{$m[2]}";
    }
    return null;
}

/**
 * Fusionne poules et globales en classement définitif
 */
function generer_classement($res, $stats_glob) {
    $final = [];
    $used = [];
    $positions = [];

    // 1) Poules_classement explicites
    foreach ($res['poules_classement'] as $plage => $groups) {
        if ('autres' === $plage) continue;
        list($start, $end) = array_map('intval', explode('-', $plage));
        foreach ($groups as $grp) {
            usort($grp, fn($a, $b) => $a['position'] - $b['position']);
            $pos = $start;
            foreach ($grp as $e) {
                if ($pos <= $end) {
                    $positions[$e['id']] = $pos;
                    $used[] = $pos;
                    $pos++;
                }
            }
        }
    }
    
    // 2) "autres"
    if (!empty($res['poules_classement']['autres'])) {
        foreach ($res['poules_classement']['autres'] as $grp) {
            $pos = 1;
            while (in_array($pos, $used)) $pos++;
            foreach ($grp as $e) {
                $positions[$e['id']] = $pos;
                $used[] = $pos;
                $pos++;
            }
        }
    }
    
    // 3) Pas de poules_classement: tie‐break avancé
    if (empty($positions)) {
        $byPos = [];
        foreach ($res['poules_regulieres'] as $phase => $pls) {
            foreach ($pls as $stats) {
                foreach ($stats as $e) {
                    $byPos[$e['position']][] = $e;
                }
            }
        }
        ksort($byPos);
        $pos = 1;
        foreach ($byPos as $grp) {
            usort($grp, function($a, $b) {
                if ($b['points'] != $a['points']) return $b['points'] - $a['points'];
                if ($b['goal_average'] != $a['goal_average']) return $b['goal_average'] - $a['goal_average'];
                if ($b['buts_marques'] != $a['buts_marques']) return $b['buts_marques'] - $a['buts_marques'];
                global $wpdb;
                return -ajax_calculate_direct_goal_average2($a['id'], $b['id'], $wpdb);
            });
            foreach ($grp as $e) {
                while (in_array($pos, $used)) $pos++;
                $positions[$e['id']] = $pos;
                $used[] = $pos;
                $pos++;
            }
        }
    }
    
    // 4) Complète par poules_regulieres si besoin
    else {
        $pids = array_keys($res['poules_regulieres']);
        rsort($pids);
        foreach ($pids as $pid) {
            foreach ($res['poules_regulieres'][$pid] as $stats) {
                foreach ($stats as $e) {
                    if (!isset($positions[$e['id']])) {
                        $p = 1;
                        while (in_array($p, $used)) $p++;
                        $positions[$e['id']] = $p;
                        $used[] = $p;
                    }
                }
            }
        }
    }
    
    // 5) Assemblage final
    foreach ($stats_glob as $id => $s) {
        // Copier l'équipe dans le tableau final
        if (isset($positions[$id])) {
            $s['position'] = $positions[$id];
            $final[] = $s;
        } else {
            // Inclure uniquement les équipes qui sont explicitement en attente
            // avec une plage de classement définie
            if ($s['etat'] !== 'classé' && isset($s['plage_classement'])) {
                $final[] = $s;
            }
        }
    }
    
    // 6) Tri final
    usort($final, function($a, $b) {
        // Si les deux équipes sont classées, on trie par position
        if ($a['etat'] === 'classé' && $b['etat'] === 'classé') {
            return $a['position'] - $b['position'];
        }
        
        // Si une seule équipe est classée, elle passe en premier
        if ($a['etat'] === 'classé') {
            return -1;
        }
        if ($b['etat'] === 'classé') {
            return 1;
        }
        
        // Si les deux équipes sont en attente, on trie par plage de classement si disponible
        if (isset($a['plage_classement']) && isset($b['plage_classement'])) {
            list($a_start) = explode('-', $a['plage_classement']);
            list($b_start) = explode('-', $b['plage_classement']);
            return intval($a_start) - intval($b_start);
        }
        
        // Si une seule équipe a une plage de classement, elle passe en premier
        if (isset($a['plage_classement'])) {
            return -1;
        }
        if (isset($b['plage_classement'])) {
            return 1;
        }
        
        // Utiliser les positions estimées comme dernier recours
        if (isset($a['position_estimee']) && isset($b['position_estimee'])) {
            return $a['position_estimee'] - $b['position_estimee'];
        }
        
        // Par défaut, on compare les positions actuelles (même si 0)
        return $a['position'] - $b['position'];
    });
    
    return $final;
}

/**
 * Moyenne de buts directe
 */
function ajax_calculate_direct_goal_average2($e1,$e2,$wpdb){
    $r=$wpdb->get_results($wpdb->prepare(
        "SELECT Id_eq1,Id_eq2,Score_e1,Score_e2
         FROM {$wpdb->prefix}matchs
         WHERE (Id_eq1=%d AND Id_eq2=%d) OR (Id_eq1=%d AND Id_eq2=%d)
           AND Score_e1 IS NOT NULL AND Score_e2 IS NOT NULL",
        $e1,$e2,$e2,$e1
    ));
    $diff=0;
    foreach($r as $m){
        $diff += $m->Id_eq1===$e1
            ? $m->Score_e1 - $m->Score_e2
            : $m->Score_e2 - $m->Score_e1;
    }
    return $diff;
}


function ajax_change_mode_classement_tournoi() {
    global $wpdb;

    $tournoi_id   = isset($_POST['tournoi_id'])   ? intval($_POST['tournoi_id'])   : 0;
    $display_mode = isset($_POST['display_mode']) ? sanitize_text_field($_POST['display_mode']) : 'cup';
    if ( ! in_array($display_mode, ['cup','general'], true) ) {
        $display_mode = 'cup';
    }

    $updated = $wpdb->update(
        "{$wpdb->prefix}tournois",
        ['display_mode' => $display_mode],
        ['ID'           => $tournoi_id],
        ['%s'],
        ['%d']
    );

    if ( false === $updated && $wpdb->last_error ) {
        wp_send_json_error( $wpdb->last_error );
    }

    wp_send_json_success( ['display_mode' => $display_mode] );
}
add_action( 'wp_ajax_ajax_change_mode_classement_tournoi',      'ajax_change_mode_classement_tournoi' );
add_action( 'wp_ajax_nopriv_ajax_change_mode_classement_tournoi','ajax_change_mode_classement_tournoi' );


add_action('wp_ajax_get_logos', 'ajax_get_logos');
add_action('wp_ajax_get_logo_by_id', 'ajax_get_logo_by_id');
add_action('wp_ajax_add_logo', 'ajax_add_logo');
add_action('wp_ajax_update_logo', 'ajax_update_logo');
add_action('wp_ajax_delete_logo', 'ajax_delete_logo');

/**
 * Récupérer tous les logos
 */
function ajax_get_logos() {
    // Vérification du nonce et des permissions
    if (!wp_verify_nonce($_POST['nonce'], 'logos_nonce') || !current_user_can('hoplacup_administrateur')) {
        wp_send_json_error('Accès non autorisé');
    }
    
    global $wpdb;
    $table_logos = $wpdb->prefix . 'logos';
    
    $where_clause = "WHERE actif = 1";
    $filter_type = sanitize_text_field($_POST['filter_type'] ?? '');
    
    if (!empty($filter_type)) {
        $where_clause .= $wpdb->prepare(" AND type = %s", $filter_type);
    }
    
    $sql = "SELECT * FROM $table_logos $where_clause ORDER BY ordre_affichage ASC, date_ajout DESC";
    $logos = $wpdb->get_results($sql);
    
    if ($logos === false) {
        wp_send_json_error('Erreur lors de la récupération des logos');
    }
    
    // Convertir les chemins relatifs en URLs complètes
    foreach ($logos as &$logo) {
        $logo->fichier = convert_plugin_path_to_url($logo->fichier);
    }
    
    wp_send_json_success($logos);
}

/**
 * Récupérer un logo par ID
 */
function ajax_get_logo_by_id() {
    if (!wp_verify_nonce($_POST['nonce'], 'logos_nonce') || !current_user_can('hoplacup_administrateur')) {
        wp_send_json_error('Accès non autorisé');
    }
    
    global $wpdb;
    $table_logos = $wpdb->prefix . 'logos';
    $logo_id = intval($_POST['logo_id']);
    
    $logo = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_logos WHERE ID = %d", $logo_id));
    
    if (!$logo) {
        wp_send_json_error('Logo non trouvé');
    }
    
    // Convertir le chemin en URL
    $logo->fichier = convert_plugin_path_to_url($logo->fichier);
    
    wp_send_json_success($logo);
}

/**
 * Ajouter un nouveau logo
 */
function ajax_add_logo() {
    if (!wp_verify_nonce($_POST['nonce'], 'logos_nonce') || !current_user_can('hoplacup_administrateur')) {
        wp_send_json_error('Accès non autorisé');
    }
    
    // Validation des données
    $nom = sanitize_text_field($_POST['nom'] ?? '');
    $type = sanitize_text_field($_POST['type'] ?? '');
    $lien = sanitize_url($_POST['lien'] ?? ''); // Sanitisation du lien
    $ordre_affichage = intval($_POST['ordre_affichage'] ?? 0);
    
    if (empty($nom) || empty($type) || !in_array($type, ['institutionnel', 'sponsor'])) {
        wp_send_json_error('Données invalides');
    }
    
    // Validation du lien si fourni
    if (!empty($lien) && !filter_var($lien, FILTER_VALIDATE_URL)) {
        wp_send_json_error('Lien invalide');
    }
    
    // Gestion de l'upload du fichier
    if (empty($_FILES['fichier']['name'])) {
        wp_send_json_error('Fichier requis');
    }
    
    $upload_result = handle_plugin_logo_upload($_FILES['fichier']);
    if (is_wp_error($upload_result)) {
        wp_send_json_error($upload_result->get_error_message());
    }
    
    // Insertion en base
    global $wpdb;
    $table_logos = $wpdb->prefix . 'logos';
    
    $result = $wpdb->insert(
        $table_logos,
        array(
            'nom' => $nom,
            'fichier' => $upload_result['relative_path'],
            'type' => $type,
            'lien' => !empty($lien) ? $lien : null, // Stockage du lien ou NULL
            'ordre_affichage' => $ordre_affichage,
            'taille_fichier' => $upload_result['file_size'],
            'largeur' => $upload_result['width'],
            'hauteur' => $upload_result['height'],
            'date_ajout' => current_time('mysql')
        ),
        array('%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s')
    );
    
    if ($result === false) {
        wp_send_json_error('Erreur lors de l\'enregistrement');
    }
    
    wp_send_json_success('Logo ajouté avec succès');
}


/**
 * Mettre à jour un logo
 */
function ajax_update_logo() {
    if (!wp_verify_nonce($_POST['nonce'], 'logos_nonce') || !current_user_can('hoplacup_administrateur')) {
        wp_send_json_error('Accès non autorisé');
    }
    
    $logo_id = intval($_POST['logo_id']);
    $nom = sanitize_text_field($_POST['nom'] ?? '');
    $type = sanitize_text_field($_POST['type'] ?? '');
    $lien = sanitize_url($_POST['lien'] ?? ''); // Sanitisation du lien
    $ordre_affichage = intval($_POST['ordre_affichage'] ?? 0);
    
    if (empty($nom) || empty($type) || !in_array($type, ['institutionnel', 'sponsor'])) {
        wp_send_json_error('Données invalides');
    }
    
    // Validation du lien si fourni
    if (!empty($lien) && !filter_var($lien, FILTER_VALIDATE_URL)) {
        wp_send_json_error('Lien invalide');
    }
    
    global $wpdb;
    $table_logos = $wpdb->prefix . 'logos';
    
    // Données de base à mettre à jour
    $update_data = array(
        'nom' => $nom,
        'type' => $type,
        'lien' => !empty($lien) ? $lien : null, // Mise à jour du lien
        'ordre_affichage' => $ordre_affichage
    );
    $update_format = array('%s', '%s', '%s', '%d');
    
    // Gestion du nouveau fichier si fourni
    if (!empty($_FILES['fichier']['name'])) {
        $upload_result = handle_plugin_logo_upload($_FILES['fichier']);
        if (is_wp_error($upload_result)) {
            wp_send_json_error($upload_result->get_error_message());
        }
        
        // Supprimer l'ancien fichier
        $old_logo = $wpdb->get_row($wpdb->prepare("SELECT fichier FROM $table_logos WHERE ID = %d", $logo_id));
        if ($old_logo && !empty($old_logo->fichier)) {
            delete_plugin_logo_file($old_logo->fichier);
        }
        
        $update_data['fichier'] = $upload_result['relative_path'];
        $update_data['taille_fichier'] = $upload_result['file_size'];
        $update_data['largeur'] = $upload_result['width'];
        $update_data['hauteur'] = $upload_result['height'];
        $update_format = array_merge($update_format, array('%s', '%d', '%d', '%d'));
    }
    
    $result = $wpdb->update(
        $table_logos,
        $update_data,
        array('ID' => $logo_id),
        $update_format,
        array('%d')
    );
    
    if ($result === false) {
        wp_send_json_error('Erreur lors de la mise à jour');
    }
    
    wp_send_json_success('Logo mis à jour avec succès');
}

/**
 * Supprimer un logo
 */
function ajax_delete_logo() {
    if (!wp_verify_nonce($_POST['nonce'], 'logos_nonce') || !current_user_can('hoplacup_administrateur')) {
        wp_send_json_error('Accès non autorisé');
    }
    
    global $wpdb;
    $table_logos = $wpdb->prefix . 'logos';
    $logo_id = intval($_POST['logo_id']);
    
    // Récupérer le fichier avant suppression
    $logo = $wpdb->get_row($wpdb->prepare("SELECT fichier FROM $table_logos WHERE ID = %d", $logo_id));
    
    if (!$logo) {
        wp_send_json_error('Logo non trouvé');
    }
    
    // Supprimer l'enregistrement
    $result = $wpdb->delete($table_logos, array('ID' => $logo_id), array('%d'));
    
    if ($result === false) {
        wp_send_json_error('Erreur lors de la suppression');
    }
    
    // Supprimer le fichier physique
    if (!empty($logo->fichier)) {
        delete_plugin_logo_file($logo->fichier);
    }
    
    wp_send_json_success('Logo supprimé avec succès');
}

/**
 * Fonction utilitaire pour gérer l'upload de fichier dans le plugin
 */
function handle_plugin_logo_upload($file) {
    // Vérifications de base
    $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp');
    if (!in_array($file['type'], $allowed_types)) {
        return new WP_Error('invalid_file_type', 'Type de fichier non autorisé');
    }
    
    if ($file['size'] > 5 * 1024 * 1024) { // 5MB max
        return new WP_Error('file_too_large', 'Fichier trop volumineux (5MB max)');
    }
    
    // Créer le dossier uploads du plugin s'il n'existe pas
    $plugin_upload_dir = get_plugin_upload_directory();
    if (!wp_mkdir_p($plugin_upload_dir)) {
        return new WP_Error('directory_error', 'Impossible de créer le dossier de destination');
    }
    
    // Générer un nom de fichier unique
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = sanitize_file_name(pathinfo($file['name'], PATHINFO_FILENAME));
    $filename = $filename . '_' . time() . '.' . $file_extension;
    $file_path = $plugin_upload_dir . '/' . $filename;
    
    // Déplacer le fichier
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        return new WP_Error('move_error', 'Erreur lors du déplacement du fichier');
    }
    
    // Obtenir les dimensions de l'image
    $width = 0;
    $height = 0;
    if (in_array($file['type'], ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])) {
        $image_info = getimagesize($file_path);
        if ($image_info) {
            $width = $image_info[0];
            $height = $image_info[1];
        }
    }
    
    // Retourner le chemin relatif pour stockage en BDD
    $relative_path = 'wp-content/plugins/hoplacup_v2/uploads/' . $filename;
    
    return array(
        'file_path' => $file_path,
        'relative_path' => $relative_path,
        'filename' => $filename,
        'file_size' => $file['size'],
        'width' => $width,
        'height' => $height
    );
}

/**
 * Fonction utilitaire pour supprimer un fichier du plugin
 */
function delete_plugin_logo_file($relative_path) {
    if (empty($relative_path)) return;
    
    // Convertir le chemin relatif en chemin absolu
    $file_path = ABSPATH . $relative_path;
    
    // Supprimer le fichier s'il existe
    if (file_exists($file_path)) {
        unlink($file_path);
    }
}

/**
 * Obtenir le répertoire d'upload du plugin
 */
function get_plugin_upload_directory() {
    return WP_CONTENT_DIR . '/plugins/hoplacup_v2/uploads';
}

/**
 * Convertir un chemin relatif en URL complète
 */
function convert_plugin_path_to_url($relative_path) {
    if (empty($relative_path)) return '';
    
    // Si c'est déjà une URL complète, la retourner telle quelle
    if (strpos($relative_path, 'http') === 0) {
        return $relative_path;
    }
    
    // Convertir le chemin relatif en URL
    return home_url($relative_path);
}

/**
 * Fonction utilitaire pour migrer les anciens logos vers le nouveau système (optionnelle)
 * À utiliser une seule fois pour migrer les logos existants
 */
function migrate_logos_to_plugin_directory() {
    global $wpdb;
    $table_logos = $wpdb->prefix . 'logos';
    
    // Récupérer tous les logos
    $logos = $wpdb->get_results("SELECT ID, fichier FROM $table_logos WHERE fichier LIKE 'wp-content/uploads/%'");
    
    $plugin_upload_dir = get_plugin_upload_directory();
    wp_mkdir_p($plugin_upload_dir);
    
    foreach ($logos as $logo) {
        $old_path = ABSPATH . $logo->fichier;
        
        if (file_exists($old_path)) {
            $filename = basename($logo->fichier);
            $new_path = $plugin_upload_dir . '/' . $filename;
            $new_relative_path = 'wp-content/plugins/hoplacup_v2/uploads/' . $filename;
            
            // Copier le fichier
            if (copy($old_path, $new_path)) {
                // Mettre à jour la base de données
                $wpdb->update(
                    $table_logos,
                    array('fichier' => $new_relative_path),
                    array('ID' => $logo->ID),
                    array('%s'),
                    array('%d')
                );
            }
        }
    }
}


add_action( 'wp_ajax_get_all_divisions',    'ajax_get_all_divisions' );
add_action( 'wp_ajax_add_division',         'ajax_add_division' );
add_action( 'wp_ajax_update_division',      'ajax_update_division' );
add_action( 'wp_ajax_delete_division',      'ajax_delete_division' );

// Si vous voulez autoriser les non-connectés (rarement pour de l’admin)
add_action( 'wp_ajax_nopriv_get_all_divisions', 'ajax_get_all_divisions' );

/**
 * Récupère toutes les divisions
 */
function ajax_get_all_divisions() {

    global $wpdb;
    $table = $wpdb->prefix . 'divisions';

    $rows = $wpdb->get_results( "SELECT id AS ID, Division FROM $table ORDER BY id ASC", ARRAY_A );

    wp_send_json_success( $rows );
}

/**
 * Ajoute une nouvelle division
 */
function ajax_add_division() {
    if ( empty( $_POST['division_name'] ) ) {
        wp_send_json_error( 'Le nom de la division ne peut pas être vide.' );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'divisions';
    $name  = sanitize_text_field( $_POST['division_name'] );

    // Vérifier les doublons
    $exists = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM $table WHERE LOWER(Division) = LOWER(%s)",
        $name
    ) );
    if ( $exists ) {
        wp_send_json_error( 'Cette division existe déjà.' );
    }

    $inserted = $wpdb->insert(
        $table,
        [ 'Division' => $name ],
        [ '%s' ]
    );

    if ( ! $inserted ) {
        wp_send_json_error( 'Erreur lors de l\'insertion en base.' );
    }

    $new_id = $wpdb->insert_id;
    wp_send_json_success( [ 'ID' => $new_id, 'Division' => $name ] );
}

/**
 * Met à jour une division existante
 */
function ajax_update_division() {
    $id   = intval( $_POST['division_id'] );
    $name = sanitize_text_field( $_POST['division_name'] );

    if ( $id <= 0 || empty( $name ) ) {
        wp_send_json_error( 'Paramètres invalides.' );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'divisions';

    // Vérifier doublon autre que cet ID
    $exists = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM $table WHERE LOWER(Division) = LOWER(%s) AND id != %d",
        $name, $id
    ) );
    if ( $exists ) {
        wp_send_json_error( 'Cette division existe déjà.' );
    }

    $updated = $wpdb->update(
        $table,
        [ 'Division' => $name ],
        [ 'id'       => $id ],
        [ '%s' ],
        [ '%d' ]
    );

    if ( false === $updated ) {
        wp_send_json_error( 'Erreur lors de la mise à jour.' );
    }

    wp_send_json_success( [ 'ID' => $id, 'Division' => $name ] );
}

/**
 * Supprime une division
 */
function ajax_delete_division() {
    $id = intval( $_POST['division_id'] );
    if ( $id <= 0 ) {
        wp_send_json_error( 'ID invalide.' );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'divisions';

    $deleted = $wpdb->delete(
        $table,
        [ 'id' => $id ],
        [ '%d' ]
    );

    if ( ! $deleted ) {
        wp_send_json_error( 'Erreur lors de la suppression.' );
    }

    wp_send_json_success( [ 'deleted_id' => $id ] );
}


/**
 * Ajouter un terrain
 */
function ajax_add_terrain() {
    global $wpdb;

    $nom = isset( $_POST['nomTerrain'] ) ? sanitize_text_field( wp_unslash( $_POST['nomTerrain'] ) ) : '';
    if ( empty( $nom ) ) {
        wp_send_json_error( 'Le champ Nom est requis.' );
    }

    $result = $wpdb->insert( $wpdb->prefix . 'terrains', array( 'Nom' => $nom ), array( '%s' ) );
    if ( false === $result ) {
        wp_send_json_error( 'Erreur : ' . $wpdb->last_error );
    }

    $id = $wpdb->insert_id;
    wp_send_json_success( array( 'ID' => $id, 'Nom' => $nom ) );
}
add_action( 'wp_ajax_add_terrain', 'ajax_add_terrain' );

/**
 * Mettre à jour un terrain
 */
function ajax_update_terrain() {
    global $wpdb;

    $id  = isset( $_POST['id'] ) ? intval( $_POST['id'] ) : 0;
    $nom = isset( $_POST['nomTerrain'] ) ? sanitize_text_field( wp_unslash( $_POST['nomTerrain'] ) ) : '';

    if ( ! $id || empty( $nom ) ) {
        wp_send_json_error( 'ID ou Nom invalide.' );
    }

    $result = $wpdb->update(
        $wpdb->prefix . 'terrains',
        array( 'Nom' => $nom ),
        array( 'ID'  => $id ),
        array( '%s' ),
        array( '%d' )
    );

    if ( false === $result ) {
        wp_send_json_error( 'Erreur : ' . $wpdb->last_error );
    }

    wp_send_json_success( array( 'ID' => $id, 'Nom' => $nom ) );
}
add_action( 'wp_ajax_update_terrain', 'ajax_update_terrain' );

/**
 * Supprimer un terrain
 */
function ajax_delete_terrain() {
    global $wpdb;

    $id = isset( $_POST['id'] ) ? intval( $_POST['id'] ) : 0;
    if ( ! $id ) {
        wp_send_json_error( 'ID invalide.' );
    }

    $result = $wpdb->delete(
        $wpdb->prefix . 'terrains',
        array( 'ID' => $id ),
        array( '%d' )
    );

    if ( false === $result ) {
        wp_send_json_error( 'Erreur : ' . $wpdb->last_error );
    }

    wp_send_json_success( 'Terrain supprimé.' );
}
add_action( 'wp_ajax_delete_terrain', 'ajax_delete_terrain' );


/**
 * Récupérer la liste des terrains
 */
function ajax_get_all_terrains() {
    global $wpdb;
    $rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}terrains", ARRAY_A );
    wp_send_json_success( $rows );
}
add_action( 'wp_ajax_get_all_terrains', 'ajax_get_all_terrains' );





add_action('wp_ajax_create_club', 'ajax_create_club');
add_action('wp_ajax_nopriv_create_club', 'ajax_create_club');
add_action('wp_ajax_update_club', 'ajax_update_club');
add_action('wp_ajax_nopriv_update_club', 'ajax_update_club');
add_action('wp_ajax_delete_club', 'ajax_delete_club');
add_action('wp_ajax_nopriv_delete_club', 'ajax_delete_club');
add_action('wp_ajax_get_clubs', 'ajax_get_clubs');
add_action('wp_ajax_nopriv_get_clubs', 'ajax_get_clubs');

/**
 * CREATE Club
 */
function ajax_create_club() {
    global $wpdb;
    $table = $wpdb->prefix . 'clubs';
    do_action('before_create_club', $_POST);

    $name    = trim($_POST['nomClub'] ?? '');
    $city    = trim($_POST['villeClub'] ?? '');
    $country = trim($_POST['paysClub'] ?? '');
    $contact = trim($_POST['contactClub'] ?? '');

    if (empty($name)) {
        wp_send_json_error(['message' => 'Le nom du club est requis']);
    }
    if (strlen($name) > 255 || strlen($city) > 255) {
        wp_send_json_error(['message' => 'Longueur de champ invalide']);
    }

    $logo_url = '';
    if (!empty($_FILES['logoClub']['name'])) {
        // Gestion basique de l'upload - remplace par ta classe ImageUpload si elle existe
        if (class_exists('ImageUpload')) {
            $uploader = new ImageUpload();
            $logo_url = $uploader->upload_images($_FILES['logoClub']);
        } else {
            // Upload basique WordPress
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            $upload = wp_handle_upload($_FILES['logoClub'], array('test_form' => false));
            if (!isset($upload['error'])) {
                $logo_url = $upload['url'];
            }
        }
    }

    $inserted = $wpdb->insert(
        $table,
        [
            'Nom'     => $name,
            'Ville'   => $city,
            'Pays'    => $country,
            'Contact' => $contact,
            'Logo'    => $logo_url,
        ],
        ['%s','%s','%s','%s','%s']
    );
    
    if ($inserted === false) {
        wp_send_json_error(['message' => 'Erreur insertion: ' . $wpdb->last_error]);
    }

    $club_id = $wpdb->insert_id;
    do_action('after_create_club', $club_id);
    wp_send_json_success(['ID' => $club_id]);
}

/**
 * UPDATE Club
 */
function ajax_update_club() {
    global $wpdb;
    $table = $wpdb->prefix . 'clubs';
    do_action('before_update_club', $_POST);

    $id      = intval($_POST['id'] ?? 0);
    $name    = trim($_POST['nomClub'] ?? '');
    $city    = trim($_POST['villeClub'] ?? '');
    $country = trim($_POST['paysClub'] ?? '');
    $contact = trim($_POST['contactClub'] ?? '');

    if (!$id || empty($name)) {
        wp_send_json_error(['message' => 'ID et nom requis']);
    }

    // Récupérer le logo actuel
    $current_club = $wpdb->get_row($wpdb->prepare("SELECT Logo FROM {$table} WHERE ID = %d", $id));
    $logo_url = $current_club ? $current_club->Logo : '';

    // Si un nouveau fichier est uploadé
    if (!empty($_FILES['logoClub']['name'])) {
        if (class_exists('ImageUpload')) {
            $uploader = new ImageUpload();
            $new_logo = $uploader->upload_images($_FILES['logoClub']);
            if ($new_logo) {
                $logo_url = $new_logo;
            }
        } else {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            $upload = wp_handle_upload($_FILES['logoClub'], array('test_form' => false));
            if (!isset($upload['error'])) {
                $logo_url = $upload['url'];
            }
        }
    }

    $updated = $wpdb->update(
        $table,
        [
            'Nom'     => $name,
            'Ville'   => $city,
            'Pays'    => $country,
            'Contact' => $contact,
            'Logo'    => $logo_url,
        ],
        ['ID' => $id],
        ['%s','%s','%s','%s','%s'],
        ['%d']
    );
    
    if ($updated === false) {
        wp_send_json_error(['message' => 'Erreur mise à jour: ' . $wpdb->last_error]);
    }

    do_action('after_update_club', $id);
    wp_send_json_success(['ID' => $id]);
}

/**
 * DELETE Club (avec nettoyage des dépendances)
 */
function ajax_delete_club() {
    global $wpdb;
    $clubs_table   = $wpdb->prefix . 'clubs';
    $equipes_table = $wpdb->prefix . 'equipes';
    $matchs_table  = $wpdb->prefix . 'matchs';

    $id = intval( $_REQUEST['id'] ?? 0 );
    if ( ! $id ) {
        wp_send_json_error( [ 'message' => 'ID requis' ] );
    }

    // 1. Récupérer les IDs d'équipes liées au club
    $equipe_ids = $wpdb->get_col( $wpdb->prepare(
        "SELECT ID FROM {$equipes_table} WHERE Clubs_id = %d",
        $id
    ) );

    if ( $equipe_ids ) {
        $placeholders = implode( ',', array_fill( 0, count( $equipe_ids ), '%d' ) );

        // 2. Mettre à NULL les références dans wp_matchs
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$matchs_table}
             SET Id_eq1 = NULL
             WHERE Id_eq1 IN ($placeholders)",
             ...$equipe_ids
        ) );
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$matchs_table}
             SET Id_eq2 = NULL
             WHERE Id_eq2 IN ($placeholders)",
             ...$equipe_ids
        ) );

        // 3. Supprimer les équipes du club
        $deleted_equipes = $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$equipes_table} WHERE Clubs_id = %d",
            $id
        ) );
        if ( $deleted_equipes === false ) {
            wp_send_json_error( [ 'message' => 'Erreur suppression équipes: ' . $wpdb->last_error ] );
        }
    }

    // 4. Supprimer le club
    do_action( 'before_delete_club', $id );
    $deleted = $wpdb->delete(
        $clubs_table,
        [ 'ID' => $id ],
        [ '%d' ]
    );

    if ( $deleted === false ) {
        wp_send_json_error( [ 'message' => 'Erreur suppression club: ' . $wpdb->last_error ] );
    }

    do_action( 'after_delete_club', $id );
    wp_send_json_success( [ 'ID' => $id ] );
}


/**
 * FETCH Clubs
 */
function ajax_get_clubs() {
    global $wpdb;
    $table   = $wpdb->prefix . 'clubs';
    $results = $wpdb->get_results("SELECT * FROM {$table}", ARRAY_A);
    
    if ($results === false) {
        wp_send_json_error(['message' => 'Erreur lors de la récupération: ' . $wpdb->last_error]);
    }
    
    wp_send_json_success(['clubs' => $results]);
}

// Équipes
add_action('wp_ajax_create_equipe', 'ajax_create_equipe');
add_action('wp_ajax_nopriv_create_equipe', 'ajax_create_equipe');
add_action('wp_ajax_update_equipe', 'ajax_update_equipe');
add_action('wp_ajax_nopriv_update_equipe', 'ajax_update_equipe');
add_action('wp_ajax_delete_equipe', 'ajax_delete_equipe');
add_action('wp_ajax_nopriv_delete_equipe', 'ajax_delete_equipe');
add_action('wp_ajax_get_equipes', 'ajax_get_equipes');
add_action('wp_ajax_nopriv_get_equipes', 'ajax_get_equipes');

/**
 * CREATE Équipe
 */
function ajax_create_equipe() {
    global $wpdb;
    $table = $wpdb->prefix . 'equipes';
    do_action('before_create_equipe', $_POST);

    $name        = trim($_POST['nomEquipe'] ?? '');
    $club_id     = intval($_POST['clubId'] ?? 0);
    $division_id = intval($_POST['divisionId'] ?? 0);

    if (!$club_id || empty($name)) {
        wp_send_json_error(['message' => 'Club et nom requis']);
    }

    $inserted = $wpdb->insert(
        $table,
        [
            'Nom'          => $name,
            'Clubs_id'     => $club_id,
            'Divisions_id' => $division_id
        ],
        ['%s','%d','%d']
    );
    
    if ($inserted === false) {
        wp_send_json_error(['message' => 'Erreur insertion: ' . $wpdb->last_error]);
    }

    $team_id = $wpdb->insert_id;
    do_action('after_create_equipe', $team_id);
    wp_send_json_success(['ID' => $team_id]);
}

/**
 * UPDATE Équipe
 */
function ajax_update_equipe() {
    global $wpdb;
    $table = $wpdb->prefix . 'equipes';
    do_action('before_update_equipe', $_POST);

    $id           = intval($_POST['id'] ?? 0);
    $name         = trim($_POST['nomEquipe'] ?? '');
    $club_id      = intval($_POST['clubId'] ?? 0);
    $division_id  = intval($_POST['divisionId'] ?? 0);

    if (!$id || !$club_id || empty($name)) {
        wp_send_json_error(['message' => 'Champs manquants']);
    }

    $updated = $wpdb->update(
        $table,
        [
            'Nom'          => $name,
            'Clubs_id'     => $club_id,
            'Divisions_id' => $division_id
        ],
        ['ID' => $id],
        ['%s','%d','%d'],
        ['%d']
    );
    
    if ($updated === false) {
        wp_send_json_error(['message' => 'Erreur mise à jour: ' . $wpdb->last_error]);
    }

    do_action('after_update_equipe', $id);
    wp_send_json_success(['ID' => $id]);
}

/**
 * DELETE Équipe
 */
function ajax_delete_equipe() {
    global $wpdb;
    $table = $wpdb->prefix . 'equipes';
    do_action('before_delete_equipe', $_REQUEST['id'] ?? null);

    $id = intval($_REQUEST['id'] ?? 0);
    if (!$id) {
        wp_send_json_error(['message' => 'ID requis']);
    }

    $deleted = $wpdb->delete(
        $table,
        ['ID' => $id],
        ['%d']
    );
    
    if ($deleted === false) {
        wp_send_json_error(['message' => 'Erreur suppression: ' . $wpdb->last_error]);
    }

    do_action('after_delete_equipe', $id);
    wp_send_json_success(['ID' => $id]);
}

/**
 * FETCH Équipes
 */
function ajax_get_equipes() {
    global $wpdb;
    $table   = $wpdb->prefix . 'equipes';
    $club_id = intval($_REQUEST['clubId'] ?? 0);

    if ($club_id) {
        $results = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$table} WHERE Clubs_id = %d", $club_id),
            ARRAY_A
        );
    } else {
        $results = $wpdb->get_results("SELECT * FROM {$table}", ARRAY_A);
    }

    if ($results === false) {
        wp_send_json_error(['message' => 'Erreur lors de la récupération: ' . $wpdb->last_error]);
    }

    wp_send_json_success(['equipes' => $results]);
}

// Ajouter ces actions WordPress pour la nouvelle fonction
add_action('wp_ajax_get_equipe_by_id', 'ajax_get_equipe_by_id');
add_action('wp_ajax_nopriv_get_equipe_by_id', 'ajax_get_equipe_by_id');

/**
 * FETCH Équipe par ID
 * Récupère une équipe spécifique par son ID
 */
function ajax_get_equipe_by_id() {
    global $wpdb;
    $table = $wpdb->prefix . 'equipes';
    $id = intval($_REQUEST['id'] ?? 0);

    if (!$id) {
        wp_send_json_error(['message' => 'ID requis']);
    }

    $result = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM {$table} WHERE ID = %d", $id),
        ARRAY_A
    );

    if ($result === false) {
        wp_send_json_error(['message' => 'Erreur lors de la récupération: ' . $wpdb->last_error]);
    }

    if (!$result) {
        wp_send_json_error(['message' => 'Équipe non trouvée']);
    }

    wp_send_json_success(['equipe' => $result]);
}
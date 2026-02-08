<?php
function hoplacup_get_equipes_table_name(): string {
    global $wpdb;
    return $wpdb->prefix . 'hoplacup_equipes';
}

function hoplacup_get_clubs_table_name(): string {
    global $wpdb;
    return $wpdb->prefix . 'hoplacup_clubs';
}

function hoplacup_get_notifications_table_name(): string {
    global $wpdb;
    return $wpdb->prefix . 'hoplacup_notifications';
}

add_action('rest_api_init', function () {
    register_rest_route('hoplacup/v3', '/equipes', [
        'methods'             => 'GET',
        'callback'            => 'hoplacup_rest_get_equipes',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('hoplacup/v3', '/equipes/(?P<id>[0-9]+)', [
        'methods'             => 'GET',
        'callback'            => 'hoplacup_rest_get_equipe_by_id',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('hoplacup/v3', '/equipes/validate/(?P<id>[0-9]+)', [
        'methods'             => 'PATCH',
        'callback'            => 'hoplacup_rest_validate_equipe_by_id',
        'permission_callback' => '__return_true',
    ]);

    // Upload PDF droit à l'image
    register_rest_route('hoplacup/v3', '/equipes/(?P<id>[0-9]+)/droit-image', [
        'methods'             => 'POST',
        'callback'            => 'hoplacup_rest_upload_droit_image',
        'permission_callback' => '__return_true',
    ]);

    // Supprimer PDF droit à l'image
    register_rest_route('hoplacup/v3', '/equipes/(?P<id>[0-9]+)/droit-image', [
        'methods'             => 'DELETE',
        'callback'            => 'hoplacup_rest_delete_droit_image',
        'permission_callback' => '__return_true',
    ]);
});

function hoplacup_rest_get_equipes(): WP_REST_Response|WP_Error {
    global $wpdb;
    $equipes_table = hoplacup_get_equipes_table_name();

    $equipes = $wpdb->get_results("SELECT * FROM $equipes_table ORDER BY created_at DESC");

    if ($wpdb->last_error) {
        return new WP_Error('db_error', 'Erreur lors de la récupération des équipes: ' . $wpdb->last_error, ['status' => 500]);
    }

    return new WP_REST_Response([
        'success' => true,
        'count' => count($equipes),
        'equipes' => $equipes
    ], 200);
}

function hoplacup_rest_get_equipe_by_id(WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;
    $equipes_table = hoplacup_get_equipes_table_name();
    $clubs_table = hoplacup_get_clubs_table_name();
    $participants_table = hoplacup_get_participants_table_name();

    $equipe_id = intval($request->get_param('id'));

    if ($equipe_id <= 0) {
        return new WP_Error('invalid_id', 'ID équipe invalide', ['status' => 400]);
    }

    $equipe = $wpdb->get_row($wpdb->prepare(
        "SELECT e.*, c.id AS club_id,
               c.nom AS club_nom,
               c.representant_id AS club_representant_id,
               COALESCE(
                   JSON_ARRAYAGG(JSON_OBJECT('id', p.id, 'nom', p.nom, 'role', p.type_participant)),
                   JSON_ARRAY()
               ) AS participants
        FROM {$equipes_table} AS e
        LEFT JOIN {$clubs_table} AS c ON e.club_id = c.id
        LEFT JOIN {$participants_table} AS p ON e.id = p.equipe_id
        WHERE e.id = %d
        GROUP BY e.id",
        $equipe_id
    ));

    if (!$equipe) {
        return new WP_Error('participant_not_found', 'Participant non trouvé', ['status' => 404]);
    }

    return new WP_REST_Response([
        'success' => true,
        'participant' => $equipe
    ], 200);
}

function hoplacup_rest_validate_equipe_by_id(WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;

    $equipes_table = hoplacup_get_equipes_table_name();
    $clubs_table = hoplacup_get_clubs_table_name();
    $participants_table = hoplacup_get_participants_table_name();

    $equipe_id = intval($request->get_param('id'));

    if ($equipe_id <= 0) {
        return new WP_Error('invalid_id', 'ID équipe invalide', ['status' => 400]);
    }

    $equipe = $wpdb->get_row($wpdb->prepare(
        "SELECT e.*, c.id AS club_id,
           c.nom AS club_nom,
           c.representant_id AS club_representant_id,
           COALESCE(
               JSON_ARRAYAGG(CASE WHEN p.type_participant = 'joueur' THEN JSON_OBJECT('id', p.id, 'nom', p.nom) END),
               JSON_ARRAY()
           ) AS joueurs,
           COALESCE(
               JSON_ARRAYAGG(CASE WHEN p.type_participant = 'coach' THEN JSON_OBJECT('id', p.id, 'nom', p.nom) END),
               JSON_ARRAY()
           ) AS coach,
           COALESCE(
               JSON_ARRAYAGG(CASE WHEN p.type_participant = 'accompagnateur' THEN JSON_OBJECT('id', p.id, 'nom', p.nom) END),
               JSON_ARRAY()
           ) AS accompagnateurs
    FROM {$equipes_table} AS e
    LEFT JOIN {$clubs_table} AS c ON e.club_id = c.id
    LEFT JOIN {$participants_table} AS p ON e.id = p.equipe_id
    WHERE e.id = %d
    GROUP BY e.id",
        $equipe_id
    ));

    if (!$equipe) {
        return new WP_Error('equipe_not_found', 'Équipe non trouvée', ['status' => 404]);
    }

    $decode_and_filter = function($json_string) {
        $arr = json_decode($json_string ?: '[]', true) ?: [];
        return array_values(array_filter($arr, function($el) {
            return $el !== null;
        }));
    };

    $joueurs = $decode_and_filter($equipe->joueurs);
    $coach = $decode_and_filter($equipe->coach);
    $accompagnateurs = $decode_and_filter($equipe->accompagnateurs);

    unset($equipe->joueurs, $equipe->coach, $equipe->accompagnateurs);

    // Check ici aussi
    if ($equipe->statut_inscription) {
        return new WP_Error('already_validated', 'Équipe déjà validée', ['status' => 400]);
    }

    if (count($joueurs) < 7 || count($joueurs) > 15 || count($coach) < 1 || count($coach) > 2 || count($accompagnateurs) > 2 ) {
        return new WP_Error('invalid_player_composition', 'L\'équipe doit avoir entre 7 et 15 joueurs, entre 1 et 2 coachs et maximum 2 accompagnateurs pour être validée', ['status' => 400]);
    }

    if (!$equipe->nom_equipe || $equipe->nom_equipe === '') {
        return new WP_Error('missing_team_name', 'Le nom de l\'équipe est obligatoire pour valider l\'équipe', ['status' => 400]);
    }

    if (!$equipe->niveau ) {
        return new WP_Error('missing_team_category', 'La catégorie de l\'équipe est obligatoire pour valider l\'équipe', ['status' => 400]);
    }

    if (!$equipe->mode_transport || $equipe->mode_transport === '') {
        return new WP_Error('missing_team_name', 'Le mode de transport de l\'équipe est obligatoire pour valider l\'équipe', ['status' => 400]);
    }

    // Vérifier que le PDF droit à l'image est uploadé
    if (!$equipe->droit_image_url) {
        return new WP_Error('missing_pdf', 'Le PDF droit à l\'image est obligatoire pour valider l\'équipe', ['status' => 400]);
    }

    $result = $wpdb->update($equipes_table, ['statut_inscription' => 1, 'date_validation' => current_time('mysql')], ['id' => $equipe_id]);
    if (empty($result)) {
        return new WP_Error('db_error', 'Erreur lors de la validation de l\'équipe: ' . $wpdb->last_error, ['status' => 500]);
    }

    $notification_table = hoplacup_get_notifications_table_name();
    $wpdb->insert($notification_table, [
        'title' => "Validation d'une équipe",
        'message' => "L'équipe \"{$equipe->nom_equipe}\" vient de valider son inscription."
    ]);

    return new WP_REST_Response([
        'success' => true,
        'message' => "Équipe validée avec succès"
    ], 200);

}

// ============================================
// FONCTIONS UPLOAD/DELETE PDF DROIT À L'IMAGE
// ============================================

/**
 * Upload PDF droit à l'image - stocké dans /uploads/droits-image/
 */
function hoplacup_rest_upload_droit_image(WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;
    $equipes_table = hoplacup_get_equipes_table_name();
    $equipe_id = intval($request->get_param('id'));

    if ($equipe_id <= 0) {
        return new WP_Error('invalid_id', 'ID équipe invalide', ['status' => 400]);
    }

    $equipe = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$equipes_table} WHERE id = %d", $equipe_id));
    if (!$equipe) {
        return new WP_Error('equipe_not_found', 'Équipe non trouvée', ['status' => 404]);
    }

    $files = $request->get_file_params();
    if (empty($files['pdf']) || $files['pdf']['error'] !== UPLOAD_ERR_OK) {
        return new WP_Error('no_file', 'Aucun fichier PDF envoyé', ['status' => 400]);
    }

    $file = $files['pdf'];
    $file_type = wp_check_filetype($file['name']);
    if ($file_type['type'] !== 'application/pdf') {
        return new WP_Error('invalid_file_type', 'Seuls les fichiers PDF sont acceptés', ['status' => 400]);
    }

    // Créer le dossier droits-image
    $plugin_base_dir = dirname(dirname(dirname(plugin_dir_path(__FILE__)))); // plugin filesystem root
    $plugin_base_url = plugin_dir_url(__FILE__);  // plugin public URL

    $droits_image_dir = rtrim($plugin_base_dir, '/\\') . '/uploads/droits-image';
    if (!file_exists($droits_image_dir)) {
        wp_mkdir_p($droits_image_dir);
    }

    // Remove old file if it exists (map plugin URL -> plugin path)
    if (!empty($equipe->droit_image_url)) {
        $old_file_path = str_replace($plugin_base_url, $plugin_base_dir, $equipe->droit_image_url);
        if (file_exists($old_file_path)) {
            unlink($old_file_path);
        }
    }

    // New filename and destination
    $new_filename = 'droit_image_equipe_' . $equipe_id . '_' . time() . '.pdf';
    $destination_path = $droits_image_dir . '/' . $new_filename;

    if (!move_uploaded_file($file['tmp_name'], $destination_path)) {
        return new WP_Error('upload_error', 'Erreur lors de l\'upload du fichier', ['status' => 500]);
    }

    // Public URL for the stored file inside the plugin
    $file_url = rtrim($plugin_base_url, '/\\') . '/uploads/droits-image/' . $new_filename;

    $updated = $wpdb->update($equipes_table, ['droit_image_url' => $file_url], ['id' => $equipe_id]);
    if ($updated === false) {
        if (file_exists($destination_path)) {
            unlink($destination_path);
        }
        return new WP_Error('db_error', 'Erreur lors de la sauvegarde en base de données', ['status' => 500]);
    }

    return new WP_REST_Response([
        'success' => true,
        'message' => 'PDF uploadé avec succès',
        'url' => $file_url
    ], 200);
}

/**
 * Supprimer PDF droit à l'image
 */
function hoplacup_rest_delete_droit_image(WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;
    $equipes_table = hoplacup_get_equipes_table_name();
    $equipe_id = intval($request->get_param('id'));

    if ($equipe_id <= 0) {
        return new WP_Error('invalid_id', 'ID équipe invalide', ['status' => 400]);
    }

    $equipe = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$equipes_table} WHERE id = %d", $equipe_id));
    if (!$equipe) {
        return new WP_Error('equipe_not_found', 'Équipe non trouvée', ['status' => 404]);
    }

    if (!empty($equipe->droit_image_url)) {
        $upload_dir = wp_upload_dir();
        $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $equipe->droit_image_url);
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    $wpdb->update($equipes_table, ['droit_image_url' => null], ['id' => $equipe_id]);

    return new WP_REST_Response([
        'success' => true,
        'message' => 'PDF supprimé avec succès'
    ], 200);
}

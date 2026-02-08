<?php

function hoplacup_get_table_name(): string {
    global $wpdb;
    return $wpdb->prefix . 'hoplacup_users';
}

add_action('rest_api_init', function (): void {
    register_rest_route('hoplacup/v3', '/users', [
        'methods'             => 'GET',
        'callback'            => 'hoplacup_rest_get_users',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('hoplacup/v3', '/users/(?P<id>\d+)', [
        'methods'             => 'GET',
        'callback'            => 'hoplacup_rest_get_user_by_id',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('hoplacup/v3', '/users/email/(?P<email>[^/]+)', [
        'methods'             => 'GET',
        'callback'            => 'hoplacup_rest_get_user_by_email',
        'permission_callback' => '__return_true',
    ]);
});


function hoplacup_rest_get_users(): WP_REST_Response|WP_Error {
    global $wpdb;
    $table_name = hoplacup_get_table_name();

    $users = $wpdb->get_results("SELECT id, email, nom, prenom, telephone, created_at FROM $table_name ORDER BY created_at DESC");

    if ($wpdb->last_error) {
        return new WP_Error('db_error', 'Erreur lors de la récupération des utilisateurs: ' . $wpdb->last_error, ['status' => 500]);
    }

    return new WP_REST_Response([
        'success' => true,
        'count' => count($users),
        'users' => $users
    ], 200);
}

function hoplacup_rest_get_user_by_id(WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;
    $table_name = hoplacup_get_table_name();
    $user_id = intval($request->get_param('id'));

    if ($user_id <= 0) {
        return new WP_Error('invalid_id', 'ID utilisateur invalide', ['status' => 400]);
    }

    $user = $wpdb->get_row($wpdb->prepare(
        "SELECT id, email, nom, prenom, telephone, created_at FROM $table_name WHERE id = %d",
        $user_id
    ));

    if (!$user) {
        return new WP_Error('user_not_found', 'Utilisateur non trouvé', ['status' => 404]);
    }

    return new WP_REST_Response([
        'success' => true,
        'user' => $user
    ], 200);
}

function hoplacup_rest_get_user_by_email(WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;
    $table_name = hoplacup_get_table_name();
    $email = sanitize_email($request->get_param('email'));

    if (!is_email($email)) {
        return new WP_Error('invalid_email', 'Format d\'email invalide', ['status' => 400]);
    }

    $user = $wpdb->get_row($wpdb->prepare(
        "SELECT id, email, nom, prenom, telephone, created_at FROM $table_name WHERE email = %s",
        $email
    ));

    if (!$user) {
        return new WP_Error('user_not_found', 'Utilisateur non trouvé', ['status' => 404]);
    }

    return new WP_REST_Response([
        'success' => true,
        'user' => $user
    ], 200);
}
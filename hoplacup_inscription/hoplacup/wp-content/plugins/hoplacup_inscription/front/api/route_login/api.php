<?php

add_action('rest_api_init', function (): void {

    register_rest_route('hoplacup/v3', '/login', [
        'methods' => 'POST',
        'callback' => 'hoplacup_rest_login',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('hoplacup/v3', '/logout', [
        'methods' => 'POST',
        'callback' => 'hoplacup_rest_logout',
        'permission_callback' => '__return_true',
    ]);
});

function hoplacup_rest_login(WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;

    $email = sanitize_email($request->get_param('email'));
    $password = $request->get_param('password');

    if (empty($email) || empty($password)) {
        return new WP_Error('missing_fields', 'Email et mot de passe sont requis', ['status' => 400]);
    }

    $table_name = hoplacup_get_table_name();

    $user = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table_name WHERE email = %s",
        $email
    ));

    if (!$user) {
        return new WP_Error('invalid_credentials', 'Email ou mot de passe incorrect', ['status' => 401]);
    }

    if (!wp_check_password($password, $user->password)) {
        return new WP_Error('invalid_credentials', 'Email ou mot de passe incorrect', ['status' => 401]);
    }

    if (!session_id()) {
        session_start();
    }
    $_SESSION['hoplacup_user_id'] = $user->id;
    $_SESSION['hoplacup_user_email'] = $user->email;
    $_SESSION['hoplacup_user_nom'] = $user->nom;
    $_SESSION['hoplacup_user_prenom'] = $user->prenom;

    return new WP_REST_Response([
        'message' => 'Connexion réussie',
        'user' => [
            'id' => $user->id,
            'email' => $user->email,
            'nom' => $user->nom,
            'prenom' => $user->prenom,
            'telephone' => $user->telephone
        ]
    ], 200);
}

function hoplacup_rest_logout(): WP_REST_Response {
    if (session_id()) {
        session_destroy();
    }

    return new WP_REST_Response([
        'message' => 'Déconnexion réussie'
    ], 200);
}
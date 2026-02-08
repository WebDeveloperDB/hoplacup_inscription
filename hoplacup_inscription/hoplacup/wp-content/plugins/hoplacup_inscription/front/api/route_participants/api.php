<?php


function hoplacup_get_participants_table_name(): string {
    global $wpdb;
    return $wpdb->prefix . 'hoplacup_participants';
}

add_action('rest_api_init', function (): void {
    register_rest_route('hoplacup/v3', '/participants', [
        'methods'             => 'GET',
        'callback'            => 'hoplacup_rest_get_participants',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('hoplacup/v3', '/participants', [
        'methods'             => 'POST',
        'callback'            => 'hoplacup_rest_create_participant',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('hoplacup/v3', '/participants/(?P<id>\d+)', [
        'methods'             => 'GET',
        'callback'            => 'hoplacup_rest_get_participant_by_id',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('hoplacup/v3', '/participants/delete/(?P<id>[0-9]+)', [
        'methods'             => 'DELETE',
        'callback'            => 'hoplacup_rest_delete_participant',
        'permission_callback' => '__return_true',
    ]);
    
    register_rest_route('hoplacup/v3', '/participants/update/(?P<id>[0-9]+)', [
        'methods'             => 'PUT',
        'callback'            => 'hoplacup_rest_update_participant',
        'permission_callback' => '__return_true',
    ]);

    // route générique en dernier
    register_rest_route('hoplacup/v3', '/participants/(?P<id>[0-9]+)', [
        'methods'             => 'GET',
        'callback'            => 'hoplacup_rest_get_participant_by_id',
        'permission_callback' => '__return_true',
    ]);
});

function hoplacup_rest_get_participants(): WP_REST_Response|WP_Error {
    global $wpdb;
    $table_name = hoplacup_get_participants_table_name();

    $participants = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC");

    if ($wpdb->last_error) {
        return new WP_Error('db_error', 'Erreur lors de la récupération des participants: ' . $wpdb->last_error, ['status' => 500]);
    }

    return new WP_REST_Response([
        'success' => true,
        'count' => count($participants),
        'participants' => $participants
    ], 200);
}

function hoplacup_rest_get_participant_by_id(WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;
    $table_name = hoplacup_get_participants_table_name();
    $participant_id = intval($request->get_param('id'));

    if ($participant_id <= 0) {
        return new WP_Error('invalid_id', 'ID participant invalide', ['status' => 400]);
    }

    $participant = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table_name WHERE id = %d",
        $participant_id
    ));

    if (!$participant) {
        return new WP_Error('participant_not_found', 'Participant non trouvé', ['status' => 404]);
    }

    // récupérer les allergies depuis la table hoplacup_allergies
    $allergies_table = $wpdb->prefix . 'hoplacup_allergies';
    $allergies_result = $wpdb->get_var($wpdb->prepare(
        "SELECT allergies FROM $allergies_table WHERE participant_id = %d",
        $participant_id
    ));
    
    // ajouter les allergies au participant
    $participant->allergies = $allergies_result ?: '';

    return new WP_REST_Response([
        'success' => true,
        'participant' => $participant
    ], 200);
}

function hoplacup_rest_create_participant(WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;
    $table_name = hoplacup_get_participants_table_name();

    // Récupérer les données du participant
    $equipe_id = intval($request->get_param('equipe_id'));
    $type_participant = sanitize_text_field($request->get_param('type_participant'));
    $nom = sanitize_text_field($request->get_param('nom'));
    $prenom = sanitize_text_field($request->get_param('prenom'));
    $date_naissance = sanitize_text_field($request->get_param('date_naissance'));
    $genre = sanitize_text_field($request->get_param('genre'));
    $numero_licence = sanitize_text_field($request->get_param('numero_licence'));
    $telephone = sanitize_text_field($request->get_param('telephone'));
    $email = sanitize_email($request->get_param('email'));
    $taille_tshirt = sanitize_text_field($request->get_param('taille_tshirt'));
    $regime_alimentaire = sanitize_text_field($request->get_param('regime_alimentaire'));
    $allergies = sanitize_textarea_field($request->get_param('allergies'));
    $droit_image_url = sanitize_text_field($request->get_param('droit_image_url'));
    $present_repas = intval($request->get_param('present_repas') ?? 1);

    // Validation
    if (empty($equipe_id) || empty($type_participant) || empty($nom) || empty($prenom)) {
        return new WP_Error('missing_fields', 'Champs obligatoires manquants', ['status' => 400]);
    }

    if (!in_array($type_participant, ['joueur', 'coach', 'accompagnateur'])) {
        return new WP_Error('invalid_type', 'Type de participant invalide', ['status' => 400]);
    }

    if (empty($droit_image_url) || !in_array($droit_image_url, ['oui', 'non'])) {
        return new WP_Error('invalid_droit_image', 'Droit à l\'image obligatoire (oui ou non)', ['status' => 400]);
    }

    // Insertion dans la base de données
    $result = $wpdb->insert(
        $table_name,
        [
            'equipe_id' => $equipe_id,
            'type_participant' => $type_participant,
            'nom' => $nom,
            'prenom' => $prenom,
            'date_naissance' => $date_naissance,
            'genre' => $genre,
            'numero_licence' => $numero_licence,
            'telephone' => $telephone ?: '',
            'email' => $email ?: '',
            'taille_tshirt' => $taille_tshirt,
            'regime_alimentaire' => $regime_alimentaire,
            'droit_image_url' => $droit_image_url,
            'present_repas' => $present_repas,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ],
        [
            '%d', // equipe_id
            '%s', // type_participant
            '%s', // nom
            '%s', // prenom
            '%s', // date_naissance
            '%s', // genre
            '%s', // numero_licence
            '%s', // telephone
            '%s', // email
            '%s', // taille_tshirt
            '%s', // regime_alimentaire
            '%s', // droit_image_url
            '%d', // present_repas
            '%s', // created_at
            '%s'  // updated_at
        ]
    );

    if ($result === false) {
        return new WP_Error('db_error', 'Erreur lors de l\'insertion: ' . $wpdb->last_error, ['status' => 500]);
    }

    $participant_id = $wpdb->insert_id;

    // ici les goss , on va inserer les allergie mais dans une autre tables que participant c'est mieu et oui !
    if (!empty($allergies)) {
        $allergies_table = $wpdb->prefix . 'hoplacup_allergies';
        $wpdb->insert(
            $allergies_table,
            [
                'participant_id' => $participant_id,
                'allergies' => $allergies
            ],
            ['%d', '%s']
        );
    }

    return new WP_REST_Response([
        'success' => true,
        'message' => 'Participant ajouté avec succès',
        'participant_id' => $participant_id
    ], 201);
}

function hoplacup_rest_delete_participant (WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;
    $table_name = hoplacup_get_participants_table_name();

    $participant_id = $request->get_param("id");

    if (empty($participant_id)) {
        return new WP_Error('wrong_ID', 'participant inexistant', ['status' => 400]);
    }

    $result = $wpdb->delete($table_name, array('id' => $participant_id), array('%d'));

    if ($result === false) {
        return new WP_Error('db_error', 'Erreur lors de la suppression ' . $wpdb->last_error, ['status' => 500]);
    } else {
        return new WP_REST_Response(['success' => true, 'message' => 'Participant supprimé avec succès',], 200);
    }
}

/**
 * @used-by register_rest_route()
 */
function hoplacup_rest_update_participant(WP_REST_Request $request): WP_REST_Response|WP_Error {
    global $wpdb;
    $table_name = hoplacup_get_participants_table_name();
    $participant_id = intval($request->get_param('id'));

    if ($participant_id <= 0) {
        return new WP_Error('invalid_id', 'ID participant invalide', ['status' => 400]);
    }

    // vérifier que le participant existe
    $existing = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $participant_id));
    if (!$existing) {
        return new WP_Error('participant_not_found', 'Participant non trouvé', ['status' => 404]);
    }

    // récupérer les données
    $nom = sanitize_text_field($request->get_param('nom'));
    $prenom = sanitize_text_field($request->get_param('prenom'));
    $date_naissance = sanitize_text_field($request->get_param('date_naissance'));
    $genre = sanitize_text_field($request->get_param('genre'));
    $numero_licence = sanitize_text_field($request->get_param('numero_licence'));
    $telephone = sanitize_text_field($request->get_param('telephone'));
    $email = sanitize_email($request->get_param('email'));
    $taille_tshirt = sanitize_text_field($request->get_param('taille_tshirt'));
    $regime_alimentaire = sanitize_text_field($request->get_param('regime_alimentaire'));
    $allergies = sanitize_textarea_field($request->get_param('allergies'));
    $droit_image_url = sanitize_text_field($request->get_param('droit_image_url'));

    // validation
    if (empty($nom) || empty($prenom)) {
        return new WP_Error('missing_fields', 'Nom et prénom obligatoires', ['status' => 400]);
    }

    if (!empty($droit_image_url) && !in_array($droit_image_url, ['oui', 'non'])) {
        return new WP_Error('invalid_droit_image', 'Droit à l\'image doit être oui ou non', ['status' => 400]);
    }

    // mise à jour du participant
    $data = [
        'nom' => $nom,
        'prenom' => $prenom,
        'taille_tshirt' => $taille_tshirt,
        'regime_alimentaire' => $regime_alimentaire,
        'updated_at' => current_time('mysql')
    ];

    $formats = ['%s', '%s', '%s', '%s', '%s'];

    // ajouter les champs conditionnels
    if (!empty($date_naissance)) {
        $data['date_naissance'] = $date_naissance;
        $formats[] = '%s';
    }
    if (!empty($genre)) {
        $data['genre'] = $genre;
        $formats[] = '%s';
    }
    if (!empty($numero_licence)) {
        $data['numero_licence'] = $numero_licence;
        $formats[] = '%s';
    }
    if (!empty($telephone)) {
        $data['telephone'] = $telephone;
        $formats[] = '%s';
    }
    if (!empty($email)) {
        $data['email'] = $email;
        $formats[] = '%s';
    }
    if (!empty($droit_image_url)) {
        $data['droit_image_url'] = $droit_image_url;
        $formats[] = '%s';
    }

    $result = $wpdb->update($table_name, $data, ['id' => $participant_id], $formats, ['%d']);

    if ($result === false) {
        return new WP_Error('db_error', 'Erreur lors de la mise à jour: ' . $wpdb->last_error, ['status' => 500]);
    }

    // mise à jour des allergies
    $allergies_table = $wpdb->prefix . 'hoplacup_allergies';
    
    // supprimer les anciennes allergies
    $wpdb->delete($allergies_table, ['participant_id' => $participant_id], ['%d']);
    
    // insérer les nouvelles allergies si présentes
    if (!empty($allergies)) {
        $wpdb->insert(
            $allergies_table,
            [
                'participant_id' => $participant_id,
                'allergies' => $allergies
            ],
            ['%d', '%s']
        );
    }

    return new WP_REST_Response([
        'success' => true,
        'message' => 'Participant supprimé avec succès',],
         200);
    }

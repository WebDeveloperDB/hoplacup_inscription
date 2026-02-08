<?php

// handler ajax pour sauvegarder un participant

function hoplacup_save_participant() {
    global $wpdb;
    
    
    // vérifier le nonce pour la sécurité
    check_ajax_referer('hoplacup-inscription-settings_nonce', 'nonce');
    
    // vérifier les permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Vous n\'avez pas les permissions nécessaires.'));
        return;
    }
    
    // récupérer les données POST
    $equipe_id = isset($_POST['equipe_id']) ? intval($_POST['equipe_id']) : 0;
    $type_participant = isset($_POST['type_participant']) ? sanitize_text_field($_POST['type_participant']) : '';
    $nom = isset($_POST['nom']) ? sanitize_text_field($_POST['nom']) : '';
    $prenom = isset($_POST['prenom']) ? sanitize_text_field($_POST['prenom']) : '';
    $date_naissance = isset($_POST['date_naissance']) ? sanitize_text_field($_POST['date_naissance']) : '';
    $genre = isset($_POST['genre']) ? sanitize_text_field($_POST['genre']) : '';
    $numero_licence = isset($_POST['numero_licence']) ? sanitize_text_field($_POST['numero_licence']) : '';
    $telephone = isset($_POST['telephone']) ? sanitize_text_field($_POST['telephone']) : '';
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $taille_tshirt = isset($_POST['taille_tshirt']) ? sanitize_text_field($_POST['taille_tshirt']) : '';
    $regime_alimentaire = isset($_POST['regime_alimentaire']) ? sanitize_text_field($_POST['regime_alimentaire']) : '';
    $present_repas = isset($_POST['present_repas']) ? intval($_POST['present_repas']) : 0;
    $allergies = isset($_POST['allergies']) ? sanitize_textarea_field($_POST['allergies']) : '';
    
    // DEBUG: vérifier ce qui arrive
    error_log('=== DEBUG UPLOAD ===');
    error_log('FILES: ' . print_r($_FILES, true));
    error_log('POST: ' . print_r($_POST, true));
    
    // gérer l'upload du fichier droit à l'image
    $droit_image_url = '';
    if (isset($_FILES['droit_image']) && $_FILES['droit_image']['error'] === UPLOAD_ERR_OK) {
        // créer le dossier si nécessaire
        $upload_dir = plugin_dir_path(dirname(__FILE__)) . 'uploads/droits-image/';
        if (!file_exists($upload_dir)) {
            wp_mkdir_p($upload_dir);
        }
        
        // générer un nom unique pour le fichier
        $file_extension = pathinfo($_FILES['droit_image']['name'], PATHINFO_EXTENSION);
        $file_name = 'droit_image_' . time() . '_' . uniqid() . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        // vérifier le type de fichier (PDF, JPG, PNG)
        $allowed_types = array('pdf', 'jpg', 'jpeg', 'png');
        if (!in_array(strtolower($file_extension), $allowed_types)) {
            wp_send_json_error(array('message' => 'Type de fichier non autorisé. Utilisez PDF, JPG ou PNG.'));
            return;
        }
        
        // vérifier la taille (max 5MB)
        if ($_FILES['droit_image']['size'] > 5 * 1024 * 1024) {
            wp_send_json_error(array('message' => 'Fichier trop volumineux. Maximum 5MB.'));
            return;
        }
        
        // déplacer le fichier uploadé
        if (move_uploaded_file($_FILES['droit_image']['tmp_name'], $file_path)) {
            $droit_image_url = plugin_dir_url(dirname(__FILE__)) . 'uploads/droits-image/' . $file_name;
        }
    }
    
    // valider les champs obligatoires
    if (empty($equipe_id) || empty($type_participant) || empty($nom) || empty($prenom)) {
        wp_send_json_error(array('message' => 'Champs obligatoires manquants.'));
        return;
    }
    
    // insérer dans la table participants
    $table_participants = $wpdb->prefix . 'hoplacup_participants';
    
    $result = $wpdb->insert(
        $table_participants,
        array(
            'equipe_id' => $equipe_id,
            'type_participant' => $type_participant,
            'nom' => $nom,
            'prenom' => $prenom,
            'date_naissance' => $date_naissance,
            'genre' => $genre,
            'numero_licence' => $numero_licence,
            'telephone' => $telephone,
            'email' => $email,
            'taille_tshirt' => $taille_tshirt,
            'regime_alimentaire' => $regime_alimentaire,
            'present_repas' => $present_repas,
            'droit_image_url' => $droit_image_url
        ),
        array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s')
    );
    
    if ($result === false) {
        wp_send_json_error(array('message' => 'Erreur lors de l\'enregistrement en base de données.'));
        return;
    }
    
    $participant_id = $wpdb->insert_id;
    
    // si des allergies sont renseignées, les ajouter dans la table allergies
    if (!empty($allergies)) {
        $table_allergies = $wpdb->prefix . 'hoplacup_allergies';
        $wpdb->insert(
            $table_allergies,
            array(
                'participant_id' => $participant_id,
                'allergies' => $allergies
            ),
            array('%d', '%s')
        );
    }
    
    // retourner succès
    wp_send_json_success(array(
        'message' => 'Participant ajouté avec succès !',
        'participant_id' => $participant_id
    ));
    
    die(); // arrêter l'exécution pour éviter tout output supplémentaire
}

<?php

// handler ajax pour modifier un participant

function hoplacup_update_participant() {
    global $wpdb;
    
    
    // vérifier le nonce pour la sécurité
    check_ajax_referer('hoplacup-inscription-settings_nonce', 'nonce');
    
    // vérifier les permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Vous n\'avez pas les permissions nécessaires.'));
        return;
    }
    
    // récupérer l'ID du participant
    $participant_id = isset($_POST['participant_id']) ? intval($_POST['participant_id']) : 0;
    
    if ($participant_id <= 0) {
        wp_send_json_error(array('message' => 'ID participant invalide.'));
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
    
    // récupérer l'ancienne URL du fichier
    $table_participants = $wpdb->prefix . 'hoplacup_participants';
    $old_participant = $wpdb->get_row($wpdb->prepare("SELECT droit_image_url FROM $table_participants WHERE id = %d", $participant_id));
    $droit_image_url = $old_participant ? $old_participant->droit_image_url : '';
    
    // gérer l'upload du nouveau fichier droit à l'image
    if (isset($_FILES['droit_image']) && $_FILES['droit_image']['error'] === UPLOAD_ERR_OK) {
        // créer le dossier si nécessaire
        $upload_dir = plugin_dir_path(dirname(__FILE__)) . 'uploads/droits-image/';
        if (!file_exists($upload_dir)) {
            wp_mkdir_p($upload_dir);
        }
        
        // supprimer l'ancien fichier si existe
        if (!empty($droit_image_url)) {
            $old_file_path = plugin_dir_path(dirname(__FILE__)) . 'uploads/droits-image/' . basename($droit_image_url);
            if (file_exists($old_file_path)) {
                unlink($old_file_path);
            }
        }
        
        // générer un nom unique pour le nouveau fichier
        $file_extension = pathinfo($_FILES['droit_image']['name'], PATHINFO_EXTENSION);
        $file_name = 'droit_image_' . time() . '_' . uniqid() . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        // vérifier le type de fichier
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
    
    // mettre à jour dans la table participants
    $table_participants = $wpdb->prefix . 'hoplacup_participants';
    
    $result = $wpdb->update(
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
        array('id' => $participant_id),
        array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s'),
        array('%d')
    );
    
    if ($result === false) {
        wp_send_json_error(array('message' => 'Erreur lors de la modification en base de données.'));
        return;
    }
    
    // mettre à jour les allergies
    $table_allergies = $wpdb->prefix . 'hoplacup_allergies';
    
    // supprimer les anciennes allergies
    $wpdb->delete($table_allergies, array('participant_id' => $participant_id), array('%d'));
    
    // ajouter les nouvelles si présentes
    if (!empty($allergies)) {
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
        'message' => 'Participant modifié avec succès !',
        'participant_id' => $participant_id
    ));
    
    die();
}

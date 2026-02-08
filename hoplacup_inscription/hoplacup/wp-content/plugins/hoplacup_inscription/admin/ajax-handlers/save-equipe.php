<?php

function hoplacup_save_equipe() {
    global $wpdb;
    
    check_ajax_referer('hoplacup-inscription-settings_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Vous n\'avez pas les permissions nécessaires.');
        return;
    }
    
    $equipe_id = isset($_POST['equipe_id']) ? intval($_POST['equipe_id']) : 0;
    $club_id = isset($_POST['club_id']) ? intval($_POST['club_id']) : 0;
    $nom_equipe = isset($_POST['nom_equipe']) ? sanitize_text_field($_POST['nom_equipe']) : '';
    $niveau = isset($_POST['niveau']) ? intval($_POST['niveau']) : 0;
    
    if (empty($club_id) || empty($nom_equipe) || empty($niveau)) {
        wp_send_json_error('Champs obligatoires manquants.');
        return;
    }
    
    $is_update = ($equipe_id > 0);
    
    error_log('DEBUG save_equipe - FILES: ' . print_r($_FILES, true));
    
    $droit_image_url = null;
    
    if (isset($_FILES['droit_image'])) {
        error_log('DEBUG - File error code: ' . $_FILES['droit_image']['error']);
    }
    
    if (isset($_FILES['droit_image']) && $_FILES['droit_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = plugin_dir_path(dirname(dirname(__FILE__))) . 'uploads/droits-image/';
        
        if (!file_exists($upload_dir)) {
            wp_mkdir_p($upload_dir);
        }
        
        $file_extension = pathinfo($_FILES['droit_image']['name'], PATHINFO_EXTENSION);
        
        if (strtolower($file_extension) !== 'pdf') {
            wp_send_json_error('Format de fichier non autorisé. Utilisez PDF uniquement.');
            return;
        }
        
        if ($_FILES['droit_image']['size'] > 5 * 1024 * 1024) {
            wp_send_json_error('Fichier trop volumineux. Maximum 5MB.');
            return;
        }
        
        $annee = date('Y');
        $nom_equipe_clean = sanitize_file_name($nom_equipe);
        $file_name = $nom_equipe_clean . '-U' . $niveau . '-' . $annee . '.pdf';
        $file_path = $upload_dir . $file_name;
        
        error_log('DEBUG - Tentative upload: ' . $file_path);
        error_log('DEBUG - Tmp file: ' . $_FILES['droit_image']['tmp_name']);
        error_log('DEBUG - Upload dir writable: ' . (is_writable($upload_dir) ? 'OUI' : 'NON'));
        
        if (move_uploaded_file($_FILES['droit_image']['tmp_name'], $file_path)) {
            $droit_image_url = plugin_dir_url(dirname(dirname(__FILE__))) . 'uploads/droits-image/' . $file_name;
            error_log('SUCCESS - File uploaded: ' . $droit_image_url);
        } else {
            $error = error_get_last();
            error_log('ERROR - move_uploaded_file failed: ' . print_r($error, true));
            wp_send_json_error('Erreur lors de l\'upload du fichier. Vérifiez les permissions.');
            return;
        }
    }
    
    $table_equipes = $wpdb->prefix . 'hoplacup_equipes';
    
    if ($is_update) {
        
        $data = array(
            'club_id' => $club_id,
            'nom_equipe' => $nom_equipe,
            'niveau' => $niveau,
            'updated_at' => current_time('mysql')
        );
        
        $formats = array('%d', '%s', '%d', '%s');
        
        if ($droit_image_url !== null) {
            $data['droit_image_url'] = $droit_image_url;
            $formats[] = '%s';
        }
        
        $result = $wpdb->update(
            $table_equipes,
            $data,
            array('id' => $equipe_id),
            $formats,
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error('Erreur lors de la mise à jour de l\'équipe : ' . $wpdb->last_error);
            return;
        }
        
        wp_send_json_success(array(
            'message' => 'Équipe mise à jour avec succès !',
            'equipe_id' => $equipe_id,
            'droit_image_url' => $droit_image_url
        ));
        
    } else {
        
        $data = array(
            'club_id' => $club_id,
            'nom_equipe' => $nom_equipe,
            'niveau' => $niveau,
            'statut_inscription' => 0,
            'created_at' => current_time('mysql')
        );
        
        $formats = array('%d', '%s', '%d', '%d', '%s');
        
        if ($droit_image_url !== null) {
            $data['droit_image_url'] = $droit_image_url;
            $formats[] = '%s';
        }
        
        $result = $wpdb->insert(
            $table_equipes,
            $data,
            $formats
        );
        
        if ($result === false) {
            wp_send_json_error('Erreur lors de la création de l\'équipe : ' . $wpdb->last_error);
            return;
        }
        
        $equipe_id = $wpdb->insert_id;
        
        wp_send_json_success(array(
            'message' => 'Équipe créée avec succès !',
            'equipe_id' => $equipe_id,
            'droit_image_url' => $droit_image_url
        ));
    }
}

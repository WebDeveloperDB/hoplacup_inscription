<?php

function hoplacup_delete_equipe() {
    global $wpdb;
    
    check_ajax_referer('hoplacup-inscription-settings_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Vous n\'avez pas les permissions nécessaires.');
        return;
    }
    
    $equipe_id = isset($_POST['equipe_id']) ? intval($_POST['equipe_id']) : 0;
    
    if (empty($equipe_id)) {
        wp_send_json_error('ID d\'équipe manquant.');
        return;
    }
    
    $table_equipes = $wpdb->prefix . 'hoplacup_equipes';
    $table_participants = $wpdb->prefix . 'hoplacup_participants';
    
   
    $equipe = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM $table_equipes WHERE id = %d", $equipe_id)
    );
    
    if (!$equipe) {
        wp_send_json_error('Équipe non trouvée.');
        return;
    }
    
    // Supprimer le fichier PDF si existe
    if (!empty($equipe->droit_image_url)) {
        $upload_dir = plugin_dir_path(dirname(dirname(__FILE__))) . 'uploads/droits-image/';
        $file_name = basename($equipe->droit_image_url);
        $file_path = $upload_dir . $file_name;
        
        if (file_exists($file_path)) {
            @unlink($file_path);
        }
    }
    
    
    $participants_deleted = $wpdb->delete(
        $table_participants,
        array('equipe_id' => $equipe_id),
        array('%d')
    );
    
    
    $result = $wpdb->delete(
        $table_equipes,
        array('id' => $equipe_id),
        array('%d')
    );
    
    if ($result === false) {
        wp_send_json_error('Erreur lors de la suppression de l\'équipe : ' . $wpdb->last_error);
        return;
    }
    
    wp_send_json_success(array(
        'message' => 'Équipe "' . $equipe->nom_equipe . '" supprimée avec succès !',
        'participants_deleted' => $participants_deleted,
        'file_deleted' => !empty($equipe->droit_image_url)
    ));
}

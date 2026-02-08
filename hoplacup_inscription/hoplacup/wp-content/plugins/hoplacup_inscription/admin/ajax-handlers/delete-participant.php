<?php


function hoplacup_delete_participant() {
    global $wpdb;
    
   
    check_ajax_referer('hoplacup-inscription-settings_nonce', 'nonce');
    
   
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Vous n\'avez pas les permissions nécessaires.'));
        return;
    }
    
    
    $participant_id = isset($_POST['participant_id']) ? intval($_POST['participant_id']) : 0;
    
    if ($participant_id <= 0) {
        wp_send_json_error(array('message' => 'ID participant invalide.'));
        return;
    }
    
    
    $participants_table = $wpdb->prefix . 'hoplacup_participants';
    $allergies_table = $wpdb->prefix . 'hoplacup_allergies';
    
    
    $wpdb->delete(
        $allergies_table,
        array('participant_id' => $participant_id),
        array('%d')
    );
    
    
    $result = $wpdb->delete(
        $participants_table,
        array('id' => $participant_id),
        array('%d')
    );
    
    if ($result === false) {
        wp_send_json_error(array('message' => 'Erreur lors de la suppression en base de données.'));
        return;
    }
    
    if ($result === 0) {
        wp_send_json_error(array('message' => 'Participant non trouvé.'));
        return;
    }
    
    
    wp_send_json_success(array(
        'message' => 'Participant supprimé avec succès !'
    ));
    
    die();
}

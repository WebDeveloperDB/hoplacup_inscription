<?php

// handler ajax pour récupérer les notifications

function hoplacup_dismiss_notifications() {
    global $wpdb;

    // vérifier le nonce pour la sécurité
    check_ajax_referer('hoplacup-inscription-settings_nonce', 'nonce');

    // vérifier les permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Vous n\'avez pas les permissions nécessaires.'));
        return;
    }

    // tables
    $notifications_table = $wpdb->prefix . 'hoplacup_notifications';
    $notification_id = isset($_POST['notification_id']) ? intval($_POST['notification_id']) : null;

    if ($notification_id === null) {
        wp_send_json_error(array('message' => 'Vous devez fournir un ID de notification.'));
    }

    // supprimer l'ID du notification
    $result = $wpdb->delete(
        $notifications_table,
        array('id' => $notification_id),
        array('%d')
    );


    if ($result === false) {
        wp_send_json_error(array('message' => 'Erreur lors de la suppression en base de données.'));
        return;
    }

    if ($result === 0) {
        wp_send_json_error(array('message' => 'Notification non trouvé.'));
        return;
    }

    // retourner succès
    wp_send_json_success(array(
        'message' => 'Notification supprimé avec succès !'
    ));

    die();
}

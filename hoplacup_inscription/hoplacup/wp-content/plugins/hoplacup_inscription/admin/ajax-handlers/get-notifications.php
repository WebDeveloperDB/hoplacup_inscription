<?php

// handler ajax pour récupérer les notifications

function hoplacup_get_notifications() {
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

    // récupérer l'ID du notification
    $result = $wpdb->get_results("SELECT * FROM $notifications_table");

    if ($result === false) {
        wp_send_json_error(array('message' => 'Erreur lors de la récupération en base de données.'));
        return;
    }

    // retourner succès
    wp_send_json_success(array(
        'data' => $result
    ));

    die();
}

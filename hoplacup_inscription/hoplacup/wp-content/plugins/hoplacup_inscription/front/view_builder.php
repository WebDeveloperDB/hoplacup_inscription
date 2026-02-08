<?php

/**
 * Charge et affiche la vue demandée
 *
 * @param string $view Nom du dossier de la vue (ex: 'programme')
 * @param array  $page_parameters Paramètres de configuration de la page
 */

require_once plugin_dir_path(__FILE__) . '../admin/controller.php';

function load_view($view, $page_parameters)
{
    // Envoyer l'en-tête avant tout output ou warning
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }

    // Récupération des paramètres de page avec valeurs par défaut
    $public_root_slug         = $page_parameters['public_root_slug']   ?? '';
    $public_root_url          = $page_parameters['public_root_url']    ?? '';
    $url                      = $page_parameters['url']                ?? '';
    $page_title               = $page_parameters['page_title']         ?? '';
    $breadcrumbs              = $page_parameters['breadcrumbs']        ?? [];

    // Styles ou scripts spécifiques à inclure dans <head> (si nécessaire)
    $styles_head = [];
    $scripts_head = [];

    // Inclusion de la vue
    $view_file = plugin_dir_path(__FILE__) . 'views/' . $view . '/index.php';
    $controller_file = plugin_dir_path(__FILE__) . 'views/' . $view . '/controller.php';

    if (file_exists($controller_file)) {
        require $controller_file;
        return;
    }

    if (file_exists($view_file)) {
        require $view_file;
    } else {
        error_log("Vue introuvable: $view_file");
        wp_die("Erreur: la vue '$view' est introuvable.");
    }
}



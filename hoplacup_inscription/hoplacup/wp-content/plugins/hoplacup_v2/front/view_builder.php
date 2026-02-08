<?php

/**
 * Charge et affiche la vue demandée
 *
 * @param string $view Nom du dossier de la vue (ex: 'programme')
 * @param array  $page_parameters Paramètres de configuration de la page
 */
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
    $url_division             = $page_parameters['url_division']       ?? '';
    $lang                     = $page_parameters['lang']               ?? '';
    $division                 = $page_parameters['division']           ?? '';
    $division_name            = $page_parameters['division_name']      ?? '';
    $page_title               = $page_parameters['page_title']         ?? '';
    $breadcrumbs              = $page_parameters['breadcrumbs']        ?? [];
    $display_switch_division  = $page_parameters['display_switch_division'] ?? false;
    $id_resource              = $page_parameters['id_resource']       ?? null;

    // Styles ou scripts spécifiques à inclure dans <head> (si nécessaire)
    $styles_head = [];

    // Inclusion de la vue
    $view_file = plugin_dir_path(__FILE__) . 'views/' . $view . '/index.php';
    if (file_exists($view_file)) {
        require $view_file;
    } else {
        error_log("Vue introuvable: $view_file");
        wp_die("Erreur: la vue '$view' est introuvable.");
    }
}

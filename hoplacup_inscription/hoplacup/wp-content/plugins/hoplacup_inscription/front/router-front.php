<?php
/**
 * Déclaration de la règle de réécriture d'URLs du plugin
 */
function hoplacup_inscription_rewrite_rule()
{
    add_rewrite_rule(
        '^inscription(?:/(en|de))?(?:/([^/]+))?(?:/([^/]+))?/?$',
        'index.php?hoplacup_inscription_param=1&lang=$matches[1]&view=$matches[2]&subview=$matches[3]',
        'top'
    );
    // Forcer la mise à jour des règles de réécriture
    flush_rewrite_rules(false);
}
add_action('init', 'hoplacup_inscription_rewrite_rule');

/**
 * Déclaration des paramètres de requête personnalisés
 */
function hoplacup_inscription_query_vars($vars)
{
    $vars[] = 'hoplacup_inscription_param';
    $vars[] = 'lang';
    $vars[] = 'view';
    $vars[] = 'subview';
    return $vars;
}
add_filter('query_vars', 'hoplacup_inscription_query_vars');


/**
 * Fonction qui s'occupe "d'overrider" l'affichage par défaut de Wordpress
 */
function hoplacup_inscription_template_redirect()
{
    global $public_root_slug;
    $public_root_slug = Hoplacup_inscription::PUBLIC_ROOT_SLUG;

    $hoplacup_inscription_param = get_query_var('hoplacup_inscription_param');
    $view = get_query_var('view');
    $subview = get_query_var('subview');

    if ($hoplacup_inscription_param) {
        // Vérifier que le fichier view_builder.php existe
        $view_builder_path = plugin_dir_path(__FILE__) . 'view_builder.php';
        if (!file_exists($view_builder_path)) {
            return;
        }

        // Charger le builder de la vue
        require_once $view_builder_path;
        $page_parameters = array();
        $page_parameters['public_root_slug'] = $public_root_slug;
        $page_parameters['public_root_url'] = site_url() . '/inscription';
        $page_parameters['url'] = site_url() . '/inscription';
        $page_parameters['page_title'] = 'Hopla Cup';
        $page_parameters['view'] = '';
        $page_parameters['breadcrumbs'] = array();

        if (function_exists('load_view')) {
            if (!isset($view) || $view == '') {
                load_view('home', $page_parameters);
                exit;
            }

            switch ($view) {
                case 'login':
                    $page_parameters['url'] .= '/login';
                    $page_parameters['breadcrumbs'][] = ['title' => "Login", 'link' => $page_parameters['url']];

                    load_view('login', $page_parameters);
                    exit;

                case 'equipes':
                    $page_parameters['url'] .= '/equipes';
                    $page_parameters['breadcrumbs'][] = ['title' => "Equipes", 'link' => $page_parameters['url']];
                    
                    // Si on a une sous-vue (details, etc.)
                    if ($subview === 'details') {
                        $page_parameters['url'] .= '/details';
                        $page_parameters['breadcrumbs'][] = ['title' => "Détails", 'link' => $page_parameters['url']];
                        load_view('equipes/détails', $page_parameters);
                        exit;
                    }
                    
                    load_view('equipes', $page_parameters);
                    exit;
            }
        }
    }
}
add_action('template_redirect', 'hoplacup_inscription_template_redirect');
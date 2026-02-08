<?php
/**
 * Déclaration de la règle de réécriture d'URLs du plugin
 */
function hoplacup_rewrite_rule()
{
    // Règle principale sans gestion de langue dans l'URL
    add_rewrite_rule(
        '^tournois/?((u13|u9|u11)(?:/([^/]+))?(?:/([A-Za-z0-9]+))?/?)?$',
        'index.php?hoplacup_param=1&division=$matches[2]&rubrique=$matches[3]&id_resource=$matches[4]',
        'top'
    );
    // Règles pour home-division
    add_rewrite_rule(
        '^home-division/([0-9]+)/?$',
        'index.php?hoplacup_param=1&rubrique=home-division&id_resource=$matches[1]',
        'top'
    );
    // Règles pour programme
    add_rewrite_rule(
        '^home-division/programme/?$', 
        'index.php?hoplacup_param=1&rubrique=programme', 
        'top'
    );
    // Règles pour équipes
    add_rewrite_rule(
        '^home-division/equipes/?$',
        'index.php?hoplacup_param=1&rubrique=equipes',
        'top'
    );
    // Règles pour poules
    add_rewrite_rule(
        '^home-division/poules/?$',
        'index.php?hoplacup_param=1&rubrique=poules',
        'top'
    );
    // Règles pour screen-diapo et screen-info sans division
    add_rewrite_rule(
        '^tournois/screen-diapo/?$',
        'index.php?hoplacup_param=1&rubrique=screen-diapo',
        'top'
    );
    add_rewrite_rule(
        '^tournois/screen-info/?$',
        'index.php?hoplacup_param=1&rubrique=screen-info',
        'top'
    );
    // Règles pour classement-final
    add_rewrite_rule(
        '^home-division/classement-final/?$',
        'index.php?hoplacup_param=1&rubrique=classement-final',
        'top'
    );
    // Règles pour playoffs
    add_rewrite_rule(
        '^home-division/playoffs/?$',
        'index.php?hoplacup_param=1&rubrique=playoffs',
        'top'
    );
    // Forcer la mise à jour des règles de réécriture
    flush_rewrite_rules(false);
}
add_action('init', 'hoplacup_rewrite_rule');

/**
 * Déclaration des paramètres de requête personnalisés
 */
function hoplacup_query_vars($vars)
{
    $vars[] = 'hoplacup_param';
    $vars[] = 'division';
    $vars[] = 'rubrique'; 
    $vars[] = 'id_resource'; 
    $vars[] = 'id_tournoi';
    $vars[] = 'id_equipe';
    $vars[] = 'jour_num';
    return $vars;
}
add_filter('query_vars', 'hoplacup_query_vars');


/**
 * Fonction qui s'occupe "d'overrider" l'affichage par défaut de Wordpress
 */
function hoplacup_template_redirect()
{
    global $public_root_slug;
    $public_root_slug = HoplaCupV2::PUBLIC_ROOT_SLUG;
    $hoplacup_param = get_query_var('hoplacup_param');
    $division       = get_query_var('division');
    $rubrique       = get_query_var('rubrique');
    $id_resource    = get_query_var('id_resource');
    
    // Utiliser la langue de session
    $lang = hoplacup_get_current_lang();
    
    // Activer la journalisation pour le débogage
    error_log('hoplacup_param: ' . print_r($hoplacup_param, true));
    error_log('lang: ' . print_r($lang, true));
    error_log('division: ' . print_r($division, true));
    error_log('rubrique: ' . print_r($rubrique, true));
    error_log('id_resource: ' . print_r($id_resource, true));
    
    if ($hoplacup_param) {
        // Vérifier que le fichier view_builder.php existe
        $view_builder_path = plugin_dir_path(__FILE__) . 'view_builder.php';
        if (!file_exists($view_builder_path)) {
            error_log('Le fichier view_builder.php est introuvable: ' . $view_builder_path);
            return;
        }
        
        // Charger le builder de la vue
        require_once $view_builder_path;
        $page_parameters = array();
        $page_parameters['public_root_slug'] = $public_root_slug;
        $page_parameters['public_root_url'] = site_url() . '/tournois';
        $page_parameters['url'] = site_url() . '/tournois';
        $page_parameters['url_division'] = '';
        $page_parameters['lang'] = $lang;
        $page_parameters['division'] = '';
        $page_parameters['division_name'] = '';
        $page_parameters['page_title'] = 'Hopla Cup';
        $page_parameters['view'] = '';
        $page_parameters['display_switch_division'] = false;
        $page_parameters['id_resource'] = $id_resource;
        $page_parameters['breadcrumbs'] = array();
        
        // Première étape du fil d'ariane
        $page_parameters['breadcrumbs']['tournois'] = [
            'title' => defined('TOURNOIS') ? TOURNOIS : 'Tournois', 
            'link' => $page_parameters['url']
        ];
        
        // Charger le fichier de traduction
        switch ($lang) {
            case 'de':
                $translation_path = plugin_dir_path(__FILE__) . 'translations/text-de.php';
                if (!file_exists($translation_path)) {
                    error_log('Fichier de traduction allemand introuvable: ' . $translation_path);
                    require_once plugin_dir_path(__FILE__) . 'translations/text-fr.php';
                } else {
                    require_once $translation_path;
                }
                break;
            case 'en':
                $translation_path = plugin_dir_path(__FILE__) . 'translations/text-en.php';
                if (!file_exists($translation_path)) {
                    error_log('Fichier de traduction anglais introuvable: ' . $translation_path);
                    require_once plugin_dir_path(__FILE__) . 'translations/text-fr.php';
                } else {
                    require_once $translation_path;
                }
                break;
            default:
                $translation_path = plugin_dir_path(__FILE__) . 'translations/text-fr.php';
                if (!file_exists($translation_path)) {
                    error_log('Fichier de traduction français introuvable: ' . $translation_path);
                } else {
                    require_once $translation_path;
                }
                break;
        }
        
        // Traitement des routes sans division (screen-diapo et screen-info)
        if ($rubrique === 'screen-info') {
            error_log('Rubrique screen-info déclenchée sans division');
            $page_parameters['url'] .= '/screen-info';
            $page_parameters['url_division'] .= '/screen-info';
            
            if (function_exists('load_view')) {
                load_view('screen-info', $page_parameters);
                exit;
            } else {
                error_log('La fonction load_view n\'est pas définie!');
                wp_die('Erreur : La fonction load_view n\'est pas définie.');
            }
        }
        
        if ($rubrique === 'screen-diapo') {
            error_log('Rubrique screen-diapo déclenchée sans division');
            $page_parameters['url'] .= '/screen-diapo';
            $page_parameters['url_division'] .= '/screen-diapo';
            $page_parameters['breadcrumbs'][] = ['title' => 'screenDiapo', 'link' => $page_parameters['url']];
            
            if (function_exists('load_view')) {
                load_view('screen-diapo', $page_parameters);
                exit;
            } else {
                error_log('La fonction load_view n\'est pas définie!');
                wp_die('Erreur : La fonction load_view n\'est pas définie.');
            }
        }
        
        if ($rubrique === 'home-division' && isset($id_resource)) {
            $page_parameters['id_resource'] = $id_resource;
            if (function_exists('load_view')) {
                load_view('home-division', $page_parameters);
                exit;
            } else {
                error_log('La fonction load_view n\'est pas définie!');
                wp_die('Erreur : La fonction load_view n\'est pas définie.');
            }
        }
        
        if ($rubrique === 'programme') {
            $page_parameters['jour'] = get_query_var('jour');
            $page_parameters['jour_num'] = get_query_var('jour_num');
            $page_parameters['url'] .= '/programme';
            $page_parameters['breadcrumbs'][] = ['title' => defined('PROGRAMME2') ? PROGRAMME2 : 'Programme', 'link' => $page_parameters['url']];
            
            if (function_exists('load_view')) {
                load_view('programme', $page_parameters);
                exit;
            } else {
                error_log('La fonction load_view n\'est pas définie!');
                wp_die('Erreur : La fonction load_view n\'est pas définie.');
            }
        }
        
        if ($rubrique === 'equipes') {
            $page_parameters['url'] .= '/equipes';
            $page_parameters['url_division'] .= '/equipes';
            $page_parameters['breadcrumbs'][] = ['title' => defined('LISTEEQUIPE') ? LISTEEQUIPE : 'Liste des équipes', 'link' => $page_parameters['url']];
            
            if (function_exists('load_view')) {
                load_view('equipes', $page_parameters);
                exit;
            } else {
                error_log('La fonction load_view n\'est pas définie!');
                wp_die('Erreur : La fonction load_view n\'est pas définie.');
            }
        }
        
        if ($rubrique === 'poules') {
            $page_parameters['url'] .= '/poules';
            $page_parameters['url_division'] .= '/poules';
            $page_parameters['breadcrumbs'][] = ['title' => defined('POULES') ? POULES : 'Poules', 'link' => $page_parameters['url']];
            $page_parameters['id_tournoi'] = get_query_var('id_tournoi');
            
            if (function_exists('load_view')) {
                load_view('poules', $page_parameters);
                exit;
            } else {
                error_log('La fonction load_view n\'est pas définie!');
                wp_die('Erreur : La fonction load_view n\'est pas définie.');
            }
        }
        
        if ($rubrique === 'playoffs') {
            $page_parameters['url'] .= '/playoffs';
            $page_parameters['url_division'] .= '/playoffs';
            $page_parameters['breadcrumbs'][] = ['title' => 'Playoffs', 'link' => $page_parameters['url']];
            $page_parameters['id_tournoi'] = get_query_var('id_tournoi');
            
            if (function_exists('load_view')) {
                load_view('playoffs', $page_parameters);
                exit;
            } else {
                error_log('La fonction load_view n\'est pas définie!');
                wp_die('Erreur : La fonction load_view n\'est pas définie.');
            }
        }
        
        if ($rubrique === 'classement-final') {
            $page_parameters['url'] .= '/classement-final';
            $page_parameters['url_division'] .= '/classement-final';
            $page_parameters['breadcrumbs'][] = ['title' => defined('CLASSEMENTFINAL') ? CLASSEMENTFINAL : 'Classement Final', 'link' => $page_parameters['url']];
            
            if (function_exists('load_view')) {
                load_view('classement-final', $page_parameters);
                exit;
            } else {
                error_log('La fonction load_view n\'est pas définie!');
                wp_die('Erreur : La fonction load_view n\'est pas définie.');
            }
        }
        
        // Si pas de division, afficher l'accueil des Tournois
        if (!isset($division) || $division == '') {
            if (function_exists('load_view')) {
                load_view('home-tournois', $page_parameters);
                exit;
            } else {
                error_log('La fonction load_view n\'est pas définie!');
                wp_die('Erreur : La fonction load_view n\'est pas définie.');
            }
        }
        
        // Définir le nom de la division
        if ($division === 'u9') {
            $page_parameters['division_name'] = 'U-9';
        } elseif ($division === 'u11') {
            $page_parameters['division_name'] = 'U-11';
        } else {
            $page_parameters['division_name'] = 'U-13';
        }
        
        $page_parameters['url'] .= '/' . $division;
        $page_parameters['division'] = $division;
        $page_parameters['breadcrumbs']['division'] = ['title' => $page_parameters['division_name'], 'link' => $page_parameters['url']];
        
        // Si pas de page spécifiée, afficher l'accueil de la division
        if (!isset($rubrique) || $rubrique == '') {
            if (function_exists('load_view')) {
                load_view('home-division', $page_parameters);
                exit;
            } else {
                error_log('La fonction load_view n\'est pas définie!');
                wp_die('Erreur : La fonction load_view n\'est pas définie.');
            }
        }
        
        // Charger la vue correspondante à la rubrique
        switch ($rubrique) {
            case 'programme':
                $page_parameters['url'] .= '/programme';
                $page_parameters['url_division'] .= '/programme';
                $page_parameters['breadcrumbs'][] = ['title' => defined('PROGRAMME') ? PROGRAMME : 'Programme', 'link' => $page_parameters['url']];
                $page_parameters['jour'] = get_query_var('jour');
                $page_parameters['jour_num'] = get_query_var('jour_num');
                
                if (function_exists('load_view')) {
                    load_view('programme', $page_parameters);
                    exit;
                } else {
                    error_log('La fonction load_view n\'est pas définie!');
                    wp_die('Erreur : La fonction load_view n\'est pas définie.');
                }          
            
            case 'equipes':
                $page_parameters['url'] .= '/equipes';
                $page_parameters['url_division'] .= '/equipes';
                $page_parameters['breadcrumbs'][] = ['title' => defined('LISTEEQUIPE') ? LISTEEQUIPE : 'Liste des équipes', 'link' => $page_parameters['url']];
                
                if (function_exists('load_view')) {
                    load_view('equipes', $page_parameters);
                    exit;
                } else {
                    error_log('La fonction load_view n\'est pas définie!');
                    wp_die('Erreur : La fonction load_view n\'est pas définie.');
                }
            
            case 'poules':
                $page_parameters['url'] .= '/poules';
                $page_parameters['url_division'] .= '/poules';
                $page_parameters['breadcrumbs'][] = ['title' => defined('POULES') ? POULES : 'Poules', 'link' => $page_parameters['url']];
                
                if (function_exists('load_view')) {
                    load_view('poules', $page_parameters);
                    exit;
                } else {
                    error_log('La fonction load_view n\'est pas définie!');
                    wp_die('Erreur : La fonction load_view n\'est pas définie.');
                }
            
            case 'playoffs':
                $page_parameters['url'] .= '/playoffs';
                $page_parameters['url_division'] .= '/playoffs';
                $page_parameters['breadcrumbs'][] = ['title' => 'Playoffs', 'link' => $page_parameters['url']];
                
                if (function_exists('load_view')) {
                    load_view('playoffs', $page_parameters);
                    exit;
                } else {
                    error_log('La fonction load_view n\'est pas définie!');
                    wp_die('Erreur : La fonction load_view n\'est pas définie.');
                }
            
            case 'classement-final':
                $page_parameters['url'] .= '/classement-final';
                $page_parameters['url_division'] .= '/classement-final';
                $page_parameters['breadcrumbs'][] = ['title' => defined('CLASSEMENTFINAL') ? CLASSEMENTFINAL : 'Classement Final', 'link' => $page_parameters['url']];
                
                if (function_exists('load_view')) {
                    load_view('classement-final', $page_parameters);
                    exit;
                } else {
                    error_log('La fonction load_view n\'est pas définie!');
                    wp_die('Erreur : La fonction load_view n\'est pas définie.');
                }
            
            case 'screen-info':
                $page_parameters['url'] .= '/screen-info';
                $page_parameters['url_division'] .= '/screen-info';
                $page_parameters['breadcrumbs'][] = ['title' => 'screenInfo', 'link' => $page_parameters['url']];
                
                if (function_exists('load_view')) {
                    load_view('screen-info', $page_parameters);
                    exit;
                } else {
                    error_log('La fonction load_view n\'est pas définie!');
                    wp_die('Erreur : La fonction load_view n\'est pas définie.');
                }
            
            case 'screen-diapo':
                $page_parameters['url'] .= '/screen-diapo';
                $page_parameters['url_division'] .= '/screen-diapo';
                $page_parameters['breadcrumbs'][] = ['title' => 'screenDiapo', 'link' => $page_parameters['url']];
                
                if (function_exists('load_view')) {
                    load_view('screen-diapo', $page_parameters);
                    exit;
                } else {
                    error_log('La fonction load_view n\'est pas définie!');
                    wp_die('Erreur : La fonction load_view n\'est pas définie.');
                }
            
            default:
                error_log("Page inconnue - Langue : $lang, Division : $division, Rubrique: $rubrique, ID de la ressource : $id_resource");
                wp_die('Page non trouvée.');
                break;
        }
    }
}
add_action('template_redirect', 'hoplacup_template_redirect');


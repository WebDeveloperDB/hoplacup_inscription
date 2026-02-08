<?php

/**
 * 
 * Controller admin
 * Récupère et génère la view (equipes, division etc.)
 * 
 */

require_once(ABSPATH . 'wp-includes/pluggable.php');

class Plugin_HoplaCup_Admin_Controller
{

    private $view; // stocke le nom de la view (le même que son nom de dossier)
    private $view_html; // stocke le path du template de la view
    private $model; // stocke le path du fichier de données (model) de la view
    private $styles; // stocke les feuilles de styles
    private $scripts; // stocke les scripts
    private $views = []; // views définies dans admin_views.php
    private $menu_views = []; // Array de views à afficher dans le menu
    private $localize_data; //
    private $user_role_type; // Nouveau: stocke le type de rôle de l'utilisateur

    public $settings_root; // Défini dans fichier racine du plugin Ex : options-general.php?page=hoplacup-v2-settings';

    public function __construct()
    {
        // Détermine le type de rôle de l'utilisateur courant
        $this->set_user_role_type();
        
        // si requete vers interface des settings du plugin, charge la vue
        if (isset($_GET['page']) && $_GET['page'] === 'hoplacup-v2-settings') {
            $this->init_page();
        }
    }

    /**
     * Détermine et stocke le type de rôle de l'utilisateur
     */
    private function set_user_role_type()
    {
        if (current_user_can('hoplacup_administrateur')) {
            $this->user_role_type = 'admin';
        } elseif (current_user_can('hoplacup_gestionnaire')) {
            $this->user_role_type = 'gestionnaire';
        } elseif (current_user_can('hoplacup_arbitre')) {
            $this->user_role_type = 'arbitre';
        } else {
            $this->user_role_type = 'none';
        }
    }

    /**
     * Retourne le type de rôle de l'utilisateur
     */
    public function get_user_role_type()
    {
        return $this->user_role_type;
    }

    /**
     * Vérifie si l'utilisateur a accès à une vue spécifique
     */
    public function user_can_access_view($view)
    {
        $role_permissions = [
            'admin' => ['tournois', 'divisions', 'clubs', 'terrains', 'logo', 'documentation'],
            'gestionnaire' => ['tournois'],
            'arbitre' => ['matchs']
        ];

        return in_array($view, $role_permissions[$this->user_role_type] ?? []);
    }

    /**
     * Vérifie si l'utilisateur a accès complet à la vue tournois (admin) ou accès limité (gestionnaire)
     */
    public function has_full_tournois_access()
    {
        return $this->user_role_type === 'admin';
    }

    /**
     * init_hooks
     * -> Ajout du lien plugin hoplacup dans le menu settings
     */
    public function init_hooks()
    {
        add_action('admin_menu', array($this, 'add_plugin_submenu'));
    }

    /**
     * Vérifie si l'utilisateur a les capacités requises
     */
    function user_has_capabilities($capabilities) {
        foreach ($capabilities as $capability) {
            if (current_user_can($capability)) {
                return true;
            }
        }
        return false;
    }

    public function add_plugin_submenu()
    {
        // Vérifie si l'utilisateur a au moins un des rôles autorisés
        if ($this->user_has_capabilities(['hoplacup_arbitre', 'hoplacup_gestionnaire', 'hoplacup_administrateur'])) {
            add_menu_page(
                'HoplaCup V2',
                'HoplaCup V2',
                'access_hoplacup', // Utilise notre capacité personnalisée au lieu de 'read'
                'hoplacup-v2-settings',
                array($this, 'render_dashboard'),
                'dashicons-sos',
                30 // Position dans le menu (optionnel)
            );

            foreach ($this->get_menu_views() as $menu_view => $menu_title) {
                add_submenu_page(
                    'hoplacup-v2-settings',
                    $menu_title,
                    $menu_title,
                    'access_hoplacup', // Utilise notre capacité personnalisée
                    'hoplacup-v2-settings&view=' . $menu_view,
                    array($this, 'render_dashboard')
                );
            }
            remove_submenu_page('hoplacup-v2-settings', 'hoplacup-v2-settings');
        }
    }


    /**
     * init_page
     */
    public function init_page()
    {
        $this->styles[] = array(
            'name' => 'global-style',
            'url' => plugin_dir_url(__FILE__) . 'assets/global.css',
            'dependencies' => array(),
            'version' => '1.0.0',
            'media' => 'all'
        );

        $view_scripts = array(
            array(
                'name' => 'sweetalert2',
                'url' => 'https://cdn.jsdelivr.net/npm/sweetalert2@11',
                'dependencies' => array('jquery'),
                'version' => null,
                'in_footer' => true,
                'localize' => array(
                    'object_name' => 'hoplacup_v2_ajax_obj',
                    'data' => array(
                        'ajax_url' => admin_url('admin-ajax.php'),
                        'user_role' => $this->user_role_type, // Passe le rôle au JavaScript
                    )
                )
            )
        );
        $this->add_scripts($view_scripts);

        add_action('admin_enqueue_scripts', array($this, 'enqueue_styles'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        $this->register_views();
        $this->handle_view_request();
    }

    /**
     * Ajoute les scripts
     */
    public function enqueue_scripts()
    {
        if (!empty($this->scripts)) {
            foreach ($this->scripts as $script) {
                wp_enqueue_script($script['name'], $script['url'], $script['dependencies'], $script['version'], $script['in_footer']);
                if (isset($script['localize'])) {
                    $script['localize']['data']['nonce'] = wp_create_nonce('hoplacup_v2_nonce');
                    $script['localize']['data']['user_role'] = $this->user_role_type;
                    wp_localize_script($script['name'], $script['localize']['object_name'], $script['localize']['data']);
                }
            }
        }
    }

    /**
     * Ajoute les feuilles Css
     */
    public function enqueue_styles()
    {
        if (!empty($this->styles)) {
            foreach ($this->styles as $style) {
                wp_enqueue_style($style['name'], $style['url'], $style['dependencies'], $style['version'], $style['media']);
            }
        }
    }

    /**
     * Détermine la view selon le rôle de l'utilisateur
     */
    public function handle_view_request()
    {
        // Vues par défaut selon le rôle
        $default_views = [
            'admin' => 'tournois',
            'gestionnaire' => 'tournois',
            'arbitre' => 'matchs'
        ];

        $default_view = $default_views[$this->user_role_type] ?? 'matchs';
        $requested_view = isset($_GET['view']) ? sanitize_text_field($_GET['view']) : $default_view;

        // Vérifie si l'utilisateur a accès à la vue demandée
        if (!$this->user_can_access_view($requested_view)) {
            $requested_view = $default_view;
        }

        // Vérifie que la vue existe dans la liste des vues définies
        if (in_array($requested_view, $this->views)) {
            $this->set_view($requested_view);
        } else {
            $this->set_view($default_view);
        }

        require_once(plugin_dir_path(__FILE__) . 'views/' . $this->get_view() . '/controller.php');
    }

    private function generate_handle_name($url)
    {
        return basename($url, '.' . pathinfo($url, PATHINFO_EXTENSION));
    }

    /**
     * Méthode d'ajout de feuilles de styles
     */
    public function add_styles($additional_styles)
    {
        $this->styles = isset($this->styles[0]) ? array_merge($this->styles, $additional_styles) : $additional_styles;
    }

    public function add_cssfile($url, $name = null, $version = '1.0.0', $media = 'all')
    {
        if ($name === null) {
            $name = $this->generate_handle_name($url);
        }
        $this->styles[] = array(
            'name' => $name,
            'url' => $url,
            'dependencies' => array(),
            'version' => $version,
            'media' => $media
        );
    }

    /**
     * Méthode d'ajout de scripts
     */
    public function add_scripts($additional_scripts)
    {
        $this->scripts = isset($this->scripts[0]) ? array_merge($this->scripts, $additional_scripts) : $additional_scripts;
    }

    public function add_jsfile($url, $options = array())
    {
        $default_options = array(
            'name' => $this->generate_handle_name($url),
            'dependencies' => array('jquery'),
            'version' => '1.0.0',
            'in_footer' => true,
            'localize' => null
        );
        $options = array_merge($default_options, $options);
        $script = array(
            'name' => $options['name'],
            'url' => $url,
            'dependencies' => $options['dependencies'],
            'version' => $options['version'],
            'in_footer' => $options['in_footer']
        );
        if ($options['localize']) {
            $script['localize'] = $options['localize'];
        }
        $this->scripts[] = $script;
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Set/Get view
     */
    public function set_view_html($template)
    {
        $this->view_html = $template;
    }
    public function get_view_html()
    {
        return $this->view_html;
    }

    /**
     * Render dashboard view
     */
    public function render_dashboard()
    {
        require_once($this->get_model());
        require_once(plugin_dir_path(__FILE__) . '/dashboard.php');
    }

    /**
     * Set/Get view
     */
    public function set_view($view)
    {
        $this->view = $view;
    }
    public function get_view()
    {
        return $this->view;
    }

    /**
     * Set/Get model
     */
    public function set_model($model)
    {
        $this->model = $model;
    }
    public function get_model()
    {
        return $this->model;
    }

    /**
     * Set/Get admin/menu views
     */
    public function register_views()
    {
        require_once(plugin_dir_path(__FILE__) . 'admin_views.php');
        $this->views = $admin_views;
        $this->menu_views = $menu_views;
    }
    public function get_views()
    {
        return $this->views;
    }
    public function get_menu_views()
    {
        return $this->menu_views;
    }

    /**
     * Objet localize data, necessaire aux fichiers de scripts
     */
    public function create_localize_data()
    {
        $this->localize_data = array(
            'object_name' => 'hoplacup_v2_ajax_obj',
            'data' => array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'user_role' => $this->user_role_type,
            )
        );
    }
    public function get_localize_data()
    {
        return $this->localize_data;
    }

    /**
     * Prise en charge des requêtes ajax
     */
    public function register_ajax_handlers()
    {
        $ajax_handlers = include(plugin_dir_path(__FILE__) . 'ajax-handlers.php');
        foreach ($ajax_handlers as $action => $file) {
            require_once $file;
            add_action("wp_ajax_$action", $action);
        }
    }
}

class ImageUpload {
    private $upload_dir;

    public function __construct() {
        $this->upload_dir = $this->get_plugin_dir() . '/hoplacup_v2/uploads';
        $this->create_upload_dir();
    }

    private function get_plugin_dir() {
        if (defined('WP_SITEURL')) {
            $base_url = WP_SITEURL;
        } else {
            $base_url = get_option('siteurl');
        }
        return str_replace($base_url, ABSPATH, plugins_url());
    }

    private function create_upload_dir() {
        if (!file_exists($this->upload_dir)) {
            chmod($this->get_plugin_dir() . '/hoplacup_v2', 0755);
            wp_mkdir_p($this->upload_dir);
        }
    }

    private function show_error($message) { ?>
        <script>
            jQuery(document).ready(function($) {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: '<?= $message ?>',
                });
            });
        </script>
    <?php }

    public function upload_images($files) {
        $file_extension = pathinfo($files['name'], PATHINFO_EXTENSION);
        $uniq_file_name = uniqid('img_', true) . '.' . $file_extension;
        $target_upload_file = $this->upload_dir . '/' . basename($uniq_file_name);

        if (move_uploaded_file($files['tmp_name'], $target_upload_file)) {
            $uploaded_file_url = plugins_url('uploads/' . $uniq_file_name, dirname(__FILE__));
            return $uploaded_file_url;
        } else {
            $this->show_error('Erreur lors de l\'upload du fichier');
            return false;
        }
    }

    public function delete_file($fileName){
        $filePath = $this->upload_dir . '/' . basename($fileName);

        if(!file_exists($filePath)){
            return [
                'success' => false,
                'message' => "Le fichier spécifié n'existe pas : $filePath"
            ];
        }

        if(unlink($filePath)){
            return [
                'success' => true,
                'message' => "Fichier supprimé avec succès : $filePath"
            ];
        }else {
            return [
                'success' => false,
                'message' => "Erreur lors de la suppression du fichier : $filePath"
            ];
        }
    }

    public function delete_file_by_url($fileUrl){
        $filesUrl = '/wp-content/plugins/hoplacup_v2/uploads/';
        $parsedUrl = parse_url($fileUrl);
        $fileName = str_replace($filesUrl, '', $parsedUrl['path']);
        return $this->delete_file($fileName);
    }
}

 /**
 * Gestionnaire de rôles pour HoplaCup V2
 * Crée et gère les rôles personnalisés
 */

class HoplaCup_Roles_Manager
{
    public function __construct()
    {
        // Hook pour créer les rôles lors de l'activation du plugin
        register_activation_hook(__FILE__, array($this, 'create_custom_roles'));
        
        // Hook pour supprimer les rôles lors de la désactivation
        register_deactivation_hook(__FILE__, array($this, 'remove_custom_roles'));
        
        // Hook pour masquer les éléments du menu admin
        add_action('admin_menu', array($this, 'remove_admin_menu_items'), 999);
        
        // Hook pour masquer la barre d'admin sur le front-end
        add_action('init', array($this, 'hide_admin_bar_for_hoplacup_users'));
        
        // Hook pour rediriger vers le plugin après connexion
        add_filter('login_redirect', array($this, 'redirect_after_login'), 10, 3);
        
        // Hook pour personnaliser le tableau de bord
        add_action('wp_dashboard_setup', array($this, 'remove_dashboard_widgets'));
    }

    /**
     * Crée les rôles personnalisés avec les capacités minimales
     */
    public function create_custom_roles()
    {
        // Capacités minimales - SEULEMENT accès au plugin HoplaCup
        $minimal_capabilities = array(
            'access_hoplacup' => true,
        );

        // Rôle Arbitre - Accès minimal au plugin
        add_role(
            'hoplacup_arbitre',
            'HoplaCup Arbitre',
            array_merge($minimal_capabilities, array(
                'hoplacup_arbitre' => true,
            ))
        );

        // Rôle Gestionnaire - Accès intermédiaire au plugin
        add_role(
            'hoplacup_gestionnaire',
            'HoplaCup Gestionnaire',
            array_merge($minimal_capabilities, array(
                'hoplacup_gestionnaire' => true,
                'manage_tournois' => true,
            ))
        );

        // Rôle Administrateur HoplaCup - Toutes les capacités du plugin
        add_role(
            'hoplacup_administrateur',
            'HoplaCup Administrateur',
            array_merge($minimal_capabilities, array(
                'hoplacup_administrateur' => true,
                'manage_tournois' => true,
                'manage_divisions' => true,
                'manage_clubs' => true,
                'manage_terrains' => true,
                'manage_logos' => true,
            ))
        );

        // Ajoute les capacités au rôle administrateur WordPress natif
        $admin_role = get_role('administrator');
        if ($admin_role) {
            $admin_role->add_cap('hoplacup_administrateur');
            $admin_role->add_cap('access_hoplacup');
            $admin_role->add_cap('manage_tournois');
            $admin_role->add_cap('manage_divisions');
            $admin_role->add_cap('manage_clubs');
            $admin_role->add_cap('manage_terrains');
            $admin_role->add_cap('manage_logos');
        }
    }

    /**
     * Supprime tous les éléments du menu admin sauf HoplaCup pour les utilisateurs HoplaCup
     */
    public function remove_admin_menu_items()
    {
        $current_user = wp_get_current_user();
        $hoplacup_roles = ['hoplacup_arbitre', 'hoplacup_gestionnaire', 'hoplacup_administrateur'];
        
        // Vérifie si l'utilisateur a un rôle HoplaCup (mais pas administrateur WordPress)
        $has_hoplacup_role = array_intersect($hoplacup_roles, $current_user->roles);
        $is_wp_admin = in_array('administrator', $current_user->roles);
        
        if ($has_hoplacup_role && !$is_wp_admin) {
            // Supprime tous les éléments du menu par défaut
            remove_menu_page('index.php');                  // Tableau de bord
            remove_menu_page('edit.php');                   // Articles
            remove_menu_page('upload.php');                 // Médias
            remove_menu_page('edit.php?post_type=page');    // Pages
            remove_menu_page('edit-comments.php');          // Commentaires
            remove_menu_page('themes.php');                 // Apparence
            remove_menu_page('plugins.php');                // Extensions
            remove_menu_page('users.php');                  // Utilisateurs
            remove_menu_page('tools.php');                  // Outils
            remove_menu_page('options-general.php');        // Réglages
            remove_menu_page('edit.php?post_type=acf-field-group'); // ACF si présent
            
            // Supprime aussi les sous-menus qui pourraient rester
            remove_submenu_page('index.php', 'update-core.php');
            
            // Supprime la barre d'outils en haut
            show_admin_bar(false);
        }
    }

    /**
     * Masque la barre d'administration pour les utilisateurs HoplaCup
     */
    public function hide_admin_bar_for_hoplacup_users()
    {
        $current_user = wp_get_current_user();
        $hoplacup_roles = ['hoplacup_arbitre', 'hoplacup_gestionnaire', 'hoplacup_administrateur'];
        
        $has_hoplacup_role = array_intersect($hoplacup_roles, $current_user->roles);
        $is_wp_admin = in_array('administrator', $current_user->roles);
        
        if ($has_hoplacup_role && !$is_wp_admin) {
            show_admin_bar(false);
        }
    }

    /**
     * Redirige les utilisateurs HoplaCup vers le plugin après connexion
     */
    public function redirect_after_login($redirect_to, $request, $user)
    {
        if (isset($user->roles) && is_array($user->roles)) {
            $hoplacup_roles = ['hoplacup_arbitre', 'hoplacup_gestionnaire', 'hoplacup_administrateur'];
            $has_hoplacup_role = array_intersect($hoplacup_roles, $user->roles);
            $is_wp_admin = in_array('administrator', $user->roles);
            
            // Redirige uniquement les utilisateurs HoplaCup (pas les admins WordPress)
            if ($has_hoplacup_role && !$is_wp_admin) {
                return admin_url('admin.php?page=hoplacup-v2-settings');
            }
        }
        
        return $redirect_to;
    }

    /**
     * Supprime les widgets du tableau de bord pour les utilisateurs HoplaCup
     */
    public function remove_dashboard_widgets()
    {
        $current_user = wp_get_current_user();
        $hoplacup_roles = ['hoplacup_arbitre', 'hoplacup_gestionnaire', 'hoplacup_administrateur'];
        
        $has_hoplacup_role = array_intersect($hoplacup_roles, $current_user->roles);
        $is_wp_admin = in_array('administrator', $current_user->roles);
        
        if ($has_hoplacup_role && !$is_wp_admin) {
            // Supprime tous les widgets du tableau de bord
            remove_meta_box('dashboard_right_now', 'dashboard', 'normal');
            remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
            remove_meta_box('dashboard_incoming_links', 'dashboard', 'normal');
            remove_meta_box('dashboard_plugins', 'dashboard', 'normal');
            remove_meta_box('dashboard_quick_press', 'dashboard', 'side');
            remove_meta_box('dashboard_recent_drafts', 'dashboard', 'side');
            remove_meta_box('dashboard_primary', 'dashboard', 'side');
            remove_meta_box('dashboard_secondary', 'dashboard', 'side');
        }
    }

    /**
     * Supprime les rôles personnalisés (lors de la désactivation du plugin)
     */
    public function remove_custom_roles()
    {
        remove_role('hoplacup_arbitre');
        remove_role('hoplacup_gestionnaire');
        remove_role('hoplacup_administrateur');

        // Retire les capacités de l'administrateur WordPress natif
        $admin_role = get_role('administrator');
        if ($admin_role) {
            $admin_role->remove_cap('hoplacup_administrateur');
            $admin_role->remove_cap('hoplacup_arbitre');
            $admin_role->remove_cap('hoplacup_gestionnaire');
            $admin_role->remove_cap('access_hoplacup');
            $admin_role->remove_cap('manage_tournois');
            $admin_role->remove_cap('manage_divisions');
            $admin_role->remove_cap('manage_clubs');
            $admin_role->remove_cap('manage_terrains');
            $admin_role->remove_cap('manage_logos');
        }
    }

    /**
     * Vérifie si un utilisateur a un rôle spécifique HoplaCup
     */
    public static function user_has_hoplacup_role($user_id = null)
    {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }

        $user = get_user_by('id', $user_id);
        if (!$user) {
            return false;
        }

        $hoplacup_roles = ['administrator', 'hoplacup_administrateur', 'hoplacup_arbitre', 'hoplacup_gestionnaire'];
        
        foreach ($hoplacup_roles as $role) {
            if (in_array($role, $user->roles)) {
                return $role;
            }
        }

        return false;
    }

    /**
     * Retourne le type de rôle HoplaCup de l'utilisateur
     */
    public static function get_user_hoplacup_role_type($user_id = null)
    {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }

        if (user_can($user_id, 'administrator') || user_can($user_id, 'hoplacup_administrateur')) {
            return 'admin';
        } elseif (user_can($user_id, 'hoplacup_gestionnaire')) {
            return 'gestionnaire';
        } elseif (user_can($user_id, 'hoplacup_arbitre')) {
            return 'arbitre';
        }

        return 'none';
    }

    /**
     * Corrige les rôles existants - à exécuter une seule fois
     */
    public function fix_existing_roles()
    {
        // Vérifie si les rôles ont déjà été corrigés
        if (get_option('hoplacup_roles_fixed_minimal', false)) {
            return;
        }

        // Supprime et recrée tous les rôles avec les bonnes capacités
        $this->remove_custom_roles();
        $this->create_custom_roles();
        
        // Marque comme corrigé pour éviter de refaire l'opération
        update_option('hoplacup_roles_fixed_minimal', true);
        
        error_log('HoplaCup: Rôles corrigés avec accès minimal à WordPress');
    }

    /**
     * Force la recréation des rôles (utile pour le débogage)
     */
    public function force_recreate_roles()
    {
        delete_option('hoplacup_roles_fixed_minimal');
        $this->fix_existing_roles();
    }
}

// Action pour corriger les rôles existants
add_action('admin_init', function() {
    $roles_manager = new HoplaCup_Roles_Manager();
    $roles_manager->fix_existing_roles();
}, 1);

// Hook d'activation du plugin pour s'assurer que les rôles sont créés
register_activation_hook(__FILE__, function() {
    $roles_manager = new HoplaCup_Roles_Manager();
    $roles_manager->create_custom_roles();
});

/**
 * Fonction pour bloquer l'accès direct aux pages admin WordPress
 * pour les utilisateurs HoplaCup (sauf admins WordPress)
 */
add_action('current_screen', function() {
    $current_user = wp_get_current_user();
    $hoplacup_roles = ['hoplacup_arbitre', 'hoplacup_gestionnaire', 'hoplacup_administrateur'];
    
    $has_hoplacup_role = array_intersect($hoplacup_roles, $current_user->roles);
    $is_wp_admin = in_array('administrator', $current_user->roles);
    
    if ($has_hoplacup_role && !$is_wp_admin) {
        $screen = get_current_screen();
        
        // Pages autorisées pour les utilisateurs HoplaCup
        $allowed_pages = [
            'toplevel_page_hoplacup-v2-settings',
            'hoplacup-v2_page_hoplacup-v2-settings',
            'profile' // Permet l'accès au profil utilisateur
        ];
        
        // Si la page actuelle n'est pas dans la liste des pages autorisées
        if (!in_array($screen->id, $allowed_pages) && !strpos($screen->id, 'hoplacup-v2-settings')) {
            wp_redirect(admin_url('admin.php?page=hoplacup-v2-settings'));
            exit;
        }
    }
});
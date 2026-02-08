<?php

/*
Plugin Name: Hopla Cup Inscription
Description: Plugin personnalisé pour gérer les inscriptions au tournois HoplaCup.
Version: 1.0
*/
class Hoplacup_inscription {

    const ADMIN_ROOT_SETTINGS_URL = 'admin.php?page=hoplacup-inscription-settings';
    const PUBLIC_ROOT_SLUG = 'inscription';

    public function __construct() {
        $this->init_session();
        register_activation_hook(__FILE__, array($this, 'plugin_activate'));
        require_once plugin_dir_path(__FILE__) . '/front/api/controller.php';

        if (is_admin()) {
            $this->handle_admin_requests();
        } else {
            $this->handle_front_requests();
        }
        $this->enqueue_scripts();
    }

    private function init_session() {
        if (!session_id()) {
            session_start();
        }
    }

    private function handle_admin_requests() {
        require_once(plugin_dir_path(__FILE__) . '/admin/controller.php');
        $admin_controller = new hoplacup_inscription_admin_controller();

        if (wp_doing_ajax()) {
            $admin_controller->register_ajax_handlers();
        } else {
            $admin_controller->settings_root = self::ADMIN_ROOT_SETTINGS_URL;
            $admin_controller->init_hooks();
        }
    }

    private function handle_front_requests() {
        require_once plugin_dir_path(__FILE__) . 'front/router-front.php';
    }

    # Initialisation des tables à l'activation du plugin
    public function plugin_activate() {
        $upload_dir = plugin_dir_path(__FILE__) . 'uploads';
        if (!file_exists($upload_dir)) {
            wp_mkdir_p($upload_dir);
        }
        @chmod($upload_dir, 0755);
        require_once plugin_dir_path(__FILE__) . 'admin/init-tables.php';

        flush_rewrite_rules(false);
    }
    # Nettoyage à la désactivation du plugin
    public function plugin_deactivate() {
        flush_rewrite_rules(false);
    }

    private function get_plugin_dir() {
        if (defined('WP_SITEURL')) {
            $base_url = WP_SITEURL;
        } else {
            $base_url = get_option('siteurl');
        }
        return str_replace($base_url, ABSPATH, plugins_url());
    }

    # Load les icons avec font awesome
    private function enqueue_scripts()
    {
        add_action('wp_enqueue_scripts', function () {
            wp_enqueue_style(
                'font-awesome',
                'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css',
                array(),
                '6.0.0'
            );
        });

        add_action('admin_enqueue_scripts', function () {
            wp_enqueue_style(
                'font-awesome-admin',
                'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css',
                array(),
                '6.0.0'
            );
        });
    }
}

new Hoplacup_inscription();
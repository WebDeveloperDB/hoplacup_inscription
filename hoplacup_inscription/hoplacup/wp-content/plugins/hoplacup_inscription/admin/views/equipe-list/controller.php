<?php

// enregistrer les styles pour cette vue
$view_styles = array(
    array(
        'name' => 'equipe-list-style',
        'url' => plugin_dir_url(__FILE__) . 'styles.css',
        'dependencies' => array(),
        'version' => '1.0.0',
        'media' => 'all'
    )
);

// enregistrer les scripts pour cette vue
$view_scripts = array(
    array(
        'name' => 'equipe-list-script',
        'url' => plugin_dir_url(__FILE__) . 'script.js',
        'dependencies' => array(),
        'version' => '1.0.0',
        'in_footer' => true,
        'localize' => array(
            'object_name' => 'hoplacupData',
            'data' => array(
                'ajax_url' => admin_url('admin-ajax.php'),
            )
        )
    )
);

$this->add_styles($view_styles);
$this->add_scripts($view_scripts);

// charger le path du html de la view
$this->set_view_html(plugin_dir_path(__FILE__) . 'html.php');

// charger le path du model
$this->set_model(plugin_dir_path(__FILE__) . 'model.php');

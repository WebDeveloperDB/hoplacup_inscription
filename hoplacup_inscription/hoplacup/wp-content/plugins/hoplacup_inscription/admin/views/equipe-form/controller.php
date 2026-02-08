<?php

$view_styles = array(
    array(
        'name' => 'equipe-form-style',
        'url' => plugin_dir_url(__FILE__) . 'styles.css',
        'dependencies' => array(),
        'version' => '1.0.0',
        'media' => 'all'
    )
);

$view_scripts = array(
    array(
        'name' => 'equipe-form-script',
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

$this->set_view_html(plugin_dir_path(__FILE__) . 'html.php');

$this->set_model(plugin_dir_path(__FILE__) . 'model.php');

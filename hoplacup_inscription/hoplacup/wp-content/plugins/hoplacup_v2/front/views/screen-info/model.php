<?php

//include_once(dirname('template-parts/times.php'));

require_once(dirname(dirname(plugin_dir_path(__FILE__))) . '/template-parts/times.php');

//get_template_part('template-parts/times.php');
// Désactivation de la mise en cache
define('DONOTCACHEPAGE', true);

$styles_head[] = plugin_dir_url(__FILE__) . 'styles.css';

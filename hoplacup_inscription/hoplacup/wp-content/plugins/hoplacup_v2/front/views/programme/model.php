<?php

// Désactivation de la mise en cache
define('DONOTCACHEPAGE', true);

// inclusion de la feuille de style de la vue

$styles_head[] = plugin_dir_url(__FILE__) . 'styles.css';

$display_switch_division = true;

$page_title = "Programme " . $division_name;

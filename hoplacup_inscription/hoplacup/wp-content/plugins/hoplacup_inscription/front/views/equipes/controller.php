<?php

$page_parameters = array();
$page_parameters['public_root_slug'] = 'inscription';
$page_parameters['public_root_url'] = site_url() . '/inscription';
$page_parameters['url'] = site_url() . '/inscription';
$page_parameters['page_title'] = 'Hopla Cup';
$page_parameters['view'] = '';
$page_parameters['breadcrumbs'] = array();

$action = $_GET['action'] ?? '';
if (in_array($action, ["ajouter", "modifier", "détails"])) {
    load_view('equipes/' . $action, $page_parameters);
} else {
    load_view('equipes/home',  $page_parameters);
}

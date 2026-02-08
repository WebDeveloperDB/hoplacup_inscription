<?php

$id_equipe = get_query_var('id_equipe');
$id_tournoi = get_query_var('id_tournoi');

if (!empty($id_equipe)) {

    $url .= '?id_tournoi=' . $id_tournoi . '&id_equipe=' . $id_equipe;

    include_once(plugin_dir_path(__FILE__) . 'model-single.php');

    $breadcrumbs[] = ['title' => 'Équipe ' . $id_equipe, 'link' => $url];

    $view_template = plugin_dir_path(__FILE__) . 'template-single.php';

} else {
    $url .= '?id_tournoi=' . $id_tournoi;

    include_once(plugin_dir_path(__FILE__) . 'model-list.php');


    $view_template = plugin_dir_path(__FILE__) . 'template-list.php';
}

require_once(dirname(dirname(plugin_dir_path(__FILE__))) . '/template-parts/html.php');
?>

<?php

global $wpdb;

$clubs_table = $wpdb->prefix . 'hoplacup_clubs';
$equipes_table = $wpdb->prefix . 'hoplacup_equipes';

$column_check = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
         WHERE TABLE_SCHEMA = %s 
         AND TABLE_NAME = %s 
         AND COLUMN_NAME = 'droit_image_url'",
        DB_NAME,
        $equipes_table
    )
);

if (empty($column_check)) {
    $wpdb->query(
        "ALTER TABLE $equipes_table 
         ADD COLUMN `droit_image_url` varchar(500) AFTER `casse_croute_retour`"
    );
}

$clubs = $wpdb->get_results("SELECT id, nom FROM $clubs_table ORDER BY nom ASC");

$niveaux_existants = $wpdb->get_results("SELECT DISTINCT niveau FROM $equipes_table ORDER BY niveau ASC");

$categories = array(
    10 => 'U10',
    12 => 'U12',
    14 => 'U14'
);

if (!empty($niveaux_existants)) {
    foreach ($niveaux_existants as $row) {
        $niveau = intval($row->niveau);
        if (!isset($categories[$niveau])) {
            $categories[$niveau] = 'U' . $niveau;
        }
    }
}


$club_id_preselect = isset($_GET['club_id']) ? intval($_GET['club_id']) : 0;


$equipe = null;
$equipe_id = isset($_GET['equipe_id']) ? intval($_GET['equipe_id']) : 0;

if ($equipe_id > 0) {
    $equipe = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM $equipes_table WHERE id = %d",
            $equipe_id
        )
    );
    
}

<?php

/**
 * Définition des fonctions ajax et de leur fichier
 * nom_fonction => path/vers/son/fichier
 */


return array(
    'hoplacup_create_club' => plugin_dir_path(__FILE__) . 'views/Clubs/hoplacup_create_club.php',
    'hoplacup_save_participant' => plugin_dir_path(__FILE__) . 'ajax-handlers/save-participant.php',
    'hoplacup_update_participant' => plugin_dir_path(__FILE__) . 'ajax-handlers/update-participant.php',
    'hoplacup_delete_participant' => plugin_dir_path(__FILE__) . 'ajax-handlers/delete-participant.php',
    'hoplacup_save_equipe' => plugin_dir_path(__FILE__) . 'ajax-handlers/save-equipe.php',
    'hoplacup_delete_equipe' => plugin_dir_path(__FILE__) . 'ajax-handlers/delete-equipe.php',
);


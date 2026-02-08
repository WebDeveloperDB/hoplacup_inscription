<?php
global $wpdb;

$db_clubs = $wpdb->prefix . 'hoplacup_clubs';


/*===================================================
==                 Create club                     ==
===================================================*/

add_action('wp_ajax_hoplacup_create_club', 'hoplacup_create_club');
add_action('wp_ajax_nopriv_hoplacup_create_club', 'hoplacup_create_club');
function hoplacup_create_club(){
    
        if ( 
                empty($_POST['nom']) 
            || empty($_POST['pays']) 
            || empty($_POST['adresse_postale']) ) {

        wp_send_json_error(["Message" => "Champs club manquants"]);
        wp_die();
    }

    if ( 
            empty($_POST['representant_nom']) 
        || empty($_POST['representant_prenom']) 
        || empty($_POST['representant_email']) 
        || empty($_POST['representant_password'])
         ) {

        wp_send_json_error(["Message" => "Informations représentant manquantes"]);
        wp_die();
    }

    
        global $wpdb;

        $table_users = $wpdb->prefix . 'hoplacup_users';

        $representant_nom = sanitize_text_field($_POST['representant_nom']);
        $representant_email = sanitize_email($_POST['representant_email']);
        $representant_password = sanitize_text_field($_POST['representant_password']);
        $representant_prenom = sanitize_text_field($_POST['representant_prenom']);
        $representant_telephone = sanitize_text_field($_POST['representant_telephone']);
            $rep_insert = $wpdb->insert($table_users, [

                'nom' => $representant_nom,
                'email' => $representant_email,
                'prenom'=> $representant_prenom,
                'password' => password_hash($representant_password, PASSWORD_DEFAULT),
                'telephone' => $representant_telephone,
            ], ['%s','%s','%s','%s']);
        
            $representant_id = $wpdb->insert_id;
    
    if (!$rep_insert) {
        wp_send_json_error(["Message" => "Erreur insertion représentant: ".$wpdb->last_error]);
        wp_die();
    }


    $db_clubs = $wpdb->prefix . 'hoplacup_clubs';

    try{


    $nomClub = sanitize_text_field($_POST['nom']);
    $adresseClub = sanitize_text_field($_POST['adresse_postale']);
    $pays = sanitize_text_field($_POST['pays']);
    $logo_url="";



    if (!empty($_FILES['logo']) && $_FILES['logo']['error'] === 0) {

        require_once(ABSPATH . 'wp-admin/includes/file.php');

        $uploaded = wp_handle_upload($_FILES['logo'], ['test_form' => false]);

        if (!isset($uploaded['error'])) {

            $logo_url = $uploaded['url'];
        }
    }
    //below : [] = short syntax for array() 

    $created_club=$wpdb->insert($db_clubs, [

        'Nom' => $nomClub,
        'adresse_postale'=>$adresseClub,
        'pays'=>$pays,
        'logo_url'=>$logo_url,
        'representant_id' => $representant_id

    ],

    ["%s","%s","%s","%s","%d"]);


        if ($created_club) {
            wp_send_json_success(["Message" => "Club ajouté avec succès"]);
        } else {
            wp_send_json_error(["Message" => "Erreur lors de l'ajout du club: " . $wpdb->last_error]);
        }
        
    } catch(Exception $e) {
        wp_send_json_error(["Message" => "Erreur inattendue: " . $e->getMessage()]);
    }
    
    wp_die();
}

            /*===================================================
            ==                 get_rep pour le select         ==
            ===================================================*/

add_action('wp_ajax_hoplacup_get_representants', 'hoplacup_get_representants');
add_action('wp_ajax_nopriv_hoplacup_get_representants', 'hoplacup_get_representants');

function hoplacup_get_representants() {

    $club_id = isset($_POST['club_id']) ? intval($_POST['club_id']) : 0;

    global $wpdb;

   $club_table = $wpdb->prefix . 'hoplacup_clubs';
    $user_table = $wpdb->prefix . 'hoplacup_users';

    $result = $wpdb->get_results(
    $wpdb->prepare(

        "SELECT u.id, u.nom, u.prenom, u.email,u.password,u.telephone
         FROM $user_table u
         INNER JOIN $club_table c ON c.representant_id = u.id
         WHERE c.id = %d",
        $club_id
    )
);
   
    wp_send_json_success($result);
}


            /*===================================================
            ==                 update club                   ==
            ===================================================*/

add_action('wp_ajax_hoplacup_update_club', 'hoplacup_update_club');
add_action('wp_ajax_nopriv_hoplacup_update_club', 'hoplacup_update_club');

function hoplacup_update_club() {
    global $wpdb;
    $db_clubs = $wpdb->prefix . 'hoplacup_clubs';

    try {
        if (empty($_POST['club_id'])) {
            wp_send_json_error(["Message" => "ID du club manquant"]);
            wp_die();
        }

        $id = intval($_POST['club_id']);
        $nomClub = sanitize_text_field($_POST['nom']);
        $adresseClub = sanitize_text_field($_POST['adresse_postale']);
        $pays = sanitize_text_field($_POST['pays']);
        $representant_id = sanitize_text_field($_POST['representant_id']);
        $logo_url = '';

        if (!empty($_FILES['logo']) && $_FILES['logo']['error'] === 0) {

            require_once(ABSPATH . 'wp-admin/includes/file.php');
            $uploaded = wp_handle_upload($_FILES['logo'], ['test_form' => false]);

            if (!isset($uploaded['error'])) {
                $logo_url = $uploaded['url'];
            }
        }

    $representant_id = intval($_POST['representant_id'] ?? 0);
    if (!$representant_id) {
    wp_send_json_error(["Message" => "ID du représentant manquant"]);
    wp_die();
}
        $newdata_pourUpdate = [

            'Nom' => $nomClub,
            'adresse_postale' => $adresseClub,
            'pays' => $pays,
            'representant_id'=>$representant_id,
        ];

        if ($logo_url) $newdata_pourUpdate['logo_url'] = $logo_url;

        $updated = $wpdb->update(

            $db_clubs,
            $newdata_pourUpdate,
            ['id' => $id],
            array_fill(0, count($newdata_pourUpdate), '%s')
        );

        if ($representant_id) {

            $representant_prenom = sanitize_text_field($_POST['representant_prenom']);
            $representant_nom = sanitize_text_field($_POST['representant_nom']);
            $representant_email = sanitize_email($_POST['representant_email']);
            $representant_telephone = sanitize_text_field($_POST['representant_telephone']);
            $wpdb->update(
                $wpdb->prefix . 'hoplacup_users',
                [
                    'prenom' => $representant_prenom,
                    'nom' => $representant_nom,
                    'email' => $representant_email,
                    'telephone' => $representant_telephone,
                ],
                ['id' => $representant_id],
                ['%s','%s','%s','%s'],
                ['%d']
                );
        }


        if ($updated !== false) {
            wp_send_json_success(["Message" => "Club édité avec succès"]);
        } else {
            wp_send_json_error(["Message" => "Erreur lors de l'édition du club: " . $wpdb->last_error]);
        }
    } catch (Exception $e) {
        wp_send_json_error(["Message" => "Erreur inattendue: " . $e->getMessage()]);
    }

    wp_die();
}
            /*===================================================
            ==                 delete club                 ==
            ===================================================*/


add_action('wp_ajax_hoplacup_delete_club', 'hoplacup_delete_club');
add_action('wp_ajax_nopriv_hoplacup_delete_club', 'hoplacup_delete_club');

function hoplacup_delete_club() {
    global $wpdb;
    $db_clubs = $wpdb->prefix . 'hoplacup_clubs';
    $db_users = $wpdb->prefix . 'hoplacup_users';

    if (empty($_POST['club_id']|| empty($_POST['rep_id']))) {
        wp_send_json_error(["Message" => "ID du club manquant"]);
        wp_die();
    }

    $club_id = intval($_POST['club_id']);
    $user_id = intval(($_POST['rep_id']));

    $logo_url = $wpdb->get_var($wpdb->prepare("SELECT logo_url FROM $db_clubs WHERE id = %d", $club_id));
    if ($logo_url) {

        $upload_path = str_replace(site_url('/'), ABSPATH, $logo_url);

        if (file_exists($upload_path)) {
            unlink($upload_path);
        }
    }


    $deleted_club = $wpdb->delete($db_clubs, ['id' => $club_id], ['%d']);
    $deleted_user = $wpdb -> delete($db_users, ['id' =>$user_id],['%d']);

    if ($deleted_club && $deleted_user) {
        wp_send_json_success(["Message" => "Club supprimé avec succès"]);
    } else {
        wp_send_json_error(["Message" => "Erreur lors de la suppression: " . $wpdb->last_error]);
    }

    wp_die();
}

            /*===================================================
            ==                 get data club                 ==
            ===================================================*/

add_action('wp_ajax_hoplacup_get_club', 'hoplacup_get_club');
add_action('wp_ajax_nopriv_hoplacup_get_club', 'hoplacup_get_club');
function hoplacup_get_club() {
    global $wpdb;
    $table = $wpdb->prefix . 'hoplacup_clubs';
    $table_equipe = $wpdb->prefix . 'hoplacup_equipes';

    $id = intval($_POST['club_id']);

    $club = $wpdb->get_row($wpdb->prepare("
        SELECT 
        c.*,
        e.mode_transport
        FROM $table c
        LEFT JOIN  $table_equipe e on c.id = e.club_id
        WHERE c.id = %d
        GROUP BY c.id
    ", $id));

    if ($club) {
        wp_send_json_success($club);
    } else {
        wp_send_json_error(["Message" => "Club not found"]);
    }
}


                        /*===================================================
            ==                 get data club                 ==
            ===================================================*/

add_action('wp_ajax_hoplacup_search_clubs', 'hoplacup_search_clubs');
add_action('wp_ajax_nopriv_hoplacup_search_clubs', 'hoplacup_search_clubs');

function hoplacup_search_clubs() {
    global $wpdb;
    $table_clubs = $wpdb->prefix . 'hoplacup_clubs';

    $query = isset($_POST['query']) ? sanitize_text_field($_POST['query']) : '';

    if (empty($query)) {
        wp_send_json_success([]); // empty query returns empty array
    }

    // Search for clubs starting with the query
    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $table_clubs WHERE nom LIKE %s ORDER BY nom ASC",
            $query . '%'
        )
    );

    wp_send_json_success($results);
}

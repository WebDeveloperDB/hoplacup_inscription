<?php

global $wpdb;

$styles_head[] = plugin_dir_url(__FILE__) . 'styles.css';
$scripts_head[] = plugin_dir_url(__FILE__) . 'script.js';

$page_title = "Equipes HoplaCup Inscription";

if (empty($_SESSION['hoplacup_user_id'])) {
    $login_url = add_query_arg(
        'redirect_to',
        rawurlencode( $_SERVER['REQUEST_URI'] ?? '/inscription/equipes' ),
        home_url( '/inscription/login' )
    );
    wp_safe_redirect( $login_url );
    exit;
}

$equipes_table = $wpdb->prefix . 'hoplacup_equipes';
$clubs_table = $wpdb->prefix . 'hoplacup_clubs';
$participants_table = $wpdb->prefix . 'hoplacup_participants';

$query = "
    SELECT e.*, c.id AS club_id,
           c.nom AS club_nom,
           c.representant_id AS club_representant_id,
           COALESCE(
               JSON_ARRAYAGG(JSON_OBJECT('id', p.id, 'nom', p.nom, 'role', p.type_participant)),
               JSON_ARRAY()
           ) AS participants_json
    FROM {$equipes_table} AS e
    LEFT JOIN {$clubs_table} AS c ON e.club_id = c.id
    LEFT JOIN {$participants_table} AS p ON e.id = p.equipe_id
    WHERE c.representant_id = %d
    GROUP BY e.id
";

$equipes = $wpdb->get_results( $wpdb->prepare( $query, $_SESSION['hoplacup_user_id'] ) );

foreach ( $equipes as $equipe ) {
    $equipe->participants = json_decode( $equipe->participants_json, true ) ?: [];
    unset( $equipe->participants_json );
}

function first_uppercase_word($word) {
    if ($word === null || $word === '') {
        return '';
    }
    $word = (string) $word;
    $first = mb_substr($word, 0, 1, 'UTF-8');
    $rest  = mb_substr($word, 1, mb_strlen($word, 'UTF-8'), 'UTF-8');
    return mb_strtoupper($first, 'UTF-8') . $rest;
}
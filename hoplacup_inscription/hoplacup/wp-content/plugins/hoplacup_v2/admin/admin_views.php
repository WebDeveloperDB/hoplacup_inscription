<?php

// Définition de toutes les vues disponibles
$admin_views = [
    'tournois',
    'divisions', 
    'clubs',
    'terrains',
    'logo',
    'documentation',
    'matchs'
];

// Définition des menus selon les rôles
$menu_views = [];

if (current_user_can('administrator') || current_user_can('hoplacup_administrateur')) {
    // Administrateur WordPress ou HoplaCup : accès à toutes les vues
    $menu_views = [
        'tournois'       => 'Tournois',
        'divisions'      => 'Divisions', 
        'clubs'          => 'Clubs',
        'terrains'       => 'Terrains',
        'logo'           => 'Logos',
        'documentation'  => 'Documentation',
    ];
} elseif (current_user_can('hoplacup_gestionnaire')) {
    // Gestionnaire : accès uniquement aux tournois
    $menu_views = [
        'tournois'       => 'Tournois',
    ];
} elseif (current_user_can('hoplacup_arbitre')) {
    // Arbitre : accès uniquement aux matchs
    $menu_views = [
        'matchs'         => 'Matchs',
    ];
}
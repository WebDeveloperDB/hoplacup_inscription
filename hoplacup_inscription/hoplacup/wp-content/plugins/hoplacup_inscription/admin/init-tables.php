<?php
global $wpdb;

$charset_collate = $wpdb->get_charset_collate();


$users = $wpdb->prefix . 'hoplacup_users';
$clubs = $wpdb->prefix . 'hoplacup_clubs';
$equipes = $wpdb->prefix . 'hoplacup_equipes';
$participants = $wpdb->prefix . 'hoplacup_participants';
$allergies = $wpdb->prefix . 'hoplacup_allergies';
$notifications = $wpdb->prefix . 'hoplacup_notifications';


$structure_table_users = "CREATE TABLE IF NOT EXISTS $users (
    `id` int NOT NULL AUTO_INCREMENT,
    `email` varchar(255) NOT NULL,
    `password` varchar(255) NOT NULL,
    `nom` varchar(100),
    `prenom` varchar(100),
    `telephone` varchar(20),
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `email` (`email`)
) $charset_collate;";


$structure_table_clubs = "CREATE TABLE IF NOT EXISTS $clubs (
    `id` int NOT NULL AUTO_INCREMENT,
    `nom` varchar(255) NOT NULL,
    `logo_url` varchar(500),
    `adresse_postale` text,
    `representant_id` int NOT NULL,
    `pays` varchar(100),
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `representant_id` (`representant_id`),
    CONSTRAINT fk_equipes_representant FOREIGN KEY (`representant_id`) REFERENCES {$wpdb->prefix}hoplacup_users(`id`) ON DELETE CASCADE
) $charset_collate;";


$structure_table_equipes = "CREATE TABLE IF NOT EXISTS $equipes (
    `id` int NOT NULL AUTO_INCREMENT,
    `club_id` int NOT NULL,
    `nom_equipe` varchar(255) NOT NULL,
    `niveau` int NOT NULL,
    `statut_inscription` tinyint(1) DEFAULT 0,
    `mode_transport` varchar(50),
    `casse_croute_retour` tinyint(1) DEFAULT 0,
    `droit_image_url` varchar(500),
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `date_validation` datetime DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `club_id` (`club_id`),
    CONSTRAINT fk_equipes_club FOREIGN KEY (`club_id`) REFERENCES {$wpdb->prefix}hoplacup_clubs(`id`) ON DELETE CASCADE
) $charset_collate;";


$structure_table_participants = "CREATE TABLE IF NOT EXISTS $participants (
    `id` int NOT NULL AUTO_INCREMENT,
    `equipe_id` int NOT NULL,
    `type_participant` varchar(20) NOT NULL,
    `nom` varchar(100) NOT NULL,
    `prenom` varchar(100) NOT NULL,
    `date_naissance` date,
    `genre` varchar(10),
    `numero_licence` varchar(50),
    `telephone` varchar(20),
    `email` varchar(255),
    `taille_tshirt` varchar(10),
    `regime_alimentaire` varchar(50),
    `present_repas` tinyint(1) DEFAULT 1,
    `droit_image_url` varchar(500),
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `equipe_id` (`equipe_id`),
    KEY `type_participant` (`type_participant`),
    CONSTRAINT fk_participants_equipe FOREIGN KEY (`equipe_id`) REFERENCES {$wpdb->prefix}hoplacup_equipes(`id`) ON DELETE CASCADE
) $charset_collate;";


$structure_table_allergies = "CREATE TABLE IF NOT EXISTS $allergies (
    `id` int NOT NULL AUTO_INCREMENT,
    `participant_id` int NOT NULL,
    `allergies` varchar(100),
    PRIMARY KEY (`id`),
    KEY `participant_id` (`participant_id`),
    CONSTRAINT fk_allergies_participant FOREIGN KEY (`participant_id`) REFERENCES {$wpdb->prefix}hoplacup_participants(`id`) ON DELETE CASCADE
) $charset_collate;";

$structure_table_notifications = "CREATE TABLE IF NOT EXISTS $notifications (
    `id` int NOT NULL AUTO_INCREMENT,
    `title` varchar(255) NOT NULL,
    `message` text NOT NULL,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) $charset_collate;";

require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

dbDelta($structure_table_users);
dbDelta($structure_table_clubs);
dbDelta($structure_table_equipes);
dbDelta($structure_table_participants);
dbDelta($structure_table_allergies);
dbDelta($structure_table_notifications);
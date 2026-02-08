INSERT INTO `wp_hoplacup_users` (`email`, `password`, `nom`, `prenom`, `telephone`)
VALUES ('representant.paris@uha.fr', '$2y$10$w8PotixjITqvw2IZFTHQB.ivh4y6SmwBOwCbeNaAq3plUvgfUK0Si', 'Répresentant', 'Paris', '0630303030'),
       ('representant.marseille@uha.fr', '$2y$10$.koXubJwuZRGCGSSQxtHr.sAZd0AdIJjhWOfT8aodhQ2Kzv.zdGn.', 'Répresentant', 'Marseille', '0610101010'),
       ('representant.nice@uha.fr', '$2y$10$H8/HP2nRfOBe8LKEo7ziGeqywtWmxb8VFOZizctHCqbtxbTQHoEPK', 'Répresentant', 'Nice', '0622222222'),
       ('representant.montpellier@uha.fr', '$2y$10$i5ONst5n2qYJp/7g6aefyOaNxi2weql6DzDCINT06LJI9bp52MGU2', 'Répresentant', 'Montpellier', '0644444444'),
       ('representant.strasbourg@uha.fr', '$2y$10$eIFZ4FsuhzPFTZTfQgcSyey6fv8/eFdvbvrt.Sf3CTdZy6DZEEd3K', 'Répresentant', 'Strasbourg', '0655555555'),
       ('representant.berlin@uha.fr', '$2y$10$vToUdsfWRfmbSzHjQrjuie39..G/eIqyoNq./kQpk0UVzNh5Vslii', 'Répresentant', 'Berlin', '0666666666'),
       ('representant.hambourg@uha.fr', '$2y$10$gvW0KZ6oKI/i5dBPqyct.Oe0B.u2inyWD77oXhEtYyPbLw9y0dPJC ', 'Répresentant', 'Hambourg', '0677777777'),
       ('representant.munich@uha.fr', '$2y$10$6yaVRRYVnZ5BZIPNhAhy7eDCeobfIHi17el14nBHpgC3mObGD//bK', 'Répresentant', 'Munich', '0688888888'),
       ('representant.stuttgart@uha.fr', '$2y$10$XuNUfUqGinZlksnMv4Rjt.LE1JeU/SoAvxCFbE.KspOJeUjKBtXym', 'Répresentant', 'Stuttgart', '0699999999'),
       ('representant.zurich@uha.fr', '$2y$10$Z7oOaNUDA8YAjoyWfHO6PepSMmq2hi7xCa/P8YQ6dVA9llMMXEuw6', 'Répresentant', 'Zurich', '0707070707'),
       ('representant.geneve@uha.fr', '$2y$10$FQiv9313/gYkyInA3B6MneJty4oTEItVLfMRSBFQ4Fcc9dIMB0DkW', 'Répresentant', 'Genève', '0711111111'),
       ('representant.lausanne@uha.fr', '$2y$10$v00TM0B1XpBg8WGDR8xAX.EANNhRiO.hb5ZI3EPg5/2biz3VHGWJy', 'Répresentant', 'Lausanne', '0722222222');

INSERT INTO `wp_hoplacup_clubs` (`nom`, `logo_url`, `adresse_postale`, `representant_id`, `pays`)
VALUES ('Paris Waterpolo', '', 'Paris',  1, 'FRANCE'),
       ('CN Marseille', '', 'Marseille', 2, 'FRANCE'),
       ('Nice Waterpolo', '', 'Nice', 3, 'FRANCE'),
       ('Montpellier Waterpolo', '', 'Montpellier', 4, 'FRANCE'),
       ('Strasbourg Waterpolo', '', 'Strasbourg', 5, 'FRANCE'),
       ('SG Neukölln Wasserball', '', 'Berlin', 6, 'ALLEMAGNE'),
       ('SV Poseidon Hamburg', '', 'Hambourg', 7, 'ALLEMAGNE'),
       ('Wasserballverein Bayern München', '', 'Munich', 8, 'ALLEMAGNE'),
       ('SV Cannstatt', '', 'Stuttgart', 9, 'ALLEMAGNE'),
       ('Waterpolo Club Zurich', '', 'Zurich', 10, 'SUISSE'),
       ('Genève Natation 1885', '', 'Genève', 11, 'SUISSE'),
       ('Lausanne Natation', '', 'Lausanne', 12, 'SUISSE');

INSERT INTO `wp_hoplacup_equipes` (club_id, nom_equipe, niveau, statut_inscription, mode_transport, casse_croute_retour)
VALUES (1, 'Paris Waterpolo U10', 10, TRUE, 'bus', TRUE),
       (1, 'Paris Waterpolo U12', 12, FALSE, 'bus', TRUE),
       (2, 'CN Marseille U10', 10, FALSE, 'voiture', FALSE),
       (2, 'CN Marseille U14', 14, TRUE, 'minibus', TRUE),
       (3, 'Nice Waterpolo U12', 12, FALSE, 'train', FALSE),
       (4, 'Montpellier Waterpolo U10', 10, TRUE, 'bus', FALSE),
       (4, 'Montpellier Waterpolo U12', 12, FALSE, 'voiture', TRUE),
       (4, 'Montpellier Waterpolo U14', 14, FALSE, 'minibus', FALSE),
       (5, 'Strasbourg Waterpolo U10', 10, TRUE, 'avion', TRUE),
       (6, 'SG Neukölln U12', 12, TRUE, 'train', TRUE),
       (7, 'SV Poseidon Hamburg U10', 10, TRUE, 'voiture', FALSE),
       (7, 'SV Poseidon Hamburg U14', 14, FALSE, 'avion', TRUE),
       (8, 'Bayern München U12', 12, FALSE, 'voiture', TRUE),
       (9, 'SV Cannstatt U10', 10, TRUE, 'minibus', FALSE),
       (10, 'Waterpolo Club Zurich U14', 14, TRUE, 'train', TRUE),
       (11, 'Genève Natation U12', 12, FALSE, 'minibus', TRUE),
       (12, 'Lausanne Natation U10', 10, TRUE, 'avion', FALSE),
       (12, 'Lausanne Natation U14', 14, FALSE, 'avion', TRUE);

INSERT INTO `wp_hoplacup_participants` (equipe_id, type_participant, nom, prenom, date_naissance, genre, numero_licence, telephone, email, taille_tshirt, regime_alimentaire, present_repas) 
VALUES (1, 'joueur', 'Joueur 1', 'Paris U10', '2013-05-12', 'F', 'LIC10001', '0600000001', 'joueur1.paris.u10@uha.fr', '10ans', 'tout', TRUE),
       (1, 'coach',  'Coach 1',  'Paris U10', '1980-04-22', 'M', 'LIC10002', '0600000002', 'coach1.paris.u10@uha.fr', 'L', 'sans_viande', FALSE),
       (1, 'accompagnateur', 'Accompagnateur 1',  'Paris U10', '1975-09-15', 'F', '', '0600000003', 'accompagnateur1.paris.u10@uha.fr', 'XL', 'sans_porc', TRUE),

       (2, 'joueur', 'Joueur 1', 'Paris U12', '2012-03-20', 'M', 'LIC10003', '0600000004', 'joueur1.paris.u12@uha.fr', '12ans', 'tout', TRUE),

       (3, 'joueur', 'Joueur 1', 'Marseille U10', '2013-07-30', 'M', 'LIC20001', '0610000001', 'joueur1.marseille.u10@uha.fr', '10ans', 'sans_porc', TRUE),
       (3, 'accompagnateur', 'Accompagnateur 1',  'Marseille U10', '1982-01-09', 'F', '', '0610000002', 'accompagnateur1.marseille.u10@uha.fr', 'L', 'tout', FALSE),

       (4, 'joueur', 'Joueur 1', 'Marseille U14', '2010-09-12', 'F', 'LIC20002', '0610000003', 'joueur1.marseille.u14@uha.fr', '14ans', 'sans_viande', TRUE),
       (4, 'coach',  'Coach 1',  'Marseille U14', '1975-12-25', 'M', 'LIC20003', '0610000004', 'coach1.marseille.u14@uha.fr', 'XL', 'tout', FALSE),

       (5, 'joueur', 'Joueur 1', 'Nice U12', '2012-04-01', 'F', 'LIC30001', '0620000001', 'joueur1.nice.u12@uha.fr', '12ans', 'tout', TRUE),

       (6, 'joueur', 'Joueur 1', 'Montpellier U10', '2013-06-21', 'M', 'LIC40001', '0630000001', 'joueur1.montpellier.u10@uha.fr', '10ans', 'allergie', TRUE),
       (6, 'coach',  'Coach 1',  'Montpellier U10', '1981-11-13', 'F', 'LIC40002', '0630000002', 'coach1.montpellier.u10@uha.fr', 'M', 'sans_porc', TRUE),

       (7, 'joueur', 'Joueur 1', 'Montpellier U12', '2011-01-05', 'F', 'LIC40003', '0630000003', 'joueur1.montpellier.u12@uha.fr', '12ans', 'sans_viande', TRUE),

       (8, 'accompagnateur', 'Accompagnateur 1', 'Montpellier U14', '1970-08-19', 'M', '', '0630000004', 'accompagnateur1.montpellier.u14@uha.fr', 'XL', 'tout', FALSE),

       (9, 'joueur', 'Joueur 1', 'Strasbourg U10', '2013-03-25', 'M', 'LIC50001', '0640000001', 'joueur1.strasbourg.u10@uha.fr', '10ans', 'tout', TRUE),

       (10, 'joueur', 'Joueur 1', 'Berlin U12', '2012-05-13', 'F', 'LIC60001', '0650000001', 'joueur1.berlin.u12@uha.fr', '12ans', 'tout', FALSE),

       (11, 'joueur', 'Joueur 1', 'Hamburg U10', '2013-07-29', 'M', 'LIC70001', '0660000001', 'joueur1.hamburg.u10@uha.fr', '10ans', 'tout', TRUE),
       (11, 'accompagnateur', 'Accompagnateur 1', 'Hamburg U10', '1973-02-17', 'F', '', '0660000002', 'accompagnateur1.hamburg.u10@uha.fr', 'L', 'sans_viande', FALSE),

       (12, 'coach', 'Coach 1', 'Hamburg U14', '1971-10-30', 'M', 'LIC70002', '0660000003', 'coach1.hamburg.u14@uha.fr', 'XL', 'tout', TRUE);

INSERT INTO `wp_hoplacup_allergies` (participant_id, allergies) 
VALUES (10, 'noix'),
       (10, 'noix de cajou');

INSERT INTO `wp_hoplacup_notifications` (title, message, created_at)
VALUES ('Validation d''une équipe', 'L''équipe **Paris Waterpolo U10** vient de valider son inscription.', '2025-03-12 09:14:23'),
       ('Validation d''une équipe', 'L''équipe **Paris Waterpolo U12** vient de valider son inscription.', '2024-11-27 18:42:10'),
       ('Validation d''une équipe', 'L''équipe **CN Marseille U14** vient de valider son inscription.', '2024-06-05 12:05:49'),
       ('Validation d''une équipe', 'L''équipe **Montpellier Waterpolo U10** vient de valider son inscription.', '2025-01-20 07:33:12'),
       ('Validation d''une équipe', 'L''équipe **Strasbourg Waterpolo U10** vient de valider son inscription.', '2023-09-14 21:50:02'),
       ('Validation d''une équipe', 'L''équipe **SG Neukölln U12** vient de valider son inscription.', '2024-02-03 15:11:37'),
       ('Validation d''une équipe', 'L''équipe **SV Poseidon Hamburg U10** vient de valider son inscription.', '2025-05-01 10:22:58'),
       ('Validation d''une équipe', 'L''équipe **SV Cannstatt U10** vient de valider son inscription.', '2024-08-19 08:05:14'),
       ('Validation d''une équipe', 'L''équipe **Waterpolo Club Zurich U14** vient de valider son inscription.', '2023-12-30 23:11:06'),
       ('Validation d''une équipe', 'L''équipe **Lausanne Natation U10** vient de valider son inscription.', '2025-04-08 16:39:45');


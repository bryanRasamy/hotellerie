PRAGMA foreign_keys = ON;

INSERT INTO role (id, code, libelle, niveau) VALUES
    (1, 'utilisateur',  'Utilisateur',    1),
    (2, 'gestionnaire', 'Gestionnaire',   2),
    (3, 'admin',        'Administrateur', 3);

INSERT INTO utilisateur (id, id_role, nom, prenom, email, mot_de_passe, telephone, email_verifie_le, actif, tentatives_echouees, bloque_jusqu_a, derniere_connexion, cree_le, mot_de_passe_modifie_le) VALUES
    (1, 3, 'Rakotomalala',      'Hery',    'admin@hotel-ravinala.mg',     '$2y$10$HZjObdex08nJ1sEmbTlxouXF7X.NqEme9sYBtiIDnvEOo6UTKe0a2', '+261 34 01 234 56', '2025-01-05 09:00:00', 1, 0, NULL,                  '2026-12-07 08:02:00', '2025-01-05 09:00:00', '2026-06-12 10:00:00'),
    (2, 2, 'Randriamampionona', 'Mialy',   'gestion@hotel-ravinala.mg',   '$2y$10$8NEDy6FGEEWk4i2jkcRaFe7lJdiI8lMPgbQPchJ2LwfeawY68F4IK', '+261 34 05 112 23', '2025-01-06 09:00:00', 1, 0, NULL,                  '2026-12-07 07:45:00', '2025-01-06 09:00:00', '2026-10-02 08:30:00'),
    (3, 1, 'Rasoanaivo',        'Fanja',   'reception@hotel-ravinala.mg', '$2y$10$vljJA71sgC7rBuARihhYuOgIkBXTiM/wFrYeU52qhk6SvDxDGH43.', '+261 33 12 450 98', '2025-01-10 09:00:00', 1, 0, NULL,                  '2026-12-07 06:58:00', '2025-01-10 09:00:00', NULL),
    (4, 1, 'Nomenjanahary',     'Andry',   'andry.n@hotel-ravinala.mg',   '$2y$10$HwQamiT2ju2nWzZLw4oM3eNv8XEgeaTmWdeRHF/qTUwxGMBTvqTB6', '+261 32 77 145 20', '2025-04-02 09:00:00', 1, 5, '2026-12-07 18:56:00', '2026-12-05 17:30:00', '2025-04-02 09:00:00', NULL),
    (5, 1, 'Ratsimba',          'Lova',    'lova.r@hotel-ravinala.mg',    '$2y$10$ZalMCHCcFib6BXSf1hTvv.uWkFH72LJP62Yvo.qg/DRhylQK.yhs.', '',                  NULL,                  1, 0, NULL,                  NULL,                  '2026-12-01 11:00:00', NULL),
    (6, 2, 'Rakotoarisoa',      'Zo',      'zo.r@hotel-ravinala.mg',      '$2y$10$OGLumVPsAvghdxXVWHbnyOgSSeD.2km5GMP9D5uLWjqpMO0dL2npi', '+261 34 88 201 47', '2025-09-15 09:00:00', 1, 0, NULL,                  '2026-12-06 18:20:00', '2025-09-15 09:00:00', NULL),
    (7, 1, 'Rabe',              'Volana',  'volana.r@hotel-ravinala.mg',  '$2y$10$avKaEv/v/3toZopqQ1rnrOMjOQdW.ThKZl8mnU4ft6Md6coJWqf1u', '+261 33 40 902 11', '2025-03-20 09:00:00', 0, 0, NULL,                  '2026-09-14 16:10:00', '2025-03-20 09:00:00', NULL);

INSERT INTO client (id, civilite, nom, prenom, email, telephone, date_naissance, nationalite, type_piece, numero_piece, adresse, ville, pays, notes, cree_le, cree_par, supprime_le, supprime_par) VALUES
    (1,  'M.',  'Andrianarisoa',     'Rivo',    'rivo.andria@gmail.com',        '+261 34 12 345 67', '1988-03-14', 'Malagasy',  'CIN',       '101 231 548 457', 'Lot II J 45 Ankadifotsy', 'Antananarivo', 'Madagascar', 'Préfère une chambre en étage, côté jardin.', '2025-02-08 11:30:00', 3, NULL, NULL),
    (2,  'Mme', 'Lefèvre',           'Claire',  'claire.lefevre@mail.fr',       '+33 6 45 78 90 12', '1979-07-02', 'Française', 'Passeport', '19FR45821',       '12 rue des Lilas',        'Lyon',         'France',     '', '2025-03-10 15:20:00', 3, NULL, NULL),
    (3,  'M.',  'Dubois',            'Jean-Marc','jm.dubois@orange.fr',         '+33 6 12 34 56 78', '1965-11-21', 'Française', 'Passeport', '17FR10357',       '',                        'Bordeaux',     'France',     '', '2026-12-02 09:40:00', 3, NULL, NULL),
    (4,  'M.',  'Ramaroson',         'Haja',    'haja.r@gmail.com',             '+261 32 45 678 90', '1992-05-09', 'Malagasy',  'CIN',       '101 982 334 120', 'Lot IVG 12 Analakely',    'Antananarivo', 'Madagascar', '', '2025-06-14 10:00:00', 3, NULL, NULL),
    (5,  'Mme', 'Rakotondrabe',      'Nirina',  'nirina.rak@yahoo.fr',          '+261 33 07 654 32', '1985-01-30', 'Malagasy',  'CIN',       '201 450 778 902', '',                        'Toamasina',    'Madagascar', 'Voyage souvent avec deux enfants.', '2025-04-03 14:15:00', 3, NULL, NULL),
    (6,  'Mme', 'Rabemananjara',     'Sarah',   'sarah.rabe@gmail.com',         '+261 33 11 222 33', '1990-09-12', 'Malagasy',  'CIN',       '101 774 120 653', 'Lot 23 Ambohijatovo',     'Antananarivo', 'Madagascar', '', '2025-05-22 16:05:00', 2, NULL, NULL),
    (7,  'Mme', 'Moorghen',          'Priya',   'priya.m@intnet.mu',            '+230 5 712 3456',   '1983-12-04', 'Mauricienne','Passeport','MU0098821',       '',                        'Port-Louis',   'Maurice',    '', '2026-10-10 11:00:00', 3, NULL, NULL),
    (8,  'M.',  'Razafy',            'Tahina',  'tahina.razafy@gmail.com',      '+261 32 98 765 43', '1995-02-17', 'Malagasy',  'CIN',       '101 663 908 211', '',                        'Antsirabe',    'Madagascar', '', '2026-11-28 10:20:00', 3, NULL, NULL),
    (9,  'M.',  'Société Madatours', '',        'reservation@madatours.mg',     '+261 20 22 456 78', NULL,         'Malagasy',  NULL,        '',                'Rue Ratsimilaho',         'Antananarivo', 'Madagascar', 'Agence de voyage, facture au nom de la société.', '2026-01-15 09:00:00', 2, NULL, NULL),
    (10, 'M.',  'Martin',            'Kevin',   'kevin.martin@mail.com',        '+33 7 81 22 45 90', NULL,         'Française', NULL,        '',                '',                        'Paris',        'France',     '', '2026-12-03 17:00:00', 3, '2026-12-04 10:05:00', 3),
    (11, 'M.',  'Rasolofo',          'Andry',   'andry.rasolofo@gmail.com',     '+261 34 55 908 12', '1987-08-25', 'Malagasy',  'CIN',       '101 556 012 879', '',                        'Fianarantsoa', 'Madagascar', '', '2026-11-10 12:00:00', 3, NULL, NULL),
    (12, 'Mme', 'Randrianasolo',     'Lalaina', 'lalaina.r@gmail.com',          '+261 32 11 876 54', '1993-04-06', 'Malagasy',  'CIN',       '101 892 450 316', '',                        'Mahajanga',    'Madagascar', '', '2026-11-26 15:30:00', 3, NULL, NULL);

INSERT INTO type (id, nom, description, supprime_le, supprime_par) VALUES
    (1, 'Simple',   'Une personne, lit simple',                  NULL, NULL),
    (2, 'Double',   'Deux personnes, grand lit ou lits jumeaux', NULL, NULL),
    (3, 'Familial', 'Jusqu''à 4 personnes, chambres communicantes', NULL, NULL),
    (4, 'Suite',    'Salon séparé, terrasse',                    NULL, NULL),
    (5, 'Triple',   'Trois lits simples',                        NULL, NULL),
    (6, 'Studio',   'Kitchenette et coin salon',                 '2026-11-10 08:30:00', 2);

INSERT INTO chambre (id, numero, nom, prix, image, ouverte, maintenance, supprime_le, supprime_par) VALUES
    (1,  '01', 'Chambre Jacaranda', 80000,  'chambre-simple.jpg',    1, 0, NULL, NULL),
    (2,  '11', 'Chambre Ravinala',  85000,  'chambre-simple.jpg',    1, 0, NULL, NULL),
    (3,  '12', 'Chambre Baobab',    120000, 'chambre-double.jpg',    1, 0, NULL, NULL),
    (4,  '13', 'Chambre Lémurien',  130000, 'chambre-double.jpg',    1, 1, NULL, NULL),
    (5,  '21', 'Chambre Tsingy',    250000, 'chambre-familiale.jpg', 1, 0, NULL, NULL),
    (6,  '24', 'Suite Isalo',       300000, 'suite.jpg',             1, 0, NULL, NULL),
    (7,  '14', 'Chambre Vanille',   125000, 'chambre-double-2.jpg',  1, 0, NULL, NULL),
    (8,  '02', 'Chambre Orchidée',  82000,  'chambre-simple.jpg',    1, 0, NULL, NULL),
    (9,  '15', 'Chambre Mangrove',  135000, 'chambre-double-2.jpg',  1, 0, NULL, NULL),
    (10, '22', 'Chambre Andasibe',  240000, 'chambre-familiale.jpg', 1, 0, NULL, NULL),
    (11, '23', 'Chambre Nosy Be',   140000, 'chambre-double-2.jpg',  1, 0, NULL, NULL),
    (12, '31', 'Suite Masoala',     320000, 'suite-2.jpg',           1, 0, NULL, NULL),
    (13, '03', 'Chambre Ylang',     78000,  'chambre-simple.jpg',    0, 0, '2026-11-20 09:12:00', 1);

INSERT INTO detail_chambre (id_chambre, id_type, nbr_personne, nbr_lit, superficie, etage, description) VALUES
    (1,  1, 1, 1, 14, 0, 'Chambre calme côté jardin, lit simple, bureau.'),
    (2,  1, 1, 1, 15, 1, 'Lit simple, vue sur la rue, douche.'),
    (3,  2, 2, 1, 22, 1, 'Grand lit, balcon, salle de bain privée.'),
    (4,  2, 2, 2, 24, 1, 'Deux lits jumeaux, vue sur le lac.'),
    (5,  3, 4, 3, 40, 2, 'Deux chambres communicantes, idéal pour une famille.'),
    (6,  4, 2, 1, 55, 2, 'Salon, terrasse privée, baignoire.'),
    (7,  2, 2, 1, 23, 1, 'Grand lit, parquet en palissandre, vue sur le jardin.'),
    (8,  1, 1, 1, 14, 0, 'Lit simple, accès direct au jardin.'),
    (9,  2, 2, 2, 25, 1, 'Deux lits, coin lecture, douche à l''italienne.'),
    (10, 3, 4, 3, 38, 2, 'Grand lit et deux lits simples, coin salon.'),
    (11, 2, 2, 1, 26, 2, 'Grand lit, vue sur la piscine, baignoire.'),
    (12, 4, 3, 2, 60, 3, 'Suite sous les toits, salon, terrasse panoramique.'),
    (13, 1, 1, 1, 13, 0, 'Petite chambre côté cour.');

INSERT INTO reservation (id, reference, id_client, id_utilisateur, date_reservation, date_arrivee, date_depart, nbr_personne, statut, canal, acompte, notes, supprime_le, supprime_par) VALUES
    (1,  'RES-2025-0077', 1,  3, '2025-02-08 11:35:00', '2025-02-11', '2025-02-12', 1, 'annulee',    'comptoir',  0,      '', NULL, NULL),
    (2,  'RES-2025-0412', 1,  3, '2025-12-01 10:00:00', '2025-12-20', '2025-12-23', 2, 'terminee',   'telephone', 112500, '', NULL, NULL),
    (3,  'RES-2026-0094', 1,  3, '2026-03-02 09:15:00', '2026-03-18', '2026-03-21', 4, 'terminee',   'telephone', 225000, '', NULL, NULL),
    (4,  'RES-2026-0187', 1,  2, '2026-05-20 14:00:00', '2026-06-03', '2026-06-06', 2, 'terminee',   'email',     121500, '', NULL, NULL),
    (5,  'RES-2026-0302', 1,  3, '2026-08-30 16:40:00', '2026-09-12', '2026-09-15', 2, 'terminee',   'comptoir',  108000, '', NULL, NULL),
    (6,  'RES-2026-0355', 7,  3, '2026-10-10 11:05:00', '2026-10-26', '2026-10-28', 2, 'terminee',   'email',     180000, '', NULL, NULL),
    (7,  'RES-2026-0396', 5,  3, '2026-11-15 10:30:00', '2026-12-01', '2026-12-04', 2, 'terminee',   'telephone', 108000, '', NULL, NULL),
    (8,  'RES-2026-0398', 6,  2, '2026-11-19 15:00:00', '2026-12-01', '2026-12-04', 2, 'terminee',   'comptoir',  126000, '', NULL, NULL),
    (9,  'RES-2026-0350', 11, 3, '2026-11-12 14:45:00', '2026-12-10', '2026-12-12', 1, 'confirmee',  'telephone', 49200,  '', NULL, NULL),
    (10, 'RES-2026-0351', 11, 3, '2026-11-12 14:46:00', '2026-12-10', '2026-12-12', 1, 'en_attente', 'telephone', 0,      'Doublon de RES-2026-0350', '2026-11-12 14:48:00', 3),
    (11, 'RES-2026-0407', 4,  3, '2026-11-24 09:20:00', '2026-12-15', '2026-12-18', 2, 'en_attente', 'comptoir',  0,      '', '2026-12-06 16:20:00', 2),
    (12, 'RES-2026-0409', 4,  3, '2026-11-25 10:10:00', '2026-12-20', '2026-12-22', 2, 'annulee',    'telephone', 0,      'Annulée par le client.', NULL, NULL),
    (13, 'RES-2026-0410', 12, 3, '2026-11-26 15:35:00', '2026-12-06', '2026-12-09', 3, 'en_cours',   'comptoir',  216000, '', NULL, NULL),
    (14, 'RES-2026-0412', 8,  3, '2026-11-28 10:25:00', '2026-12-18', '2026-12-21', 2, 'confirmee',  'telephone', 108000, '', NULL, NULL),
    (15, 'RES-2026-0415', 3,  3, '2026-12-02 09:45:00', '2026-12-14', '2026-12-15', 1, 'en_attente', 'email',     0,      '', NULL, NULL),
    (16, 'RES-2026-0418', 1,  3, '2026-12-05 11:00:00', '2026-12-07', '2026-12-10', 2, 'en_cours',   'telephone', 108000, '', NULL, NULL),
    (17, 'RES-2026-0419', 2,  2, '2026-11-30 17:10:00', '2026-12-07', '2026-12-12', 2, 'en_cours',   'email',     450000, '', NULL, NULL),
    (18, 'RES-2026-0420', 5,  3, '2026-12-01 08:50:00', '2026-12-07', '2026-12-09', 4, 'confirmee',  'telephone', 150000, 'Arrivée prévue vers 16 h.', NULL, NULL),
    (19, 'RES-2026-0421', 2,  3, '2026-12-07 10:42:00', '2026-12-12', '2026-12-16', 3, 'confirmee',  'telephone', 318000, 'Arrivée tardive prévue vers 21 h. Demande un lit bébé dans la chambre Vanille.', NULL, NULL),
    (20, 'RES-2026-0422', 3,  3, '2026-12-06 18:30:00', '2026-12-07', '2026-12-08', 1, 'en_attente', 'email',     0,      '', NULL, NULL),
    (21, 'RES-2026-0423', 9,  3, '2026-12-07 14:22:00', '2026-12-24', '2026-12-27', 6, 'en_attente', 'agence',    0,      'Groupe de 6 personnes, facture Madatours.', NULL, NULL);

INSERT INTO detail_reservation (id_reservation, id_chambre, prix_nuit) VALUES
    (1,  2,  85000),
    (2,  7,  125000),
    (3,  5,  250000),
    (4,  9,  135000),
    (5,  3,  120000),
    (6,  6,  300000),
    (7,  3,  120000),
    (8,  11, 140000),
    (9,  8,  82000),
    (10, 8,  82000),
    (11, 3,  120000),
    (12, 4,  130000),
    (13, 10, 240000),
    (14, 3,  120000),
    (15, 9,  135000),
    (16, 3,  120000),
    (17, 6,  300000),
    (18, 5,  250000),
    (19, 7,  125000),
    (19, 11, 140000),
    (20, 1,  80000),
    (21, 7,  125000),
    (21, 9,  135000),
    (21, 11, 140000);

INSERT INTO journal (id_utilisateur, action, entite, id_entite, libelle, detail, adresse_ip, cree_le) VALUES
    (1,    'modification',   'utilisateur', 6,    'Zo Rakotoarisoa',     'Rôle : Utilisateur → Gestionnaire',               '192.168.1.5',  '2026-12-04 17:55:00'),
    (3,    'suppression',    'client',      10,   'Kevin Martin',        'Déplacé dans la corbeille',                       '192.168.1.24', '2026-12-04 10:05:00'),
    (3,    'modification',   'client',      1,    'Rivo Andrianarisoa',  'Téléphone : +261 34 12 345 66 → +261 34 12 345 67', '192.168.1.24', '2026-12-05 09:14:00'),
    (1,    'restauration',   'chambre',     4,    'Chambre Lémurien',    'Restaurée depuis la corbeille',                   '192.168.1.5',  '2026-12-06 15:10:00'),
    (2,    'suppression',    'reservation', 11,   'RES-2026-0407',       'Déplacée dans la corbeille',                      '192.168.1.12', '2026-12-06 16:20:00'),
    (NULL, 'echec_connexion','utilisateur', 4,    'andry.n@hotel-ravinala.mg', '5e tentative, compte bloqué 15 min',         '41.188.12.77', '2026-12-06 18:41:00'),
    (1,    'connexion',      'utilisateur', 1,    'Hery Rakotomalala',   'Connexion réussie',                               '192.168.1.5',  '2026-12-07 08:02:00'),
    (2,    'modification',   'chambre',     6,    'Suite Isalo',         'Prix : 280 000 Ar → 300 000 Ar',                  '192.168.1.12', '2026-12-07 09:30:00'),
    (3,    'creation',       'reservation', 19,   'RES-2026-0421',       'Claire Lefèvre · Vanille, Nosy Be',               '192.168.1.24', '2026-12-07 10:42:00'),
    (3,    'modification',   'reservation', 19,   'RES-2026-0421',       'Statut : En attente → Confirmée',                 '192.168.1.24', '2026-12-07 11:05:00'),
    (3,    'creation',       'reservation', 21,   'RES-2026-0423',       'Société Madatours · 3 chambres · 1 200 000 Ar',   '192.168.1.24', '2026-12-07 14:22:00');

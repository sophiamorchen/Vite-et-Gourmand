SET NAMES utf8mb4;
INSERT INTO role (nom) VALUES
    ('ROLE_ADMIN'),
    ('ROLE_EMPLOYE'),
    ('ROLE_UTILISATEUR');

INSERT INTO theme (nom) VALUES
    ('Noël'),
    ('Pâques'),
    ('Classique'),
    ('Événement');

INSERT INTO regime (nom) VALUES
    ('Végétarien'),
    ('Végan'),
    ('Sans restrictions'),
    ('Sans gluten');

INSERT INTO horaire (jour, heure_ouverture, heure_fermeture) VALUES
    ('lundi', NULL, NULL),
    ('mardi', '08:00', '20:00'),
    ('mercredi', '08:00', '20:00'),
    ('jeudi', '08:00', '20:00'),
    ('vendredi', '08:00', '20:00'),
    ('samedi', '08:00', '20:00'),
    ('dimanche', '08:00', '20:00');

INSERT INTO plat (nom, type) VALUES
    ('Œufs mimosa', 'entrée'),
    ('Huîtres', 'entrée'),
    ('Asperges vertes, sauce hollandaise', 'entrée'),
    ('Houmous maison', 'entrée'),
    ('Velouté de potimarron', 'entrée'),
    ('Gigot d’agneau rôti à l’ail, flageolets', 'plat'),
    ('Saumon en croûte d’herbes', 'plat'),
    ('Chapon rôti aux marrons', 'plat'),
    ('Curry de légumes', 'plat'),
    ('Filet de dorade aux légumes rôtis', 'plat'),
    ('Nid de Pâques au chocolat', 'dessert'),
    ('Bûche au chocolat', 'dessert'),
    ('Mousse au chocolat végétale', 'dessert'),
    ('Fondant au chocolat sans farine', 'dessert'),
    ('Tarte aux fraises', 'dessert'),
    ('Tarte fine aux pommes', 'dessert'),
    ('Mini-quiches assorties', 'entrée'),
    ('Wraps au poulet et crudités', 'plat'),
    ('Pièce montée en choux', 'dessert');

INSERT INTO allergene (nom) VALUES
    ('Oeuf'),
    ('Moutarde'),
    ('Poisson'),
    ('Lait'),
    ('Gluten'),
    ('Mollusques'),
    ('Sésame');

INSERT INTO utilisateur (prenom, nom, ville, telephone, email, mot_de_passe, role_id) VALUES
    ('Léa', 'Roux', 'Toulouse', '0600000001', 'lea.roux@test.fr', 'password_test', 2),
    ('Luc', 'Brun', 'Toulouse', '0600000002', 'luc.brun@test.fr', 'password_test', 3);

INSERT INTO menu (titre, description, prix, stock, nb_personne_minimum, conditions, theme_id, regime_id) VALUES
    ('de Pâques', 'Un repas de printemps pour fêter Pâques
en famille.', 280.00, 40 , 8, 'Commande au minimum 7 jours avant la prestation.
À conserver au réfrigérateur (0 à 4 °C), à consommer sous 24 h.', 2, 3),
    ('du Marché', 'Les produits de saison du marché Victor Hugo, en trois services.', 140.00, 40, 4, 'Commande au minimum 7 jours avant la prestation.
À conserver au réfrigérateur (0 à 4 °C), à consommer sous 24 h.', 3, 1),
    ('de Noël', 'Un repas exceptionnel pour fêter Noël
en famille.', 270.00, 40 , 6, 'Commande au minimum 7 jours avant la prestation.
À conserver au réfrigérateur (0 à 4 °C), à consommer sous 24 h.', 1, 3),
    ('réception', 'Buffet salé et sucré pour vos anniversaires et mariages.', 600.00, 200 , 20, 'Commande au minimum 7 jours avant la prestation.
À conserver au réfrigérateur (0 à 4 °C), à consommer sous 24 h.', 4, 3),
    ('Végan', 'Des produits selectionnés avec soin pour faire chavirer vos papilles.', 180.00, 40 , 6, 'Commande au minimum 7 jours avant la prestation.
À conserver au réfrigérateur (0 à 4 °C), à consommer sous 24 h.', 3, 2),
    ('sans Gluten', 'De succulents produits de saison qui respectent vos besoins', 210.00, 40 , 6, 'Commande au minimum 7 jours avant la prestation.
À conserver au réfrigérateur (0 à 4 °C), à consommer sous 24 h.', 3, 4);

INSERT INTO menu_plat(menu_id, plat_id) VALUES
    (1, 1), (1, 3), (1, 6), (1, 7), (1, 11), (1, 15),
    (3, 2), (3, 8), (3, 12),
    (5, 4), (5, 9), (5, 13),
    (6, 5), (6, 10), (6, 14),
    (2, 5), (2, 9), (2, 16),
    (4, 1), (4, 17), (4, 18), (4, 19);

INSERT INTO plat_allergene (plat_id, allergene_id ) VALUES
    (1, 1), (1, 2),
    (2, 6),
    (3, 1), (3, 4),
    (4, 7),
    (5, 4),
    (7, 3), (7, 5),
    (10, 3),
    (11, 1), (11, 4), (11, 5),
    (12, 1), (12, 4), (12, 5),
    (14, 1), (14, 4),
    (15, 1), (15, 4), (15, 5),
    (16, 4), (16, 5),
    (17, 1), (17, 4), (17, 5),
    (18, 2), (18, 5),
    (19, 1), (19, 4), (19, 5);

INSERT INTO image (chemin_img, texte_alt, menu_id) VALUES
    ('uploads/menus/paques-1.webp', 'Table de Pâques dressée avec une nappe en dentelle, des œufs teints, une brioche glacée et une bougie dorée', 1),
    ('uploads/menus/paques-2.webp', 'Œufs mimosa garnis d''aneth, présentés sur un plateau en bois', 1),
    ('uploads/menus/marche-1.webp', 'Mains tenant un bol de pommes de terre, entouré de légumes frais : tomates cerises, poivrons, maïs, oignons et piments', 2),
    ('uploads/menus/noel-1.webp', 'Table de Noël avec un gâteau blanc à étages décoré de grenade, une volaille rôtie et des branches de sapin', 3),
    ('uploads/menus/noel-2.webp', 'Huîtres sur glace pilée, accompagnées de citron et de sauce à l''échalote', 3),
    ('uploads/menus/reception-1.webp', 'Buffet de réception avec une salade crémeuse au persil, des petits pains et des croquettes', 4),
    ('uploads/menus/vegan-1.webp', 'Table de mezzés avec dattes, olives, amandes, crème de noix', 5),
    ('uploads/menus/sans-gluten-1.webp', 'Dorade grillée entière, servie avec citron grillé, poivrons, courgettes et champignons', 6),
    ('uploads/menus/paques-3.webp', 'Gâteau blanc décoré d''un nid en chocolat garni d''œufs bleus', 1),
    ('uploads/menus/marche-2.webp', 'Velouté de potiron parsemé de graines de courge, servi devant un demi-potiron', 2),
    ('uploads/menus/marche-3.webp', 'Tarte aux pommes en fines lamelles, décorée de myrtilles et d''un physalis', 2),
    ('uploads/menus/noel-3.webp', 'Bûche roulée au chocolat posée sur un rondin de bois, avec des branches de sapin', 3),
    ('uploads/menus/reception-2.webp', 'Tartelettes salées gratinées sur une planche en bois', 4),
    ('uploads/menus/reception-3.webp', 'Pièce montée en choux décorée de fleurs en sucre et de feuilles d''or', 4),
    ('uploads/menus/vegan-2.webp', 'Houmous garni de pois chiches, de coriandre et d''un filet d''huile d''olive', 5),
    ('uploads/menus/vegan-3.webp', 'Mousse au chocolat en verrine, décorée de copeaux de chocolat', 5),
    ('uploads/menus/sans-gluten-2.webp', 'Velouté de potiron parsemé de graines de courge, servi devant un demi-potiron', 6),
    ('uploads/menus/sans-gluten-3.webp', 'Brownies au chocolat empilés, surmontés de framboises', 6);


INSERT INTO commande (numero, adresse_livraison, ville_livraison, code_postal, date_commande,
    date_prestation, heure_livraison, nb_personnes, prix_menu, prix_livraison,
    statut, pret_materiel, restitution_materiel, menu_id, utilisateur_id) VALUES
    ('VG-7K3M9Q2X', '12 rue Sainte-Catherine', 'Bordeaux', '33000', '2026-03-20 10:15:00',
     '2026-04-05', '12:00:00', 8, 280.00, 0.00,
     'terminée', FALSE, NULL, 1, 2);

INSERT INTO suivi (statut, date_heure, commande_id) VALUES
    ('en attente',            '2026-03-20 10:15:00', 1),
    ('accepté',               '2026-03-21 09:00:00', 1),
    ('en préparation',        '2026-04-04 14:00:00', 1),
    ('en cours de livraison', '2026-04-05 11:15:00', 1),
    ('livré',                 '2026-04-05 11:50:00', 1),
    ('terminée',              '2026-04-05 11:55:00', 1);

INSERT INTO avis (description, note, statut, commande_id) VALUES
    ('Gigot parfait et livraison à l''heure. Toute la famille a adoré !', 5, 'validé', 1);

INSERT INTO utilisateur (prenom, nom, ville, telephone, email, mot_de_passe, code_postal, adresse, role_id) VALUES 
    ('Annie', null, 'Bordeaux', '0600000003', 'annie.datrin@test.fr', 'password_test', '33000', '6 rue perdrix', 3),
    ('Lary', 'Épaltron', 'Bordeaux', '0600000004', 'lary.epaltron@test.fr', 'password_test', '33000', '6 rue du professeur', 3),
    ('Rita', 'Panfre', 'Bordeaux', '0600000005', 'rita.panfre@test.fr', 'password_test', '33000', '8 rue de la berge', 3);

INSERT INTO commande (adresse_livraison, date_commande, date_prestation, heure_livraison, prix_menu, prix_livraison, ville_livraison, code_postal, nb_personnes, numero, statut, pret_materiel, restitution_materiel, mode_contact, menu_id, utilisateur_id) VALUES
    ('6 rue perdrix', '2026-02-23 09:30:21', '2026-03-01', '10:15:00', 280.00, 00.00, 'Bordeaux', '33000', 8, 'VG-6Z3M9Q2X', 'terminée', false, NULL, NULL, 1, (SELECT id FROM utilisateur WHERE email = 'annie.datrin@test.fr')),
    ('6 rue du professeur', '2026-02-26 10:30:21', '2026-03-07', '19:15:00', 140.00, 00.00, 'Bordeaux','33000', 4, 'VG-8M3M9Q2X', 'terminée', false, NULL, NULL, 2, (SELECT id FROM utilisateur WHERE email = 'lary.epaltron@test.fr')),
    ('8 rue de la berge', '2026-03-29 15:30:21', '2026-04-07', '20:00:00', 270.00, 00.00, 'Bordeaux', '33000', 6, 'VG-5X3M9Q2X', 'terminée', false, NULL, NULL, 3, (SELECT id FROM utilisateur WHERE email = 'rita.panfre@test.fr')),
    ('8 rue de la berge', '2026-04-29 14:30:21', '2026-05-07', '16:00:00', 600.00, 00.00, 'Bordeaux', '33000', 20, 'VG-6J3M9Q2X', 'terminée', false, NULL, NULL, 4, (SELECT id FROM utilisateur WHERE email = 'rita.panfre@test.fr')),
    ('10 avenue Jean Jaurès', '2026-05-29 07:30:21', '2026-06-07', '12:00:00', 240.00, 00.00, 'Bordeaux', '33000',  8, 'VG-6J9D9Q2X', 'terminée', false, NULL, NULL, 5, (SELECT id FROM utilisateur WHERE email = 'luc.brun@test.fr'));

INSERT INTO avis (description, note, statut, commande_id) VALUES
    ('Très bon repas de Pâques, l''agneau était délicieux. Un peu de retard à la livraison.', 4, 'validé',  (SELECT id FROM commande WHERE numero = 'VG-6Z3M9Q2X')),
    ('Des légumes frais et bien cuisinés, mais les portions étaient un peu justes pour quatre.', 3, 'validé', (SELECT id FROM commande WHERE numero = 'VG-8M3M9Q2X')),
    ('Nul.', 1, 'refusé', (SELECT id FROM commande WHERE numero = 'VG-5X3M9Q2X')),
    ('Buffet parfait pour nos 20 invités, tout le monde est reparti avec le sourire !', 5, 'validé', (SELECT id FROM commande WHERE numero = 'VG-6J3M9Q2X')),
    ('Menu végan savoureux, même mon père a demandé la recette du houmous.', 4, 'en attente', (SELECT id FROM commande WHERE numero = 'VG-6J9D9Q2X'));
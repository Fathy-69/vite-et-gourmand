-- Données de démonstration (comptes de test uniquement, à changer en usage réel)
SET NAMES utf8mb4;

INSERT INTO role (id, libelle) VALUES (1,'utilisateur'),(2,'employe'),(3,'administrateur');

INSERT INTO utilisateur (id, role_id, email, mot_de_passe, nom, prenom, telephone, adresse, code_postal, ville) VALUES
(1,3,'admin@viteetgourmand.fr','$2y$12$fUpXqEy9ewgQgNyuu.0KnuTW5/SmXeb332Yx3u57yiKTLVlQ2zlqO','Gérant','José','0600000001','1 rue Exemple','33000','Bordeaux'),
(2,2,'employe@viteetgourmand.fr','$2y$12$NaapXteRWHEKRkldp1/dju7bsJ36/BWWvBUAxSXKlktTl2uWdNlmK','Test','Employé','0600000002','2 rue Exemple','33000','Bordeaux'),
(3,1,'client@example.com','$2y$12$MEM5lEvUToLoK9hNEIk8yuroQzInUioFOMZGIFfGDDWvXDQq111va','Test','Client','0600000003','3 rue Exemple','33600','Pessac');

INSERT INTO theme (id, libelle) VALUES (1,'Noël'),(2,'Pâques'),(3,'classique'),(4,'évènement');
INSERT INTO regime (id, libelle) VALUES (1,'classique'),(2,'végétarien'),(3,'vegan');

INSERT INTO menu (id, theme_id, regime_id, titre, description, conditions, nb_personnes_min, prix_min, stock) VALUES
(1,1,1,'Réveillon bordelais','Un repas de fête du Sud-Ouest.','Commander 14 jours avant. Conserver entre 0 et 4 °C.',6,270.00,5),
(2,3,2,'Jardin de saison','Un menu végétarien de saison.','Commander 5 jours avant. Conserver au frais.',4,120.00,10);

INSERT INTO menu_image (menu_id, chemin, texte_alternatif) VALUES
(1,'/images/reveillon.jpg','Table de réveillon avec magret de canard'),
(2,'/images/jardin.jpg','Assiette de légumes de saison');

INSERT INTO plat (id, titre, categorie) VALUES
(1,'Velouté de potimarron','entrée'),(2,'Magret de canard','plat'),
(3,'Risotto aux champignons','plat'),(4,'Canelés','dessert');
INSERT INTO menu_plat VALUES (1,1),(1,2),(1,4),(2,1),(2,3),(2,4);
INSERT INTO allergene (id, libelle) VALUES (1,'lait'),(2,'oeufs'),(3,'gluten');
INSERT INTO plat_allergene VALUES (1,1),(3,1),(4,1),(4,2),(4,3);

INSERT INTO horaire (jour, heure_ouverture, heure_fermeture) VALUES
('lundi','09:00','18:00'),('mardi','09:00','18:00'),('mercredi','09:00','18:00'),
('jeudi','09:00','18:00'),('vendredi','09:00','19:00'),('samedi','10:00','17:00'),('dimanche',NULL,NULL);

-- 12 personnes : 540 - 10 % + livraison (5 + 0,59 x 8 km)
INSERT INTO commande (id, numero, utilisateur_id, menu_id, cree_le, date_prestation, heure_livraison,
  adresse_livraison, code_postal, ville, distance_km, nb_personnes, prix_menu, remise, prix_livraison, prix_total, statut) VALUES
(1,'CMD-2026-0001',3,1,'2026-11-01 10:00','2026-11-28','12:00','3 rue Exemple','33600','Pessac',
 8,12,540.00,54.00,9.72,495.72,'terminée');

INSERT INTO commande_historique (commande_id, auteur_id, statut, cree_le) VALUES
(1,3,'reçue','2026-11-01 10:00'),(1,2,'acceptée','2026-11-02 09:00'),
(1,2,'en préparation','2026-11-28 08:00'),(1,2,'en cours de livraison','2026-11-28 11:15'),
(1,2,'livré','2026-11-28 11:55'),(1,2,'terminée','2026-11-28 12:00');

INSERT INTO avis (commande_id, note, commentaire, statut) VALUES
(1,5,'Repas excellent et livraison à l’heure.','validé');
-- Vite & Gourmand : structure (MySQL 8.4). À exécuter sur une base vide.
SET NAMES utf8mb4;

CREATE TABLE role (
  id INT AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(30) NOT NULL UNIQUE
);

CREATE TABLE utilisateur (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role_id INT NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  -- coordonnées facultatives : un employé est créé avec email + mot de passe
  nom VARCHAR(100),
  prenom VARCHAR(100),
  telephone VARCHAR(20),
  adresse VARCHAR(255),
  code_postal VARCHAR(10),
  ville VARCHAR(100),
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  consentement_rgpd_le DATETIME,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES role(id)
);

CREATE TABLE reinitialisation_mdp (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  jeton_hash CHAR(64) NOT NULL UNIQUE,
  expire_le DATETIME NOT NULL,
  utilise_le DATETIME,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE theme (
  id INT AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE regime (
  id INT AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE menu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  theme_id INT NOT NULL,
  regime_id INT NOT NULL,
  titre VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  conditions TEXT NOT NULL,
  nb_personnes_min INT NOT NULL CHECK (nb_personnes_min > 0),
  -- prix pour le nombre minimum de personnes
  prix_min DECIMAL(10,2) NOT NULL CHECK (prix_min >= 0),
  stock INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  FOREIGN KEY (theme_id) REFERENCES theme(id),
  FOREIGN KEY (regime_id) REFERENCES regime(id)
);

CREATE TABLE menu_image (
  id INT AUTO_INCREMENT PRIMARY KEY,
  menu_id INT NOT NULL,
  chemin VARCHAR(255) NOT NULL,
  texte_alternatif VARCHAR(255) NOT NULL,
  position INT NOT NULL DEFAULT 1,
  FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE CASCADE
);

CREATE TABLE plat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL,
  categorie ENUM('entrée','plat','dessert') NOT NULL,
  photo VARCHAR(255)
);

CREATE TABLE menu_plat (
  menu_id INT NOT NULL,
  plat_id INT NOT NULL,
  PRIMARY KEY (menu_id, plat_id),
  FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE CASCADE,
  FOREIGN KEY (plat_id) REFERENCES plat(id) ON DELETE CASCADE
);

CREATE TABLE allergene (
  id INT AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE plat_allergene (
  plat_id INT NOT NULL,
  allergene_id INT NOT NULL,
  PRIMARY KEY (plat_id, allergene_id),
  FOREIGN KEY (plat_id) REFERENCES plat(id) ON DELETE CASCADE,
  FOREIGN KEY (allergene_id) REFERENCES allergene(id)
);

CREATE TABLE commande (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(30) NOT NULL UNIQUE,
  utilisateur_id INT NOT NULL,
  menu_id INT NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_prestation DATE NOT NULL,
  heure_livraison TIME NOT NULL,
  adresse_livraison VARCHAR(255) NOT NULL,
  code_postal VARCHAR(10) NOT NULL,
  ville VARCHAR(100) NOT NULL,
  distance_km DECIMAL(6,2) NOT NULL DEFAULT 0,
  nb_personnes INT NOT NULL CHECK (nb_personnes > 0),
  -- montants figés au moment de la commande
  prix_menu DECIMAL(10,2) NOT NULL,
  remise DECIMAL(10,2) NOT NULL DEFAULT 0,
  prix_livraison DECIMAL(10,2) NOT NULL DEFAULT 0,
  prix_total DECIMAL(10,2) NOT NULL,
  statut ENUM('reçue','acceptée','en préparation','en cours de livraison','livré',
              'en attente du retour de matériel','terminée','annulée')
         NOT NULL DEFAULT 'reçue',
  pret_materiel BOOLEAN NOT NULL DEFAULT FALSE,
  materiel_restitue BOOLEAN NOT NULL DEFAULT FALSE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id),
  FOREIGN KEY (menu_id) REFERENCES menu(id)
);

CREATE TABLE commande_historique (
  id INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL,
  auteur_id INT NOT NULL,
  action ENUM('statut','modification','annulation') NOT NULL DEFAULT 'statut',
  statut VARCHAR(40) NOT NULL,
  mode_contact ENUM('appel GSM','mail'),
  motif TEXT,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (commande_id) REFERENCES commande(id) ON DELETE CASCADE,
  FOREIGN KEY (auteur_id) REFERENCES utilisateur(id)
);

CREATE TABLE avis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL UNIQUE,
  note TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
  commentaire TEXT NOT NULL,
  statut ENUM('en attente','validé','refusé') NOT NULL DEFAULT 'en attente',
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (commande_id) REFERENCES commande(id) ON DELETE CASCADE
);

CREATE TABLE horaire (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jour ENUM('lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche') NOT NULL UNIQUE,
  heure_ouverture TIME,  -- NULL = fermé
  heure_fermeture TIME
);

CREATE TABLE IF NOT EXISTS tentative_connexion (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(180) NOT NULL,
  ip_adresse VARCHAR(45) NOT NULL,
  reussie TINYINT(1) NOT NULL DEFAULT 0,
  tente_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentative_email_date (email, tente_le),
  INDEX idx_tentative_ip_date (ip_adresse, tente_le)
);
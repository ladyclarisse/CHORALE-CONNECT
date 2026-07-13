-- =========================================================
--  CHORALE-CONNECT — Schéma de base de données MySQL/MariaDB
--  Architecture multi-chorale (chorale_id) prête pour le SaaS V2
-- =========================================================

CREATE DATABASE IF NOT EXISTS chorale_connect
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE chorale_connect;

-- ---------------------------------------------------------
-- TABLE : chorales (tenants — une ligne par chorale cliente)
-- ---------------------------------------------------------
CREATE TABLE chorales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom_chorale VARCHAR(150) NOT NULL,
  paroisse_ou_structure VARCHAR(150) DEFAULT NULL,
  adresse VARCHAR(255) DEFAULT NULL,
  logo_path VARCHAR(255) DEFAULT NULL,
  cotisation_mensuelle_defaut DECIMAL(10,2) DEFAULT 1000.00,
  devise VARCHAR(10) DEFAULT 'FCFA',
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  actif TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : membres (utilisateurs de l'application)
-- rôles : musicien | bureau | membre  (admin = bureau avec droit "super")
-- ---------------------------------------------------------
CREATE TABLE membres (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  nom VARCHAR(80) NOT NULL,
  prenom VARCHAR(80) NOT NULL,
  date_naissance DATE DEFAULT NULL,
  pupitre ENUM('Soprano','Alto','Tenor','Basse','Direction','Autre') DEFAULT 'Autre',
  telephone VARCHAR(30) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  avatar_path VARCHAR(255) DEFAULT NULL,
  role ENUM('musicien','bureau','membre') NOT NULL DEFAULT 'membre',
  is_super_admin TINYINT(1) DEFAULT 0,
  login VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  statut ENUM('actif','inactif') DEFAULT 'actif',
  date_adhesion DATE DEFAULT NULL,
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  derniere_connexion DATETIME DEFAULT NULL,
  UNIQUE KEY uniq_login_chorale (chorale_id, login),
  CONSTRAINT fk_membres_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : dossiers (organisation de la bibliothèque)
-- ---------------------------------------------------------
CREATE TABLE dossiers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  nom VARCHAR(120) NOT NULL,
  type ENUM('Messe','Concert','Style','Autre') DEFAULT 'Autre',
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_dossiers_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : partitions (bibliothèque musicale)
-- ---------------------------------------------------------
CREATE TABLE partitions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  dossier_id INT DEFAULT NULL,
  titre VARCHAR(150) NOT NULL,
  compositeur VARCHAR(150) DEFAULT NULL,
  fichier_path VARCHAR(255) DEFAULT NULL,
  lien_externe VARCHAR(255) DEFAULT NULL,
  notes TEXT,
  ajoute_par INT DEFAULT NULL,
  date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_partitions_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE,
  CONSTRAINT fk_partitions_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers(id) ON DELETE SET NULL,
  CONSTRAINT fk_partitions_membre FOREIGN KEY (ajoute_par) REFERENCES membres(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : audios (un ou plusieurs fichiers audio par pupitre, liés à une partition)
-- ---------------------------------------------------------
CREATE TABLE audios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  partition_id INT NOT NULL,
  pupitre ENUM('Soprano','Alto','Tenor','Basse','Ensemble') DEFAULT 'Ensemble',
  fichier_path VARCHAR(255) NOT NULL,
  duree_secondes INT DEFAULT NULL,
  date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audios_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE,
  CONSTRAINT fk_audios_partition FOREIGN KEY (partition_id) REFERENCES partitions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : evenements (répétitions, messes, concerts)
-- ---------------------------------------------------------
CREATE TABLE evenements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  titre VARCHAR(150) NOT NULL,
  type ENUM('Répétition','Messe','Concert','Autre') DEFAULT 'Répétition',
  date_evenement DATE NOT NULL,
  heure_debut TIME DEFAULT NULL,
  heure_fin TIME DEFAULT NULL,
  lieu VARCHAR(150) DEFAULT NULL,
  description TEXT,
  cree_par INT DEFAULT NULL,
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_evenements_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE,
  CONSTRAINT fk_evenements_membre FOREIGN KEY (cree_par) REFERENCES membres(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : presences (module "Je serai présent / absent")
-- ---------------------------------------------------------
CREATE TABLE presences (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  evenement_id INT NOT NULL,
  membre_id INT NOT NULL,
  statut ENUM('present','absent','indecis') DEFAULT 'indecis',
  motif VARCHAR(255) DEFAULT NULL,
  date_reponse DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_presence (evenement_id, membre_id),
  CONSTRAINT fk_presences_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE,
  CONSTRAINT fk_presences_evenement FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE CASCADE,
  CONSTRAINT fk_presences_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : finances (cotisations = entrée, dépenses = sortie)
-- ---------------------------------------------------------
CREATE TABLE finances (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  type ENUM('cotisation','don','depense','autre_entree') NOT NULL,
  membre_id INT DEFAULT NULL,          -- rempli si type = cotisation (qui a payé)
  montant DECIMAL(10,2) NOT NULL,
  mois_concerne DATE DEFAULT NULL,      -- pour les cotisations : mois couvert (ex : 2026-07-01)
  categorie VARCHAR(80) DEFAULT NULL,   -- pour les dépenses : "Location salle", "Partitions", etc.
  description VARCHAR(255) DEFAULT NULL,
  date_operation DATE NOT NULL,
  saisi_par INT DEFAULT NULL,
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_finances_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE,
  CONSTRAINT fk_finances_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE SET NULL,
  CONSTRAINT fk_finances_saisi_par FOREIGN KEY (saisi_par) REFERENCES membres(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : annonces (tableau d'affichage du bureau)
-- ---------------------------------------------------------
CREATE TABLE annonces (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  titre VARCHAR(150) NOT NULL,
  contenu TEXT NOT NULL,
  epingle TINYINT(1) DEFAULT 0,
  auteur_id INT DEFAULT NULL,
  date_publication DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_annonces_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE,
  CONSTRAINT fk_annonces_auteur FOREIGN KEY (auteur_id) REFERENCES membres(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : pupitre_validations (chef de pupitre valide un apprentissage)
-- ---------------------------------------------------------
CREATE TABLE pupitre_validations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  partition_id INT NOT NULL,
  membre_id INT NOT NULL,
  valide_par INT DEFAULT NULL,
  niveau ENUM('en_cours','maitrise') DEFAULT 'en_cours',
  date_validation DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_validation (partition_id, membre_id),
  CONSTRAINT fk_pv_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE,
  CONSTRAINT fk_pv_partition FOREIGN KEY (partition_id) REFERENCES partitions(id) ON DELETE CASCADE,
  CONSTRAINT fk_pv_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE,
  CONSTRAINT fk_pv_validateur FOREIGN KEY (valide_par) REFERENCES membres(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : journal_activite (traçabilité simple / logs)
-- ---------------------------------------------------------
CREATE TABLE journal_activite (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  membre_id INT DEFAULT NULL,
  action VARCHAR(255) NOT NULL,
  date_action DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_journal_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE,
  CONSTRAINT fk_journal_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : notifications (alertes pour les membres)
-- ---------------------------------------------------------
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chorale_id INT NOT NULL,
  membre_id INT DEFAULT NULL,
  type ENUM('annonce','evenement','finance','systeme') NOT NULL DEFAULT 'systeme',
  titre VARCHAR(150) NOT NULL,
  message TEXT,
  lien VARCHAR(255) DEFAULT NULL,
  lue TINYINT(1) DEFAULT 0,
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_chorale FOREIGN KEY (chorale_id) REFERENCES chorales(id) ON DELETE CASCADE,
  CONSTRAINT fk_notif_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : annonces_lues (suivi des annonces consultées par membre)
-- ---------------------------------------------------------
CREATE TABLE annonces_lues (
  id INT AUTO_INCREMENT PRIMARY KEY,
  annonce_id INT NOT NULL,
  membre_id INT NOT NULL,
  date_lecture DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_lecture (annonce_id, membre_id),
  CONSTRAINT fk_al_annonce FOREIGN KEY (annonce_id) REFERENCES annonces(id) ON DELETE CASCADE,
  CONSTRAINT fk_al_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : annonces_reactions (réactions rapides sur une annonce)
-- ---------------------------------------------------------
CREATE TABLE annonces_reactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  annonce_id INT NOT NULL,
  membre_id INT NOT NULL,
  reaction ENUM('like','love','support','celebrate') NOT NULL DEFAULT 'like',
  date_reaction DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_reaction (annonce_id, membre_id),
  CONSTRAINT fk_ar_annonce FOREIGN KEY (annonce_id) REFERENCES annonces(id) ON DELETE CASCADE,
  CONSTRAINT fk_ar_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE : annonces_commentaires (commentaires sur une annonce)
-- ---------------------------------------------------------
CREATE TABLE annonces_commentaires (
  id INT AUTO_INCREMENT PRIMARY KEY,
  annonce_id INT NOT NULL,
  membre_id INT NOT NULL,
  contenu TEXT NOT NULL,
  date_commentaire DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ac_annonce FOREIGN KEY (annonce_id) REFERENCES annonces(id) ON DELETE CASCADE,
  CONSTRAINT fk_ac_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- DONNÉES DE DÉMONSTRATION
-- Chorale de démo + comptes de test (mot de passe : "chorale2026")
-- Hash généré avec password_hash() en bcrypt (voir seed.php pour régénérer)
-- =========================================================
INSERT INTO chorales (id, nom_chorale, paroisse_ou_structure, adresse, cotisation_mensuelle_defaut, devise)
VALUES (1, 'Chorale Sainte-Cécile', 'Paroisse Saint-Michel', 'Lomé, Togo', 1000.00, 'FCFA');

-- Exemple de données de démonstration pour les autres tables
INSERT INTO membres (id, chorale_id, matricule, nom, prenom, date_naissance, pupitre, telephone, email, avatar_path, role, is_super_admin, login, password_hash, statut, date_adhesion, date_creation, derniere_connexion)
VALUES (1, 1, 'M001', 'Dupont', 'Jean', '1990-05-15', 'Soprano', '+228123456', 'jean.dupont@example.com', NULL, 'musicien', 0, 'jdupont', '$2y$10$examplehash', 'actif', '2020-01-01', NOW(), NULL);

INSERT INTO dossiers (id, chorale_id, nom, type, date_creation)
VALUES (1, 1, 'Messe de Noël', 'Messe', NOW());

INSERT INTO partitions (id, chorale_id, dossier_id, titre, compositeur, fichier_path, lien_externe, notes, ajoute_par, date_ajout)
VALUES (1, 1, 1, 'Ave Maria', 'Bach', NULL, NULL, NULL, 1, NOW());

INSERT INTO audios (id, chorale_id, partition_id, pupitre, fichier_path, duree_secondes, date_ajout)
VALUES (1, 1, 1, 'Ensemble', 'uploads/audios/ave_maria.mp3', 180, NOW());

INSERT INTO evenements (id, chorale_id, titre, type, date_evenement, heure_debut, heure_fin, lieu, description, cree_par, date_creation)
VALUES (1, 1, 'Répétition du dimanche', 'Répétition', '2026-07-20', '18:30:00', '20:30:00', 'Église Saint-Michel', 'Répétition hebdomadaire', 1, NOW());

INSERT INTO presences (id, chorale_id, evenement_id, membre_id, statut, motif, date_reponse)
VALUES (1, 1, 1, 1, 'present', NULL, NOW());

INSERT INTO finances (id, chorale_id, type, membre_id, montant, mois_concerne, categorie, description, date_operation, saisi_par, date_creation)
VALUES (1, 1, 'cotisation', 1, 1000.00, '2026-07-01', NULL, NULL, '2026-07-01', 1, NOW());

INSERT INTO annonces (id, chorale_id, titre, contenu, epingle, auteur_id, date_publication)
VALUES (1, 1, 'Bienvenue', 'Bienvenue à tous les membres de la chorale!', 0, 1, NOW());

INSERT INTO pupitre_validations (id, chorale_id, partition_id, membre_id, valide_par, niveau, date_validation)
VALUES (1, 1, 1, 1, 1, 'maitrise', NOW());

INSERT INTO notifications (id, chorale_id, membre_id, type, titre, message, lien, lue, date_creation)
VALUES (1, 1, 1, 'annonce', 'Nouvelle annonce', 'Une nouvelle annonce a été publiée.', '/bureau/annonces', 0, NOW());

INSERT INTO annonces_lues (id, annonce_id, membre_id, date_lecture)
VALUES (1, 1, 1, NOW());

INSERT INTO annonces_reactions (id, annonce_id, membre_id, reaction, date_reaction)
VALUES (1, 1, 1, 'like', NOW());

INSERT INTO annonces_commentaires (id, annonce_id, membre_id, contenu, date_commentaire)
VALUES (1, 1, 1, 'Merci pour l\'annonce!', NOW());

INSERT INTO journal_activite (id, chorale_id, membre_id, action, date_action)
VALUES (1, 1, 1, 'Connexion', NOW());

-- Les mots de passe sont insérés via sql/seed.php (hash bcrypt dynamique),
-- ce fichier schema.sql ne contient donc que la structure + la chorale de démo.

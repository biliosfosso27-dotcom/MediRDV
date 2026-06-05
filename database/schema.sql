-- ============================================================
--  MediRDV — Schéma de base de données
--  MySQL 8.0+  |  Encodage : utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS rdv_medical
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE rdv_medical;

-- ------------------------------------------------------------
-- Spécialités médicales
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS specialites (
  id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom   VARCHAR(100) NOT NULL,
  icone VARCHAR(50)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Utilisateurs (tous les rôles)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(180) NOT NULL,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('patient','medecin','admin') NOT NULL,
  nom        VARCHAR(100) NOT NULL,
  prenom     VARCHAR(100) NOT NULL,
  telephone  VARCHAR(255),          -- chiffré AES-256 (OpenSSL)
  photo      VARCHAR(255),
  actif      TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email (email)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Profils médecins
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS medecins (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  specialite_id    INT UNSIGNED NOT NULL,
  numero_ordre     VARCHAR(50),
  bio              TEXT,
  adresse_cabinet  VARCHAR(255),
  ville            VARCHAR(100),
  duree_rdv        SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  tarif            DECIMAL(10,2),
  CONSTRAINT fk_med_user    FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE CASCADE,
  CONSTRAINT fk_med_spec    FOREIGN KEY (specialite_id) REFERENCES specialites(id) ON DELETE RESTRICT,
  UNIQUE KEY uq_med_user (user_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Disponibilités hebdomadaires
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS disponibilites (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medecin_id   INT UNSIGNED NOT NULL,
  jour_semaine TINYINT UNSIGNED NOT NULL COMMENT '0=Lundi … 6=Dimanche',
  heure_debut  TIME NOT NULL,
  heure_fin    TIME NOT NULL,
  CONSTRAINT fk_dispo_med FOREIGN KEY (medecin_id) REFERENCES medecins(id) ON DELETE CASCADE,
  KEY idx_dispo_med (medecin_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Indisponibilités ponctuelles
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS indisponibilites (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medecin_id INT UNSIGNED NOT NULL,
  date_debut DATETIME NOT NULL,
  date_fin   DATETIME NOT NULL,
  motif      VARCHAR(255),
  CONSTRAINT fk_indispo_med FOREIGN KEY (medecin_id) REFERENCES medecins(id) ON DELETE CASCADE,
  KEY idx_indispo_med_dates (medecin_id, date_debut, date_fin)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Rendez-vous
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rendez_vous (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id     INT UNSIGNED NOT NULL,
  medecin_id     INT UNSIGNED NOT NULL,
  date_heure     DATETIME NOT NULL,
  duree          SMALLINT UNSIGNED NOT NULL COMMENT 'en minutes',
  statut         ENUM('en_attente','confirme','annule','termine','absent') NOT NULL DEFAULT 'en_attente',
  motif          TEXT,
  notes_medecin  TEXT COMMENT 'chiffré AES-256',
  rappel_envoye  TINYINT(1) NOT NULL DEFAULT 0,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rdv_patient FOREIGN KEY (patient_id) REFERENCES users(id)    ON DELETE RESTRICT,
  CONSTRAINT fk_rdv_medecin FOREIGN KEY (medecin_id) REFERENCES medecins(id) ON DELETE RESTRICT,
  UNIQUE KEY uq_no_overlap (medecin_id, date_heure),
  KEY idx_rdv_patient  (patient_id),
  KEY idx_rdv_statut   (statut),
  KEY idx_rdv_date     (date_heure)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Journal des modifications de RDV
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rdv_historique (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rdv_id         INT UNSIGNED NOT NULL,
  ancien_statut  VARCHAR(20),
  nouveau_statut VARCHAR(20),
  modifie_par    INT UNSIGNED,
  date_modif     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  commentaire    TEXT,
  CONSTRAINT fk_hist_rdv  FOREIGN KEY (rdv_id)      REFERENCES rendez_vous(id) ON DELETE CASCADE,
  CONSTRAINT fk_hist_user FOREIGN KEY (modifie_par) REFERENCES users(id)       ON DELETE SET NULL,
  KEY idx_hist_rdv (rdv_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Notifications in-app
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  type       VARCHAR(50),
  contenu    TEXT,
  lu         TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  KEY idx_notif_user_lu (user_id, lu)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tokens de réinitialisation de mot de passe
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_resets (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  token      VARCHAR(128) NOT NULL,
  expires_at DATETIME NOT NULL,
  used       TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_token (token),
  KEY idx_reset_expires (expires_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tentatives de connexion (anti-brute-force)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(180) NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  tentatives TINYINT UNSIGNED NOT NULL DEFAULT 1,
  bloque_jusqu DATETIME,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_ip (email, ip)
) ENGINE=InnoDB;

-- BookHub Pro - Database Schema
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------
-- Table structure for livres
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `livres`;
CREATE TABLE `livres` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `titre` VARCHAR(255) NOT NULL,
  `auteur` VARCHAR(255) NOT NULL,
  `annee` INT(4) NOT NULL,
  `categorie` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `isbn` VARCHAR(20),
  `image` VARCHAR(255) DEFAULT NULL,
  `disponible` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_categorie` (`categorie`),
  INDEX `idx_disponible` (`disponible`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for membres
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `membres`;
CREATE TABLE `membres` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `prenom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `telephone` VARCHAR(20),
  `mot_de_passe` VARCHAR(255) NOT NULL,
  `date_inscription` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `actif` TINYINT(1) DEFAULT 1,
  `role` ENUM('membre', 'admin') DEFAULT 'membre',
  `avatar` VARCHAR(255) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `reset_token` VARCHAR(255) DEFAULT NULL,
  `reset_token_expires` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for emprunts
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `emprunts`;
CREATE TABLE `emprunts` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `livre_id` INT(11) NOT NULL,
  `membre_id` INT(11) NOT NULL,
  `date_emprunt` DATE NOT NULL,
  `date_retour_prevue` DATE NOT NULL,
  `date_retour_reelle` DATE DEFAULT NULL,
  `statut` ENUM('en_cours', 'rendu', 'en_retard') DEFAULT 'en_cours',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`livre_id`) REFERENCES `livres`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`membre_id`) REFERENCES `membres`(`id`) ON DELETE CASCADE,
  INDEX `idx_statut` (`statut`),
  INDEX `idx_date_retour_prevue` (`date_retour_prevue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for reservations
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `reservations`;
CREATE TABLE `reservations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `livre_id` INT(11) NOT NULL,
  `membre_id` INT(11) NOT NULL,
  `date_reservation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `statut` ENUM('en_attente', 'confirmee', 'annulee') DEFAULT 'en_attente',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`livre_id`) REFERENCES `livres`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`membre_id`) REFERENCES `membres`(`id`) ON DELETE CASCADE,
  INDEX `idx_statut_res` (`statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for avis
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `avis`;
CREATE TABLE `avis` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `livre_id` INT(11) NOT NULL,
  `membre_id` INT(11) NOT NULL,
  `note` TINYINT(1) NOT NULL CHECK (`note` BETWEEN 1 AND 5),
  `commentaire` TEXT,
  `date_avis` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`livre_id`) REFERENCES `livres`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`membre_id`) REFERENCES `membres`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for favorites
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `favorites`;
CREATE TABLE `favorites` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `book_id` INT(11) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `membres`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`book_id`) REFERENCES `livres`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_fav` (`user_id`, `book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for logs
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `logs`;
CREATE TABLE `logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `action` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `admin_id` INT(11) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

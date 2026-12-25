CREATE DATABASE IF NOT EXISTS `verifylens_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `verifylens_db`;

CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'reviewer', 'admin') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(80) NOT NULL UNIQUE,
  `slug` VARCHAR(90) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE `claims` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NULL,
  `title` VARCHAR(220) NOT NULL,
  `claim_text` TEXT NOT NULL,
  `source_url` VARCHAR(500) NULL,
  `status` ENUM('pending', 'in_review', 'published') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_claims_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claims_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `evidence` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `claim_id` INT UNSIGNED NOT NULL,
  `stance` ENUM('supporting', 'opposing', 'context') NOT NULL,
  `source_title` VARCHAR(200) NOT NULL,
  `source_url` VARCHAR(500) NOT NULL,
  `summary` TEXT NOT NULL,
  `added_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_evidence_claim` FOREIGN KEY (`claim_id`) REFERENCES `claims`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_evidence_user` FOREIGN KEY (`added_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `verifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `claim_id` INT UNSIGNED NOT NULL UNIQUE,
  `verdict` ENUM('Verified', 'False', 'Misleading', 'Unverified') NOT NULL,
  `rationale` TEXT NOT NULL,
  `reviewed_by` INT UNSIGNED NOT NULL,
  `published_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_verifications_claim` FOREIGN KEY (`claim_id`) REFERENCES `claims`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_verifications_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` VARCHAR(500) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO `categories` (`name`, `slug`) VALUES
  ('Politics', 'politics'),
  ('Health', 'health'),
  ('Science & Tech', 'science-tech'),
  ('Social Media', 'social-media');
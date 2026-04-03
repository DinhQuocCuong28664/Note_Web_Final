CREATE DATABASE IF NOT EXISTS `note_app` DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci;
USE `note_app`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT PRIMARY KEY AUTO_INCREMENT NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `activation_token` VARCHAR(64) DEFAULT NULL,
  `is_activated` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `reset_token` VARCHAR(64) DEFAULT NULL,
  `reset_token_expiry` DATETIME DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS `notes` (
  `id` INT PRIMARY KEY AUTO_INCREMENT NOT NULL,
  `user_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `is_password_protected` TINYINT(1) DEFAULT 0,
  `password` VARCHAR(255) DEFAULT NULL,
  `content` LONGTEXT NOT NULL,
  `is_pinned` TINYINT(1) DEFAULT 0,
  `pinned_at` DATETIME DEFAULT NULL,
  `is_shared` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `labels` (
  `id` INT PRIMARY KEY AUTO_INCREMENT NOT NULL,
  `user_id` INT NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  UNIQUE (`user_id`, `name`) 
);

CREATE TABLE IF NOT EXISTS `note_labels` (
  `note_id` INT NOT NULL,
  `label_id` INT NOT NULL,
  PRIMARY KEY (`note_id`, `label_id`),
  FOREIGN KEY (`note_id`) REFERENCES `notes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`label_id`) REFERENCES `labels`(`id`) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS `shared_notes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `note_id` INT NOT NULL,
  `shared_with_user_id` INT NOT NULL,
  `permission` ENUM('read', 'edit') NOT NULL,
  `shared_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`note_id`) REFERENCES notes(id) ON DELETE CASCADE,
  FOREIGN KEY (`shared_with_user_id`) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_share (note_id, shared_with_user_id)
);

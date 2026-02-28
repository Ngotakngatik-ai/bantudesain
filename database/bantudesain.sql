-- ============================================================
-- Bantu Desain — Database Setup
-- Import via phpMyAdmin: http://localhost/phpmyadmin
-- ============================================================

CREATE DATABASE IF NOT EXISTS `bantudesain`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `bantudesain`;

-- USERS
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `phone`      VARCHAR(20)  DEFAULT NULL,
  `role`       ENUM('client','admin') NOT NULL DEFAULT 'client',
  `avatar`     VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- PROJECTS (orders)
CREATE TABLE IF NOT EXISTS `projects` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`      INT UNSIGNED NOT NULL,
  `name`         VARCHAR(200) NOT NULL,
  `service_type` VARCHAR(100) NOT NULL,
  `budget`       VARCHAR(50)  DEFAULT NULL,
  `description`  TEXT         DEFAULT NULL,
  `status`       ENUM('pending','in_progress','review','done','cancelled') NOT NULL DEFAULT 'pending',
  `notes`        TEXT         DEFAULT NULL,
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- MESSAGES (project chat)
CREATE TABLE IF NOT EXISTS `messages` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `sender_id`  INT UNSIGNED NOT NULL,
  `message`    TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`)  REFERENCES `users`(`id`)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ────────────────────────────────────────────
-- SEED DATA
-- ────────────────────────────────────────────

-- Admin account  (password: Admin1234)
INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES
('Admin BantuDesain', 'admin@bantudesain.com',
 '$2y$12$LUfIXQBfz1bpRLHO7k9eXe6Py2BQ1mBtKGfDGT23aaFbW.bXvAYrO', 'admin');

-- Demo client    (password: Demo1234)
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `role`) VALUES
('Demo User', 'demo@bantudesain.com',
 '$2y$12$rZDAVx9RpF8VUCJXNxH2.epKXBTGzovfuXhSMjkJm0Mfbj3dKd3py', '08123456789', 'client');

-- Sample projects for demo user
INSERT INTO `projects` (`user_id`, `name`, `service_type`, `budget`, `description`, `status`) VALUES
(2, 'Logo Modern Tech Startup', 'Logo Design',    'Rp 1.000.000', 'Logo minimalist untuk startup teknologi.',  'in_progress'),
(2, 'E-Commerce App UI',        'UI/UX Design',   'Rp 3.000.000', 'Desain UI untuk aplikasi belanja online.',   'review'),
(2, 'Social Media Content Kit',  'Social Media',   'Rp 500.000',   'Paket konten Instagram & LinkedIn bulanan.', 'pending'),
(2, 'Brand Identity Package',    'Branding',       'Rp 5.000.000', 'Branding lengkap termasuk guideline.',       'done');

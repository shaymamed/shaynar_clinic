-- =============================================================================
-- Shaynar Clinic — Database Schema
-- Database : shaynar_clinic
-- Engine   : MySQL 5.7+ / MariaDB 10.3+
-- Charset  : utf8mb4
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `shaynar_clinic`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `shaynar_clinic`;

DROP TABLE IF EXISTS `prescription`;
DROP TABLE IF EXISTS `consultation`;
DROP TABLE IF EXISTS `rendez_vous`;
DROP TABLE IF EXISTS `medecin`;
DROP TABLE IF EXISTS `patient`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `medicament`;

CREATE TABLE `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email`         VARCHAR(180) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role`          ENUM('admin','doctor','patient') NOT NULL DEFAULT 'patient',
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `patient` (
    `id`            INT UNSIGNED NOT NULL,
    `first_name`    VARCHAR(80)  NOT NULL,
    `last_name`     VARCHAR(80)  NOT NULL,
    `date_of_birth` DATE         NULL,
    `phone`         VARCHAR(30)  NULL,
    `address`       VARCHAR(255) NULL,
    `blood_type`    VARCHAR(5)   NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_patient_user` FOREIGN KEY (`id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `medecin` (
    `id`         INT UNSIGNED NOT NULL,
    `first_name` VARCHAR(80)  NOT NULL,
    `last_name`  VARCHAR(80)  NOT NULL,
    `specialty`  VARCHAR(100) NOT NULL,
    `phone`      VARCHAR(30)  NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_medecin_user` FOREIGN KEY (`id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rendez_vous` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `patient_id`       INT UNSIGNED NOT NULL,
    `medecin_id`       INT UNSIGNED NOT NULL,
    `appointment_date` DATETIME     NOT NULL,
    `status`           ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
    `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rv_patient` (`patient_id`),
    KEY `idx_rv_medecin` (`medecin_id`),
    KEY `idx_rv_date`    (`appointment_date`),
    CONSTRAINT `fk_rv_patient` FOREIGN KEY (`patient_id`) REFERENCES `patient`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rv_medecin` FOREIGN KEY (`medecin_id`) REFERENCES `medecin`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `consultation` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `appointment_id` INT UNSIGNED NOT NULL,
    `medecin_id`     INT UNSIGNED NOT NULL,
    `patient_id`     INT UNSIGNED NOT NULL,
    `diagnosis`      TEXT         NOT NULL,
    `notes`          TEXT         NULL,
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_consultation_apt` (`appointment_id`),
    KEY `idx_consult_medecin` (`medecin_id`),
    KEY `idx_consult_patient` (`patient_id`),
    CONSTRAINT `fk_consult_apt`     FOREIGN KEY (`appointment_id`) REFERENCES `rendez_vous`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_consult_medecin` FOREIGN KEY (`medecin_id`)     REFERENCES `medecin`(`id`)     ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_consult_patient` FOREIGN KEY (`patient_id`)     REFERENCES `patient`(`id`)     ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- MEDICAMENT — medication catalogue
-- =============================================================================
CREATE TABLE `medicament` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(150) NOT NULL,
    `dosage`      VARCHAR(100) NULL,
    `unit`        VARCHAR(50)  NULL COMMENT 'mg, ml, g, UI ...',
    `description` TEXT         NULL,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_medicament_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `prescription` (
    `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `consultation_id`    INT UNSIGNED NOT NULL,
    `medecin_id`         INT UNSIGNED NOT NULL,
    `patient_id`         INT UNSIGNED NOT NULL,
    `medication_details` TEXT         NOT NULL,
    `issued_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_prescription_consult` (`consultation_id`),
    KEY `idx_rx_medecin` (`medecin_id`),
    KEY `idx_rx_patient` (`patient_id`),
    CONSTRAINT `fk_rx_consult`  FOREIGN KEY (`consultation_id`) REFERENCES `consultation`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rx_medecin`  FOREIGN KEY (`medecin_id`)      REFERENCES `medecin`(`id`)     ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rx_patient`  FOREIGN KEY (`patient_id`)      REFERENCES `patient`(`id`)     ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- SEED DATA (all passwords = "1234")
-- =============================================================================
INSERT INTO `users` (`id`, `email`, `password_hash`, `role`) VALUES
(1, 'admin@shaynar.dz',     '$2y$10$OZjU12YFX51TE9VKDFQKZelUt9vePvYcnDf/GOuRBrZ4AOCgCEKAq', 'admin'),
(2, 'dr.belkadi@shaynar.dz','$2y$10$gEzalHsZEr3zN.asy/7KvOiWBFQ3WiPmz/o27yZXwy6wCTgSRTWjW', 'doctor'),
(3, 'dr.khtk@shaynar.dz',   '$2y$10$gEzalHsZEr3zN.asy/7KvOiWBFQ3WiPmz/o27yZXwy6wCTgSRTWjW', 'doctor'),
(4, 'dr.merabti@shaynar.dz','$2y$10$gEzalHsZEr3zN.asy/7KvOiWBFQ3WiPmz/o27yZXwy6wCTgSRTWjW', 'doctor'),
(5, 'dr.hadj@shaynar.dz',   '$2y$10$gEzalHsZEr3zN.asy/7KvOiWBFQ3WiPmz/o27yZXwy6wCTgSRTWjW', 'doctor'),
(6, 'amira@mail.com',        '$2y$10$GXGIDXlkCysEzeGdA5B2XejsSqmwuVN7wH6EWewOg7aM/mwD0y13K', 'patient'),
(7, 'omar@mail.com',         '$2y$10$GXGIDXlkCysEzeGdA5B2XejsSqmwuVN7wH6EWewOg7aM/mwD0y13K', 'patient'),
(8, 'leila@mail.com',        '$2y$10$GXGIDXlkCysEzeGdA5B2XejsSqmwuVN7wH6EWewOg7aM/mwD0y13K', 'patient');

INSERT INTO `medecin` (`id`, `first_name`, `last_name`, `specialty`, `phone`) VALUES
(2, 'Karim',  'Belkadi', 'Cardiology',       '0555 123 456'),
(3, 'Sara',   'Khtk',    'Neurology',        '0555 789 012'),
(4, 'Yacine', 'Merabti', 'Pediatrics',       '0555 345 678'),
(5, 'Nadia',  'Hadj',    'General Medicine', '0555 456 789');

INSERT INTO `patient` (`id`, `first_name`, `last_name`, `date_of_birth`, `phone`) VALUES
(6, 'Amira', 'Benali',   '1995-04-12', '0660 111 222'),
(7, 'Omar',  'Djellali', '1988-09-30', '0770 333 444'),
(8, 'Leila', 'Hamdi',    '2001-01-17', '0550 555 666');

INSERT INTO `rendez_vous` (`patient_id`, `medecin_id`, `appointment_date`, `status`) VALUES
(6, 2, DATE_ADD(NOW(), INTERVAL 2 DAY), 'pending'),
(7, 3, DATE_ADD(NOW(), INTERVAL 3 DAY), 'confirmed'),
(8, 4, DATE_SUB(NOW(), INTERVAL 1 DAY), 'completed'),
(6, 5, DATE_SUB(NOW(), INTERVAL 5 DAY), 'completed'),
(7, 2, DATE_ADD(NOW(), INTERVAL 7 DAY), 'pending');

INSERT INTO `consultation` (`id`, `appointment_id`, `medecin_id`, `patient_id`, `diagnosis`, `notes`) VALUES
(1, 3, 4, 8, 'Seasonal respiratory infection',  'Patient presents with mild fever, sore throat, and fatigue. Rest and hydration advised.'),
(2, 4, 5, 6, 'Arterial hypertension stage 1',   'BP 145/92 at rest. Lifestyle modifications recommended. Salt restriction, regular exercise.');

INSERT INTO `medicament` (`name`, `dosage`, `unit`, `description`) VALUES
('Paracetamol', '500',  'mg', 'Analgesic and antipyretic. Used for pain and fever relief.'),
('Amoxicillin', '500',  'mg', 'Broad-spectrum antibiotic. Used for bacterial infections.'),
('Vitamin C',   '1000', 'mg', 'Immune system support and antioxidant supplement.'),
('Amlodipine',  '5',    'mg', 'Calcium channel blocker used to treat hypertension.'),
('Captopril',   '25',   'mg', 'ACE inhibitor used to treat high blood pressure.');

INSERT INTO `prescription` (`consultation_id`, `medecin_id`, `patient_id`, `medication_details`) VALUES
(1, 4, 8, 'Paracetamol 500mg — 3 times/day for 5 days\nAmoxicillin 500mg — 2 times/day for 7 days\nVitamin C 1000mg — 1 time/day for 10 days'),
(2, 5, 6, 'Amlodipine 5mg — 1 time/day (morning) — ongoing\nCaptopril 25mg — 2 times/day — 30 days then review');

SET FOREIGN_KEY_CHECKS = 1;

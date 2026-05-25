-- ================================================================
-- PharmaConnect Rwanda — Complete Database
-- Database: pharmaconnect_db
-- ================================================================
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `pharmaconnect_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pharmaconnect_db`;

-- ── TABLES ───────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name`     VARCHAR(150) NOT NULL,
  `email`         VARCHAR(150) NOT NULL UNIQUE,
  `phone`         VARCHAR(25),
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('patient','pharmacist','admin') NOT NULL DEFAULT 'patient',
  `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
  `address`       TEXT,
  `latitude`      DECIMAL(10,8),
  `longitude`     DECIMAL(11,8),
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_email` (`email`),
  INDEX `idx_role`  (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `pharmacies` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`           VARCHAR(200) NOT NULL,
  `address`        TEXT NOT NULL,
  `phone`          VARCHAR(25),
  `email`          VARCHAR(150),
  `license_number` VARCHAR(100),
  `city`           VARCHAR(100) NOT NULL DEFAULT 'Musanze',
  `latitude`       DECIMAL(10,8) NOT NULL,
  `longitude`      DECIMAL(11,8) NOT NULL,
  `opening_hours`  VARCHAR(200),
  `description`    TEXT,
  `is_active`      TINYINT(1) NOT NULL DEFAULT 1,
  `pharmacist_id`  INT UNSIGNED,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`pharmacist_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_city` (`city`),
  INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `medicine_categories` (
  `id`   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `icon` VARCHAR(50) DEFAULT 'pills'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `medicines` (
  `id`                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`                  VARCHAR(200) NOT NULL,
  `generic_name`          VARCHAR(200),
  `category_id`           INT UNSIGNED,
  `description`           TEXT,
  `dosage_form`           VARCHAR(100),
  `strength`              VARCHAR(50),
  `manufacturer`          VARCHAR(200) DEFAULT 'Generic',
  `requires_prescription` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `medicine_categories`(`id`) ON DELETE SET NULL,
  INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `inventory` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `medicine_id` INT UNSIGNED NOT NULL,
  `pharmacy_id` INT UNSIGNED NOT NULL,
  `quantity`    INT NOT NULL DEFAULT 0,
  `price`       DECIMAL(10,2) NOT NULL,
  `expiry_date` DATE,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`pharmacy_id`) REFERENCES `pharmacies`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `uniq_med_ph` (`medicine_id`,`pharmacy_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `prescriptions` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `patient_id`       INT UNSIGNED NOT NULL,
  `file_path`        VARCHAR(500) NOT NULL,
  `original_filename` VARCHAR(255),
  `notes`            TEXT,
  `status`           ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `pharmacist_id`    INT UNSIGNED,
  `pharmacist_notes` TEXT,
  `reviewed_at`      TIMESTAMP NULL,
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`)    REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`pharmacist_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Orders start from ID 1
CREATE TABLE IF NOT EXISTS `orders` (
  `id`                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `patient_id`        INT UNSIGNED NOT NULL,
  `pharmacy_id`       INT UNSIGNED NOT NULL,
  `prescription_id`   INT UNSIGNED,
  `status`            ENUM('pending','approved','rejected','paid','dispatched','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `rejection_reason`  TEXT,
  `delivery_address`  TEXT,
  `total_amount`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method`    ENUM('mobile_money','card') NULL,
  `payment_status`    ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `notes`             TEXT,
  `created_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`)      REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`pharmacy_id`)     REFERENCES `pharmacies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions`(`id`) ON DELETE SET NULL,
  INDEX `idx_patient`  (`patient_id`),
  INDEX `idx_pharmacy` (`pharmacy_id`),
  INDEX `idx_status`   (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE `orders` AUTO_INCREMENT=1;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id`    INT UNSIGNED NOT NULL,
  `medicine_id` INT UNSIGNED NOT NULL,
  `quantity`    INT NOT NULL,
  `unit_price`  DECIMAL(10,2) NOT NULL,
  `subtotal`    DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`order_id`)    REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`) ON DELETE CASCADE,
  INDEX `idx_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `messages` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id`    INT UNSIGNED NOT NULL,
  `sender_id`   INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED NOT NULL,
  `message`     TEXT NOT NULL,
  `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`)    REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`)   REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_order`    (`order_id`),
  INDEX `idx_receiver` (`receiver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `notifications` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT UNSIGNED NOT NULL,
  `title`      VARCHAR(255) NOT NULL,
  `message`    TEXT NOT NULL,
  `type`       ENUM('info','success','warning','error') DEFAULT 'info',
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- SEED DATA
-- ================================================================

-- Categories
INSERT INTO `medicine_categories` (`name`, `icon`) VALUES
('Antibiotics', 'bacteria'),
('Analgesics', 'tablets'),
('Antihypertensives', 'heart'),
('Antidiabetics', 'syringe'),
('Antimalarials', 'shield-virus'),
('Vitamins & Supplements', 'apple-alt'),
('Antihistamines', 'allergies'),
('Gastrointestinals', 'stomach'),
('Respiratory', 'lungs'),
('Dermatologicals', 'hand-holding-medical');

-- Medicines (20 matching the demo)
INSERT INTO `medicines` (`name`,`generic_name`,`category_id`,`dosage_form`,`strength`,`requires_prescription`,`description`) VALUES
('Paracetamol','Acetaminophen',2,'Tablet','500mg',0,'Pain reliever and fever reducer'),
('Amoxicillin','Amoxicillin trihydrate',1,'Capsule','500mg',1,'Broad-spectrum antibiotic'),
('Ibuprofen','Ibuprofen',2,'Tablet','400mg',0,'Anti-inflammatory pain reliever'),
('Artemether-Lumefantrine','Artemether/Lumefantrine',5,'Tablet','20/120mg',1,'First-line malaria treatment'),
('Vitamin C','Ascorbic acid',6,'Tablet','500mg',0,'Immune support antioxidant'),
('Metformin','Metformin HCl',4,'Tablet','500mg',1,'First-line type 2 diabetes medication'),
('Amlodipine','Amlodipine besylate',3,'Tablet','5mg',1,'Calcium channel blocker for hypertension'),
('Cetirizine','Cetirizine HCl',7,'Tablet','10mg',0,'Antihistamine for allergies'),
('Omeprazole','Omeprazole',8,'Capsule','20mg',0,'Proton pump inhibitor for acid reflux'),
('Salbutamol','Salbutamol sulfate',9,'Inhaler','100mcg',1,'Bronchodilator for asthma'),
('Azithromycin','Azithromycin',1,'Tablet','250mg',1,'Antibiotic for respiratory infections'),
('Multivitamin','Multivitamin complex',6,'Tablet','Standard',0,'Complete daily multivitamin'),
('Diclofenac','Diclofenac sodium',2,'Tablet','50mg',1,'NSAID for pain and inflammation'),
('Enalapril','Enalapril maleate',3,'Tablet','5mg',1,'ACE inhibitor for hypertension'),
('Co-trimoxazole','Sulfamethoxazole/Trimethoprim',1,'Tablet','400/80mg',1,'Antibiotic for UTIs and chest infections'),
('Tramadol','Tramadol HCl',2,'Tablet','50mg',1,'Opioid analgesic for moderate pain'),
('Losartan','Losartan potassium',3,'Tablet','50mg',1,'ARB for hypertension'),
('Glibenclamide','Glibenclamide',4,'Tablet','5mg',1,'Sulfonylurea for type 2 diabetes'),
('Zinc Sulfate','Zinc sulfate',6,'Tablet','20mg',0,'Zinc supplement for immunity'),
('Folic Acid','Folic acid',6,'Tablet','5mg',0,'B vitamin essential for cell growth');

-- Admin user (password: Admin@1234)
-- Hash generated: password_hash('Admin@1234', PASSWORD_BCRYPT, ['cost'=>10])
INSERT INTO `users` (`full_name`,`email`,`phone`,`password_hash`,`role`,`is_active`) VALUES
('System Administrator','admin@pharmaconnect.rw','+250788000000',
 '$2y$10$m.731GuyYAUsPwrCu3BTfOtJMXG2Aq1OES6KSTCevnKD3IZS1GQTW','admin',1);

-- Pharmacists (all password: Admin@1234)
INSERT INTO `users` (`full_name`,`email`,`phone`,`password_hash`,`role`,`is_active`) VALUES
('Marie Uwase',      'marie@pharmaconnect.rw',   '+250788100001','$2y$10$m.731GuyYAUsPwrCu3BTfOtJMXG2Aq1OES6KSTCevnKD3IZS1GQTW','pharmacist',1),
('Jean Nkurunziza',  'jean@pharmaconnect.rw',    '+250788100002','$2y$10$m.731GuyYAUsPwrCu3BTfOtJMXG2Aq1OES6KSTCevnKD3IZS1GQTW','pharmacist',1),
('Alice Mukamana',   'alice@pharmaconnect.rw',   '+250788100003','$2y$10$m.731GuyYAUsPwrCu3BTfOtJMXG2Aq1OES6KSTCevnKD3IZS1GQTW','pharmacist',1),
('David Nzeyimana',  'david@pharmaconnect.rw',   '+250788100004','$2y$10$m.731GuyYAUsPwrCu3BTfOtJMXG2Aq1OES6KSTCevnKD3IZS1GQTW','pharmacist',1),
('Grace Ingabire',   'grace@pharmaconnect.rw',   '+250788200001','$2y$10$m.731GuyYAUsPwrCu3BTfOtJMXG2Aq1OES6KSTCevnKD3IZS1GQTW','pharmacist',1),
('Patrick Habimana', 'patrick@pharmaconnect.rw', '+250788200002','$2y$10$m.731GuyYAUsPwrCu3BTfOtJMXG2Aq1OES6KSTCevnKD3IZS1GQTW','pharmacist',1);

-- Musanze Pharmacies
INSERT INTO `pharmacies` (`name`,`address`,`phone`,`email`,`license_number`,`city`,`latitude`,`longitude`,`opening_hours`,`description`,`is_active`,`pharmacist_id`) VALUES
('Musanze Central Pharmacy','KN 2 Ave, Musanze Town Centre','+250788100001','central@pharmaconnect.rw','LIC-MSZ-001','Musanze',-1.4990,29.6350,'Mon-Sat 7AM-9PM, Sun 8AM-6PM','Main pharmacy in Musanze centre',1,2),
('Rubavu Road Pharmacy','Rubavu Road, near Bus Terminal','+250788100002','rubavu@pharmaconnect.rw','LIC-MSZ-002','Musanze',-1.5020,29.6280,'Mon-Sun 7AM-10PM','24-hour emergency service available',1,3),
('Kinigi Pharmacy','Kinigi Sector, Volcanoes National Park','+250788100003','kinigi@pharmaconnect.rw','LIC-MSZ-003','Musanze',-1.4780,29.6190,'Mon-Fri 8AM-7PM, Sat 8AM-5PM','Serving Kinigi and Volcanoes area',1,4),
('Cyuve Health Pharmacy','Cyuve Sector, Musanze District','+250788100004','cyuve@pharmaconnect.rw','LIC-MSZ-004','Musanze',-1.5100,29.6450,'Mon-Sat 8AM-8PM','Diabetes and hypertension specialist',1,5),
('Nyange Pharmacy','Nyange Sector, Musanze District','+250788100005','nyange@pharmaconnect.rw','LIC-MSZ-005','Musanze',-1.4870,29.6520,'Mon-Sun 8AM-9PM','Home delivery available in Musanze',1,NULL);

-- Kigali Pharmacies
INSERT INTO `pharmacies` (`name`,`address`,`phone`,`email`,`license_number`,`city`,`latitude`,`longitude`,`opening_hours`,`description`,`is_active`,`pharmacist_id`) VALUES
('Kigali City Pharmacy','KN 4 Ave, Nyarugenge, Kigali','+250788200001','city@pharmaconnect.rw','LIC-KGL-001','Kigali',-1.9441,30.0619,'Mon-Sun 7AM-10PM','Central Kigali full range',1,6),
('Kimironko Health Pharmacy','KG 9 Ave, Kimironko, Kigali','+250788200002','kimironko@pharmaconnect.rw','LIC-KGL-002','Kigali',-1.9394,30.1127,'Mon-Sat 8AM-9PM','Serving Kimironko and Remera',1,7),
('Remera MediPlus','KG 11 Ave, Remera, Kigali','+250788200003','remera@pharmaconnect.rw','LIC-KGL-003','Kigali',-1.9500,30.1064,'Mon-Sun 8AM-10PM','Extended hours, full prescription service',1,NULL),
('Kicukiro PharmaCare','KK 7 Ave, Kicukiro, Kigali','+250788200004','kicukiro@pharmaconnect.rw','LIC-KGL-004','Kigali',-1.9787,30.0877,'Mon-Sat 8AM-8PM','Serving Kicukiro and Gatenga',1,NULL),
('Gisozi Pharmacy','KG 2 Ave, Gisozi, Kigali','+250788200005','gisozi@pharmaconnect.rw','LIC-KGL-005','Kigali',-1.9208,30.0763,'Mon-Sun 7AM-9PM','Serving northern Kigali',1,NULL),
('Nyamirambo Central Pharmacy','KN 8 Ave, Nyamirambo, Kigali','+250788200006','nyamirambo@pharmaconnect.rw','LIC-KGL-006','Kigali',-1.9732,30.0424,'Mon-Sun 7AM-11PM','Most complete in Nyamirambo',1,NULL),
('Downtown Pharmacy Plus','Avenue de la Paix, CBD, Kigali','+250788200007','downtown@pharmaconnect.rw','LIC-KGL-007','Kigali',-1.9482,30.0588,'Mon-Sun 7AM-10PM','City centre walk-in and delivery',1,NULL);

-- Inventory — Musanze pharmacies
INSERT INTO `inventory` (`medicine_id`,`pharmacy_id`,`quantity`,`price`,`expiry_date`) VALUES
(1,1,300,500,'2027-06-30'),(2,1,150,2500,'2026-12-31'),(3,1,200,800,'2026-10-31'),
(4,1,90,4500,'2026-08-31'),(5,1,500,600,'2027-12-31'),(6,1,120,1500,'2026-09-30'),
(7,1,100,1200,'2027-01-31'),(8,1,180,900,'2027-03-31'),(9,1,160,1100,'2027-02-28'),
(11,1,80,3500,'2026-11-30'),(12,1,220,1600,'2027-11-30'),(15,1,110,1400,'2026-09-30'),
(1,2,400,450,'2027-06-30'),(2,2,200,2400,'2026-12-31'),(4,2,120,4300,'2026-08-31'),
(5,2,600,550,'2027-12-31'),(10,2,60,8500,'2026-07-31'),(12,2,250,1800,'2027-10-31'),
(13,2,90,2200,'2027-01-31'),(14,2,75,1800,'2026-10-31'),
(2,3,100,2600,'2026-12-31'),(6,3,100,1600,'2026-09-30'),(7,3,80,1300,'2027-01-31'),
(8,3,140,950,'2027-03-31'),(9,3,130,1150,'2027-02-28'),(11,3,60,3600,'2026-11-30'),
(1,4,350,480,'2027-06-30'),(3,4,180,780,'2026-10-31'),(4,4,70,4600,'2026-08-31'),
(6,4,85,1550,'2026-09-30'),(12,4,200,1900,'2027-10-31'),(14,4,60,1750,'2026-10-31'),
(1,5,280,490,'2027-06-30'),(6,5,90,1550,'2026-09-30'),(8,5,160,920,'2027-03-31'),
(10,5,50,8800,'2026-07-31'),(13,5,70,2100,'2027-01-31');

-- Inventory — Kigali pharmacies
INSERT INTO `inventory` (`medicine_id`,`pharmacy_id`,`quantity`,`price`,`expiry_date`) VALUES
(1,6,400,480,'2027-06-30'),(2,6,180,2450,'2026-12-31'),(4,6,110,4400,'2026-08-31'),
(5,6,550,560,'2027-12-31'),(6,6,130,1520,'2026-09-30'),(15,6,95,1450,'2026-09-30'),
(16,6,60,3200,'2027-03-31'),(19,6,200,700,'2027-12-31'),(20,6,300,500,'2027-12-31'),
(1,7,320,470,'2027-06-30'),(3,7,160,760,'2026-10-31'),(5,7,480,545,'2027-12-31'),
(8,7,200,910,'2027-03-31'),(11,7,70,3550,'2026-11-30'),(19,7,220,680,'2027-12-31'),
(1,8,360,475,'2027-06-30'),(2,8,140,2460,'2026-12-31'),(9,8,150,1080,'2027-02-28'),
(12,8,210,1750,'2027-10-31'),(17,8,80,2100,'2027-01-31'),
(3,9,190,770,'2026-10-31'),(6,9,100,1530,'2026-09-30'),(10,9,45,8600,'2026-07-31'),
(14,9,65,1760,'2026-10-31'),(17,9,70,2000,'2027-01-31'),
(1,10,290,485,'2027-06-30'),(5,10,420,555,'2027-12-31'),(7,10,90,1210,'2027-01-31'),
(13,10,80,2150,'2027-01-31'),(20,10,280,480,'2027-12-31'),
(2,11,165,2480,'2026-12-31'),(4,11,100,4350,'2026-08-31'),(8,11,170,930,'2027-03-31'),
(15,11,85,1420,'2026-09-30'),(18,11,85,1750,'2026-11-30'),
(1,12,380,470,'2027-06-30'),(3,12,170,755,'2026-10-31'),(5,12,510,540,'2027-12-31'),
(11,12,75,3580,'2026-11-30'),(12,12,240,1780,'2027-10-31'),(19,12,220,680,'2027-12-31');

-- ── OTP VERIFICATION ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `otp_codes` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email`      VARCHAR(150) NOT NULL,
  `code`       VARCHAR(10) NOT NULL,
  `purpose`    ENUM('register','login','reset') NOT NULL DEFAULT 'register',
  `expires_at` TIMESTAMP NOT NULL,
  `used`       TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_email` (`email`),
  INDEX `idx_code`  (`email`,`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

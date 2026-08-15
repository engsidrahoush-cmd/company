-- ============================================================
-- Cortexa Electronics — Database Schema
-- Compatible with MySQL 5.7+ / MariaDB 10.3+
-- Hostinger shared hosting ready
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Drop in reverse dependency order (safe re-run)
DROP TABLE IF EXISTS `quote_items`;
DROP TABLE IF EXISTS `quotes`;
DROP TABLE IF EXISTS `contacts`;
DROP TABLE IF EXISTS `users`;

-- ============================================================
-- Users (managers / admins)
-- ============================================================
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`         VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `display_name`  VARCHAR(120) NOT NULL DEFAULT 'Manager',
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Quotes (header)
-- ============================================================
CREATE TABLE `quotes` (
  `id`                VARCHAR(40)  NOT NULL,                 -- e.g. SAL-1001, PUR-2001, QUA-3001
  `doc_type`          ENUM('quotation','sales','purchase') NOT NULL DEFAULT 'quotation',
  `first_party_name`  VARCHAR(190) NOT NULL DEFAULT 'Cortexa Electronics LLC',
  `manager_name`      VARCHAR(190) DEFAULT NULL,
  `first_party_sig`   MEDIUMTEXT   DEFAULT NULL,             -- base64 data URL
  `second_party_name` VARCHAR(190) NOT NULL,
  `second_address`    VARCHAR(255) DEFAULT NULL,
  `second_phone`      VARCHAR(60)  DEFAULT NULL,
  `second_email`      VARCHAR(190) DEFAULT NULL,
  `second_tax_num`    VARCHAR(60)  DEFAULT NULL,
  `second_sig`        MEDIUMTEXT   DEFAULT NULL,             -- base64 data URL
  `subtotal`          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total_tax`         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `grand_total`       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `doc_date`          DATE         NOT NULL,                 -- date the document represents
  `created_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_quotes_type_date` (`doc_type`,`doc_date`),
  KEY `idx_quotes_second_party` (`second_party_name`),
  KEY `idx_quotes_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Quote items (line rows)
-- ============================================================
CREATE TABLE `quote_items` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quote_id`   VARCHAR(40) NOT NULL,
  `row_no`     INT UNSIGNED NOT NULL DEFAULT 1,
  `item_name`  TEXT        DEFAULT NULL,
  `model`      TEXT        DEFAULT NULL,
  `qty`        DECIMAL(14,3) NOT NULL DEFAULT 0.000,
  `price`      DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
  `tax_pct`    DECIMAL(7,2)  NOT NULL DEFAULT 0.00,
  `amount`     DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `warranty`   TEXT        DEFAULT NULL,
  `origin`     TEXT        DEFAULT NULL,
  `notes`      TEXT        DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_qi_quote` (`quote_id`),
  CONSTRAINT `fk_qi_quote`
    FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Contacts (companies, customers, suppliers)
-- ============================================================
CREATE TABLE `contacts` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category`   ENUM('company','customer','supplier') NOT NULL,
  `name`       VARCHAR(190) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contacts_cat_name` (`category`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Seed: default admin user
-- Password: Cortexa@2024  (change after first login!)
-- Hash generated with PHP password_hash('Cortexa@2024', PASSWORD_BCRYPT)
-- ============================================================
INSERT INTO `users` (`email`, `password_hash`, `display_name`) VALUES
('admin@cortexa-electronics.com',
 '$2y$10$3HJ2vFvT5lG7h.2pG3J8L.W7Tz0H9K1nCm2pJr0yB5wX/e0PzvH0i',
 'Manager');

-- ============================================================
-- Seed: contacts (matches the original localStorage defaults)
-- ============================================================
INSERT INTO `contacts` (`category`, `name`) VALUES
('company',  'شركة المستقبل التقني'),
('company',  'مؤسسة الأنظمة الحديثة'),
('company',  'شركة الإلكترونيات المتقدمة'),
('company',  'Global Tech LLC'),
('company',  'Horizon Systems'),
('customer', 'محمد أحمد'),
('customer', 'سارة خالد'),
('customer', 'خالد عبدالله'),
('customer', 'أحمد العلي'),
('customer', 'John Doe'),
('customer', 'Sarah Smith'),
('supplier', 'مورد التقنية الحديثة'),
('supplier', 'شركة قطع الغيار'),
('supplier', 'مؤسسة الإمدادات'),
('supplier', 'TechSource Inc.'),
('supplier', 'MegaParts Co.');

-- ============================================================
-- Seed: a couple of demo quotes (older dates so new ones appear on top)
-- ============================================================
SET @last_year = YEAR(CURDATE()) - 1;

INSERT INTO `quotes` (`id`, `doc_type`, `first_party_name`, `second_party_name`, `doc_date`,
                     `subtotal`, `total_tax`, `grand_total`) VALUES
(CONCAT('SAL-', @last_year, '001'), 'sales',    'Cortexa Electronics LLC', 'محمد أحمد',     DATE(CONCAT(@last_year, '-10-01')), 1500.00, 225.00, 1725.00),
(CONCAT('SAL-', @last_year, '002'), 'sales',    'Cortexa Electronics LLC', 'Sarah Smith',  DATE(CONCAT(@last_year, '-10-15')),  820.00, 123.00,  943.00),
(CONCAT('PUR-', @last_year, '001'), 'purchase', 'Cortexa Electronics LLC', 'TechSource Inc.', DATE(CONCAT(@last_year, '-09-20')), 2400.00, 360.00, 2760.00);

SET FOREIGN_KEY_CHECKS = 1;

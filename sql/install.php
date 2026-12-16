<?php

declare(strict_types=1);

$config = require dirname(__DIR__) . '/src/config.php';
$db = $config['db'];

$root = new PDO(
    sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $db['host'], $db['port'] ?? 3306),
    $db['user'],
    $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$root->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $db['name']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$root->exec('USE `' . str_replace('`', '', $db['name']) . '`');
$root->exec('SET NAMES utf8mb4');

$root->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

$root->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$root->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('contact_email', '')");

$root->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `brands` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name_ar` VARCHAR(120) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `logo` VARCHAR(190) NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

$col = $root->query("SHOW COLUMNS FROM brands LIKE 'logo'")->fetch();
if (!$col) {
    $root->exec('ALTER TABLE brands ADD COLUMN logo VARCHAR(190) NULL AFTER name_en');
}

$root->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `regions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name_ar` VARCHAR(120) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

$root->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `surveys` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` INT UNSIGNED NOT NULL,
  `region_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `visit_date` DATE NOT NULL,
  `visit_time` TIME NOT NULL,
  `rating_welcome` TINYINT UNSIGNED NOT NULL,
  `rating_staff` TINYINT UNSIGNED NOT NULL,
  `rating_speed` TINYINT UNSIGNED NOT NULL,
  `rating_product` TINYINT UNSIGNED NOT NULL,
  `rating_clean` TINYINT UNSIGNED NOT NULL,
  `rating_overall` TINYINT UNSIGNED NOT NULL,
  `nps` TINYINT UNSIGNED NOT NULL,
  `had_issue` TINYINT(1) NOT NULL DEFAULT 0,
  `comments` TEXT NULL,
  `locale` VARCHAR(8) NOT NULL DEFAULT 'ar',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_surveys_brand` (`brand_id`),
  KEY `idx_surveys_region` (`region_id`),
  KEY `idx_surveys_created` (`created_at`),
  CONSTRAINT `fk_surveys_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  CONSTRAINT `fk_surveys_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

$root->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `survey_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `survey_id` INT UNSIGNED NOT NULL,
  `filename` VARCHAR(190) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `kind` VARCHAR(32) NOT NULL DEFAULT 'notes',
  PRIMARY KEY (`id`),
  KEY `idx_images_survey` (`survey_id`),
  CONSTRAINT `fk_images_survey` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

$hash = '$2y$10$3NbabzWGBRu3Yhlb1yuxoeXvXuSuCR396gJJzghJYhQSzuQUuayEm';
$stmt = $root->prepare('INSERT INTO admins (email, password_hash) VALUES (?, ?) ON DUPLICATE KEY UPDATE email = email');
$stmt->execute(['admin@ufuq.local', $hash]);

if ((int) $root->query('SELECT COUNT(*) FROM brands')->fetchColumn() === 0) {
    $ins = $root->prepare('INSERT INTO brands (name_ar, name_en, sort_order, is_active) VALUES (?, ?, ?, 1)');
    $ins->execute(['ام دي', 'M DEE', 1]);
    $ins->execute(['كيب', 'KIB', 2]);
    $ins->execute(['ملت', 'MLT', 3]);
}

if ((int) $root->query('SELECT COUNT(*) FROM regions')->fetchColumn() === 0) {
    $ins = $root->prepare('INSERT INTO regions (name_ar, name_en, sort_order, is_active) VALUES (?, ?, ?, 1)');
    $ins->execute(['الرياض', 'Riyadh', 1]);
    $ins->execute(['القصيم', 'Qassim', 2]);
}

require dirname(__DIR__) . '/src/Database.php';
Database::migrateSurveySchema($root);

echo "Installed. Admin: admin@ufuq.local / admin123\n";

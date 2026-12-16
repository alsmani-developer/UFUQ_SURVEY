CREATE DATABASE IF NOT EXISTS `ufuq_survey`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ufuq_survey`;

CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`)
VALUES ('contact_email', '')
ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;

CREATE TABLE IF NOT EXISTS `brands` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name_ar` VARCHAR(120) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `logo` VARCHAR(190) NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `regions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name_ar` VARCHAR(120) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `branches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` INT UNSIGNED NOT NULL,
  `region_id` INT UNSIGNED NOT NULL,
  `name_ar` VARCHAR(120) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_branches_brand` (`brand_id`),
  KEY `idx_branches_region` (`region_id`),
  CONSTRAINT `fk_branches_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  CONSTRAINT `fk_branches_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `questions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title_ar` VARCHAR(255) NOT NULL,
  `title_en` VARCHAR(255) NOT NULL,
  `question_type` VARCHAR(32) NOT NULL DEFAULT 'text',
  `options_json` TEXT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_required` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `surveys` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` INT UNSIGNED NOT NULL,
  `region_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED NULL,
  `name` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `visit_date` DATE NOT NULL,
  `visit_time` TIME NOT NULL,
  `rating_welcome` TINYINT UNSIGNED NULL,
  `rating_staff` TINYINT UNSIGNED NULL,
  `rating_speed` TINYINT UNSIGNED NULL,
  `rating_product` TINYINT UNSIGNED NULL,
  `rating_clean` TINYINT UNSIGNED NULL,
  `rating_overall` TINYINT UNSIGNED NULL,
  `nps` TINYINT UNSIGNED NULL,
  `had_issue` TINYINT(1) NOT NULL DEFAULT 0,
  `comments` TEXT NULL,
  `locale` VARCHAR(8) NOT NULL DEFAULT 'ar',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_surveys_brand` (`brand_id`),
  KEY `idx_surveys_region` (`region_id`),
  KEY `idx_surveys_branch` (`branch_id`),
  KEY `idx_surveys_created` (`created_at`),
  CONSTRAINT `fk_surveys_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  CONSTRAINT `fk_surveys_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`),
  CONSTRAINT `fk_surveys_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `survey_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `survey_id` INT UNSIGNED NOT NULL,
  `filename` VARCHAR(190) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `kind` VARCHAR(32) NOT NULL DEFAULT 'notes',
  PRIMARY KEY (`id`),
  KEY `idx_images_survey` (`survey_id`),
  CONSTRAINT `fk_images_survey` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `survey_answers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `survey_id` INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `answer_text` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_survey_question` (`survey_id`, `question_id`),
  KEY `idx_answers_question` (`question_id`),
  CONSTRAINT `fk_answers_survey` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_answers_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admins` (`email`, `password_hash`)
VALUES ('admin@ufuq.local', '$2y$10$3NbabzWGBRu3Yhlb1yuxoeXvXuSuCR396gJJzghJYhQSzuQUuayEm')
ON DUPLICATE KEY UPDATE `email` = `email`;

INSERT INTO `brands` (`name_ar`, `name_en`, `sort_order`, `is_active`)
SELECT * FROM (
  SELECT 'ام دي' AS name_ar, 'M DEE' AS name_en, 1 AS sort_order, 1 AS is_active
  UNION ALL SELECT 'كيب', 'KIB', 2, 1
  UNION ALL SELECT 'ملت', 'MLT', 3, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `brands` LIMIT 1);

INSERT INTO `regions` (`name_ar`, `name_en`, `sort_order`, `is_active`)
SELECT * FROM (
  SELECT 'الرياض' AS name_ar, 'Riyadh' AS name_en, 1 AS sort_order, 1 AS is_active
  UNION ALL SELECT 'القصيم', 'Qassim', 2, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `regions` LIMIT 1);

INSERT INTO `questions` (`title_ar`, `title_en`, `sort_order`, `is_required`, `is_active`)
SELECT * FROM (
  SELECT 'تعامل الموظفين ولياقاتهم' AS title_ar, 'Staff conduct and courtesy' AS title_en, 1 AS sort_order, 1 AS is_required, 1 AS is_active
  UNION ALL SELECT 'سرعة استلام الطلب', 'Order receiving speed', 2, 1, 1
  UNION ALL SELECT 'مدى معرفة الموظفين بالمنتجات', 'Staff product knowledge', 3, 1, 1
  UNION ALL SELECT 'هل تم تقديم المنتج مع كامل الملحقات والإضافات', 'Was the product served with all add-ons and extras', 4, 1, 1
  UNION ALL SELECT 'مدى اهتمام الموظفين بالعميل ومتابعته وحل المشكلات', 'Staff attention, follow-up, and problem solving', 5, 1, 1
  UNION ALL SELECT 'نظافة الفرع والطاولات والأرضيات ومنطقة الخدمة', 'Cleanliness of the branch, tables, floors, and service area', 6, 1, 1
  UNION ALL SELECT 'نظافة وترتيب الواجهة الخارجية ومدى الاهتمام بمظهر الفرع', 'Exterior cleanliness, order, and branch appearance', 7, 1, 1
  UNION ALL SELECT 'كم استغرق من الوقت تجهيز طلبك واستلامه؟', 'How long did it take to prepare and receive your order?', 8, 1, 1
  UNION ALL SELECT 'تقييم جودة المنتج', 'Product quality', 9, 1, 1
  UNION ALL SELECT 'هل لاحظت وجود أي إزعاج أثناء الزيارة', 'Did you notice any inconvenience during the visit', 10, 1, 1
  UNION ALL SELECT 'هل يوجد أي ملاحظات أخرى', 'Any other notes', 11, 1, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `questions` LIMIT 1);

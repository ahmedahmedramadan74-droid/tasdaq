-- Tasdaq w Ansar (تصدق وانصر) - database schema, version 4
-- Fresh installs: import this, or let install.php run it.
-- Existing installs (version 1 or 2): run upgrade.php instead, it keeps your data.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `settings` (
  `name`  VARCHAR(64) NOT NULL,
  `value` TEXT NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row only: the single admin login. The password is stored as a hash.
CREATE TABLE IF NOT EXISTS `admin_user` (
  `id`            TINYINT UNSIGNED NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at`    DATETIME NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sections` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `slug`       VARCHAR(120) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sections_slug` (`slug`),
  KEY `idx_sections_order` (`sort_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `articles` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `section_id`       INT UNSIGNED DEFAULT NULL,
  `title`            VARCHAR(255) NOT NULL,
  `slug`             VARCHAR(191) NOT NULL,
  `body`             MEDIUMTEXT NOT NULL,
  `body_format`      ENUM('html','text') NOT NULL DEFAULT 'html',
  `image`            VARCHAR(255) DEFAULT NULL,
  `excerpt`          VARCHAR(500) NOT NULL DEFAULT '',
  `status`           ENUM('draft','scheduled','published') NOT NULL DEFAULT 'draft',
  `publish_at`       DATETIME DEFAULT NULL,
  `meta_title`       VARCHAR(255) NOT NULL DEFAULT '',
  `meta_description` VARCHAR(320) NOT NULL DEFAULT '',
  `created_at`       DATETIME NOT NULL,
  `updated_at`       DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_articles_slug` (`slug`),
  KEY `idx_articles_visible` (`status`, `publish_at`),
  KEY `idx_articles_section` (`section_id`, `status`, `publish_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The extra frames that appear on the front page next to the two original ones.
CREATE TABLE IF NOT EXISTS `frames` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(255) NOT NULL,
  `description` VARCHAR(500) NOT NULL DEFAULT '',
  `body`        MEDIUMTEXT DEFAULT NULL,
  `image`       VARCHAR(255) DEFAULT NULL,
  `sort_order`  INT NOT NULL DEFAULT 0,
  `published`   TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`  DATETIME NOT NULL,
  `updated_at`  DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_frames_order` (`published`, `sort_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Items inside a frame: the panel that opens when a visitor taps the frame.
CREATE TABLE IF NOT EXISTS `frame_items` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `frame_id`     INT UNSIGNED NOT NULL,
  `sort_order`   INT NOT NULL DEFAULT 0,
  `image`        VARCHAR(255) DEFAULT NULL,
  `heading`      VARCHAR(255) NOT NULL DEFAULT '',
  `subtitle`     VARCHAR(255) NOT NULL DEFAULT '',
  `body`         TEXT DEFAULT NULL,
  `image2`       VARCHAR(255) DEFAULT NULL,
  `caption`      VARCHAR(255) NOT NULL DEFAULT '',
  `body2`        TEXT DEFAULT NULL,
  `link_url`     VARCHAR(500) NOT NULL DEFAULT '',
  `button_label` VARCHAR(120) NOT NULL DEFAULT '',
  `created_at`   DATETIME NOT NULL,
  `updated_at`   DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_frame_items` (`frame_id`, `sort_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One link word per page (frame, card, section, article), so every page has an
-- address of its own that the admin can send. When a word changes the old one
-- stays in the table as an alias (is_current = 0) and redirects to the new one.
CREATE TABLE IF NOT EXISTS `page_links` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `target_type` VARCHAR(16) NOT NULL,
  `target_id`   INT UNSIGNED NOT NULL,
  `word`        VARCHAR(64) NOT NULL,
  `is_current`  TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`  DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_page_links_word` (`word`),
  KEY `idx_page_links_target` (`target_type`, `target_id`, `is_current`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `settings` (`name`, `value`) VALUES ('schema_version', '4');

-- ============================================================
-- Portfolio Database Schema
-- Compatible with InfinityFree (MyISAM, no Foreign Keys)
-- ============================================================

-- Drop in reverse dependency order
DROP TABLE IF EXISTS `project_images`;
DROP TABLE IF EXISTS `projects`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `settings`;

-- ------------------------------------------------------------
-- Table: categories
-- ------------------------------------------------------------
CREATE TABLE `categories` (
  `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100)     NOT NULL,
  `name_ar`    VARCHAR(100)     NOT NULL DEFAULT '',
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_name` (`name`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: projects
-- ------------------------------------------------------------
CREATE TABLE `projects` (
  `id`             INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `title`          VARCHAR(255)      NOT NULL,
  `title_ar`       VARCHAR(255)      NOT NULL DEFAULT '',
  `description`    TEXT              NOT NULL,
  `description_ar` TEXT              NOT NULL DEFAULT '',
  `image`          VARCHAR(255)      NOT NULL DEFAULT '',
  `technologies`   VARCHAR(500)      NOT NULL DEFAULT '',
  `demo_link`      VARCHAR(500)      NOT NULL DEFAULT '',
  `github_link`    VARCHAR(500)      NOT NULL DEFAULT '',
  `category`       VARCHAR(100)      NOT NULL DEFAULT '',
  `sort_order`     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `project_year`   SMALLINT UNSIGNED NOT NULL DEFAULT 2025,
  `created_at`     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: project_images  (no FK — MyISAM doesn't support them)
-- ------------------------------------------------------------
CREATE TABLE `project_images` (
  `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED     NOT NULL,
  `image_path` VARCHAR(255)     NOT NULL,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_project_id` (`project_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: settings  (single row, id = 1)
-- ------------------------------------------------------------
CREATE TABLE `settings` (
  `id`               TINYINT UNSIGNED NOT NULL,
  `profile_image`    VARCHAR(255)     NOT NULL DEFAULT '',
  `social_github`    VARCHAR(500)     NOT NULL DEFAULT '',
  `social_linkedin`  VARCHAR(500)     NOT NULL DEFAULT '',
  `social_twitter`   VARCHAR(500)     NOT NULL DEFAULT '',
  `social_facebook`  VARCHAR(500)     NOT NULL DEFAULT '',
  `social_instagram` VARCHAR(500)     NOT NULL DEFAULT '',
  `social_dribbble`  VARCHAR(500)     NOT NULL DEFAULT '',
  `phone`            VARCHAR(50)      NOT NULL DEFAULT '',
  `email`            VARCHAR(150)     NOT NULL DEFAULT '',
  `location`         VARCHAR(255)     NOT NULL DEFAULT '',
  `updated_at`       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: messages
-- ------------------------------------------------------------
CREATE TABLE `messages` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(150) NOT NULL,
  `email`       VARCHAR(150) NOT NULL,
  `phone`       VARCHAR(50)  NOT NULL DEFAULT '',
  `subject`     VARCHAR(255) NOT NULL DEFAULT '',
  `budget`      VARCHAR(100) NOT NULL DEFAULT '',
  `message`     TEXT         NOT NULL,
  `is_read`     TINYINT(1)   NOT NULL DEFAULT 0,
  `admin_reply` TEXT                  DEFAULT NULL,
  `replied_at`  DATETIME              DEFAULT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Performance Indexes
-- ============================================================
ALTER TABLE `projects`   ADD INDEX `idx_projects_sort`   (`sort_order`);
ALTER TABLE `projects`   ADD INDEX `idx_projects_year`   (`project_year`);
ALTER TABLE `messages`   ADD INDEX `idx_messages_read`   (`is_read`);
ALTER TABLE `messages`   ADD INDEX `idx_messages_date`   (`created_at`);
ALTER TABLE `categories` ADD INDEX `idx_categories_sort` (`sort_order`);

-- ============================================================
-- Seed Data
-- ============================================================

INSERT INTO `categories` (`name`, `name_ar`, `sort_order`) VALUES
  ('Web Development', 'تطوير الويب',     1),
  ('UI/UX Design',    'تصميم واجهات',    2),
  ('Mobile Apps',     'تطبيقات الجوال',  3),
  ('Backend & API',   'الواجهة الخلفية', 4);

INSERT INTO `settings` (`id`) VALUES (1);

UPDATE `settings` SET
  `social_github`   = 'https://github.com',
  `social_linkedin` = 'https://linkedin.com',
  `social_twitter`  = 'https://twitter.com',
  `email`           = 'hello@example.com',
  `location`        = 'Algiers, Algeria'
WHERE `id` = 1;

INSERT INTO `projects`
  (`id`, `title`, `title_ar`, `description`, `description_ar`,
   `image`, `technologies`, `demo_link`, `github_link`, `sort_order`, `project_year`)
VALUES
(1,
 'E-Commerce Platform', 'منصة تجارة إلكترونية',
 'A full-featured e-commerce platform with product management, cart, checkout, and order tracking. Built for performance and scalability.',
 'منصة تجارة إلكترونية متكاملة تشمل إدارة المنتجات وسلة الشراء وتتبع الطلبات.',
 'https://images.unsplash.com/photo-1661956602116-aa6865609028?w=720&q=80&auto=format',
 'PHP, MySQL, Redis, Stripe API', 'https://example.com', 'https://github.com', 1, 2024),
(2,
 'Task Management App', 'تطبيق إدارة المهام',
 'A collaborative task management application with real-time updates, drag-and-drop boards, and team workspace support.',
 'تطبيق تعاوني لإدارة المهام مع تحديثات فورية ولوحات السحب والإفلات.',
 'https://images.unsplash.com/photo-1611224923853-80b023f02d71?w=720&q=80&auto=format',
 'Vue.js, Node.js, Socket.io, PostgreSQL', 'https://example.com', 'https://github.com', 2, 2024),
(3,
 'Design System', 'نظام تصميم',
 'A comprehensive design system and component library with accessibility-first principles, dark mode support, and full documentation.',
 'نظام تصميم شامل ومكتبة مكوّنات مع مبادئ إمكانية الوصول ودعم الوضع الداكن.',
 'https://images.unsplash.com/photo-1545235617-9465d2a55698?w=720&q=80&auto=format',
 'Figma, Storybook, React, CSS Variables', 'https://example.com', 'https://github.com', 3, 2023),
(4,
 'Analytics Dashboard', 'لوحة تحليلات',
 'A real-time analytics dashboard with interactive charts, custom date ranges, and export capabilities for business intelligence.',
 'لوحة تحليلات فورية مع رسوم بيانية تفاعلية وتواريخ مخصصة وإمكانية التصدير.',
 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=720&q=80&auto=format',
 'D3.js, Python, FastAPI, ClickHouse', 'https://example.com', 'https://github.com', 4, 2023),
(5,
 'Mobile Banking App', 'تطبيق بنك للجوال',
 'A sleek mobile banking application with biometric authentication, instant transfers, expense tracking and investment insights.',
 'تطبيق بنكي أنيق للجوال مع التحقق البيومتري والتحويلات الفورية وتتبع المصروفات.',
 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?w=720&q=80&auto=format',
 'React Native, Node.js, Plaid API, Expo', 'https://example.com', 'https://github.com', 5, 2023),
(6,
 'AI Content Generator', 'مولّد محتوى بالذكاء الاصطناعي',
 'An AI-powered content generation tool for blogs, social media and marketing copy with tone control and multilingual support.',
 'أداة توليد محتوى بالذكاء الاصطناعي للمدونات ووسائل التواصل الاجتماعي مع دعم متعدد اللغات.',
 'https://images.unsplash.com/photo-1677442135703-1787eea5ce01?w=720&q=80&auto=format',
 'Python, OpenAI API, FastAPI, Next.js', 'https://example.com', 'https://github.com', 6, 2024);

-- ============================================================
-- Migration: new columns for project management
-- Run these if upgrading from previous version
-- ============================================================

-- Client info + contract date + status + visibility + notes + views
ALTER TABLE `projects`
  ADD COLUMN IF NOT EXISTS `client_name`     VARCHAR(150) NOT NULL DEFAULT '' AFTER `category`,
  ADD COLUMN IF NOT EXISTS `client_email`    VARCHAR(150) NOT NULL DEFAULT '' AFTER `client_name`,
  ADD COLUMN IF NOT EXISTS `client_phone`    VARCHAR(50)  NOT NULL DEFAULT '' AFTER `client_email`,
  ADD COLUMN IF NOT EXISTS `contract_date`   DATE                  DEFAULT NULL AFTER `client_phone`,
  ADD COLUMN IF NOT EXISTS `status`          ENUM('completed','in_progress','paused') NOT NULL DEFAULT 'completed' AFTER `contract_date`,
  ADD COLUMN IF NOT EXISTS `is_visible`      TINYINT(1)   NOT NULL DEFAULT 1 AFTER `status`,
  ADD COLUMN IF NOT EXISTS `internal_notes`  TEXT                  DEFAULT NULL AFTER `is_visible`,
  ADD COLUMN IF NOT EXISTS `views`           INT UNSIGNED NOT NULL DEFAULT 0 AFTER `internal_notes`;

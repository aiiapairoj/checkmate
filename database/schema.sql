-- =====================================================
-- File: database/schema.sql
-- System: CheckMate — โปรแกรมเช็คลิสต์งานอีเวนต์
-- Author: AI Pairoj (BUGpairoj Group)
-- Updated: 2026-05-08
-- Engine: MySQL 5.7+ / MariaDB 10.4+
-- Charset: utf8mb4_unicode_ci (รองรับภาษาไทย + emoji)
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- DROP existing tables (สำหรับ install ใหม่)
-- =====================================================
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `item_logs`;
DROP TABLE IF EXISTS `item_assignments`;
DROP TABLE IF EXISTS `checklist_items`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `projects`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `teams`;
DROP TABLE IF EXISTS `settings`;

-- =====================================================
-- 1. teams — ทีม/หน่วยงานผู้รับผิดชอบ
--    เช่น HR, IT, MDT, คลังสินค้า, ซ่อมบำรุง
-- =====================================================
CREATE TABLE `teams` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) NOT NULL UNIQUE COMMENT 'รหัสทีม เช่น HR, IT, WH',
  `name` VARCHAR(100) NOT NULL COMMENT 'ชื่อทีมแสดงผล',
  `color` VARCHAR(20) DEFAULT '#FF6B35' COMMENT 'สี badge (hex)',
  `icon` VARCHAR(50) DEFAULT 'users' COMMENT 'ชื่อ Lucide icon',
  `description` TEXT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=active, 0=inactive',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. users — ผู้ใช้ระบบ (admin / manager / user)
-- =====================================================
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL COMMENT 'password_hash() bcrypt',
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NULL UNIQUE,
  `phone` VARCHAR(20) NULL,
  `line_user_id` VARCHAR(100) NULL COMMENT 'สำหรับ LINE notify',
  `role` ENUM('admin','manager','user') NOT NULL DEFAULT 'user',
  `team_id` BIGINT UNSIGNED NULL COMMENT 'สังกัดทีม (FK teams)',
  `avatar` VARCHAR(255) NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` TIMESTAMP NULL,
  `failed_login_count` TINYINT UNSIGNED DEFAULT 0,
  `locked_until` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_role` (`role`),
  INDEX `idx_team` (`team_id`),
  INDEX `idx_status` (`status`),
  CONSTRAINT `fk_users_team` FOREIGN KEY (`team_id`)
    REFERENCES `teams`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. projects — โครงการ/งานอีเวนต์
--    เช่น "งานประจำปี 2569", "งาน Open House"
-- =====================================================
CREATE TABLE `projects` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) NOT NULL UNIQUE COMMENT 'รหัสโครงการ เช่น PRJ-2569-001',
  `name` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `start_date` DATE NULL,
  `deadline` DATE NOT NULL,
  `event_date` DATE NULL COMMENT 'วันจัดงานจริง',
  `location` VARCHAR(200) NULL,
  `default_view` ENUM('cards','accordion','kanban') DEFAULT 'cards' COMMENT 'มุมมอง default',
  `status` ENUM('draft','active','completed','archived') NOT NULL DEFAULT 'active',
  `cover_color` VARCHAR(20) DEFAULT '#FF6B35',
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_status` (`status`),
  INDEX `idx_deadline` (`deadline`),
  CONSTRAINT `fk_projects_creator` FOREIGN KEY (`created_by`)
    REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. categories — หมวดหมู่ (Topic) ในแต่ละโครงการ
--    เช่น "สถานที่", "อุปกรณ์ภายในงาน", "การเงิน"
-- =====================================================
CREATE TABLE `categories` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `icon` VARCHAR(50) DEFAULT 'folder' COMMENT 'Lucide icon name',
  `color` VARCHAR(20) DEFAULT '#FF6B35',
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_project` (`project_id`),
  INDEX `idx_sort` (`sort_order`),
  CONSTRAINT `fk_categories_project` FOREIGN KEY (`project_id`)
    REFERENCES `projects`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. checklist_items — รายการเช็คลิสต์หลัก
--    ตรงกับแต่ละแถวในตาราง checklist (1.1, 1.2, 2.1, ...)
-- =====================================================
CREATE TABLE `checklist_items` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `item_no` VARCHAR(20) NULL COMMENT 'เลขลำดับ เช่น 1.1, 1.2, 2.1',
  `detail` TEXT NOT NULL COMMENT 'รายละเอียดงาน',
  `quantity_label` VARCHAR(100) NULL COMMENT 'แสดงผล เช่น "20 ชุด", "10 ตัว", "ตามความเหมาะสม"',
  `quantity_target` INT UNSIGNED NULL COMMENT 'จำนวนเป้าหมาย (ตัวเลข ถ้านับได้)',
  `quantity_current` INT UNSIGNED DEFAULT 0 COMMENT 'จำนวนที่ทำได้แล้ว',
  `unit` VARCHAR(20) NULL COMMENT 'หน่วยนับ เช่น ชุด, ตัว, เครื่อง',
  `deadline` DATE NULL,
  `remark` TEXT NULL COMMENT 'หมายเหตุพิเศษ',
  `warning_flag` TINYINT(1) DEFAULT 0 COMMENT '1=ขึ้น highlight แดง',
  `warning_text` VARCHAR(100) NULL COMMENT 'ข้อความเตือน เช่น "ห้ามซื้อ"',
  `priority` ENUM('low','normal','high','urgent') DEFAULT 'normal',
  `status` ENUM('todo','doing','done') NOT NULL DEFAULT 'todo',
  `sort_order` INT DEFAULT 0,
  `completed_at` TIMESTAMP NULL,
  `completed_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_category` (`category_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_deadline` (`deadline`),
  INDEX `idx_sort` (`sort_order`),
  CONSTRAINT `fk_items_category` FOREIGN KEY (`category_id`)
    REFERENCES `categories`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_items_completed_by` FOREIGN KEY (`completed_by`)
    REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. item_assignments — many-to-many ระหว่าง item และ teams
--    1 item อาจมีผู้รับผิดชอบมากกว่า 1 ทีม (HR + ซ่อมบำรุง)
-- =====================================================
CREATE TABLE `item_assignments` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `item_id` BIGINT UNSIGNED NOT NULL,
  `team_id` BIGINT UNSIGNED NOT NULL,
  `assigned_by` BIGINT UNSIGNED NULL,
  `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_item_team` (`item_id`, `team_id`),
  CONSTRAINT `fk_assign_item` FOREIGN KEY (`item_id`)
    REFERENCES `checklist_items`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assign_team` FOREIGN KEY (`team_id`)
    REFERENCES `teams`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assign_user` FOREIGN KEY (`assigned_by`)
    REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. item_logs — ประวัติการเปลี่ยนแปลง / comment
-- =====================================================
CREATE TABLE `item_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `item_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `action` VARCHAR(50) NOT NULL COMMENT 'status_change, progress_update, comment, assign',
  `old_value` TEXT NULL,
  `new_value` TEXT NULL,
  `comment` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_item` (`item_id`),
  INDEX `idx_user` (`user_id`),
  CONSTRAINT `fk_logs_item` FOREIGN KEY (`item_id`)
    REFERENCES `checklist_items`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`)
    REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. audit_logs — บันทึกการกระทำของ user สำคัญ (RBAC, security)
-- =====================================================
CREATE TABLE `audit_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `module` VARCHAR(50) NULL,
  `target_id` BIGINT UNSIGNED NULL,
  `old_value` JSON NULL,
  `new_value` JSON NULL,
  `ip` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user` (`user_id`),
  INDEX `idx_module` (`module`),
  INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 9. notifications — แจ้งเตือนภายในระบบ
-- =====================================================
CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info','success','warning','danger') DEFAULT 'info',
  `link` VARCHAR(255) NULL,
  `read_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_read` (`user_id`, `read_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`)
    REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 10. settings — ค่าตั้งค่าระบบทั่วไป
-- =====================================================
CREATE TABLE `settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` TEXT NULL,
  `description` VARCHAR(255) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- VIEW: v_project_stats — สรุปความคืบหน้าต่อโครงการ
-- =====================================================
CREATE OR REPLACE VIEW `v_project_stats` AS
SELECT
  p.id AS project_id,
  p.name AS project_name,
  p.deadline,
  p.status AS project_status,
  COUNT(ci.id) AS total_items,
  SUM(CASE WHEN ci.status = 'done'  THEN 1 ELSE 0 END) AS done_count,
  SUM(CASE WHEN ci.status = 'doing' THEN 1 ELSE 0 END) AS doing_count,
  SUM(CASE WHEN ci.status = 'todo'  THEN 1 ELSE 0 END) AS todo_count,
  ROUND(
    CASE WHEN COUNT(ci.id) > 0
      THEN SUM(CASE WHEN ci.status = 'done' THEN 1 ELSE 0 END) * 100.0 / COUNT(ci.id)
      ELSE 0 END
  , 1) AS progress_percent
FROM projects p
LEFT JOIN categories c  ON c.project_id = p.id
LEFT JOIN checklist_items ci ON ci.category_id = c.id
GROUP BY p.id, p.name, p.deadline, p.status;

-- =====================================================
-- VIEW: v_team_workload — สรุปงานที่แต่ละทีมรับผิดชอบ
-- =====================================================
CREATE OR REPLACE VIEW `v_team_workload` AS
SELECT
  t.id AS team_id,
  t.code AS team_code,
  t.name AS team_name,
  t.color,
  COUNT(DISTINCT ia.item_id) AS total_items,
  SUM(CASE WHEN ci.status = 'done'  THEN 1 ELSE 0 END) AS done_count,
  SUM(CASE WHEN ci.status = 'doing' THEN 1 ELSE 0 END) AS doing_count,
  SUM(CASE WHEN ci.status = 'todo'  THEN 1 ELSE 0 END) AS todo_count
FROM teams t
LEFT JOIN item_assignments ia ON ia.team_id = t.id
LEFT JOIN checklist_items  ci ON ci.id = ia.item_id
WHERE t.status = 1
GROUP BY t.id, t.code, t.name, t.color;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- END OF SCHEMA
-- =====================================================

-- ============================================================================
-- SchedMS v5 Migration Script — Semesters
-- Adds `semesters` table and links `schedules.semester_id` to `semesters`.
-- ============================================================================

USE `schedms`;

CREATE TABLE IF NOT EXISTS `semesters` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_semesters_name` (`name`),
  INDEX `idx_semesters_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `semesters` (`name`, `start_date`, `end_date`, `is_active`)
SELECT 'Fall 2026', '2026-09-15', '2027-01-20', 1
WHERE NOT EXISTS (SELECT 1 FROM `semesters`);

ALTER TABLE `schedules`
  ADD COLUMN `semester_id` INT NULL DEFAULT NULL AFTER `id`,
  ADD INDEX `idx_schedules_semester` (`semester_id`),
  ADD CONSTRAINT `fk_sched_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL;

UPDATE `schedules`
SET `semester_id` = (SELECT `id` FROM `semesters` WHERE `is_active` = 1 ORDER BY `id` ASC LIMIT 1)
WHERE `semester_id` IS NULL;

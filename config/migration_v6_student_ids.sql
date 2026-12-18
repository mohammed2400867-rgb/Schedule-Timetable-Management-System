-- ============================================================================
-- SchedMS v6 Migration Script — Student ID Generation (YYYY/NNNNN)
-- Adds `student_id_counters` table, unique `users.student_id` column, and
-- backfills IDs for existing student accounts.
-- ============================================================================

USE `schedms`;

CREATE TABLE IF NOT EXISTS `student_id_counters` (
  `year` INT NOT NULL,
  `last_number` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `users`
  ADD COLUMN `student_id` VARCHAR(20) NULL DEFAULT NULL AFTER `username`,
  ADD UNIQUE KEY `uq_users_student_id` (`student_id`);

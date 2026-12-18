-- ============================================================================
-- SchedMS v9 Migration Script — Student Change Requests & Plan Overrides
-- Adds `student_requests` and `student_plan_overrides`.
-- ============================================================================

USE `schedms`;

CREATE TABLE IF NOT EXISTS `student_requests` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `semester_id` INT NOT NULL,
  `type` ENUM('change_plan', 'change_course') NOT NULL,
  `current_plan_id` INT NULL DEFAULT NULL,
  `current_schedule_id` INT NULL DEFAULT NULL,
  `requested_plan_id` INT NULL DEFAULT NULL,
  `requested_schedule_id` INT NULL DEFAULT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `admin_id` INT NULL DEFAULT NULL,
  `admin_note` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `decided_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_stur_status` (`status`, `created_at`),
  INDEX `idx_stur_student` (`student_id`, `semester_id`),
  CONSTRAINT `fk_stur_student`  FOREIGN KEY (`student_id`)            REFERENCES `users` (`id`)          ON DELETE CASCADE,
  CONSTRAINT `fk_stur_semester` FOREIGN KEY (`semester_id`)           REFERENCES `semesters` (`id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_stur_cplan`    FOREIGN KEY (`current_plan_id`)       REFERENCES `schedule_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_stur_rplan`    FOREIGN KEY (`requested_plan_id`)     REFERENCES `schedule_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_stur_csched`   FOREIGN KEY (`current_schedule_id`)   REFERENCES `schedules` (`id`)      ON DELETE SET NULL,
  CONSTRAINT `fk_stur_rsched`   FOREIGN KEY (`requested_schedule_id`) REFERENCES `schedules` (`id`)      ON DELETE SET NULL,
  CONSTRAINT `fk_stur_admin`    FOREIGN KEY (`admin_id`)              REFERENCES `users` (`id`)          ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_plan_overrides` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `semester_id` INT NOT NULL,
  `removed_schedule_id` INT NOT NULL,
  `added_schedule_id` INT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_spo_student_sem` (`student_id`, `semester_id`),
  CONSTRAINT `fk_spo_student`  FOREIGN KEY (`student_id`)          REFERENCES `users` (`id`)     ON DELETE CASCADE,
  CONSTRAINT `fk_spo_semester` FOREIGN KEY (`semester_id`)         REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_spo_removed`  FOREIGN KEY (`removed_schedule_id`) REFERENCES `schedules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_spo_added`    FOREIGN KEY (`added_schedule_id`)   REFERENCES `schedules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

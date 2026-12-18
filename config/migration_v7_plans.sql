-- ============================================================================
-- SchedMS v7 Migration Script — Schedule Plans & Student Plan Choice
-- Adds `schedule_plans`, `schedule_plan_items`, and `student_plan_choice`.
-- ============================================================================

USE `schedms`;

CREATE TABLE IF NOT EXISTS `schedule_plans` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `faculty_id` INT NOT NULL,
  `semester_id` INT NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_plan_fac_sem_name` (`faculty_id`, `semester_id`, `name`),
  INDEX `idx_plans_fac_sem` (`faculty_id`, `semester_id`, `is_published`),
  CONSTRAINT `fk_plan_faculty`  FOREIGN KEY (`faculty_id`)  REFERENCES `faculties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_plan_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `schedule_plan_items` (
  `plan_id` INT NOT NULL,
  `schedule_id` INT NOT NULL,
  PRIMARY KEY (`plan_id`, `schedule_id`),
  INDEX `idx_spi_schedule` (`schedule_id`),
  CONSTRAINT `fk_spi_plan`     FOREIGN KEY (`plan_id`)     REFERENCES `schedule_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_spi_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_plan_choice` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `semester_id` INT NOT NULL,
  `plan_id` INT NOT NULL,
  `chosen_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_semester` (`student_id`, `semester_id`),
  INDEX `idx_spc_plan` (`plan_id`),
  CONSTRAINT `fk_spc_student`  FOREIGN KEY (`student_id`)  REFERENCES `users` (`id`)          ON DELETE CASCADE,
  CONSTRAINT `fk_spc_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_spc_plan`     FOREIGN KEY (`plan_id`)     REFERENCES `schedule_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

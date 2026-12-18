-- ============================================================================
-- SchedMS v8 Migration Script — Instructor Schedule Requests
-- Instructors submit create/edit/delete requests for their own courses;
-- Admins review current vs. proposed side by side and approve or reject.
-- ============================================================================

USE `schedms`;

CREATE TABLE IF NOT EXISTS `schedule_requests` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `semester_id` INT NULL DEFAULT NULL,
  `instructor_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `type` ENUM('create', 'edit', 'delete') NOT NULL,
  `schedule_id` INT NULL DEFAULT NULL,
  `course_id` INT NULL DEFAULT NULL,
  `building_id` INT NULL DEFAULT NULL,
  `room_id` INT NULL DEFAULT NULL,
  `day` ENUM('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday') NULL DEFAULT NULL,
  `start_time` VARCHAR(20) NULL DEFAULT NULL,
  `end_time` VARCHAR(20) NULL DEFAULT NULL,
  `start_minutes` INT NULL DEFAULT NULL,
  `end_minutes` INT NULL DEFAULT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `admin_id` INT NULL DEFAULT NULL,
  `admin_note` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `decided_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_sr_status` (`status`, `created_at`),
  INDEX `idx_sr_instructor` (`instructor_id`),
  CONSTRAINT `fk_sr_semester`   FOREIGN KEY (`semester_id`)   REFERENCES `semesters` (`id`)   ON DELETE SET NULL,
  CONSTRAINT `fk_sr_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sr_user`       FOREIGN KEY (`user_id`)       REFERENCES `users` (`id`)       ON DELETE CASCADE,
  CONSTRAINT `fk_sr_schedule`   FOREIGN KEY (`schedule_id`)   REFERENCES `schedules` (`id`)   ON DELETE SET NULL,
  CONSTRAINT `fk_sr_course`     FOREIGN KEY (`course_id`)     REFERENCES `courses` (`id`)     ON DELETE SET NULL,
  CONSTRAINT `fk_sr_building`   FOREIGN KEY (`building_id`)   REFERENCES `buildings` (`id`)   ON DELETE SET NULL,
  CONSTRAINT `fk_sr_room`       FOREIGN KEY (`room_id`)       REFERENCES `rooms` (`id`)       ON DELETE SET NULL,
  CONSTRAINT `fk_sr_admin`      FOREIGN KEY (`admin_id`)      REFERENCES `users` (`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

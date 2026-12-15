-- ============================================================================
-- SchedMS v3 Migration Script
-- Adds user approval status, faculty_id on users & instructors,
-- instructor_courses link table, and audit_log table.
-- ============================================================================

USE `schedms`;

-- 1. Add `faculty_id` and `status` to `users`
ALTER TABLE `users`
  ADD COLUMN `faculty_id` INT NULL DEFAULT NULL AFTER `department`,
  ADD COLUMN `status` ENUM('active', 'pending', 'rejected', 'inactive') NOT NULL DEFAULT 'active' AFTER `role`,
  ADD INDEX `idx_users_faculty` (`faculty_id`),
  ADD CONSTRAINT `fk_users_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL;

-- 2. Add `faculty_id` to `instructors`
ALTER TABLE `instructors`
  ADD COLUMN `faculty_id` INT NULL DEFAULT NULL AFTER `id`,
  ADD INDEX `idx_instructors_faculty` (`faculty_id`),
  ADD CONSTRAINT `fk_instructors_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL;

-- Backfill `instructors.faculty_id` from `department`
UPDATE `instructors` i
LEFT JOIN `faculties` f ON LOWER(f.name) = LOWER(i.department)
SET i.`faculty_id` = f.id
WHERE i.`faculty_id` IS NULL AND f.id IS NOT NULL;

-- Backfill `users.faculty_id` for existing Students (from `faculty` name) and Instructors (from `instructors.faculty_id` or `department`)
UPDATE `users` u
LEFT JOIN `instructors` i ON i.id = u.faculty_profile_id
LEFT JOIN `faculties` f_stud ON LOWER(f_stud.name) = LOWER(u.faculty)
LEFT JOIN `faculties` f_dept ON LOWER(f_dept.name) = LOWER(u.department)
SET u.`faculty_id` = COALESCE(i.faculty_id, f_stud.id, f_dept.id)
WHERE u.`faculty_id` IS NULL;

-- 3. Create `instructor_courses` link table (many-to-many between instructors and courses)
CREATE TABLE IF NOT EXISTS `instructor_courses` (
  `instructor_id` INT NOT NULL,
  `course_id` INT NOT NULL,
  PRIMARY KEY (`instructor_id`, `course_id`),
  CONSTRAINT `fk_ic_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ic_course`     FOREIGN KEY (`course_id`)     REFERENCES `courses` (`id`)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill `instructor_courses` from existing schedules and faculty courses for seeded instructors
INSERT IGNORE INTO `instructor_courses` (`instructor_id`, `course_id`)
SELECT DISTINCT `instructor_id`, `course_id`
FROM `schedules`
WHERE `instructor_id` IS NOT NULL AND `course_id` IS NOT NULL;

INSERT IGNORE INTO `instructor_courses` (`instructor_id`, `course_id`)
SELECT i.id, c.id
FROM `instructors` i
JOIN `courses` c ON c.faculty_id = i.faculty_id;

-- 4. Create `audit_log` table for Admin actions
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `admin_id` INT NULL DEFAULT NULL,
  `admin_name` VARCHAR(150) NOT NULL DEFAULT '',
  `action` VARCHAR(100) NOT NULL,
  `target_type` VARCHAR(60) NOT NULL DEFAULT '',
  `target_id` VARCHAR(60) NOT NULL DEFAULT '',
  `details` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

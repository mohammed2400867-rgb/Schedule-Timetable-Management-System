-- ============================================================================
-- SchedMS v2 Migration Script (for existing `schedms` database)
-- Preserves all existing users, instructors, buildings, rooms, faculties,
-- courses, and schedules while migrating to the restructured schema.
-- ============================================================================

USE `schedms`;

-- 1. Drop existing foreign keys on `users` and `schedules` before table renames
ALTER TABLE `users`
  DROP FOREIGN KEY `fk_users_faculty_profile`,
  DROP FOREIGN KEY `fk_users_instructor`;

ALTER TABLE `schedules`
  DROP FOREIGN KEY `fk_sched_building`,
  DROP FOREIGN KEY `fk_sched_course`,
  DROP FOREIGN KEY `fk_sched_created_by`,
  DROP FOREIGN KEY `fk_sched_end_time`,
  DROP FOREIGN KEY `fk_sched_faculty`,
  DROP FOREIGN KEY `fk_sched_room`,
  DROP FOREIGN KEY `fk_sched_start_time`,
  DROP FOREIGN KEY `fk_sched_subject`;

-- 2. Rename tables to match the new domain model:
--    old `faculty`  -> `instructors`
--    old `courses`  -> `faculties`
--    old `subjects` -> `courses`
RENAME TABLE
  `faculty`  TO `instructors`,
  `courses`  TO `faculties`,
  `subjects` TO `courses`;

-- 3. Ensure standard faculties exist in `faculties`
INSERT IGNORE INTO `faculties` (`code`, `name`) VALUES
  ('COMP', 'Computer Science'),
  ('DENT', 'Dentistry'),
  ('ENGI', 'Engineering'),
  ('MEDI', 'Medicine'),
  ('BUSI', 'Business'),
  ('ARTS', 'Arts & Humanities'),
  ('LAWS', 'Law'),
  ('ARCH', 'Architecture');

-- 4. Restructure `courses` (formerly `subjects`): rename `description` -> `name`, add `faculty_id`
ALTER TABLE `courses`
  ADD COLUMN `faculty_id` INT NULL AFTER `id`,
  CHANGE COLUMN `description` `name` VARCHAR(255) NOT NULL;

UPDATE `courses` c
SET c.`faculty_id` = COALESCE(
  (SELECT f.id FROM `faculties` f WHERE f.name = CASE
    WHEN c.code LIKE 'CS%' THEN 'Computer Science'
    WHEN c.code LIKE 'DENT%' THEN 'Dentistry'
    WHEN c.code LIKE 'Math%' OR c.code LIKE 'PHYS%' OR c.code LIKE 'ENGI%' THEN 'Engineering'
    WHEN c.code LIKE 'BIO%' OR c.code LIKE 'CHEM%' OR c.code LIKE 'MEDI%' THEN 'Medicine'
    WHEN c.code LIKE 'ENG%' OR c.code LIKE 'HIST%' THEN 'Arts & Humanities'
    ELSE 'Computer Science'
  END LIMIT 1),
  (SELECT id FROM `faculties` ORDER BY id ASC LIMIT 1)
);

ALTER TABLE `courses`
  MODIFY COLUMN `faculty_id` INT NOT NULL,
  ADD INDEX `idx_courses_faculty` (`faculty_id`),
  ADD CONSTRAINT `fk_courses_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE CASCADE;

-- Seed starter courses for faculties that don't have any yet
INSERT IGNORE INTO `courses` (`faculty_id`, `code`, `name`)
SELECT f.id, v.code, v.name
FROM (
  SELECT 'Computer Science' AS fac, 'CS 101' AS code, 'Introduction to Programming' AS name
  UNION ALL SELECT 'Computer Science', 'CS 202', 'Database Systems'
  UNION ALL SELECT 'Dentistry', 'DENT 101', 'Dental Anatomy'
  UNION ALL SELECT 'Dentistry', 'DENT 201', 'Oral Biology'
  UNION ALL SELECT 'Business', 'BUS 101', 'Microeconomics'
  UNION ALL SELECT 'Law', 'LAW 101', 'Constitutional Law'
  UNION ALL SELECT 'Architecture', 'ARCH 101', 'Architectural Design'
) v
JOIN `faculties` f ON f.name = v.fac;

-- 5. Restructure `rooms`: add `building_id` so every room belongs to a building
ALTER TABLE `rooms`
  ADD COLUMN `building_id` INT NULL AFTER `id`;

UPDATE `rooms` r
SET r.`building_id` = COALESCE(
  (SELECT b.id FROM `buildings` b WHERE b.name = CASE
    WHEN r.number LIKE 'Lab%' THEN 'Science Hall'
    WHEN r.number LIKE 'Lecture%' THEN 'Engineering Block'
    WHEN r.number LIKE 'Seminar%' THEN 'Library'
    ELSE 'Main Building'
  END LIMIT 1),
  (SELECT id FROM `buildings` ORDER BY id ASC LIMIT 1)
);

ALTER TABLE `rooms`
  DROP INDEX `uq_rooms_number`,
  MODIFY COLUMN `building_id` INT NOT NULL,
  ADD UNIQUE KEY `uq_rooms_building_number` (`building_id`, `number`),
  ADD CONSTRAINT `fk_rooms_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE;

-- 6. Re-link `users` foreign keys to `instructors`
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_users_faculty_profile` FOREIGN KEY (`faculty_profile_id`) REFERENCES `instructors` (`id`) ON DELETE SET NULL;

-- 7. Restructure `schedules`:
--    - faculty_id -> instructor_id, course_id -> faculty_id, subject_id -> course_id
--    - faculty -> instructor, course -> faculty, subject -> course
--    - drop start_time_id / end_time_id (replaced by free start/end times)
--    - convert Friday/Saturday holidays to Sunday and restrict `day` ENUM to Sunday..Thursday
ALTER TABLE `schedules`
  DROP INDEX `fk_sched_faculty`,
  DROP INDEX `fk_sched_course`,
  DROP INDEX `fk_sched_subject`,
  DROP INDEX `fk_sched_start_time`,
  DROP INDEX `fk_sched_end_time`,
  DROP COLUMN `start_time_id`,
  DROP COLUMN `end_time_id`,
  CHANGE COLUMN `faculty_id` `instructor_id` INT NULL DEFAULT NULL,
  CHANGE COLUMN `course_id` `faculty_id` INT NULL DEFAULT NULL,
  CHANGE COLUMN `subject_id` `course_id` INT NULL DEFAULT NULL,
  CHANGE COLUMN `day` `day` VARCHAR(20) NOT NULL,
  CHANGE COLUMN `faculty` `instructor` VARCHAR(150) NOT NULL,
  CHANGE COLUMN `course` `faculty` VARCHAR(255) NOT NULL,
  CHANGE COLUMN `subject` `course` VARCHAR(255) NOT NULL;

UPDATE `schedules`
SET `day` = 'Sunday'
WHERE `day` IN ('Friday', 'Saturday') OR `day` NOT IN ('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday');

UPDATE `schedules` s
LEFT JOIN `faculties` f ON f.id = s.faculty_id
LEFT JOIN `courses` c ON c.id = s.course_id
SET
  s.faculty = COALESCE(f.name, s.faculty),
  s.course  = COALESCE(CONCAT(c.code, ' — ', c.name), s.course);

ALTER TABLE `schedules`
  MODIFY COLUMN `day` ENUM('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday') NOT NULL,
  ADD INDEX `fk_sched_instructor` (`instructor_id`),
  ADD INDEX `fk_sched_faculty` (`faculty_id`),
  ADD INDEX `fk_sched_course` (`course_id`),
  ADD CONSTRAINT `fk_sched_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sched_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sched_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sched_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sched_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sched_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- 8. Create `messages` table for Admin-to-Instructor messaging
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `sender_id` INT NOT NULL,
  `receiver_id` INT NOT NULL,
  `schedule_id` INT NULL DEFAULT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `body` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_messages_receiver_read` (`receiver_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

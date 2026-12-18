-- Schedule Timetable Management System (SchedMS)
-- XAMPP MySQL / MariaDB Schema (v4)

CREATE DATABASE IF NOT EXISTS `schedms`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `schedms`;

CREATE TABLE IF NOT EXISTS `faculties` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courses_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `courses` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `faculty_id` INT NOT NULL,
  `code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subjects_code` (`code`),
  INDEX `idx_courses_faculty` (`faculty_id`),
  CONSTRAINT `fk_courses_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `instructors` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `faculty_id` INT NULL DEFAULT NULL,
  `name` VARCHAR(150) NOT NULL,
  `designation` VARCHAR(120) NOT NULL,
  `department` VARCHAR(120) NOT NULL DEFAULT '',
  `email` VARCHAR(191) NOT NULL DEFAULT '',
  `icon` VARCHAR(32) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_instructors_faculty` (`faculty_id`),
  CONSTRAINT `fk_instructors_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `instructor_courses` (
  `instructor_id` INT NOT NULL,
  `course_id` INT NOT NULL,
  PRIMARY KEY (`instructor_id`, `course_id`),
  CONSTRAINT `fk_ic_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ic_course`     FOREIGN KEY (`course_id`)     REFERENCES `courses` (`id`)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `buildings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_buildings_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rooms` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `building_id` INT NOT NULL,
  `number` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rooms_building_number` (`building_id`, `number`),
  CONSTRAINT `fk_rooms_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_id_counters` (
  `year` INT NOT NULL,
  `last_number` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `username` VARCHAR(100) NOT NULL,
  `student_id` VARCHAR(20) NULL DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('Admin', 'Instructor', 'Student') NOT NULL,
  `status` ENUM('active', 'pending', 'rejected', 'inactive') NOT NULL DEFAULT 'active',
  `designation` VARCHAR(120) NOT NULL DEFAULT '',
  `department` VARCHAR(120) NOT NULL DEFAULT '',
  `faculty_id` INT NULL DEFAULT NULL,
  `faculty` VARCHAR(120) NOT NULL DEFAULT '',
  `courses` TEXT NOT NULL,
  `instructor_id` INT NULL DEFAULT NULL,
  `faculty_profile_id` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_student_id` (`student_id`),
  INDEX `idx_users_faculty` (`faculty_id`),
  CONSTRAINT `fk_users_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_faculty_profile` FOREIGN KEY (`faculty_profile_id`) REFERENCES `instructors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `schedules` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `semester_id` INT NULL DEFAULT NULL,
  `instructor_id` INT NULL DEFAULT NULL,
  `faculty_id` INT NULL DEFAULT NULL,
  `course_id` INT NULL DEFAULT NULL,
  `room_id` INT NULL DEFAULT NULL,
  `building_id` INT NULL DEFAULT NULL,
  `day` ENUM('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday') NOT NULL,
  `instructor` VARCHAR(150) NOT NULL,
  `faculty` VARCHAR(255) NOT NULL,
  `course` VARCHAR(255) NOT NULL,
  `room` VARCHAR(100) NOT NULL,
  `building` VARCHAR(150) NOT NULL,
  `start_time` VARCHAR(20) NOT NULL,
  `end_time` VARCHAR(20) NOT NULL,
  `start_minutes` INT NOT NULL,
  `end_minutes` INT NOT NULL,
  `created_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_schedules_semester` (`semester_id`),
  INDEX `idx_schedules_day_time` (`day`, `start_minutes`, `end_minutes`),
  CONSTRAINT `fk_sched_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sched_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sched_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sched_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sched_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sched_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sched_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `sender_id` INT NOT NULL,
  `receiver_id` INT NOT NULL,
  `schedule_id` INT NULL DEFAULT NULL,
  `parent_id` INT NULL DEFAULT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `body` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_messages_receiver_read` (`receiver_id`, `is_read`, `created_at`),
  INDEX `idx_messages_parent` (`parent_id`),
  INDEX `idx_messages_sender_created` (`sender_id`, `created_at`),
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_msg_parent` FOREIGN KEY (`parent_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- Automatically encrypt plaintext passwords inserted or updated directly in `users`
DROP TRIGGER IF EXISTS `trg_users_before_insert`;
DROP TRIGGER IF EXISTS `trg_users_before_update`;

DELIMITER //

CREATE TRIGGER `trg_users_before_insert`
BEFORE INSERT ON `users`
FOR EACH ROW
BEGIN
  DECLARE v_salt VARCHAR(32);

  SET NEW.`email` = LOWER(TRIM(NEW.`email`));
  SET NEW.`username` = LOWER(TRIM(NEW.`username`));

  IF NEW.`courses` IS NULL OR TRIM(NEW.`courses`) = '' THEN
    SET NEW.`courses` = '[]';
  END IF;

  IF NEW.`password` IS NOT NULL
     AND NEW.`password` <> ''
     AND NOT (
       (CHAR_LENGTH(NEW.`password`) = 60 AND LEFT(NEW.`password`, 4) IN ('$2y$', '$2a$', '$2b$'))
       OR LEFT(NEW.`password`, 7) = '$argon2'
       OR (CHAR_LENGTH(NEW.`password`) = 105 AND LEFT(NEW.`password`, 8) = '$sha256$')
     )
  THEN
    SET v_salt = LOWER(MD5(CONCAT(UUID(), RAND(), CONNECTION_ID())));
    SET NEW.`password` = CONCAT('$sha256$', v_salt, '$', LOWER(SHA2(CONCAT(v_salt, NEW.`password`), 256)));
  END IF;
END //

CREATE TRIGGER `trg_users_before_update`
BEFORE UPDATE ON `users`
FOR EACH ROW
BEGIN
  DECLARE v_salt VARCHAR(32);

  SET NEW.`email` = LOWER(TRIM(NEW.`email`));
  SET NEW.`username` = LOWER(TRIM(NEW.`username`));

  IF NOT (NEW.`password` <=> OLD.`password`)
     AND NEW.`password` IS NOT NULL
     AND NEW.`password` <> ''
     AND NOT (
       (CHAR_LENGTH(NEW.`password`) = 60 AND LEFT(NEW.`password`, 4) IN ('$2y$', '$2a$', '$2b$'))
       OR LEFT(NEW.`password`, 7) = '$argon2'
       OR (CHAR_LENGTH(NEW.`password`) = 105 AND LEFT(NEW.`password`, 8) = '$sha256$')
     )
  THEN
    SET v_salt = LOWER(MD5(CONCAT(UUID(), RAND(), CONNECTION_ID())));
    SET NEW.`password` = CONCAT('$sha256$', v_salt, '$', LOWER(SHA2(CONCAT(v_salt, NEW.`password`), 256)));
  END IF;
END //

DELIMITER ;

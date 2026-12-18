-- ============================================================================
-- SchedMS v10 Migration Script — Threaded Messaging & Rate Limiting Indexes
-- Adds `parent_id` to `messages` for conversation threads and sender index.
-- ============================================================================

USE `schedms`;

ALTER TABLE `messages`
  ADD COLUMN `parent_id` INT NULL DEFAULT NULL AFTER `schedule_id`,
  ADD INDEX `idx_messages_parent` (`parent_id`),
  ADD INDEX `idx_messages_sender_created` (`sender_id`, `created_at`),
  ADD CONSTRAINT `fk_msg_parent` FOREIGN KEY (`parent_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE;

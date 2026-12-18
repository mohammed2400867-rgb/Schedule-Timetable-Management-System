-- ============================================================================
-- SchedMS v4 Migration Script
-- Automatically hashes plaintext passwords inserted or updated directly in
-- the `users` table (e.g., adding an Admin user from phpMyAdmin / SQL) so they
-- are stored encrypted in the database and work for app login.
-- ============================================================================

USE `schedms`;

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

-- Encrypt any existing plaintext passwords already stored in `users`
UPDATE `users` u
JOIN (
  SELECT `id`, LOWER(MD5(CONCAT(UUID(), RAND(), CONNECTION_ID(), `id`))) AS `salt`
  FROM `users`
) s ON s.`id` = u.`id`
SET u.`password` = CONCAT('$sha256$', s.`salt`, '$', LOWER(SHA2(CONCAT(s.`salt`, u.`password`), 256)))
WHERE u.`password` IS NOT NULL
  AND u.`password` <> ''
  AND NOT (
    (CHAR_LENGTH(u.`password`) = 60 AND LEFT(u.`password`, 4) IN ('$2y$', '$2a$', '$2b$'))
    OR LEFT(u.`password`, 7) = '$argon2'
    OR (CHAR_LENGTH(u.`password`) = 105 AND LEFT(u.`password`, 8) = '$sha256$')
  );

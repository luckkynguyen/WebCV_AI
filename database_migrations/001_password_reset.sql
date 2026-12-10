-- Existing installations: back up the database, select cv_app, then run once.
-- Adds password-reset support without deleting existing user or CV data.
USE `cv_app`;

ALTER TABLE `users`
    ADD COLUMN `session_version` INT UNSIGNED NOT NULL DEFAULT 0;

CREATE TABLE `password_reset_tokens` (
    `user_id` INT NOT NULL PRIMARY KEY,
    `token_hash` CHAR(64) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NOT NULL,
    CONSTRAINT `fk_password_reset_users`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Existing installations: back up the database, select cv_app, then run once.
-- Adds session versioning for authenticated password changes and session revocation.
USE `cv_app`;

ALTER TABLE `users`
    ADD COLUMN `session_version` INT UNSIGNED NOT NULL DEFAULT 0;

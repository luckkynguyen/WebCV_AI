-- Existing installations: back up the database, then run once if the table exists.
USE `cv_app`;

DROP TABLE IF EXISTS `password_reset_tokens`;

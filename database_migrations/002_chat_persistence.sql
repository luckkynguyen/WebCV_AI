-- Existing installations: run after 001_session_version.sql, once only.
-- Keeps the legacy messages column and its data; new chat state is stored separately.
USE `cv_app`;

ALTER TABLE `chat_sessions`
    ADD COLUMN `chat_state` JSON NULL AFTER `current_step`,
    MODIFY COLUMN `messages` JSON NULL;

UPDATE `chat_sessions`
SET `chat_state` = JSON_OBJECT(
    'conversation', JSON_ARRAY(),
    'collected_data', JSON_OBJECT(),
    'last_request_id', NULL
)
WHERE `chat_state` IS NULL;

ALTER TABLE `chat_sessions`
    MODIFY COLUMN `current_step` VARCHAR(50) NOT NULL DEFAULT 'position',
    MODIFY COLUMN `chat_state` JSON NOT NULL,
    ADD KEY `idx_chat_user_status_updated` (`user_id`, `status`, `updated_at`);

-- ========================================================
-- WEBCV_AI DATABASE SCHEMA (OPTION A - UPGRADED 4 TABLES)
-- ========================================================

CREATE DATABASE IF NOT EXISTS `cv_app` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `cv_app`;
-- 1. BẢNG USERS (Quản lý tài khoản)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(255) DEFAULT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `session_version` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Token đặt lại mật khẩu: mỗi tài khoản chỉ có một token còn hiệu lực.
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `user_id` INT NOT NULL PRIMARY KEY,
    `token_hash` CHAR(64) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NOT NULL,
    CONSTRAINT `fk_password_reset_users`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. BẢNG TEMPLATES (Quản lý mẫu CV)
CREATE TABLE IF NOT EXISTS `templates` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `thumbnail` VARCHAR(255) DEFAULT NULL,
    `description` TEXT,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. BẢNG CVS (Lưu trữ nội dung CV dưới dạng JSON)
CREATE TABLE IF NOT EXISTS `cvs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `template_id` INT DEFAULT 1,
    `title` VARCHAR(255) DEFAULT 'CV Chưa Đặt Tên',
    `data` JSON NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_cvs_users` 
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) 
        ON DELETE CASCADE,
    CONSTRAINT `fk_cvs_templates` 
        FOREIGN KEY (`template_id`) REFERENCES `templates` (`id`) 
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. BẢNG CHAT_SESSIONS (Lưu lịch sử & trạng thái hội thoại Chat AI)
CREATE TABLE IF NOT EXISTS `chat_sessions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `cv_id` INT DEFAULT NULL,
    `current_step` VARCHAR(50) NOT NULL DEFAULT 'position',
    `chat_state` JSON NOT NULL,
    `status` ENUM('in_progress', 'completed') DEFAULT 'in_progress',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_chat_user_status_updated` (`user_id`, `status`, `updated_at`),
    CONSTRAINT `fk_chat_users` 
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) 
        ON DELETE CASCADE,
    CONSTRAINT `fk_chat_cvs` 
        FOREIGN KEY (`cv_id`) REFERENCES `cvs` (`id`) 
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- SEED DATA (Dữ liệu mẫu cho thử nghiệm)
-- ========================================================

-- Dữ liệu mẫu cho bảng templates
INSERT INTO `templates` (`id`, `name`, `thumbnail`, `description`, `is_active`) VALUES
(1, 'Modern', 'css/cv-templates.css', 'Phong cách hiện đại, phù hợp CNTT & Sáng tạo', 1),
(2, 'Professional', 'css/cv-templates.css', 'Phong cách công sở thanh lịch, chuyên nghiệp', 1),
(3, 'Simple', 'css/cv-templates.css', 'Tối giản, tập trung vào nội dung dễ đọc', 1),
(4, 'Creative', 'css/cv-templates.css', 'Bố cục sáng tạo, điểm nhấn màu sắc', 1),
(5, 'Student', 'css/cv-templates.css', 'Dành cho sinh viên và thực tập sinh', 1),
(6, 'Executive', 'css/cv-templates.css', 'Phong cách quản lý, trang trọng', 1),
(7, 'Elegant', 'css/cv-templates.css', 'Thanh lịch, tinh tế', 1),
(8, 'ATS Friendly', 'css/cv-templates.css', 'Bố cục đơn giản, dễ đọc bởi hệ thống tuyển dụng', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`);

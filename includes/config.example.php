<?php
/**
 * MẪU CẤU HÌNH HỆ THỐNG & CƠ SỞ DỮ LIỆU (WEBCV_AI)
 * Hướng dẫn: Sao chép file này thành 'config.php' và điền API Key cá nhân.
 */

// Dynamic base path configuration
if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

// Cấu hình Cơ sở dữ liệu MySQL (Theo PROJECT_RULES.md)
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'cv_app');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
define('APP_DEBUG', false);
define('APP_BASE_URL', 'http://localhost/WebCV_AI/public');

// Cấu hình SMTP để gửi email đặt lại mật khẩu.
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('SMTP_ENCRYPTION', 'tls');
define('SMTP_FROM_EMAIL', '');
define('SMTP_FROM_NAME', 'WebCV AI');

// Cấu hình Google Gemini API
define('GEMINI_API_KEY', 'DAN_API_KEY_MOI_VAO_DAY');
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent');

// Cấu hình Session & Timezone
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Ho_Chi_Minh');

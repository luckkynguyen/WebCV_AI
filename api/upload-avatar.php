<?php
require_once __DIR__ . '/../includes/auth.php';
requireApiLogin();
header('Content-Type: application/json; charset=utf-8');
function uploadReply(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') uploadReply(405, ['success' => false, 'message' => 'Chỉ hỗ trợ POST.']);
if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) uploadReply(400, ['success' => false, 'message' => 'Bạn chưa chọn ảnh hoặc tải ảnh lên thất bại.']);
$file = $_FILES['avatar'];
if ($file['size'] > 3 * 1024 * 1024) uploadReply(413, ['success' => false, 'message' => 'Ảnh đại diện tối đa 3MB.']);
$info = @getimagesize($file['tmp_name']);
if (!$info) uploadReply(415, ['success' => false, 'message' => 'Tệp tải lên không phải ảnh hợp lệ.']);
$mime = $info['mime'] ?? '';
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($extensions[$mime])) uploadReply(415, ['success' => false, 'message' => 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WEBP.']);
$relativeDir = 'uploads/avatars';
$targetDir = __DIR__ . '/../public/' . $relativeDir;
if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) uploadReply(500, ['success' => false, 'message' => 'Không tạo được thư mục lưu ảnh.']);
$filename = 'user-' . (int)getCurrentUserId() . '-' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
if (!move_uploaded_file($file['tmp_name'], $targetDir . '/' . $filename)) uploadReply(500, ['success' => false, 'message' => 'Không thể lưu ảnh đại diện.']);
// Giữ ảnh cũ để tránh làm hỏng các CV đã lưu đang dùng chung ảnh.
uploadReply(200, ['success' => true, 'path' => $relativeDir . '/' . $filename, 'message' => 'Đã tải ảnh đại diện.']);

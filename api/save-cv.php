<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/chat-state.php';
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để lưu CV.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Chỉ hỗ trợ POST'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Dữ liệu JSON không hợp lệ'], JSON_UNESCAPED_UNICODE);
    exit;
}

$title = trim((string)($input['title'] ?? 'CV mới'));
$templateId = filter_var($input['template_id'] ?? 1, FILTER_VALIDATE_INT);
$id = null;
if (isset($input['id']) && $input['id'] !== '') {
    $id = filter_var($input['id'], FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'CV không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
$chatSessionId = null;
if (array_key_exists('chat_session_id', $input)) {
    $chatSessionId = filter_var($input['chat_session_id'], FILTER_VALIDATE_INT);
    if ($chatSessionId === false || $chatSessionId < 1 || $id !== null) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Phiên chat dùng để lưu CV không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
$data = $input['data'] ?? [];

if ($title === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Tên CV không được để trống'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (mb_strlen($title, 'UTF-8') > 255) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Tên CV không được vượt quá 255 ký tự.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($templateId === false || $templateId < 1) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Mẫu CV không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!is_array($data)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'data phải là object JSON'], JSON_UNESCAPED_UNICODE);
    exit;
}

$templateCheck = $pdo->prepare('SELECT id FROM templates WHERE id = ? AND is_active = 1 LIMIT 1');
$templateCheck->execute([$templateId]);
if (!$templateCheck->fetch()) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Mẫu CV không tồn tại hoặc đã bị tắt.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Chuẩn hóa các mảng động.
foreach (['education', 'skills', 'experience', 'projects', 'certificates', 'languages'] as $key) {
    if (!isset($data[$key]) || !is_array($data[$key])) $data[$key] = [];
}
if (!isset($data['personal']) || !is_array($data['personal'])) $data['personal'] = [];
if (isset($data['personal']['avatar'])) {
    $avatar = (string)$data['personal']['avatar'];
    if ($avatar !== '' && !preg_match('#^uploads/avatars/user-' . (int)getCurrentUserId() . '-[a-f0-9]+\.(jpg|png|webp)$#', $avatar)) {
        unset($data['personal']['avatar']);
    }
}

$errors = validateCvData($data);
if ($errors !== []) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Dữ liệu CV không hợp lệ.',
        'errors' => $errors,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$json = json_encode(
    $data,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
);
$userId = getCurrentUserId();

try {
    if ($chatSessionId !== null) {
        $pdo->beginTransaction();

        $sessionCheck = $pdo->prepare(
            'SELECT id, status, cv_id, chat_state
             FROM chat_sessions
             WHERE id = ? AND user_id = ?
             LIMIT 1 FOR UPDATE'
        );
        $sessionCheck->execute([$chatSessionId, $userId]);
        $chatSession = $sessionCheck->fetch();

        if (!$chatSession) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Phiên chat không tồn tại hoặc không thuộc tài khoản này.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($chatSession['status'] === 'completed' && $chatSession['cv_id'] !== null) {
            $existingCvId = (int) $chatSession['cv_id'];
            $existingCv = $pdo->prepare('SELECT id FROM cvs WHERE id = ? AND user_id = ? LIMIT 1');
            $existingCv->execute([$existingCvId, $userId]);

            if ($existingCv->fetch()) {
                $pdo->commit();
                echo json_encode([
                    'success' => true,
                    'message' => 'CV đã được lưu trước đó.',
                    'id' => $existingCvId,
                    'redirect' => 'preview.php?id=' . $existingCvId,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        if ($chatSession['status'] !== 'in_progress') {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Phiên chat đã hoàn tất hoặc không còn hoạt động.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $chatState = decodeChatState((string) $chatSession['chat_state']);
        $lastMessage = $chatState === null
            ? null
            : ($chatState['conversation'][count($chatState['conversation']) - 1] ?? null);
        if (
            $chatState === null
            || !is_array($lastMessage)
            || $lastMessage['role'] !== 'model'
            || ($lastMessage['ready'] ?? false) !== true
            || !is_array($lastMessage['cv'] ?? null)
        ) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'AI chưa xác nhận rằng nội dung CV đã sẵn sàng.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare('INSERT INTO cvs (user_id, template_id, title, data) VALUES (?,?,?,?)');
        $stmt->execute([$userId, $templateId, $title, $json]);
        $id = (int) $pdo->lastInsertId();

        $completeSession = $pdo->prepare(
            "UPDATE chat_sessions
             SET cv_id = ?, status = 'completed', current_step = 'completed',
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND user_id = ? AND status = 'in_progress'"
        );
        $completeSession->execute([$id, $chatSessionId, $userId]);

        if ($completeSession->rowCount() !== 1) {
            throw new RuntimeException('Chat session could not be completed after saving the CV.');
        }

        $pdo->commit();
    } elseif ($id) {
        $check = $pdo->prepare('SELECT id FROM cvs WHERE id=? AND user_id=? LIMIT 1');
        $check->execute([$id, $userId]);
        if (!$check->fetch()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'CV không tồn tại hoặc không thuộc tài khoản này'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $stmt = $pdo->prepare('UPDATE cvs SET title=?, template_id=?, data=? WHERE id=? AND user_id=?');
        $stmt->execute([$title, $templateId, $json, $id, $userId]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO cvs (user_id, template_id, title, data) VALUES (?,?,?,?)');
        $stmt->execute([$userId, $templateId, $title, $json]);
        $id = (int)$pdo->lastInsertId();
    }
    echo json_encode(['success' => true, 'message' => 'Đã lưu CV', 'id' => $id, 'redirect' => 'preview.php?id=' . $id], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('save-cv.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Không thể lưu CV. Kiểm tra kết nối cơ sở dữ liệu.'], JSON_UNESCAPED_UNICODE);
}

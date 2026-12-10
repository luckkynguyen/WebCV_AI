<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/chat-state.php';

header('Content-Type: application/json; charset=utf-8');

function chatSessionResponse(int $statusCode, array $response): void
{
    http_response_code($statusCode);
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!isLoggedIn()) {
    chatSessionResponse(401, [
        'success' => false,
        'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
    ]);
}

$userId = (int) getCurrentUserId();
deleteExpiredChatSessions($pdo, $userId);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $pdo->beginTransaction();

        $lockUser = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
        $lockUser->execute([$userId]);

        $findActive = $pdo->prepare(
            "SELECT id, current_step, chat_state
             FROM chat_sessions
             WHERE user_id = ? AND status = 'in_progress'
             ORDER BY updated_at DESC
             LIMIT 1"
        );
        $findActive->execute([$userId]);
        $session = $findActive->fetch();

        if ($session) {
            $state = decodeChatState((string) $session['chat_state']);
            if ($state === null) {
                throw new RuntimeException('Invalid chat_state JSON for chat session ' . (int) $session['id']);
            }
            $pdo->commit();
            chatSessionResponse(200, [
                'success' => true,
                'session_id' => (int) $session['id'],
                'current_step' => $session['current_step'],
                'chat_state' => $state,
            ]);
        }

        $insert = $pdo->prepare(
            "INSERT INTO chat_sessions (user_id, current_step, chat_state, status)
             VALUES (?, 'position', ?, 'in_progress')"
        );
        $insert->execute([$userId, encodeChatState(createEmptyChatState())]);
        $sessionId = (int) $pdo->lastInsertId();
        $pdo->commit();

        chatSessionResponse(200, [
            'success' => true,
            'session_id' => $sessionId,
            'current_step' => 'position',
            'chat_state' => createEmptyChatState(),
        ]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Chat session load failed: ' . $exception->getMessage());
        chatSessionResponse(500, [
            'success' => false,
            'message' => 'Không thể tải cuộc trò chuyện. Vui lòng thử lại sau.',
        ]);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    chatSessionResponse(405, [
        'success' => false,
        'message' => 'Chỉ hỗ trợ GET và POST.',
    ]);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input) || ($input['action'] ?? '') !== 'new') {
    chatSessionResponse(400, [
        'success' => false,
        'message' => 'Yêu cầu tạo cuộc trò chuyện mới không hợp lệ.',
    ]);
}

if (($input['confirmed'] ?? false) !== true) {
    chatSessionResponse(422, [
        'success' => false,
        'message' => 'Cần xác nhận trước khi xóa phiên đang làm.',
    ]);
}

try {
    $pdo->beginTransaction();

    $lockUser = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
    $lockUser->execute([$userId]);

    $deleteActive = $pdo->prepare(
        "DELETE FROM chat_sessions WHERE user_id = ? AND status = 'in_progress'"
    );
    $deleteActive->execute([$userId]);

    $insert = $pdo->prepare(
        "INSERT INTO chat_sessions (user_id, current_step, chat_state, status)
         VALUES (?, 'position', ?, 'in_progress')"
    );
    $insert->execute([$userId, encodeChatState(createEmptyChatState())]);
    $sessionId = (int) $pdo->lastInsertId();
    $pdo->commit();

    chatSessionResponse(200, [
        'success' => true,
        'session_id' => $sessionId,
        'current_step' => 'position',
        'chat_state' => createEmptyChatState(),
    ]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Chat session reset failed: ' . $exception->getMessage());
    chatSessionResponse(500, [
        'success' => false,
        'message' => 'Không thể tạo cuộc trò chuyện mới. Vui lòng thử lại sau.',
    ]);
}

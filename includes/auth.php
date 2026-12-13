<?php

require_once __DIR__ . '/db.php';

function isLoggedIn(): bool
{
    static $checkedUserId = null;
    static $sessionIsValid = false;

    if (!isset($_SESSION['user_id']) || filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) === false) {
        return false;
    }

    $userId = (int) $_SESSION['user_id'];
    if ($checkedUserId === $userId) {
        return $sessionIsValid;
    }
    $checkedUserId = $userId;

    if (!isset($_SESSION['session_version'])) {
        $sessionIsValid = false;
    } else {
        global $pdo;
        $statement = $pdo->prepare('SELECT session_version FROM users WHERE id = ? LIMIT 1');
        $statement->execute([$userId]);
        $user = $statement->fetch();
        $sessionIsValid = $user !== false
            && (int) $user['session_version'] === (int) $_SESSION['session_version'];
    }

    if (!$sessionIsValid) {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    return $sessionIsValid;
}

function setFlashMessage(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type' => in_array($type, ['success', 'error', 'info'], true) ? $type : 'info',
        'message' => $message,
    ];
}

function getFlashMessage(): ?array
{
    if (empty($_SESSION['flash_message']) || !is_array($_SESSION['flash_message'])) {
        return null;
    }

    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
    return $flash;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlashMessage('info', 'Vui lòng đăng nhập để truy cập trang này.');
        $requestedPage = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
        header('Location: login.php?next=' . rawurlencode($requestedPage));
        exit;
    }
}

function requireApiLogin(bool $jsonResponse = true): void
{
    if (isLoggedIn()) {
        return;
    }

    if ($jsonResponse) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    setFlashMessage('info', 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
    header('Location: ../public/login.php?next=dashboard.php');
    exit;
}

function getCurrentUserId(): ?int
{
    if (!isLoggedIn()) {
        return null;
    }

    return (int) $_SESSION['user_id'];
}

function redirectAuthenticatedUser(): void
{
    if (isLoggedIn()) {
        header('Location: dashboard.php');
        exit;
    }
}
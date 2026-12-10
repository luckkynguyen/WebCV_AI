<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/password-reset-mailer.php';

$email = '';
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Vui lòng nhập địa chỉ email hợp lệ.';
    } elseif (!isPasswordResetMailConfigured()) {
        $message = 'Chức năng đặt lại mật khẩu chưa được cấu hình dịch vụ gửi email. Vui lòng liên hệ quản trị viên.';
    } else {
        $message = 'Nếu email đã được đăng ký, hướng dẫn đặt lại mật khẩu sẽ được gửi. Nếu chưa nhận được email, hãy thử lại sau.';

        try {
            $userStatement = $pdo->prepare('SELECT id, full_name, email FROM users WHERE email = ? LIMIT 1');
            $userStatement->execute([$email]);
            $user = $userStatement->fetch();

            if ($user) {
                $pdo->beginTransaction();

                $lockStatement = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
                $lockStatement->execute([(int) $user['id']]);

                $recentRequest = $pdo->prepare(
                    'SELECT user_id FROM password_reset_tokens
                     WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                     LIMIT 1'
                );
                $recentRequest->execute([(int) $user['id']]);

                if (!$recentRequest->fetch()) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);

                    $saveToken = $pdo->prepare(
                        'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))
                         ON DUPLICATE KEY UPDATE
                            token_hash = VALUES(token_hash),
                            created_at = CURRENT_TIMESTAMP,
                            expires_at = VALUES(expires_at)'
                    );
                    $saveToken->execute([(int) $user['id'], $tokenHash]);
                    $pdo->commit();

                    $resetUrl = rtrim(APP_BASE_URL, '/')
                        . '/reset-password.php?token='
                        . rawurlencode($token);

                    sendPasswordResetEmail($user['email'], (string) $user['full_name'], $resetUrl);
                } else {
                    $pdo->commit();
                }
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Password reset request failed: ' . $exception->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên mật khẩu - CVAI</title>
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="css/app-consistent.css">
    <link rel="stylesheet" href="css/global-font-fix.css?v=2">
</head>
<body>
    <header class="header">
        <a href="home.html" class="logo">CV<span>AI</span></a>
        <a href="login.php" class="back-home">Quay lại <b>đăng nhập</b></a>
    </header>
    <main class="auth-container">
        <section class="auth-box">
            <div class="form-header">
                <h2>Quên mật khẩu?</h2>
                <p>Nhập email tài khoản để nhận liên kết đặt lại mật khẩu.</p>
            </div>
            <?php if ($message !== null): ?>
                <p class="form-error" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($error !== null): ?>
                <p class="form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <form method="post" action="forgot-password.php">
                <div class="input-group">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <button type="submit" class="auth-button">Gửi liên kết đặt lại mật khẩu <span>→</span></button>
            </form>
            <p class="switch-form"><a href="login.php">Quay lại đăng nhập</a></p>
        </section>
    </main>
</body>
</html>

<?php

require_once __DIR__ . '/../includes/db.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$error = null;
$success = false;
$tokenIsValid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!$tokenIsValid) {
        $error = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.';
    } elseif (mb_strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirmation) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        try {
            $pdo->beginTransaction();

            $tokenStatement = $pdo->prepare(
                'SELECT user_id FROM password_reset_tokens
                 WHERE token_hash = ? AND expires_at > NOW()
                 LIMIT 1 FOR UPDATE'
            );
            $tokenStatement->execute([hash('sha256', $token)]);
            $resetToken = $tokenStatement->fetch();

            if (!$resetToken) {
                $pdo->rollBack();
                $tokenIsValid = false;
                $error = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.';
            } else {
                $updateUser = $pdo->prepare(
                    'UPDATE users
                     SET password = ?, session_version = session_version + 1
                     WHERE id = ?'
                );
                $updateUser->execute([
                    password_hash($password, PASSWORD_DEFAULT),
                    (int) $resetToken['user_id'],
                ]);

                $deleteTokens = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
                $deleteTokens->execute([(int) $resetToken['user_id']]);
                $pdo->commit();

                $_SESSION = [];
                session_regenerate_id(true);
                $success = true;
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Password reset failed: ' . $exception->getMessage());
            $error = 'Không thể đổi mật khẩu lúc này. Vui lòng thử lại sau.';
        }
    }
} elseif ($tokenIsValid) {
    $tokenStatement = $pdo->prepare(
        'SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND expires_at > NOW() LIMIT 1'
    );
    $tokenStatement->execute([hash('sha256', $token)]);
    $tokenIsValid = (bool) $tokenStatement->fetch();
}

if (!$tokenIsValid && !$success && $error === null) {
    $error = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu - CVAI</title>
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
                <h2>Đặt lại mật khẩu</h2>
                <p>Chọn mật khẩu mới cho tài khoản của bạn.</p>
            </div>
            <?php if ($success): ?>
                <p class="notice notice-success" role="status">Mật khẩu đã được cập nhật. Vui lòng đăng nhập lại trên các thiết bị.</p>
                <p class="switch-form"><a href="login.php">Đăng nhập</a></p>
            <?php else: ?>
                <?php if ($error !== null): ?>
                    <p class="form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if ($tokenIsValid): ?>
                    <form method="post" action="reset-password.php">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="input-group">
                            <label for="password">Mật khẩu mới</label>
                            <input id="password" name="password" type="password" minlength="6" required>
                        </div>
                        <div class="input-group">
                            <label for="password_confirmation">Nhập lại mật khẩu</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" minlength="6" required>
                        </div>
                        <button type="submit" class="auth-button">Cập nhật mật khẩu <span>→</span></button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>

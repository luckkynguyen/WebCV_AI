<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function isPasswordResetMailConfigured(): bool
{
    $requiredSettings = [
        'APP_BASE_URL',
        'SMTP_HOST',
        'SMTP_PORT',
        'SMTP_USERNAME',
        'SMTP_PASSWORD',
        'SMTP_ENCRYPTION',
        'SMTP_FROM_EMAIL',
        'SMTP_FROM_NAME',
    ];

    foreach ($requiredSettings as $setting) {
        if (!defined($setting) || trim((string) constant($setting)) === '') {
            return false;
        }
    }

    return filter_var(SMTP_FROM_EMAIL, FILTER_VALIDATE_EMAIL) !== false
        && in_array(SMTP_ENCRYPTION, ['tls', 'ssl'], true)
        && (int) SMTP_PORT > 0;
}

function sendPasswordResetEmail(string $email, string $fullName, string $resetUrl): bool
{
    require_once __DIR__ . '/../vendor/autoload.php';

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->Port = (int) SMTP_PORT;
        $mail->SMTPSecure = SMTP_ENCRYPTION === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($email, $fullName);
        $mail->isHTML(true);
        $mail->Subject = 'Đặt lại mật khẩu CVAI';

        $safeName = htmlspecialchars($fullName !== '' ? $fullName : 'bạn', ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
        $mail->Body = '<p>Xin chào ' . $safeName . ',</p>'
            . '<p>Hãy dùng liên kết sau để đặt lại mật khẩu. Liên kết có hiệu lực trong 30 phút và chỉ dùng một lần.</p>'
            . '<p><a href="' . $safeUrl . '">Đặt lại mật khẩu</a></p>'
            . '<p>Nếu bạn không yêu cầu thay đổi mật khẩu, hãy bỏ qua email này.</p>';
        $mail->AltBody = "Đặt lại mật khẩu CVAI bằng liên kết sau (có hiệu lực 30 phút):\n"
            . $resetUrl
            . "\nNếu bạn không yêu cầu thay đổi mật khẩu, hãy bỏ qua email này.";
        $mail->send();

        return true;
    } catch (Exception $exception) {
        error_log('Password reset email failed: ' . $mail->ErrorInfo);
        return false;
    }
}

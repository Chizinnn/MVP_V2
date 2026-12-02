<?php
/**
 * Gửi email thật qua SMTP bằng PHPMailer.
 * Nếu chưa cấu hình (includes/mail-config.php không có hoặc enabled = false)
 * thì sendAppEmail() trả về ok = false và controller hiện link demo trên màn hình.
 */

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../vendor/autoload.php';

function getMailConfig(): array
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/mail-config.php';
        $config = is_file($file) ? (array)require $file : [];
    }
    return $config;
}

function isMailEnabled(): bool
{
    $cfg = getMailConfig();
    return !empty($cfg['enabled']) && !empty($cfg['username']) && !empty($cfg['password']);
}

/**
 * Đổi đường dẫn tương đối (vd "login.php?mode=activate...") thành URL tuyệt đối để đặt vào email.
 */
function buildAbsoluteAppUrl(string $relativePath): string
{
    $base = rtrim((string)(getMailConfig()['base_url'] ?? ''), '/');
    if ($base === '') {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $base = ($https ? 'https' : 'http') . '://' . $host . $dir;
    }
    return $base . '/' . ltrim($relativePath, '/');
}

/**
 * @return array{ok: bool, error: string}
 */
function sendAppEmail(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): array
{
    if (!isMailEnabled()) {
        return ['ok' => false, 'error' => 'Email sending is not configured.'];
    }

    $cfg = getMailConfig();
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $cfg['host'] ?? 'smtp.gmail.com';
        $mail->Port       = (int)($cfg['port'] ?? 587);
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['username'];
        $mail->Password   = $cfg['password'];
        $mail->SMTPSecure = ($cfg['encryption'] ?? 'tls') === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout    = 15;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($cfg['from_email'] ?? $cfg['username'], $cfg['from_name'] ?? 'ECAR London');
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $textBody !== '' ? $textBody : trim(strip_tags($htmlBody));

        $mail->send();
        return ['ok' => true, 'error' => ''];
    } catch (MailException $e) {
        error_log('[ECar Mailer] ' . $mail->ErrorInfo);
        return ['ok' => false, 'error' => $mail->ErrorInfo];
    }
}

/**
 * Email kích hoạt tài khoản (US-01a AC4/AC5).
 */
function sendActivationEmail(string $toEmail, string $fullName, string $activationUrl): array
{
    $name = htmlspecialchars($fullName !== '' ? $fullName : 'there');
    $url  = htmlspecialchars($activationUrl);

    $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#0f172a">
  <h2 style="margin:0 0 16px">Activate your ECAR London account</h2>
  <p>Hi {$name},</p>
  <p>Thanks for signing up. Please confirm your email address to activate your account. You need an active account to book a car, use My Bookings and check out.</p>
  <p style="margin:28px 0">
    <a href="{$url}" style="background:#0f172a;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:bold;display:inline-block">Activate my account</a>
  </p>
  <p style="font-size:13px;color:#475569">If the button does not work, copy this link into your browser:<br><a href="{$url}" style="color:#166534;word-break:break-all">{$url}</a></p>
  <p style="font-size:13px;color:#475569">This link can only be used once. If you did not create an account, you can ignore this email.</p>
  <p style="margin-top:24px">ECAR London</p>
</div>
HTML;

    $text = "Hi " . ($fullName !== '' ? $fullName : 'there') . ",\n\n"
        . "Please activate your ECAR London account by opening this link:\n{$activationUrl}\n\n"
        . "This link can only be used once. If you did not create an account, ignore this email.\n";

    return sendAppEmail($toEmail, $fullName, 'Activate your ECAR London account', $html, $text);
}

/**
 * Email đặt lại mật khẩu (US-04 AC2/AC3). Link hết hạn sau $validMinutes phút và chỉ dùng được một lần.
 */
function sendPasswordResetEmail(string $toEmail, string $fullName, string $resetUrl, int $validMinutes = 60): array
{
    $name = htmlspecialchars($fullName !== '' ? $fullName : 'there');
    $url  = htmlspecialchars($resetUrl);

    $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#0f172a">
  <h2 style="margin:0 0 16px">Reset your ECAR London password</h2>
  <p>Hi {$name},</p>
  <p>We received a request to reset the password for your account. Click the button below to choose a new password.</p>
  <p style="margin:28px 0">
    <a href="{$url}" style="background:#0f172a;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:bold;display:inline-block">Reset my password</a>
  </p>
  <p style="font-size:13px;color:#475569">If the button does not work, copy this link into your browser:<br><a href="{$url}" style="color:#166534;word-break:break-all">{$url}</a></p>
  <p style="font-size:13px;color:#475569">This link expires in {$validMinutes} minutes and can only be used once. If you did not request a password reset, you can ignore this email and your password will stay the same.</p>
  <p style="margin-top:24px">ECAR London</p>
</div>
HTML;

    $text = "Hi " . ($fullName !== '' ? $fullName : 'there') . ",\n\n"
        . "Reset your ECAR London password by opening this link:\n{$resetUrl}\n\n"
        . "This link expires in {$validMinutes} minutes and can only be used once. If you did not request a password reset, ignore this email.\n";

    return sendAppEmail($toEmail, $fullName, 'Reset your ECAR London password', $html, $text);
}

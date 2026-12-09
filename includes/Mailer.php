<?php
/**
 * SMTP Email Service (PHPMailer).
 * When unconfigured (missing includes/mail-config.php or enabled = false),
 * sendAppEmail() returns ok = false so controllers can display a demo link fallback.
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
 * Convert an application-relative path into an absolute URL for email links.
 *
 * @param string $relativePath
 * @return string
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
 * Send an account activation email with a single-use verification link.
 *
 * [US-01a AC4/AC5] Account activation email delivery.
 *
 * @param string $toEmail
 * @param string $fullName
 * @param string $activationUrl
 * @return array{ok: bool, error: string}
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
 * Send a password reset email with a single-use expiring link.
 *
 * [US-04 AC2/AC3] Password reset link valid for $validMinutes minutes.
 *
 * @param string $toEmail
 * @param string $fullName
 * @param string $resetUrl
 * @param int    $validMinutes
 * @return array{ok: bool, error: string}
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

/**
 * Send a booking confirmation email with full trip breakdown, payment/Pay-at-Pickup
 * total, and the 24-hour amendment/cancellation policy.
 *
 * [US-18a AC1-AC4] Booking confirmation email content and policy notice.
 *
 * @param array  $booking
 * @param string $toEmail
 * @param string $toName
 * @return array{ok: bool, error: string}
 */
function sendBookingConfirmationEmail(array $booking, string $toEmail, string $toName = ''): array
{
    $ref = htmlspecialchars((string)($booking['ref'] ?? ''));
    $name = htmlspecialchars($toName !== '' ? $toName : 'Customer');
    $serviceTitle = htmlspecialchars((string)($booking['serviceTitle'] ?? ''));
    $pickup = htmlspecialchars((string)($booking['pickup'] ?? ''));
    $dropoff = htmlspecialchars((string)($booking['dropoff'] ?? ''));
    $schedule = htmlspecialchars((string)($booking['schedule'] ?? ''));
    $duration = htmlspecialchars((string)($booking['durationLabel'] ?? 'Standard Rental'));
    $driver = htmlspecialchars((string)($booking['driverName'] ?? ''));
    $paymentMethod = htmlspecialchars((string)($booking['paymentMethod'] ?? 'VISA'));
    $total = number_format((float)($booking['totalPayable'] ?? 0), 2);
    $isCallCentre = in_array($booking['paymentMethod'] ?? '', ['Pay to Driver', 'Pay at Pickup'], true);
    $amountLabel = $isCallCentre ? 'Total Due (Pay at Pickup)' : 'Total Paid (incl. VAT)';

    // [US-12b AC2] [US-18a AC3] Include passenger count for Call Centre bookings when recorded
    $passengerCount = (int)($booking['passengers'] ?? 0);
    $passengersLineHtml = $passengerCount > 0
        ? '<tr><td style="padding:6px 0;color:#475569">Passengers</td><td style="padding:6px 0;text-align:right;font-weight:bold">' . $passengerCount . '</td></tr>'
        : '';
    $passengersLineText = $passengerCount > 0 ? "Passengers: {$passengerCount}\n" : '';

    $addonsLinesHtml = '';
    $addonsLinesText = '';
    if (!empty($booking['addons']) && is_array($booking['addons'])) {
        $items = [];
        $textItems = [];
        foreach ($booking['addons'] as $a) {
            $lbl = (string)($a['label'] ?? '');
            $qty = (int)($a['quantity'] ?? 1);
            $price = number_format((float)($a['total_price'] ?? 0), 2);
            if ($lbl !== '') {
                $items[] = htmlspecialchars($lbl . ($qty > 1 ? " (x{$qty})" : '') . " — £{$price}");
                $textItems[] = $lbl . ($qty > 1 ? " (x{$qty})" : '') . " (£{$price})";
            }
        }
        if ($items) {
            $addonsLinesHtml = '<tr><td style="padding:6px 0;color:#475569">Add-ons</td><td style="padding:6px 0;text-align:right;font-weight:bold">' . implode('<br>', $items) . '</td></tr>';
            $addonsLinesText = 'Add-ons: ' . implode(', ', $textItems) . "\n";
        }
    }

    $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:600px;margin:0 auto;padding:24px;color:#0f172a;border:1px solid #e2e8f0;border-radius:12px">
  <h2 style="margin:0 0 8px;color:#065f46">Booking Confirmed — {$ref}</h2>
  <p style="margin:0 0 18px;color:#475569">Hi {$name}, thank you for booking with ECAR London. Your reservation details are below:</p>
  <table style="width:100%;border-collapse:collapse;font-size:14px">
    <tr><td style="padding:6px 0;color:#475569">Booking ID</td><td style="padding:6px 0;text-align:right;font-weight:bold">{$ref}</td></tr>
    <tr><td style="padding:6px 0;color:#475569">Vehicle &amp; Service</td><td style="padding:6px 0;text-align:right;font-weight:bold">{$serviceTitle}</td></tr>
    <tr><td style="padding:6px 0;color:#475569">Pick-up</td><td style="padding:6px 0;text-align:right;font-weight:bold">{$pickup}</td></tr>
    <tr><td style="padding:6px 0;color:#475569">Drop-off / Return</td><td style="padding:6px 0;text-align:right;font-weight:bold">{$dropoff}</td></tr>
    <tr><td style="padding:6px 0;color:#475569">Schedule</td><td style="padding:6px 0;text-align:right;font-weight:bold">{$schedule} ({$duration})</td></tr>
    <tr><td style="padding:6px 0;color:#475569">Driver / Allocation</td><td style="padding:6px 0;text-align:right;font-weight:bold">{$driver}</td></tr>
    {$passengersLineHtml}
    {$addonsLinesHtml}
    <tr><td style="padding:6px 0;color:#475569">Payment Method</td><td style="padding:6px 0;text-align:right;font-weight:bold">{$paymentMethod}</td></tr>
    <tr style="border-top:1px solid #cbd5e1"><td style="padding:10px 0;font-weight:bold">{$amountLabel}</td><td style="padding:10px 0;text-align:right;font-weight:bold;font-size:16px;color:#065f46">£{$total}</td></tr>
  </table>
  <div style="margin-top:18px;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;color:#334155">
    <strong>24-Hour Amendment &amp; Cancellation Policy:</strong> You can amend or cancel your booking online free of charge up to 24 hours before your scheduled pick-up time. Within 24 hours of pick-up, please contact our Call Centre for assistance.
  </div>
  <p style="margin-top:18px;font-size:12px;color:#64748b">ECAR London · Executive Private Hire</p>
</div>
HTML;

    $text = "Booking Confirmed - {$booking['ref']}\n"
        . "Vehicle & Service: {$booking['serviceTitle']}\n"
        . "Pick-up: {$booking['pickup']}\n"
        . "Drop-off: {$booking['dropoff']}\n"
        . "Schedule: {$booking['schedule']} ({$booking['durationLabel']})\n"
        . "Driver: {$booking['driverName']}\n"
        . $passengersLineText
        . $addonsLinesText
        . "Payment Method: {$booking['paymentMethod']}\n"
        . "{$amountLabel}: £{$total}\n\n"
        . "24-Hour Amendment & Cancellation Policy: Free online amendment or cancellation is available up to 24 hours before pick-up.\n";

    return sendAppEmail($toEmail, $toName, "ECAR Booking Confirmation ({$booking['ref']})", $html, $text);
}

/**
 * Send login credentials and temporary password to a customer registered by Call Centre.
 *
 * [US-24b AC5/AC6] Welcome email requiring password change on first sign-in.
 *
 * @param string $toEmail
 * @param string $fullName
 * @param string $defaultPassword
 * @param string $loginUrl
 * @return array{ok: bool, error: string}
 */
function sendCallCentreWelcomeEmail(string $toEmail, string $fullName, string $defaultPassword, string $loginUrl): array
{
    $name  = htmlspecialchars($fullName !== '' ? $fullName : 'there');
    $email = htmlspecialchars($toEmail);
    $pwd   = htmlspecialchars($defaultPassword);
    $url   = htmlspecialchars($loginUrl);

    $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#0f172a">
  <h2 style="margin:0 0 16px">Your ECAR London account is ready</h2>
  <p>Hi {$name},</p>
  <p>Our Call Centre team has created an ECAR London account for you. You can use the details below to sign in to our website and manage your bookings.</p>
  <table style="width:100%;border-collapse:collapse;font-size:14px;margin:18px 0;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px">
    <tr><td style="padding:10px 14px;color:#475569">Login email</td><td style="padding:10px 14px;font-weight:bold">{$email}</td></tr>
    <tr><td style="padding:10px 14px;color:#475569">Default password</td><td style="padding:10px 14px;font-weight:bold;font-family:monospace;font-size:15px">{$pwd}</td></tr>
  </table>
  <p style="margin:24px 0">
    <a href="{$url}" style="background:#0f172a;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:bold;display:inline-block">Sign in to ECAR London</a>
  </p>
  <p style="font-size:13px;color:#475569"><strong>Important:</strong> when you sign in for the first time, you will be asked to change this default password to a new password (at least 8 characters, including 1 uppercase letter, 1 number and 1 special character).</p>
  <p style="font-size:13px;color:#475569">If you did not contact ECAR London, please call our Call Centre.</p>
  <p style="margin-top:24px">ECAR London</p>
</div>
HTML;

    $text = "Hi " . ($fullName !== '' ? $fullName : 'there') . ",\n\n"
        . "Our Call Centre team has created an ECAR London account for you.\n\n"
        . "Login email: {$toEmail}\n"
        . "Default password: {$defaultPassword}\n"
        . "Sign in: {$loginUrl}\n\n"
        . "When you sign in for the first time, you must change this default password.\n";

    return sendAppEmail($toEmail, $fullName, 'Your ECAR London account is ready', $html, $text);
}

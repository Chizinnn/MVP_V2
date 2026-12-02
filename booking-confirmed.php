<?php
/**
 * Controller: Booking Confirmed & Online Receipt (US-19)
 * Route: /booking-confirmed.php?ref=...
 */

session_start();

require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';
require_once __DIR__ . '/includes/ReceiptPdf.php';
require_once __DIR__ . '/includes/Mailer.php';

sendNoCacheHeaders();

$isCallCentreMode = !empty($_SESSION['staff']) && ($_SESSION['staff']['role'] ?? '') === 'staff' && !empty($_SESSION['acting_customer']);
$bookingOwner = $isCallCentreMode ? $_SESSION['acting_customer'] : ($_SESSION['user'] ?? null);

if (empty($bookingOwner)) {
    header('Location: login.php?redirect=' . urlencode('activities.php'));
    exit;
}

$pdo = getDbConnection();
$userId = (int)($bookingOwner['id'] ?? 0);
$userEmail = trim($bookingOwner['email'] ?? '');
$ref = trim($_GET['ref'] ?? '');

$booking = $ref !== '' ? findBookingByRef($pdo, $ref) : null;

// Kiểm tra đơn có tồn tại, đúng chủ sở hữu và đã CONFIRMED chưa
if (
    !$booking ||
    ((int)$booking['user_id'] !== $userId && $booking['user_email'] !== $userEmail) ||
    $booking['status'] !== 'CONFIRMED'
) {
    header('Location: ' . ($isCallCentreMode ? 'call-centre.php' : 'activities.php'));
    exit;
}

$recipientEmail = $booking['user_email'] !== '' ? $booking['user_email'] : $userEmail;

// Lấy thông tin khách hàng cho Online Receipt (US-19 AC3)
$dbCustomer = findUserById($pdo, (int)$booking['user_id']);
$customerDetails = [
    'name' => trim((string)($dbCustomer['full_name'] ?? ($bookingOwner['full_name'] ?? ($bookingOwner['name'] ?? 'Valued Customer')))),
    'email' => trim((string)($dbCustomer['email'] ?? $recipientEmail)),
    'phone' => trim((string)($dbCustomer['phone'] ?? ($bookingOwner['phone'] ?? ''))),
];

// Xử lý bấm nút Resend Confirmation Email (POST + PRG để F5 không tự gửi lại - US-18a AC6)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'resend_email') {
    $mailRes = sendBookingConfirmationEmail($booking, $recipientEmail, $customerDetails['name']);
    $_SESSION['booking_email_status'][$booking['ref']] = [
        'sent' => !empty($mailRes['ok']),
        'error' => (string)($mailRes['error'] ?? ''),
        'sent_at' => time(),
    ];
    if (!empty($mailRes['ok'])) {
        $_SESSION['resend_email_notice'] = 'Confirmation email has been resent to ' . $recipientEmail . '.';
    } else {
        $_SESSION['resend_email_notice'] = 'If you did not receive the email, please click resend or contact us.';
        $_SESSION['resend_email_failed'] = true;
    }
    header('Location: booking-confirmed.php?ref=' . urlencode($booking['ref']));
    exit;
}

$resendEmailNotice = $_SESSION['resend_email_notice'] ?? '';
$resendEmailFailed = !empty($_SESSION['resend_email_failed']);
unset($_SESSION['resend_email_notice'], $_SESSION['resend_email_failed']);
$emailStatus = $_SESSION['booking_email_status'][$booking['ref']] ?? ['sent' => true, 'error' => '', 'sent_at' => time()];

// Tính lại chi tiết hóa đơn (Online: -15% rồi +20% VAT; Call Centre: Standard Gross Tariff +20% VAT)
$totalPaid = (float)($booking['totalPayable'] ?? 0);
$isPhoneBooking = in_array($booking['paymentMethod'] ?? '', ['Pay to Driver', 'Pay at Pickup'], true);
if ($isPhoneBooking) {
    $subtotal = round($totalPaid / 1.20, 2);
    $discount = 0.0;
    $vat = round($totalPaid - $subtotal, 2);
} else {
    $subtotal = round($totalPaid / 1.02, 2);
    $discount = round($subtotal * 0.15, 2);
    $afterDiscount = round($subtotal - $discount, 2);
    $vat = round($totalPaid - $afterDiscount, 2);
}

$addons = is_array($booking['addons'] ?? null) ? $booking['addons'] : [];
$addonsTotal = 0.0;
foreach ($addons as $addonItem) {
    $addonsTotal += (float)($addonItem['total_price'] ?? 0);
}
$addonsTotal = round($addonsTotal, 2);
$baseFare = max(0.0, round($subtotal - $addonsTotal, 2));

// Nếu bấm "Download Receipt" -> xuất file PDF khổ A4 tên ECar_ReceiptID.pdf (US-19 AC4)
if (!empty($_GET['download'])) {
    $receiptId = $booking['receiptId'] ?? ('RCP-' . $booking['ref']);
    $safeReceiptId = preg_replace('/[^A-Za-z0-9_-]/', '', $receiptId);

    $pdfBytes = generateReceiptPdfA4([
        'receiptId' => $receiptId,
        'ref' => $booking['ref'],
        'createdAt' => $booking['createdAt'],
        'customerName' => $customerDetails['name'],
        'customerEmail' => $customerDetails['email'],
        'customerPhone' => $customerDetails['phone'],
        'serviceTitle' => $booking['serviceTitle'],
        'pickup' => $booking['pickup'],
        'dropoff' => $booking['dropoff'],
        'schedule' => $booking['schedule'],
        'durationLabel' => $booking['durationLabel'],
        'driverName' => $booking['driverName'],
        'paymentMethod' => $booking['paymentMethod'],
        'baseFare' => $baseFare,
        'addons' => $addons,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'vat' => $vat,
        'totalPaid' => $totalPaid,
    ]);

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="ECar_' . $safeReceiptId . '.pdf"');
    header('Content-Length: ' . strlen($pdfBytes));
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo $pdfBytes;
    exit;
}

include __DIR__ . '/templates/booking-confirmed.html.php';

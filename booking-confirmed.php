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

// [US-19 AC2] Only the owner of a CONFIRMED booking may view or download the receipt.
if (
    !$booking ||
    ((int)$booking['user_id'] !== $userId && $booking['user_email'] !== $userEmail) ||
    $booking['status'] !== 'CONFIRMED'
) {
    header('Location: ' . ($isCallCentreMode ? 'call-centre.php' : 'activities.php'));
    exit;
}

$recipientEmail = $booking['user_email'] !== '' ? $booking['user_email'] : $userEmail;

// [US-19 AC3] Fetch customer details for the Online Receipt.
$dbCustomer = findUserById($pdo, (int)$booking['user_id']);
$customerDetails = [
    'name' => trim((string)($dbCustomer['full_name'] ?? ($bookingOwner['full_name'] ?? ($bookingOwner['name'] ?? 'Valued Customer')))),
    'email' => trim((string)($dbCustomer['email'] ?? $recipientEmail)),
    'phone' => trim((string)($dbCustomer['phone'] ?? ($bookingOwner['phone'] ?? ''))),
];

// [US-18a AC5/AC6] Handle Resend Confirmation Email using PRG so refreshing does not re-send.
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

// [US-19 AC3/AC5] Recompute itemized receipt breakdown from stored booking data and channel.
// Online: -15% discount then +20% VAT; Call Centre: Standard Gross Tariff +20% VAT.
$receiptBreakdown = buildReceiptBreakdown($booking, findVehicleWithDriverById($pdo, (string)$booking['car_id']));
$totalPaid = $receiptBreakdown['totalPaid'];
$subtotal = $receiptBreakdown['subtotal'];
$discount = $receiptBreakdown['discount'];
$vat = $receiptBreakdown['vat'];
$addons = $receiptBreakdown['addons'];
$addonsTotal = $receiptBreakdown['addonsTotal'];
$baseFare = $receiptBreakdown['baseFare'];

// [US-19 AC4] Stream A4 PDF receipt named ECar_<ReceiptID>.pdf when requested.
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
        'isOnline' => $receiptBreakdown['isOnline'],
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

<?php
/**
 * Controller: Booking Confirmed & Online Receipt (US-19)
 * Route: /booking-confirmed.php?ref=...
 */

session_start();

require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';

if (empty($_SESSION['user'])) {
    header('Location: login.php?redirect=' . urlencode('activities.php'));
    exit;
}

$pdo = getDbConnection();
$userId = (int)($_SESSION['user']['id'] ?? 0);
$userEmail = trim($_SESSION['user']['email'] ?? '');
$ref = trim($_GET['ref'] ?? '');

$booking = $ref !== '' ? findBookingByRef($pdo, $ref) : null;

// Kiểm tra đơn có tồn tại, đúng chủ sở hữu và đã CONFIRMED chưa
if (
    !$booking ||
    ((int)$booking['user_id'] !== $userId && $booking['user_email'] !== $userEmail) ||
    $booking['status'] !== 'CONFIRMED'
) {
    header('Location: activities.php');
    exit;
}

// Tính lại chi tiết hóa đơn (Subtotal -> giảm 15% Online -> VAT 20% = Total Paid)
$totalPaid = (float)($booking['totalPayable'] ?? 0);
$subtotal = round($totalPaid / 1.02, 2);
$discount = round($subtotal * 0.15, 2);
$afterDiscount = round($subtotal - $discount, 2);
$vat = round($totalPaid - $afterDiscount, 2);

// Nếu bấm "Download Receipt" -> tải về file hóa đơn HTML độc lập
if (!empty($_GET['download'])) {
    $safeRef = preg_replace('/[^A-Za-z0-9_-]/', '', $booking['ref']);
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="ECAR-Receipt-' . $safeRef . '.html"');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Receipt <?= htmlspecialchars($booking['ref']) ?> — ECAR Executive</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f8f6f0; color: #101513; padding: 32px; }
    .box { max-width: 680px; margin: 0 auto; background: #fff; border: 1px solid #d6d3cd; border-radius: 12px; padding: 28px; }
    .head { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e5e7eb; padding-bottom: 16px; margin-bottom: 20px; }
    .ref { font-family: monospace; font-weight: bold; background: #ecfdf5; color: #065f46; padding: 6px 12px; border-radius: 8px; border: 1px solid #a7f3d0; }
    .row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
    .total { font-size: 18px; font-weight: bold; border-bottom: none; padding-top: 14px; }
  </style>
</head>
<body>
  <div class="box">
    <div class="head">
      <div>
        <h1 style="margin:0;font-size:22px;">ECAR EXECUTIVE — OFFICIAL RECEIPT</h1>
        <p style="margin:4px 0 0;color:#475569;font-size:13px;">Issued: <?= htmlspecialchars($booking['createdAt']) ?></p>
      </div>
      <span class="ref">REF: <?= htmlspecialchars($booking['ref']) ?></span>
    </div>
    <div class="row"><span>Service</span><strong><?= htmlspecialchars($booking['serviceTitle']) ?></strong></div>
    <div class="row"><span>Pick-up</span><strong><?= htmlspecialchars($booking['pickup']) ?></strong></div>
    <div class="row"><span>Drop-off</span><strong><?= htmlspecialchars($booking['dropoff']) ?></strong></div>
    <div class="row"><span>Schedule</span><strong><?= htmlspecialchars($booking['schedule']) ?></strong></div>
    <div class="row"><span>Driver</span><strong><?= htmlspecialchars($booking['driverName']) ?></strong></div>
    <div class="row"><span>Payment Method</span><strong><?= htmlspecialchars($booking['paymentMethod']) ?></strong></div>
    <div class="row"><span>Status</span><strong>Paid &amp; Confirmed</strong></div>
    <div class="row"><span>Subtotal</span><span>£<?= number_format($subtotal, 2) ?></span></div>
    <div class="row"><span>15% Online Discount</span><span>-£<?= number_format($discount, 2) ?></span></div>
    <div class="row"><span>VAT (20%)</span><span>£<?= number_format($vat, 2) ?></span></div>
    <div class="row total"><span>Total Paid (INCL. VAT)</span><span>£<?= number_format($totalPaid, 2) ?></span></div>
  </div>
</body>
</html>
    <?php
    exit;
}

include __DIR__ . '/templates/booking-confirmed.html.php';

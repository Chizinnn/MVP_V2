<?php
/**
 * Controller: Executive Activities & Bookings (MySQL + 10-minute Payment Hold)
 * Route: /activities.php
 */

session_start();

require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';
require_once __DIR__ . '/includes/Mailer.php';

sendNoCacheHeaders();

if (empty($_SESSION['user'])) {
    header('Location: login.php?redirect=' . urlencode('activities.php'));
    exit;
}
if ((int)($_SESSION['user']['is_active'] ?? 1) !== 1) {
    header('Location: login.php?mode=activate_sent&redirect=' . urlencode('activities.php'));
    exit;
}

// Tài khoản tạo qua Call Centre phải đổi mật khẩu mặc định trước (US-24b AC6)
if (!empty($_SESSION['user']['must_change_password'])) {
    header('Location: login.php?mode=change_password&redirect=' . urlencode('activities.php'));
    exit;
}

$pdo = getDbConnection();
$userId = (int)($_SESSION['user']['id'] ?? 0);
$userEmail = trim($_SESSION['user']['email'] ?? '');

// Handle Retry Payment Action (Complete a 10-minute locked booking)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'retry_payment') {
    $retryRef = trim($_POST['booking_ref'] ?? '');
    $booking = findBookingByRef($pdo, $retryRef);

    if (!$booking || ((int)$booking['user_id'] !== $userId && $booking['user_email'] !== $userEmail)) {
        header('Location: activities.php?expired=1');
        exit;
    }

    if ($booking['status'] !== 'PENDING_PAYMENT' || (int)$booking['lockedUntilTs'] <= time()) {
        header('Location: activities.php?expired=1&ref=' . urlencode($retryRef));
        exit;
    }

    $isChauffeur = stripos($booking['type'] ?? '', 'Chauffeur') !== false;
    $statusLabel = $isChauffeur ? 'Confirmed & Chauffeur Allocated' : 'Confirmed & Allocated';

    if (completePendingBooking($pdo, $retryRef, (int)$booking['user_id'], $statusLabel)) {
        $confirmedBooking = findBookingByRef($pdo, $retryRef);
        $targetEmail = $confirmedBooking['user_email'] !== '' ? $confirmedBooking['user_email'] : $userEmail;
        if ($confirmedBooking && $targetEmail !== '') {
            $mailRes = sendBookingConfirmationEmail($confirmedBooking, $targetEmail, $_SESSION['user']['full_name'] ?? '');
            $_SESSION['booking_email_status'][$retryRef] = [
                'sent' => !empty($mailRes['ok']),
                'error' => (string)($mailRes['error'] ?? ''),
                'sent_at' => time(),
            ];
        }
        header('Location: booking-confirmed.php?ref=' . urlencode($retryRef));
    } else {
        header('Location: activities.php?expired=1&ref=' . urlencode($retryRef));
    }
    exit;
}

// Handle Cancel Action (US-13) / Release 10-minute hold
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $cancelRef = trim($_POST['booking_ref'] ?? '');
    cancelBookingRecord($pdo, $cancelRef, $userId);
    header('Location: activities.php?cancelled=1');
    exit;
}

// Handle Delete Action (Remove cancelled/expired from history)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $deleteRef = trim($_POST['booking_ref'] ?? '');
    deleteBookingRecord($pdo, $deleteRef, $userId);
    header('Location: activities.php?deleted=1');
    exit;
}

// Load user bookings from MySQL (auto-expires stale >10m locks)
$allUserBookings = getUserBookings($pdo, $userId, $userEmail);

// Lọc danh sách đơn đặt xe theo ô tìm kiếm hoặc tab đang chọn
$filter = $_GET['filter'] ?? 'ALL';
$searchRef = trim($_GET['ref'] ?? '');
$bookings = [];

foreach ($allUserBookings as $item) {
    $st = $item['status'] ?? '';

    // Nếu người dùng gõ mã đơn vào ô tìm kiếm
    if ($searchRef !== '') {
        $maDon = strtoupper($item['ref'] ?? '');
        $tuKhoa = strtoupper($searchRef);
        if (strpos($maDon, $tuKhoa) !== false) {
            $bookings[] = $item;
        }
        continue;
    }

    // Ngược lại, lọc theo từng tab
    if ($filter === 'UPCOMING') {
        if ($st === 'CONFIRMED' || $st === 'PENDING_PAYMENT') {
            $bookings[] = $item;
        }
    } elseif ($filter === 'PENDING') {
        if ($st === 'PENDING_PAYMENT') {
            $bookings[] = $item;
        }
    } elseif ($filter === 'CANCELLED') {
        if ($st === 'CANCELLED' || $st === 'EXPIRED') {
            $bookings[] = $item;
        }
    } elseif ($filter === 'COMPLETED') {
        if ($st === 'COMPLETED') {
            $bookings[] = $item;
        }
    } else {
        // Tab ALL: lấy tất cả
        $bookings[] = $item;
    }
}

$serverNowTs = time();

include __DIR__ . '/templates/activities.html.php';

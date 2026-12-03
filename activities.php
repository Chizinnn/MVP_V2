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

// Handle Retry Payment Action: đưa khách quay lại Step 3 để nhập thẻ / PayPal lại (US-17a, US-17b)
// Không tự xác nhận đơn ở đây – chỉ booking.php mới chốt đơn sau khi thanh toán thành công.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'retry_payment') {
    $retryRef = trim($_POST['booking_ref'] ?? '');
    $booking = findBookingByRef($pdo, $retryRef);

    if (!$booking || (int)$booking['user_id'] !== $userId) {
        header('Location: activities.php?expired=1');
        exit;
    }

    if ($booking['status'] !== 'PENDING_PAYMENT' || (int)$booking['lockedUntilTs'] <= time()) {
        header('Location: activities.php?expired=1&ref=' . urlencode($retryRef));
        exit;
    }

    // Ưu tiên URL Step 3 đã lưu lúc thanh toán lỗi (giữ nguyên dịch vụ, địa điểm, add-on khách đã chọn)
    $resumeUrl = (string)($_SESSION['hold_resume_url'][$retryRef] ?? '');
    if ($resumeUrl === '' || strpos($resumeUrl, 'booking.php?') !== 0) {
        // Dự phòng (vd: phiên đăng nhập mới): dựng lại Step 3 từ dữ liệu đơn
        $pickupTs = strtotime((string)$booking['pickup_at']);
        $returnTs = strtotime((string)$booking['return_at']);
        $isChauffeur = stripos($booking['type'] ?? '', 'Chauffeur') !== false;
        $resumeUrl = 'booking.php?' . http_build_query([
            'step' => 3,
            'service' => $isChauffeur ? 'chauffeur' : 'self_drive',
            'car_id' => $booking['car_id'],
            'pickup' => $booking['pickup'],
            'return_location' => $booking['dropoff'],
            'pickup_date' => $pickupTs ? date('Y-m-d', $pickupTs) : '',
            'pickup_time' => $pickupTs ? date('H:i', $pickupTs) : '',
            'return_date' => $returnTs ? date('Y-m-d', $returnTs) : '',
            'return_time' => $returnTs ? date('H:i', $returnTs) : '',
            'payment_failed' => 'declined',
            'hold_ref' => $retryRef,
        ]);
    }

    header('Location: ' . $resumeUrl);
    exit;
}

// Handle Cancel Action (US-13) / Release 10-minute hold
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $cancelRef = trim($_POST['booking_ref'] ?? '');
    // Luật 24h được kiểm tra lại ở server ngay lúc xác nhận hủy (US-21 AC1/AC2)
    $cancelled = cancelBookingRecord($pdo, $cancelRef, $userId);
    header('Location: activities.php?' . ($cancelled ? 'cancelled=1' : 'cancel_error=1'));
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
        // Đơn đã qua giờ nhận xe không còn hiển thị ở Upcoming (US-21)
        if (($st === 'CONFIRMED' || $st === 'PENDING_PAYMENT') && !isBookingPickupPassed($item)) {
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

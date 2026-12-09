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

// [US-02 AC3/AC6] Block unauthenticated or unactivated users from accessing My Bookings.
if (empty($_SESSION['user'])) {
    header('Location: login.php?redirect=' . urlencode('activities.php'));
    exit;
}
if ((int)($_SESSION['user']['is_active'] ?? 1) !== 1) {
    header('Location: login.php?mode=activate_sent&redirect=' . urlencode('activities.php'));
    exit;
}

// [US-24b AC6] Customers created via Call Centre must change their default password first.
if (!empty($_SESSION['user']['must_change_password'])) {
    header('Location: login.php?mode=change_password&redirect=' . urlencode('activities.php'));
    exit;
}

$pdo = getDbConnection();
$userId = (int)($_SESSION['user']['id'] ?? 0);
$userEmail = trim($_SESSION['user']['email'] ?? '');

// [US-11a AC5] [US-17a AC2] [US-17b AC4] Retry payment on Step 3 for an active 10-minute PENDING_PAYMENT hold.
// Never confirm the booking here; only booking.php finalizes confirmation after payment succeeds.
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

    // Prefer the Step 3 resume URL saved when payment failed (preserves service, locations, and add-ons).
    $resumeUrl = (string)($_SESSION['hold_resume_url'][$retryRef] ?? '');
    if ($resumeUrl === '' || strpos($resumeUrl, 'booking.php?') !== 0) {
        // Fallback (e.g. fresh login session): reconstruct Step 3 URL from the booking record.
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

// [US-13] [US-21 AC1/AC2] Self-cancel a booking online (24-hour rule enforced server-side) or release a 10-minute hold.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $cancelRef = trim($_POST['booking_ref'] ?? '');
    // Re-verify the 24-hour cancellation rule server-side at confirmation time.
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

// Filter bookings by search reference or active status tab.
$filter = $_GET['filter'] ?? 'ALL';
$searchRef = trim($_GET['ref'] ?? '');
$bookings = [];

foreach ($allUserBookings as $item) {
    $st = $item['status'] ?? '';

    // Match by booking reference when a search query is provided.
    if ($searchRef !== '') {
        $maDon = strtoupper($item['ref'] ?? '');
        $tuKhoa = strtoupper($searchRef);
        if (strpos($maDon, $tuKhoa) !== false) {
            $bookings[] = $item;
        }
        continue;
    }

    // Otherwise filter by the selected status tab.
    if ($filter === 'UPCOMING') {
        // [US-21] Bookings past their pick-up time are no longer shown under Upcoming.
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
        // 'all' tab: include all bookings.
        $bookings[] = $item;
    }
}

$serverNowTs = time();

include __DIR__ . '/templates/activities.html.php';

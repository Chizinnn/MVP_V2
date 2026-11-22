<?php
/**
 * Controller: Executive Activities & Bookings
 * Route: /activities.php
 */

session_start();

// Initialize sample bookings if empty
if (!isset($_SESSION['bookings'])) {
    $_SESSION['bookings'] = [
        [
            'ref' => 'PHC-98214',
            'type' => 'Executive Chauffeur Drive',
            'serviceTitle' => 'Airport Meet & Greet (Heathrow T2)',
            'pickup' => 'Heathrow Airport Terminal 2 (Gate 3)',
            'dropoff' => 'The Savoy Hotel, Strand, London WC2R 0EZ',
            'schedule' => date('d/m/Y') . ' at 14:30',
            'vehicleType' => 'Executive Saloon (Mercedes E-Class)',
            'driverName' => 'Mr. David Miller',
            'driverVehicle' => 'Mercedes E-Class · LD26 ECV',
            'totalPayable' => 80.75,
            'status' => 'CONFIRMED',
            'statusLabel' => 'Confirmed & Chauffeur Allocated',
            'createdAt' => date('d/m/Y 10:15')
        ]
    ];
}

// Handle Cancel Action (US-13)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $cancelRef = trim($_POST['booking_ref'] ?? '');
    foreach ($_SESSION['bookings'] as &$b) {
        if ($b['ref'] === $cancelRef) {
            $b['status'] = 'CANCELLED';
            $b['statusLabel'] = 'Booking Cancelled (Refunded)';
            break;
        }
    }
    unset($b);
    header('Location: activities.php?cancelled=1');
    exit;
}

// Handle Delete Action (Remove from history)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $deleteRef = trim($_POST['booking_ref'] ?? '');
    foreach ($_SESSION['bookings'] as $index => $b) {
        if (($b['ref'] ?? '') === $deleteRef) {
            unset($_SESSION['bookings'][$index]);
            break;
        }
    }
    $_SESSION['bookings'] = array_values($_SESSION['bookings']);
    header('Location: activities.php?deleted=1');
    exit;
}

// Filter bookings
$filter = $_GET['filter'] ?? 'ALL';
$searchRef = trim($_GET['ref'] ?? '');

$bookings = $_SESSION['bookings'];

if (!empty($searchRef)) {
    $searchUpper = strtoupper($searchRef);
    $bookings = array_filter($bookings, function ($b) use ($searchUpper) {
        return strpos(strtoupper($b['ref'] ?? ''), $searchUpper) !== false;
    });
} elseif ($filter === 'UPCOMING') {
    $bookings = array_filter($bookings, function ($b) {
        return ($b['status'] ?? '') === 'CONFIRMED';
    });
} elseif ($filter === 'CANCELLED') {
    $bookings = array_filter($bookings, function ($b) {
        return ($b['status'] ?? '') === 'CANCELLED';
    });
} elseif ($filter === 'COMPLETED') {
    $bookings = array_filter($bookings, function ($b) {
        return ($b['status'] ?? '') === 'COMPLETED';
    });
}

include __DIR__ . '/templates/activities.html.php';

<?php
/**
 * Controller: Why ECAR Page
 * Route: /why-ecar.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';

$activeWhyUser = !empty($_SESSION['acting_customer']) ? $_SESSION['acting_customer'] : ($_SESSION['user'] ?? null);
$isUnder17 = isCustomerUnder17($activeWhyUser);

$bookingCount = 0;
if (!empty($_SESSION['user'])) {
    try {
        $pdo = getDbConnection();
        $userId = (int)($_SESSION['user']['id'] ?? 0);
        $userEmail = trim($_SESSION['user']['email'] ?? '');
        $bookingCount = count(getUserBookings($pdo, $userId, $userEmail));
    } catch (PDOException $e) {
        $bookingCount = 0;
    }
}

include __DIR__ . '/templates/why-ecar.html.php';

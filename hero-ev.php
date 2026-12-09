<?php
/**
 * Controller: Main Portal (Self-Drive Rental & Chauffeur Drive)
 * Route: /hero-ev.php (and /index.php)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/vehicles.php';
require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';

// [US-09a AC1] Under-17 customers are restricted from Hire without Driver and may only use Chauffeur.
$activeHomeUser = !empty($_SESSION['acting_customer']) ? $_SESSION['acting_customer'] : ($_SESSION['user'] ?? null);
$isUnder17 = isCustomerUnder17($activeHomeUser);

$activeService = $_GET['service'] ?? ($isUnder17 ? 'chauffeur' : 'self_drive');
if (!in_array($activeService, ['self_drive', 'chauffeur'], true)) {
    $activeService = 'self_drive';
}
if ($isUnder17 && $activeService === 'self_drive') {
    $activeService = 'chauffeur';
}

$chauffeurTab = $_GET['tab'] ?? 'airport';
if (!in_array($chauffeurTab, ['airport', 'hotel', 'daily', 'long_journey'], true)) {
    $chauffeurTab = 'airport';
}

$defaultTimes = getDefaultRentalTimestamps();
$defaultPickupTs = $defaultTimes['pickup'];
$defaultReturnTs = $defaultTimes['return'];

$pickupDate = trim($_GET['pickup_date'] ?? date('Y-m-d', $defaultPickupTs));
$pickupTime = trim($_GET['pickup_time'] ?? date('H:i', $defaultPickupTs));
$returnDate = trim($_GET['return_date'] ?? date('Y-m-d', $defaultReturnTs));
$returnTime = trim($_GET['return_time'] ?? date('H:i', $defaultReturnTs));
$carSize = trim($_GET['car_size'] ?? 'all');

$schedule = parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime);
if (!$schedule['valid']) {
    $pickupDate = date('Y-m-d', $defaultPickupTs);
    $pickupTime = date('H:i', $defaultPickupTs);
    $returnDate = date('Y-m-d', $defaultReturnTs);
    $returnTime = date('H:i', $defaultReturnTs);
    $schedule = parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime);
}

$existingBookings = [];
$bookingCount = 0;
try {
    $pdo = getDbConnection();
    $dbVehicles = getVehiclesFromDb($pdo, 'all');
    if (!empty($dbVehicles)) {
        $vehicles = $dbVehicles;
    }
    $existingBookings = getBookingsForAvailability($pdo);
    if (!empty($_SESSION['user'])) {
        $userId = (int)($_SESSION['user']['id'] ?? 0);
        $userEmail = trim($_SESSION['user']['email'] ?? '');
        $bookingCount = count(getUserBookings($pdo, $userId, $userEmail));
    }
} catch (PDOException $e) {
    $existingBookings = [];
    $bookingCount = 0;
}

$allAvailableSelfDrive = getAvailableVehicles(
    $vehicles,
    $schedule['pickupTimestamp'],
    $schedule['returnTimestamp'],
    $existingBookings,
    $carSize,
    'self_drive'
);

$allAvailableChauffeur = getAvailableVehicles(
    $vehicles,
    $schedule['pickupTimestamp'],
    $schedule['returnTimestamp'],
    $existingBookings,
    $carSize,
    'chauffeur'
);

$homeScheduleQueryParams = http_build_query([
    'pickup_date' => $pickupDate,
    'pickup_time' => $pickupTime,
    'return_date' => $returnDate,
    'return_time' => $returnTime,
    'car_size' => $carSize,
]);

/**
 * Pick up to $limit available vehicles, prioritizing IDs in $preferredIds first.
 *
 * @param array $allAvailable
 * @param array $preferredIds
 * @param int   $limit
 * @return array
 */
function pickAvailableCars($allAvailable, $preferredIds, $limit)
{
    $result = [];
    $pickedIds = [];

    // First pass: collect preferred vehicles that are currently available.
    foreach ($allAvailable as $car) {
        if (in_array($car['id'], $preferredIds, true)) {
            $result[] = $car;
            $pickedIds[] = $car['id'];
        }
    }

    // Second pass: backfill remaining slots with other available vehicles.
    foreach ($allAvailable as $car) {
        if (count($result) >= $limit) {
            break;
        }
        if (!in_array($car['id'], $pickedIds, true)) {
            $result[] = $car;
            $pickedIds[] = $car['id'];
        }
    }

    return array_slice($result, 0, $limit);
}

// [US-09a AC5] Select the top-rated available vehicle for each service as homepage recommendations.
$recommendedSelfDriveCar = getHighestRatedRecommendedCar($allAvailableSelfDrive);
$recommendedChauffeurCar = getHighestRatedRecommendedCar($allAvailableChauffeur);

// Featured available Self-Drive vehicles on the homepage (up to 4, highest-rated first).
$selfDriveIds = array_values(array_unique(array_filter(array_merge(
    $recommendedSelfDriveCar ? [$recommendedSelfDriveCar['id']] : [],
    ['polestar-2', 'tesla-model-y', 'lexus-es-300h', 'bmw-i5-edrive']
))));
$selfDriveFleet = pickAvailableCars($allAvailableSelfDrive, $selfDriveIds, 4);

// Featured available Chauffeur vehicles on the homepage (up to 3, highest-rated first).
$popularChauffeurIds = array_values(array_unique(array_filter(array_merge(
    $recommendedChauffeurCar ? [$recommendedChauffeurCar['id']] : [],
    ['mercedes-s-class', 'bmw-7-series', 'range-rover-autobiography']
))));
$popularChauffeurFleet = pickAvailableCars($allAvailableChauffeur, $popularChauffeurIds, 3);

include __DIR__ . '/templates/hero-ev.html.php';

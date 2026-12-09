<?php
/**
 * Controller: Car Details Page.
 * Route: /car-detail.php?car_id=...
 */

session_start();

require_once __DIR__ . '/includes/vehicles.php';
require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';

$pdo = getDbConnection();
$existingBookings = getBookingsForAvailability($pdo);

$defaultTimes = getDefaultRentalTimestamps();
$defaultPickupTs = $defaultTimes['pickup'];
$defaultReturnTs = $defaultTimes['return'];

$pickupStation = trim($_GET['pickup'] ?? '');
$pickupDate = trim($_GET['pickup_date'] ?? date('Y-m-d', $defaultPickupTs));
$pickupTime = trim($_GET['pickup_time'] ?? date('H:i', $defaultPickupTs));
$returnDate = trim($_GET['return_date'] ?? date('Y-m-d', $defaultReturnTs));
$returnTime = trim($_GET['return_time'] ?? date('H:i', $defaultReturnTs));
$carSize = trim($_GET['car_size'] ?? 'all');
$service = $_GET['service'] ?? 'self_drive';
if (!in_array($service, ['self_drive', 'chauffeur'], true)) {
    $service = 'self_drive';
}
// [US-09a AC1] Block customers under 17 from viewing or booking Self-Drive vehicles.
$activeDetailUser = !empty($_SESSION['acting_customer']) ? $_SESSION['acting_customer'] : ($_SESSION['user'] ?? null);
if (isCustomerUnder17($activeDetailUser) && $service === 'self_drive') {
    $redirectParams = $_GET;
    $redirectParams['service'] = 'chauffeur';
    $redirectParams['under17_blocked'] = 1;
    header('Location: booking.php?step=1&' . http_build_query($redirectParams));
    exit;
}
$chauffeurType = $_GET['chauffeur_type'] ?? 'airport';
if (!in_array($chauffeurType, ['airport', 'hotel', 'daily', 'long_journey'], true)) {
    $chauffeurType = 'airport';
}
$fromPage = trim($_GET['from'] ?? '');

// Query string to preserve the selected schedule when returning or advancing to Step 2.
$scheduleQueryParams = http_build_query([
    'service' => $service,
    'chauffeur_type' => $chauffeurType,
    'pickup' => $pickupStation,
    'pickup_date' => $pickupDate,
    'pickup_time' => $pickupTime,
    'return_date' => $returnDate,
    'return_time' => $returnTime,
    'car_size' => $carSize,
]);

// Look up vehicle by car_id in MySQL (including assigned chauffeur details when applicable).
$carId = trim($_GET['car_id'] ?? $_GET['id'] ?? '');
$car = null;
if ($carId !== '') {
    $car = findVehicleWithDriverById($pdo, $carId);
    if (!$car) {
        $car = findVehicleById($vehicles, $carId);
    }
}

// Redirect to Step 1 vehicle list if the vehicle is missing or does not support the selected service.
if (!$car || !vehicleSupportsService($car, $service)) {
    header('Location: booking.php?step=1&' . $scheduleQueryParams);
    exit;
}

$serviceLabel = getServiceLabel($service, $chauffeurType);

// [US-09a AC4] [US-11a AC1/AC2] Check vehicle availability for the requested window and compute itemized pricing.
$schedule = parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime);
$rentalHours = $schedule['valid'] ? (float)$schedule['hours'] : 3.0;

$isAvailable = false;
if ($schedule['valid']) {
    $isAvailable = isVehicleAvailable(
        $car['id'],
        $schedule['pickupTimestamp'],
        $schedule['returnTimestamp'],
        $existingBookings
    );
}

// Compute pricing for the selected service ('self_drive' or 'chauffeur').
$pricing = calculateRentalPrice($car, $rentalHours, false, false, false, ['service' => $service]);

// Render car details view.
include __DIR__ . '/templates/car-detail.html.php';

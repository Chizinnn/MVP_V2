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

// Hàm đơn giản: chọn tối đa $limit xe còn trống (ưu tiên các xe trong $preferredIds trước)
function pickAvailableCars($allAvailable, $preferredIds, $limit)
{
    $result = [];
    $pickedIds = [];

    // Bước 1: Lấy các xe ưu tiên nếu đang trống
    foreach ($allAvailable as $car) {
        if (in_array($car['id'], $preferredIds, true)) {
            $result[] = $car;
            $pickedIds[] = $car['id'];
        }
    }

    // Bước 2: Nếu chưa đủ số lượng $limit thì lấy thêm xe trống khác bù vào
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

// 2 xe đề xuất trên trang chủ: 1 xe Self-Drive và 1 xe Chauffeur có rating cao nhất (US-09a AC5)
$recommendedSelfDriveCar = getHighestRatedRecommendedCar($allAvailableSelfDrive);
$recommendedChauffeurCar = getHighestRatedRecommendedCar($allAvailableChauffeur);

// Danh sách xe tự lái còn trống hiển thị ở trang chủ (tối đa 4 xe, luôn ưu tiên xe rating cao nhất lên đầu)
$selfDriveIds = array_values(array_unique(array_filter(array_merge(
    $recommendedSelfDriveCar ? [$recommendedSelfDriveCar['id']] : [],
    ['polestar-2', 'tesla-model-y', 'lexus-es-300h', 'bmw-i5-edrive']
))));
$selfDriveFleet = pickAvailableCars($allAvailableSelfDrive, $selfDriveIds, 4);

// Danh sách xe có tài xế còn trống được yêu thích nhất (tối đa 3 xe, luôn ưu tiên xe rating cao nhất lên đầu)
$popularChauffeurIds = array_values(array_unique(array_filter(array_merge(
    $recommendedChauffeurCar ? [$recommendedChauffeurCar['id']] : [],
    ['mercedes-s-class', 'bmw-7-series', 'range-rover-autobiography']
))));
$popularChauffeurFleet = pickAvailableCars($allAvailableChauffeur, $popularChauffeurIds, 3);

include __DIR__ . '/templates/hero-ev.html.php';

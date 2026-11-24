<?php
/**
 * Controller: Main Portal (Self-Drive Rental & Chauffeur Drive)
 * Route: /hero-ev.php (and /index.php)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/vehicles.php';
require_once __DIR__ . '/includes/DataFunction.php';

$activeService = $_GET['service'] ?? 'self_drive';
if (!in_array($activeService, ['self_drive', 'chauffeur'], true)) {
    $activeService = 'self_drive';
}

$chauffeurTab = $_GET['tab'] ?? 'airport';
if (!in_array($chauffeurTab, ['airport', 'hotel', 'daily', 'long_journey'], true)) {
    $chauffeurTab = 'airport';
}

// Danh sách xe tự lái tiêu biểu hiển thị ở trang chủ
$selfDriveIds = ['polestar-2', 'tesla-model-y', 'lexus-es-300h', 'bmw-i5-edrive'];
$selfDriveFleet = [];
foreach ($selfDriveIds as $id) {
    $car = findVehicleById($vehicles, $id);
    if ($car) {
        $selfDriveFleet[] = $car;
    }
}

// Danh sách xe có tài xế được yêu thích nhất
$popularChauffeurIds = ['mercedes-s-class', 'bmw-7-series', 'range-rover-autobiography'];
$popularChauffeurFleet = [];
foreach ($popularChauffeurIds as $id) {
    $car = findVehicleById($vehicles, $id);
    if ($car) {
        $popularChauffeurFleet[] = $car;
    }
}

include __DIR__ . '/templates/hero-ev.html.php';

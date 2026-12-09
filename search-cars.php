<?php
/**
 * Controller: Search Cars / Fleet Directory
 * Route: /search-cars.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/vehicles.php';
require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';

// [US-09a AC1] Under-17 customers may only browse Chauffeur vehicles.
$activeSearchUser = !empty($_SESSION['acting_customer']) ? $_SESSION['acting_customer'] : ($_SESSION['user'] ?? null);
$isUnder17 = isCustomerUnder17($activeSearchUser);

$searchQuery = trim($_GET['q'] ?? '');
$activeCategory = $_GET['category'] ?? 'all';
$activeService = $_GET['service'] ?? ($isUnder17 ? 'chauffeur' : 'all');
if (!in_array($activeService, ['all', 'self_drive', 'chauffeur'], true)) {
    $activeService = 'all';
}
if ($isUnder17 && $activeService !== 'chauffeur') {
    $activeService = 'chauffeur';
}
$filterSeats = (int)($_GET['seats'] ?? 0);
$filterBrand = trim($_GET['brand'] ?? 'all');
$filterMinRating = (float)($_GET['min_rating'] ?? 0);
$pickup = trim($_GET['pickup'] ?? '');
$returnLocation = trim($_GET['return_location'] ?? '');
if (empty($returnLocation)) {
    $returnLocation = $pickup;
}

$cars = $vehicles;
try {
    $pdo = getDbConnection();
    $dbCars = getVehiclesFromDb($pdo, $activeService);
    if (!empty($dbCars)) {
        $cars = $dbCars;
    }
} catch (PDOException $e) {
    $cars = $vehicles;
}

$availableBrands = getAvailableCarBrands($cars);

// Filter by category
if (!empty($activeCategory) && $activeCategory !== 'all') {
    $cars = array_filter($cars, function ($car) use ($activeCategory) {
        return ($car['category'] ?? '') === $activeCategory;
    });
}

// [US-09a AC2] Filter vehicles by seat count, brand, and minimum rating.
$cars = filterVehicles($cars, [
    'seats' => $filterSeats,
    'brand' => $filterBrand,
    'min_rating' => $filterMinRating,
]);

// Filter by search query
if (!empty($searchQuery)) {
    $qLower = strtolower($searchQuery);
    $cars = array_filter($cars, function ($car) use ($qLower) {
        $nameMatch = strpos(strtolower($car['name'] ?? ''), $qLower) !== false;
        $descMatch = strpos(strtolower($car['desc'] ?? ''), $qLower) !== false;
        $tagMatch = false;
        if (!empty($car['tags'])) {
            foreach ($car['tags'] as $t) {
                if (strpos(strtolower($t), $qLower) !== false) {
                    $tagMatch = true;
                    break;
                }
            }
        }
        return $nameMatch || $descMatch || $tagMatch;
    });
}

include __DIR__ . '/templates/search-cars.html.php';

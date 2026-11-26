<?php
/**
 * Controller: Search Cars / Fleet Directory
 * Route: /search-cars.php
 */

require_once __DIR__ . '/includes/vehicles.php';
require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';

$searchQuery = trim($_GET['q'] ?? '');
$activeCategory = $_GET['category'] ?? 'all';
$activeService = $_GET['service'] ?? 'all';
if (!in_array($activeService, ['all', 'self_drive', 'chauffeur'], true)) {
    $activeService = 'all';
}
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

// Filter by category
if (!empty($activeCategory) && $activeCategory !== 'all') {
    $cars = array_filter($cars, function ($car) use ($activeCategory) {
        return ($car['category'] ?? '') === $activeCategory;
    });
}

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

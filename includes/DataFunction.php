<?php
/**
 * Core Booking, Pricing, Availability, Location Validation & Call Centre Business Logic.
 */

date_default_timezone_set('Europe/London');

/**
 * Generate default pick-up and return timestamps aligned to 30-minute intervals
 * (at least 1 hour from now, 3-hour default rental duration).
 *
 * @return array{pickup: int, return: int}
 */
function getDefaultRentalTimestamps()
{
    $baseTs = time() + 3600;
    $hour = (int)date('H', $baseTs);
    $min = (int)date('i', $baseTs);

    if ($min < 30) {
        $pickupTs = strtotime(date('Y-m-d', $baseTs) . ' ' . sprintf('%02d:30', $hour));
    } else {
        $pickupTs = strtotime(date('Y-m-d H:00', $baseTs + 3600));
    }

    $returnTs = $pickupTs + (3 * 3600);
    return ['pickup' => $pickupTs, 'return' => $returnTs];
}

/**
 * Validate pick-up/return schedule and compute billable rental hours
 * (rounded up to 0.5h increments, minimum 3h duration, minimum 30-minute advance notice).
 *
 * [US-09a AC1] [US-10 AC2] [US-11b AC1] [US-12b AC3] Schedule validation and 0.5h billing increment.
 *
 * @param string $pickupDate
 * @param string $pickupTime
 * @param string $returnDate
 * @param string $returnTime
 * @return array
 */
function parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime)
{
    $pickupStr = trim($pickupDate) . ' ' . trim($pickupTime);
    $returnStr = trim($returnDate) . ' ' . trim($returnTime);

    $pickupTimestamp = strtotime($pickupStr);
    $returnTimestamp = strtotime($returnStr);

    // Reject unparseable date/time inputs.
    if ($pickupTimestamp === false || $returnTimestamp === false) {
        return [
            'valid' => false,
            'error' => 'Invalid pick-up or return date/time.',
            'pickupTimestamp' => 0,
            'returnTimestamp' => 0,
            'pickupStr' => '',
            'returnStr' => '',
            'pickupDisplay' => $pickupStr,
            'returnDisplay' => $returnStr,
            'hours' => 0.0,
            'days' => 1,
            'durationLabel' => 'Invalid schedule',
        ];
    }

    // [US-09a AC1] [US-10 AC2] Enforce at least 30 minutes advance notice before pick-up.
    $minPickupTimestamp = time() + (30 * 60);
    if ($pickupTimestamp < $minPickupTimestamp) {
        return [
            'valid' => false,
            'error' => 'Pick-up time must be at least 30 minutes from now.',
            'pickupTimestamp' => $pickupTimestamp,
            'returnTimestamp' => $returnTimestamp,
            'pickupStr' => date('Y-m-d H:i', $pickupTimestamp),
            'returnStr' => date('Y-m-d H:i', $returnTimestamp),
            'pickupDisplay' => date('d/m/Y H:i', $pickupTimestamp),
            'returnDisplay' => date('d/m/Y H:i', $returnTimestamp),
            'hours' => 0.0,
            'days' => 1,
            'durationLabel' => 'Min 30m advance notice',
        ];
    }

    // Return time must be strictly after pick-up time.
    if ($returnTimestamp <= $pickupTimestamp) {
        return [
            'valid' => false,
            'error' => 'Return time must be after pick-up time.',
            'pickupTimestamp' => $pickupTimestamp,
            'returnTimestamp' => $returnTimestamp,
            'pickupStr' => date('Y-m-d H:i', $pickupTimestamp),
            'returnStr' => date('Y-m-d H:i', $returnTimestamp),
            'pickupDisplay' => date('d/m/Y H:i', $pickupTimestamp),
            'returnDisplay' => date('d/m/Y H:i', $returnTimestamp),
            'hours' => 0.0,
            'days' => 1,
            'durationLabel' => 'Invalid return time',
        ];
    }

    // [US-09a AC1] [US-11b AC1] Enforce minimum 3-hour rental duration.
    $diffSeconds = $returnTimestamp - $pickupTimestamp;
    $diffMinutes = $diffSeconds / 60;
    if ($diffMinutes < 180) {
        return [
            'valid' => false,
            'error' => 'Minimum rental duration is 3 hours.',
            'pickupTimestamp' => $pickupTimestamp,
            'returnTimestamp' => $returnTimestamp,
            'pickupStr' => date('Y-m-d H:i', $pickupTimestamp),
            'returnStr' => date('Y-m-d H:i', $returnTimestamp),
            'pickupDisplay' => date('d/m/Y H:i', $pickupTimestamp),
            'returnDisplay' => date('d/m/Y H:i', $returnTimestamp),
            'hours' => 0.0,
            'days' => 1,
            'durationLabel' => 'Minimum 3 hours required',
        ];
    }

    // Round up total duration to the nearest 0.5-hour (30-minute) increment.
    $hours = (float)(ceil($diffMinutes / 30) * 0.5);
    if ($hours < 3.0) {
        $hours = 3.0;
    }

    $days = (int)ceil($hours / 24);
    if ($days < 1) {
        $days = 1;
    }

    return [
        'valid' => true,
        'error' => '',
        'pickupTimestamp' => $pickupTimestamp,
        'returnTimestamp' => $returnTimestamp,
        'pickupStr' => date('Y-m-d H:i', $pickupTimestamp),
        'returnStr' => date('Y-m-d H:i', $returnTimestamp),
        'pickupDisplay' => date('d/m/Y H:i', $pickupTimestamp),
        'returnDisplay' => date('d/m/Y H:i', $returnTimestamp),
        'hours' => $hours,
        'days' => $days,
        'durationLabel' => formatRentalDurationLabel($hours),
    ];
}

/**
 * Format total rental hours into a human-readable duration label
 * (e.g. "3 Hours Rental (3h)", "3.5 Hours Rental (3.5h)").
 *
 * @param float|int $totalHours
 * @return string
 */
function formatRentalDurationLabel($totalHours)
{
    $totalHours = (float)$totalHours;
    if ($totalHours == (int)$totalHours) {
        $hoursText = (string)(int)$totalHours;
    } else {
        $hoursText = (string)$totalHours;
    }

    if ($totalHours < 24) {
        if ($totalHours == 1) {
            return $hoursText . ' Hour Rental (' . $hoursText . 'h)';
        }
        return $hoursText . ' Hours Rental (' . $hoursText . 'h)';
    }

    $days = (int)floor($totalHours / 24);
    $remHours = $totalHours - ($days * 24);
    $dayLabel = ($days === 1) ? '1 Day' : ($days . ' Days');

    if ($remHours <= 0) {
        return $dayLabel . ' Rental (' . $hoursText . 'h)';
    }

    if ($remHours == (int)$remHours) {
        $remText = (string)(int)$remHours;
    } else {
        $remText = (string)$remHours;
    }
    return $dayLabel . ' ' . $remText . 'h Rental (' . $hoursText . 'h)';
}

/**
 * Check whether a vehicle is available for the requested pick-up/return window.
 *
 * [US-11a AC2/AC4/AC5] Rejects overlaps against CONFIRMED bookings and active
 * 10-minute PENDING_PAYMENT holds.
 *
 * @param string $carId
 * @param int    $reqStart
 * @param int    $reqEnd
 * @param array  $bookings
 * @param string $ignoreRef Booking reference to exclude (e.g. during retry payment)
 * @return bool
 */
function isVehicleAvailable($carId, $reqStart, $reqEnd, $bookings, $ignoreRef = '')
{
    $now = time();

    foreach ($bookings as $booking) {
        $status = strtoupper($booking['status'] ?? '');

        // Ignore cancelled or expired bookings.
        if ($status === 'CANCELLED' || $status === 'EXPIRED') {
            continue;
        }

        // Exclude the current booking when retrying payment.
        if ($ignoreRef !== '' && ($booking['ref'] ?? '') === $ignoreRef) {
            continue;
        }

        // For PENDING_PAYMENT holds, block the vehicle only while within the 10-minute hold window.
        if ($status === 'PENDING_PAYMENT') {
            $lockedUntil = $booking['locked_until'] ?? '';
            $lockedTs = $lockedUntil !== '' ? strtotime($lockedUntil) : false;
            if ($lockedTs === false || $lockedTs <= $now) {
                continue;
            }
        }

        // Skip bookings for other vehicles.
        if (($booking['car_id'] ?? '') !== $carId) {
            continue;
        }

        if (empty($booking['pickup_at']) || empty($booking['return_at'])) {
            continue;
        }

        $bStart = strtotime($booking['pickup_at']);
        $bEnd = strtotime($booking['return_at']);
        if ($bStart === false || $bEnd === false) {
            continue;
        }

        // Two intervals overlap when startA < endB and endA > startB.
        if ($bStart < $reqEnd && $bEnd > $reqStart) {
            return false;
        }
    }

    return true;
}

/**
 * Determine whether a vehicle supports the requested service type ('self_drive', 'chauffeur', or 'all').
 *
 * @param array  $vehicle
 * @param string $service
 * @return bool
 */
function vehicleSupportsService($vehicle, $service = 'all')
{
    if ($service === '' || $service === 'all') {
        return true;
    }
    $serviceType = $vehicle['serviceType'] ?? 'both';
    if ($serviceType !== 'both' && $serviceType !== $service) {
        return false;
    }
    // Hire with Driver requires an assigned chauffeur in Available status.
    if ($service === 'chauffeur' && array_key_exists('driver', $vehicle)) {
        return !empty($vehicle['driver']) && ($vehicle['driver']['status'] ?? 'Available') === 'Available';
    }
    return true;
}

/**
 * Extract the vehicle brand name from its display name for search filtering.
 *
 * [US-09a AC2] Brand filter extraction.
 *
 * @param string $carName
 * @return string
 */
function extractCarBrand($carName)
{
    $name = trim((string)$carName);
    if ($name === '') {
        return 'Other';
    }
    if (stripos($name, 'Range Rover') === 0) {
        return 'Range Rover';
    }
    if (stripos($name, 'Mercedes-Benz') === 0 || stripos($name, 'Mercedes') === 0) {
        return 'Mercedes-Benz';
    }
    $parts = preg_split('/\s+/', $name);
    return $parts[0] ?? 'Other';
}

/**
 * Normalize a joined cars + drivers database row into the canonical vehicle array shape.
 *
 * @param array $row
 * @return array
 */
function mapVehicleRow($row)
{
    $gross = (float)($row['gross_price'] ?? 0);
    $chauffeurPrice = (float)($row['chauffeur_price'] ?? $gross);
    $amenitiesRaw = (string)($row['amenities'] ?? '');
    $tagsRaw = (string)($row['tags'] ?? '');

    $driver = null;
    if (!empty($row['driver_full_name'])) {
        $driver = [
            'id' => (int)($row['driver_id'] ?? 0),
            'fullName' => $row['driver_full_name'],
            'phone' => $row['driver_phone'] ?? '',
            'tflBadgeNo' => $row['driver_tfl_badge_no'] ?? '',
            'tflExpiry' => $row['driver_tfl_expiry'] ?? '',
            'experienceYears' => (int)($row['driver_experience_years'] ?? 5),
            'languages' => $row['driver_languages'] ?? 'English',
            'rating' => (float)($row['driver_rating'] ?? 4.9),
            'bio' => $row['driver_bio'] ?? '',
            'status' => $row['driver_status'] ?? 'Available',
        ];
    }

    return [
        'id' => $row['id'] ?? '',
        'name' => $row['name'] ?? '',
        'brand' => extractCarBrand($row['name'] ?? ''),
        'category' => $row['category'] ?? 'saloon',
        'classCode' => $row['class_code'] ?? 'Class A',
        'classBadge' => $row['class_badge'] ?? '',
        'serviceType' => $row['service_type'] ?? 'both',
        'seats' => (int)($row['seats'] ?? 4),
        'bootLitres' => (int)($row['boot_litres'] ?? 500),
        'fuelType' => $row['fuel_type'] ?? 'Hybrid / Petrol',
        'transmission' => $row['transmission'] ?? 'Automatic',
        'registrationPlate' => $row['registration_plate'] ?? '',
        'colour' => $row['colour'] ?? 'Obsidian Black',
        'rating' => isset($row['rating']) && (float)$row['rating'] > 0 ? round((float)$row['rating'], 2) : 4.80,
        'grossPrice' => $gross,
        'netPrice' => round($gross * 0.85, 2),
        'chauffeurPrice' => $chauffeurPrice,
        'chauffeurNetPrice' => round($chauffeurPrice * 0.85, 2),
        'desc' => $row['description'] ?? '',
        'amenities' => array_values(array_filter(array_map('trim', explode(',', $amenitiesRaw)))),
        'image' => $row['image_url'] ?? '',
        'tags' => array_values(array_filter(array_map('trim', explode(',', $tagsRaw)))),
        'status' => $row['status'] ?? 'Available',
        'driver' => $driver,
    ];
}

/**
 * Fetch available fleet vehicles with optional driver details from MySQL.
 *
 * @param PDO    $pdo
 * @param string $service Filter by 'self_drive', 'chauffeur', or 'all'
 * @return array
 */
function getVehiclesFromDb($pdo, $service = 'all')
{
    $sql = "SELECT c.*,
                   d.id AS driver_id,
                   d.full_name AS driver_full_name,
                   d.phone AS driver_phone,
                   d.tfl_badge_no AS driver_tfl_badge_no,
                   d.tfl_expiry AS driver_tfl_expiry,
                   d.experience_years AS driver_experience_years,
                   d.languages AS driver_languages,
                   d.rating AS driver_rating,
                   d.bio AS driver_bio,
                   d.status AS driver_status
            FROM cars c
            LEFT JOIN drivers d ON c.id = d.car_id
            WHERE c.status = 'Available'";

    if ($service === 'self_drive') {
        $sql .= " AND c.service_type IN ('self_drive', 'both')";
    } elseif ($service === 'chauffeur') {
        // Hire with Driver requires an assigned chauffeur in Available status.
        $sql .= " AND c.service_type IN ('chauffeur', 'both') AND d.id IS NOT NULL AND d.status = 'Available'";
    }

    $sql .= " ORDER BY FIELD(c.category, 'saloon', 'estate', 'mpv', 'ev', 'vip'), c.gross_price ASC";

    $rows = $pdo->query($sql)->fetchAll();
    $list = [];
    foreach ($rows as $row) {
        $list[] = mapVehicleRow($row);
    }
    return $list;
}

/**
 * Fetch a single vehicle and its assigned driver details by car ID.
 *
 * @param PDO    $pdo
 * @param string $carId
 * @return array|null
 */
function findVehicleWithDriverById($pdo, $carId)
{
    $sql = "SELECT c.*,
                   d.id AS driver_id,
                   d.full_name AS driver_full_name,
                   d.phone AS driver_phone,
                   d.tfl_badge_no AS driver_tfl_badge_no,
                   d.tfl_expiry AS driver_tfl_expiry,
                   d.experience_years AS driver_experience_years,
                   d.languages AS driver_languages,
                   d.rating AS driver_rating,
                   d.bio AS driver_bio,
                   d.status AS driver_status
            FROM cars c
            LEFT JOIN drivers d ON c.id = d.car_id
            WHERE c.id = ?
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$carId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    return mapVehicleRow($row);
}

/**
 * Filter vehicles by availability, service type, and optional vehicle category.
 *
 * @param array  $vehicles
 * @param int    $reqStart
 * @param int    $reqEnd
 * @param array  $bookings
 * @param string $carSize
 * @param string $service
 * @return array
 */
function getAvailableVehicles($vehicles, $reqStart, $reqEnd, $bookings, $carSize = 'all', $service = 'all')
{
    $availableList = [];

    foreach ($vehicles as $vehicle) {
        // Filter by requested service type.
        if (!vehicleSupportsService($vehicle, $service)) {
            continue;
        }

        // Filter by vehicle category when a specific car size is selected.
        if ($carSize !== '' && $carSize !== 'all') {
            if (($vehicle['category'] ?? '') !== $carSize) {
                continue;
            }
        }

        $id = $vehicle['id'] ?? '';
        if (isVehicleAvailable($id, $reqStart, $reqEnd, $bookings)) {
            $availableList[] = $vehicle;
        }
    }

    return $availableList;
}

/**
 * Sort available vehicles according to the customer's Step 1 preference.
 *
 * @param array  $vehicles
 * @param string $sort    'default' | 'rating_desc' | 'price_asc' | 'price_desc' | 'seats_desc'
 * @param string $service 'self_drive' | 'chauffeur'
 * @return array
 */
function sortVehicles($vehicles, $sort = 'default', $service = 'self_drive')
{
    if ($sort === 'default' || count($vehicles) < 2) {
        return $vehicles;
    }

    // Use chauffeur hourly rate when browsing Hire with Driver.
    $rateOf = function ($vehicle) use ($service) {
        if ($service === 'chauffeur' && isset($vehicle['chauffeurPrice'])) {
            return (float)$vehicle['chauffeurPrice'];
        }
        return (float)($vehicle['grossPrice'] ?? 0);
    };

    usort($vehicles, function ($a, $b) use ($sort, $rateOf) {
        if ($sort === 'rating_desc') {
            $cmp = (float)($b['rating'] ?? 4.80) <=> (float)($a['rating'] ?? 4.80);
            return $cmp !== 0 ? $cmp : ($rateOf($a) <=> $rateOf($b));
        }
        if ($sort === 'seats_desc') {
            $cmp = (int)($b['seats'] ?? 0) <=> (int)($a['seats'] ?? 0);
            // Break seat-count ties by ascending price.
            return $cmp !== 0 ? $cmp : ($rateOf($a) <=> $rateOf($b));
        }
        $cmp = $rateOf($a) <=> $rateOf($b);
        if ($sort === 'price_desc') {
            $cmp = -$cmp;
        }
        // Tie-break by vehicle name for deterministic ordering.
        return $cmp !== 0 ? $cmp : strcmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
    });

    return $vehicles;
}

/**
 * Filter vehicles by minimum seat count, brand, and minimum rating.
 *
 * [US-09a AC2] Multi-attribute fleet filtering.
 *
 * @param array $vehicles
 * @param array $filters
 * @return array
 */
function filterVehicles($vehicles, $filters = [])
{
    $minSeats = (int)($filters['seats'] ?? 0);
    $brand = trim((string)($filters['brand'] ?? 'all'));
    $minRating = (float)($filters['min_rating'] ?? 0);

    return array_values(array_filter($vehicles, function ($vehicle) use ($minSeats, $brand, $minRating) {
        if ($minSeats > 0 && (int)($vehicle['seats'] ?? 0) < $minSeats) {
            return false;
        }
        if ($brand !== '' && $brand !== 'all') {
            $carBrand = $vehicle['brand'] ?? extractCarBrand($vehicle['name'] ?? '');
            if (strcasecmp($carBrand, $brand) !== 0) {
                return false;
            }
        }
        if ($minRating > 0 && (float)($vehicle['rating'] ?? 4.80) < $minRating) {
            return false;
        }
        return true;
    }));
}

/**
 * Return a sorted list of unique vehicle brands for the search filter dropdown.
 *
 * [US-09a AC2] Vehicle brand filter options.
 *
 * @param array $vehicles
 * @return string[]
 */
function getAvailableCarBrands($vehicles)
{
    $brands = [];
    foreach ($vehicles as $v) {
        $b = $v['brand'] ?? extractCarBrand($v['name'] ?? '');
        if ($b !== '' && !in_array($b, $brands, true)) {
            $brands[] = $b;
        }
    }
    sort($brands);
    return $brands;
}

/**
 * Select the highest-rated vehicle among available vehicles as the recommended option.
 *
 * [US-09a AC5] Top-rated vehicle recommendation.
 *
 * @param array $availableVehicles
 * @return array|null
 */
function getHighestRatedRecommendedCar($availableVehicles)
{
    if (empty($availableVehicles)) {
        return null;
    }
    $sorted = sortVehicles($availableVehicles, 'rating_desc');
    return $sorted[0] ?? null;
}

/**
 * Suggest nearby available time windows when the requested slot has no available vehicles.
 *
 * [US-09a AC3] [US-11a AC3] Alternative time-slot suggestions.
 *
 * @param array  $vehicles
 * @param int    $reqStart
 * @param int    $reqEnd
 * @param array  $bookings
 * @param string $carSize
 * @param int    $limit
 * @param string $service
 * @return array
 */
function findAlternativeSchedules($vehicles, $reqStart, $reqEnd, $bookings, $carSize = 'all', $limit = 4, $service = 'all')
{
    $durationSeconds = $reqEnd - $reqStart;
    if ($durationSeconds <= 0) {
        return [];
    }

    $offsets = [-7200, -3600, 3600, 7200, 14400, 86400, 172800];
    $alternatives = [];
    $now = time();

    foreach ($offsets as $offset) {
        $altStart = $reqStart + $offset;
        if ($altStart < $now) {
            continue;
        }
        $altEnd = $altStart + $durationSeconds;
        $available = getAvailableVehicles($vehicles, $altStart, $altEnd, $bookings, $carSize, $service);

        if (!empty($available)) {
            $alternatives[] = [
                'pickup_date' => date('Y-m-d', $altStart),
                'pickup_time' => date('H:i', $altStart),
                'return_date' => date('Y-m-d', $altEnd),
                'return_time' => date('H:i', $altEnd),
                'pickupDisplay' => date('d/m/Y H:i', $altStart),
                'returnDisplay' => date('d/m/Y H:i', $altEnd),
                'availableCount' => count($available),
            ];
            if (count($alternatives) >= $limit) {
                break;
            }
        }
    }

    return $alternatives;
}

/**
 * Find a vehicle definition by its ID from an in-memory fleet array.
 *
 * @param array  $vehicles
 * @param string $carId
 * @return array|null
 */
function findVehicleById($vehicles, $carId)
{
    foreach ($vehicles as $vehicle) {
        if (($vehicle['id'] ?? '') === $carId) {
            return $vehicle;
        }
    }

    return null;
}

/**
 * Determine whether a booking qualifies for the 15% online channel discount.
 * Online bookings (including online amendments under US-20 AC2) receive 15% off net fare;
 * Call Centre bookings ($isCallCentreMode = true) use Standard Gross Tariff with no discount.
 * Signature ($pdo, $activeUser) is preserved for caller compatibility.
 *
 * [US-11b AC2] [US-20 AC2] Online vs. Call Centre channel discount eligibility.
 *
 * @param PDO|null   $pdo
 * @param array|null $activeUser
 * @param bool       $isCallCentreMode
 * @return bool
 */
function isEligibleForFirstOnlineBookingDiscount($pdo, $activeUser, $isCallCentreMode = false)
{
    return !$isCallCentreMode;
}

/**
 * Calculate itemized hourly rental pricing:
 * Net = hourly rate * hours + fixed add-ons, optional 15% online discount, then 20% VAT.
 *
 * [US-09b AC2/AC4] [US-11b AC1/AC2] [US-12b AC4] Pricing, add-ons, channel discount, and VAT.
 *
 * @param array     $vehicle
 * @param float|int $rentalHours
 * @param int|bool  $childSeat
 * @param bool      $extraDriver
 * @param bool      $applyDiscount
 * @param array     $extraOptions
 * @return array
 */
function calculateRentalPrice($vehicle, $rentalHours, $childSeat = false, $extraDriver = false, $applyDiscount = true, $extraOptions = [])
{
    $hours = ((float)$rentalHours < 3.0) ? 3.0 : (float)$rentalHours;
    $service = $extraOptions['service'] ?? 'self_drive';
    if ($service === 'chauffeur' && isset($vehicle['chauffeurPrice'])) {
        $hourlyRate = (float)$vehicle['chauffeurPrice'];
    } else {
        $hourlyRate = (float)($vehicle['grossPrice'] ?? 0);
    }
    $baseFare = round($hourlyRate * $hours, 2);

    // Apply round-trip surcharge for Long Journey chauffeur bookings.
    if (!empty($extraOptions['round_trip'])) {
        $baseFare = round($baseFare * 1.8, 2);
    }

    // Calculate fixed per-trip add-on charges.
    $childSeatQty = is_bool($childSeat) ? ($childSeat ? 1 : 0) : max(0, min(2, (int)$childSeat));
    $addonsTotal = 0.0;
    $addonItems = [];
    if ($childSeatQty > 0) {
        $childSeatLine = round(5.0 * $childSeatQty, 2);
        $addonsTotal += $childSeatLine;
        $addonItems[] = [
            'code' => 'child_seat',
            'label' => 'Child Safety Seat (Group 0+/1/2)',
            'qty' => $childSeatQty,
            'unit_price' => 5.00,
            'total_price' => $childSeatLine,
        ];
    }
    if ($extraDriver) {
        $addonsTotal += 10.0;
        $addonItems[] = [
            'code' => 'extra_driver',
            'label' => 'Additional Authorized Driver',
            'qty' => 1,
            'unit_price' => 10.00,
            'total_price' => 10.00,
        ];
    }
    if (!empty($extraOptions['meet_greet'])) {
        $addonsTotal += 15.0; // Fixed Airport Arrivals Meet & Greet fee
        $meetGreetName = trim((string)($extraOptions['meet_greet_name'] ?? ''));
        $item = [
            'code' => 'meet_greet',
            'label' => 'Meet & Greet in Arrivals',
            'qty' => 1,
            'unit_price' => 15.00,
            'total_price' => 15.00,
        ];
        if ($meetGreetName !== '') {
            $item['meta'] = 'Sign: ' . $meetGreetName;
        }
        $addonItems[] = $item;
    }

    $subtotal = round($baseFare + $addonsTotal, 2);
    $discount = $applyDiscount ? round($subtotal * 0.15, 2) : 0.0; // 15% online booking discount
    $afterDiscount = round($subtotal - $discount, 2);
    $vat = round($afterDiscount * 0.20, 2); // 20% UK VAT
    $totalPayable = round($afterDiscount + $vat, 2);

    return [
        'hourlyRate' => $hourlyRate,
        'hours' => $hours,
        'baseFare' => $baseFare,
        'addonsTotal' => $addonsTotal,
        'addonItems' => $addonItems,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'vat' => $vat,
        'totalPayable' => $totalPayable,
    ];
}

/**
 * Determine whether a persisted booking was placed via the online channel.
 * Call Centre / Pay-at-Pickup bookings are non-online.
 *
 * [US-11b AC2] Channel identification for pricing and receipt breakdown.
 *
 * @param array $booking
 * @return bool
 */
function isOnlineChannelBooking($booking)
{
    $channel = strtoupper(trim((string)($booking['channel'] ?? '')));
    if ($channel !== '') {
        return $channel === 'ONLINE';
    }
    return !in_array($booking['paymentMethod'] ?? '', ['Pay to Driver', 'Pay at Pickup'], true);
}

/**
 * Compute billable hours from stored pickup_at / return_at timestamps
 * (rounded up to 0.5h increments, minimum 3h; returns 0.0 if invalid).
 *
 * @param array $booking
 * @return float
 */
function getBookingBillableHours($booking)
{
    $pickupTs = strtotime((string)($booking['pickup_at'] ?? ''));
    $returnTs = strtotime((string)($booking['return_at'] ?? ''));
    if ($pickupTs === false || $returnTs === false || $returnTs <= $pickupTs) {
        return 0.0;
    }
    $hours = (float)(ceil((($returnTs - $pickupTs) / 60) / 30) * 0.5);
    return max(3.0, $hours);
}

/**
 * Recompute itemized receipt breakdown from stored booking and vehicle data.
 * Prefers matching calculateRentalPrice() against totalPayable; falls back to
 * reverse-deriving net, discount, and VAT from totalPayable by booking channel.
 *
 * [US-19 AC3/AC5] Receipt line-item reconstruction.
 *
 * @param array      $booking
 * @param array|null $vehicle
 * @return array
 */
function buildReceiptBreakdown($booking, $vehicle = null)
{
    $totalPaid = round((float)($booking['totalPayable'] ?? 0), 2);
    $isOnline = isOnlineChannelBooking($booking);
    $addons = is_array($booking['addons'] ?? null) ? $booking['addons'] : [];

    $addonsTotal = 0.0;
    $childSeatQty = 0;
    $extraDriver = false;
    $meetGreet = false;
    foreach ($addons as $addonItem) {
        $addonsTotal += (float)($addonItem['total_price'] ?? 0);
        $code = (string)($addonItem['code'] ?? '');
        if ($code === 'child_seat') {
            $childSeatQty = (int)($addonItem['qty'] ?? 1);
        } elseif ($code === 'extra_driver') {
            $extraDriver = true;
        } elseif ($code === 'meet_greet') {
            $meetGreet = true;
        }
    }
    $addonsTotal = round($addonsTotal, 2);

    $hours = getBookingBillableHours($booking);
    if (is_array($vehicle) && $hours > 0) {
        $service = stripos((string)($booking['type'] ?? ''), 'Chauffeur') !== false ? 'chauffeur' : 'self_drive';
        $roundTripOptions = stripos((string)($booking['serviceTitle'] ?? ''), 'Long Journey') !== false ? [false, true] : [false];
        $discountOptions = $isOnline ? [true, false] : [false];

        foreach ($discountOptions as $applyDiscount) {
            foreach ($roundTripOptions as $roundTrip) {
                $p = calculateRentalPrice($vehicle, $hours, $childSeatQty, $extraDriver, $applyDiscount, [
                    'service' => $service,
                    'round_trip' => $roundTrip,
                    'meet_greet' => $meetGreet,
                ]);
                if (abs($p['totalPayable'] - $totalPaid) < 0.005) {
                    return [
                        'isOnline' => $isOnline,
                        'hourlyRate' => $p['hourlyRate'],
                        'hours' => $p['hours'],
                        'baseFare' => $p['baseFare'],
                        'addons' => $addons,
                        'addonsTotal' => $p['addonsTotal'],
                        'subtotal' => $p['subtotal'],
                        'discount' => $p['discount'],
                        'vat' => $p['vat'],
                        'totalPaid' => $totalPaid,
                        'source' => 'recomputed',
                    ];
                }
            }
        }
    }

    // Fallback: reverse-derive subtotal, discount, and VAT from totalPaid by channel.
    $afterDiscount = round($totalPaid / 1.20, 2);
    $subtotal = $isOnline ? round($afterDiscount / 0.85, 2) : $afterDiscount;
    $discount = round($subtotal - $afterDiscount, 2);

    return [
        'isOnline' => $isOnline,
        'hourlyRate' => 0.0,
        'hours' => $hours,
        'baseFare' => max(0.0, round($subtotal - $addonsTotal, 2)),
        'addons' => $addons,
        'addonsTotal' => $addonsTotal,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'vat' => round($totalPaid - $afterDiscount, 2),
        'totalPaid' => $totalPaid,
        'source' => 'derived',
    ];
}

/**
 * Detect card brand from card number prefix.
 *
 * [US-17a AC2] Supports VISA, Mastercard, and American Express only.
 *
 * @param string $digits
 * @return string 'visa' | 'mastercard' | 'amex' | ''
 */
function detectCardBrand($digits)
{
    $digits = preg_replace('/\D/', '', (string)$digits);
    if (preg_match('/^3[47]/', $digits)) {
        return 'amex';
    }
    if (preg_match('/^5[1-5]/', $digits)) {
        return 'mastercard';
    }
    if (preg_match('/^2(\d{3})/', $digits, $m) && (int)$m[1] >= 221 && (int)$m[1] <= 720) {
        return 'mastercard';
    }
    if (preg_match('/^4/', $digits)) {
        return 'visa';
    }
    return '';
}

/**
 * Validate a card number using the Luhn checksum algorithm.
 *
 * @param string $digits
 * @return bool
 */
function passesLuhnCheck($digits)
{
    $digits = preg_replace('/\D/', '', (string)$digits);
    if ($digits === '') {
        return false;
    }
    $sum = 0;
    $double = false;
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $n = (int)$digits[$i];
        if ($double) {
            $n *= 2;
            if ($n > 9) {
                $n -= 9;
            }
        }
        $sum += $n;
        $double = !$double;
    }
    return $sum % 10 === 0;
}

// [US-17a AC2] Test card number that always triggers a bank decline for Payment Failed + 10-minute hold demo.
const DEMO_DECLINED_CARD = '4000000000000002';

/**
 * Validate card number, expiry date (MM/YY), and CVV (3 or 4 digits) before checkout.
 *
 * [US-17a AC2] Recognizes VISA/Mastercard/Amex, verifies Luhn, expiry, and CVV length.
 *
 * @param string   $cardNumber
 * @param string   $expiry
 * @param string   $cvv
 * @param int|null $nowTs
 * @return array{valid: bool, errors: array<string, string>, brand: string, brandLabel: string, last4: string, testDecline: bool}
 */
function validateCardPayment($cardNumber, $expiry, $cvv, $nowTs = null)
{
    $nowTs = $nowTs ?? time();
    $digits = preg_replace('/[\s-]+/', '', trim((string)$cardNumber));
    $expiry = trim((string)$expiry);
    $cvv = trim((string)$cvv);
    $errors = [];

    $brand = ctype_digit($digits) ? detectCardBrand($digits) : '';
    $lengths = ['visa' => [13, 16, 19], 'mastercard' => [16], 'amex' => [15]];

    if ($digits === '') {
        $errors['card_number'] = 'Please enter your card number.';
    } elseif (!ctype_digit($digits)) {
        $errors['card_number'] = 'Card number can only contain digits.';
    } elseif ($brand === '') {
        $errors['card_number'] = 'We only accept VISA, Mastercard and American Express.';
    } elseif (!in_array(strlen($digits), $lengths[$brand], true) || !passesLuhnCheck($digits)) {
        $errors['card_number'] = 'Card number is not valid.';
    }

    if (!preg_match('/^(\d{2})\s*\/\s*(\d{2}|\d{4})$/', $expiry, $m) || (int)$m[1] < 1 || (int)$m[1] > 12) {
        $errors['card_expiry'] = 'Enter the expiry date as MM/YY.';
    } else {
        $year = strlen($m[2]) === 2 ? 2000 + (int)$m[2] : (int)$m[2];
        // Card remains valid through the last day of its expiry month.
        $endOfMonth = mktime(23, 59, 59, (int)$m[1] + 1, 0, $year);
        if ($endOfMonth < $nowTs) {
            $errors['card_expiry'] = 'This card has expired.';
        }
    }

    $cvvLength = $brand === 'amex' ? 4 : 3;
    if (!preg_match('/^\d{' . $cvvLength . '}$/', $cvv)) {
        $errors['card_cvv'] = 'CVV must be ' . $cvvLength . ' digits' . ($brand === 'amex' ? ' for American Express.' : '.');
    }

    $labels = ['visa' => 'VISA', 'mastercard' => 'Mastercard', 'amex' => 'American Express'];
    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'brand' => $brand,
        'brandLabel' => $labels[$brand] ?? 'Card',
        'last4' => strlen($digits) >= 4 ? substr($digits, -4) : '',
        'testDecline' => $digits === DEMO_DECLINED_CARD,
    ];
}

/**
 * Validate password strength (at least 8 chars, 1 uppercase, 1 number, 1 special character).
 *
 * [US-01a AC2] [US-04 AC4] Password complexity policy.
 *
 * @param string $password
 * @return string Error message or '' if valid
 */
function getPasswordValidationError($password)
{
    $password = (string)$password;

    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one number.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Password must contain at least one special character.';
    }

    return '';
}

/**
 * Check whether a Date of Birth (DoB) is at least 17 years old as of today.
 *
 * [US-01a AC2] [US-09a AC1] Minimum age requirement for Self-Drive hire.
 *
 * @param string $dob
 * @return bool
 */
function isAtLeast17($dob)
{
    $dob = trim((string)$dob);
    if ($dob === '') {
        return false;
    }

    $birthTimestamp = strtotime($dob);
    if ($birthTimestamp === false) {
        return false;
    }

    // Add 17 years to birth date; if <= current time, customer is 17 or above
    $seventeenthBirthday = strtotime('+17 years', $birthTimestamp);
    if ($seventeenthBirthday === false) {
        return false;
    }

    return $seventeenthBirthday <= time();
}

/**
 * Backwards-compatible alias for isAtLeast17().
 *
 * @param string $dob
 * @return bool
 */
function isAtLeast18($dob)
{
    return isAtLeast17($dob);
}

/**
 * Check whether a signed-in customer has a DoB on file and is under 17.
 *
 * [US-09a AC1] Under-17 customers cannot access Hire without Driver (Self-Drive).
 *
 * @param array|null $user
 * @return bool
 */
function isCustomerUnder17($user)
{
    if (empty($user) || !is_array($user)) {
        return false;
    }
    $dob = trim((string)($user['dob'] ?? ''));
    if ($dob === '') {
        return false;
    }
    return !isAtLeast17($dob);
}

/**
 * Send no-cache HTTP headers on protected pages so browser Back after Sign Out cannot reopen them.
 *
 * [US-02 AC6] Session cache protection on authenticated pages.
 *
 * @return void
 */
function sendNoCacheHeaders()
{
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }
}

/**
 * Check whether a user meets service eligibility requirements to proceed to payment.
 *
 * @param array|null $user
 * @param string     $serviceType
 * @return bool
 */
function canProceedToSelfDrivePayment($user, $serviceType = 'self_drive')
{
    if (empty($user)) {
        return false;
    }

    if ($serviceType === 'self_drive') {
        return isAtLeast17($user['dob'] ?? '');
    }

    // Chauffeur service only requires signed-in customer
    return true;
}

/**
 * Check whether a customer profile has all required contact and identity fields.
 *
 * [US-01a] Profile completeness check before booking.
 *
 * @param array|null $user
 * @return bool
 */
function isUserProfileComplete($user)
{
    if (empty($user) || !is_array($user)) {
        return false;
    }

    $requiredFields = ['full_name', 'email', 'phone', 'address', 'dob'];
    foreach ($requiredFields as $field) {
        if (trim((string)($user[$field] ?? '')) === '') {
            return false;
        }
    }

    return true;
}

/**
 * Normalize a DD/MM/YYYY or YYYY-MM-DD date of birth string to YYYY-MM-DD (not in the future).
 *
 * @param string $dobInput
 * @return string Normalized ISO date or '' if invalid
 */
function normalizeDobToIso($dobInput)
{
    $dobInput = trim((string)$dobInput);
    if ($dobInput === '') {
        return '';
    }

    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $dobInput, $m)) {
        $day = (int)$m[1];
        $month = (int)$m[2];
        $year = (int)$m[3];
        if (checkdate($month, $day, $year)) {
            $iso = sprintf('%04d-%02d-%02d', $year, $month, $day);
            return (strtotime($iso) <= time()) ? $iso : '';
        }
        return '';
    }

    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dobInput, $m)) {
        $year = (int)$m[1];
        $month = (int)$m[2];
        $day = (int)$m[3];
        if (checkdate($month, $day, $year)) {
            return (strtotime($dobInput) <= time()) ? $dobInput : '';
        }
    }

    return '';
}

/**
 * Return the customer-facing label for a booking service and chauffeur type.
 *
 * @param string $service
 * @param string $chauffeurType
 * @return string
 */
function getServiceLabel($service, $chauffeurType = 'airport')
{
    if ($service !== 'chauffeur') {
        return 'Self-Drive Rental';
    }

    $labels = [
        'airport' => 'Chauffeur · Airport & Meet & Greet',
        'hotel' => 'Chauffeur · Hotel & City',
        'daily' => 'Chauffeur · Daily Hire (8h)',
        'long_journey' => 'Chauffeur · Long Journey',
    ];

    return $labels[$chauffeurType] ?? 'Executive Chauffeur Drive';
}

// ========================================================
// BOOKING PERSISTENCE & 10-MINUTE PAYMENT HOLD
// ========================================================

/**
 * Release vehicles from PENDING_PAYMENT holds whose 10-minute window has elapsed.
 *
 * [US-11a AC5] Transition expired payment holds to EXPIRED to free vehicle inventory.
 *
 * @param PDO $pdo
 * @return void
 */
function expireStalePendingBookings($pdo)
{
    $now = date('Y-m-d H:i:s');
    $sql = "UPDATE bookings
            SET status = 'EXPIRED',
                status_label = 'Payment Hold Expired',
                locked_until = NULL
            WHERE status = 'PENDING_PAYMENT'
              AND locked_until IS NOT NULL
              AND locked_until <= ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$now]);
}

/**
 * Map a raw bookings table row into the normalized application booking structure.
 *
 * @param array $row
 * @return array
 */
function mapBookingRow($row)
{
    $lockedUntil = $row['locked_until'] ?? null;
    $lockedTs = 0;
    if (!empty($lockedUntil)) {
        $lockedTs = (int)strtotime($lockedUntil);
    }

    $createdAt = '';
    $receiptDatePart = date('Ymd');
    if (!empty($row['created_at'])) {
        $createdTs = strtotime($row['created_at']);
        if ($createdTs !== false) {
            $createdAt = date('d/m/Y H:i', $createdTs);
            $receiptDatePart = date('Ymd', $createdTs);
        }
    }
    $bookingNumericId = (int)($row['id'] ?? 0);
    $receiptId = 'RCP-' . $receiptDatePart . '-' . str_pad((string)$bookingNumericId, 4, '0', STR_PAD_LEFT);

    $addons = [];
    if (!empty($row['addons_json'])) {
        $decodedAddons = json_decode((string)$row['addons_json'], true);
        if (is_array($decodedAddons)) {
            $addons = $decodedAddons;
        }
    }

    return [
        'id' => $bookingNumericId,
        'receiptId' => $receiptId,
        'ref' => $row['ref'] ?? '',
        'user_id' => (int)($row['user_id'] ?? 0),
        'user_email' => $row['user_email'] ?? '',
        'car_id' => $row['car_id'] ?? '',
        'type' => $row['type'] ?? '',
        'channel' => strtoupper((string)($row['channel'] ?? '')),
        'serviceTitle' => $row['service_title'] ?? '',
        'pickup' => $row['pickup'] ?? '',
        'dropoff' => $row['dropoff'] ?? '',
        'pickup_at' => $row['pickup_at'] ?? '',
        'return_at' => $row['return_at'] ?? '',
        'schedule' => $row['schedule'] ?? '',
        'durationLabel' => $row['duration_label'] ?? '',
        'vehicleType' => $row['vehicle_type'] ?? '',
        'driverName' => $row['driver_name'] ?? '',
        'driverVehicle' => $row['driver_vehicle'] ?? '',
        'paymentMethod' => $row['payment_method'] ?? '',
        'totalPayable' => (float)($row['total_payable'] ?? 0),
        'addons' => $addons,
        'passengers' => (int)($row['passengers'] ?? 0),
        'status' => strtoupper($row['status'] ?? 'CONFIRMED'),
        'statusLabel' => $row['status_label'] ?? '',
        'lockedUntil' => $lockedUntil,
        'lockedUntilTs' => $lockedTs,
        'createdAt' => $createdAt,
    ];
}

/**
 * Fetch active CONFIRMED and PENDING_PAYMENT bookings for availability conflict checks.
 *
 * @param PDO $pdo
 * @return array
 */
function getBookingsForAvailability($pdo)
{
    // Expire any stale 10-minute payment holds before evaluating availability.
    expireStalePendingBookings($pdo);

    $sql = "SELECT ref, user_id, car_id, pickup_at, return_at, status, locked_until
            FROM bookings
            WHERE status IN ('CONFIRMED', 'PENDING_PAYMENT')";
    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}

/**
 * Fetch all bookings belonging to the given user ID or email, newest first.
 *
 * @param PDO    $pdo
 * @param int    $userId
 * @param string $userEmail
 * @return array
 */
function getUserBookings($pdo, $userId, $userEmail = '')
{
    expireStalePendingBookings($pdo);

    $sql = "SELECT * FROM bookings
            WHERE user_id = ? OR (user_email != '' AND user_email = ?)
            ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$userId, (string)$userEmail]);
    $rows = $stmt->fetchAll();

    $list = [];
    foreach ($rows as $row) {
        $list[] = mapBookingRow($row);
    }
    return $list;
}

/**
 * Find a single booking record by its booking reference.
 *
 * @param PDO    $pdo
 * @param string $ref
 * @return array|null
 */
function findBookingByRef($pdo, $ref)
{
    expireStalePendingBookings($pdo);

    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE ref = ? LIMIT 1");
    $stmt->execute([$ref]);
    $row = $stmt->fetch();

    if (!$row) {
        return null;
    }
    return mapBookingRow($row);
}

/**
 * Insert a new booking record into MySQL.
 *
 * @param PDO   $pdo
 * @param array $data
 * @return void
 */
function createBookingRecord($pdo, $data)
{
    $addonsJson = null;
    if (!empty($data['addons']) && is_array($data['addons'])) {
        $addonsJson = json_encode(array_values($data['addons']), JSON_UNESCAPED_UNICODE);
    } elseif (!empty($data['addons_json'])) {
        $addonsJson = (string)$data['addons_json'];
    }

    $sql = "INSERT INTO bookings (
                ref, user_id, user_email, car_id, type, service_title,
                pickup, dropoff, pickup_at, return_at, schedule, duration_label,
                vehicle_type, driver_name, driver_vehicle, payment_method,
                total_payable, addons_json, passengers, status, status_label, locked_until
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['ref'],
        (int)($data['user_id'] ?? 0),
        $data['user_email'] ?? '',
        $data['car_id'] ?? '',
        $data['type'] ?? '',
        $data['service_title'] ?? '',
        $data['pickup'] ?? '',
        $data['dropoff'] ?? '',
        $data['pickup_at'] ?? '',
        $data['return_at'] ?? '',
        $data['schedule'] ?? '',
        $data['duration_label'] ?? '',
        $data['vehicle_type'] ?? '',
        $data['driver_name'] ?? '',
        $data['driver_vehicle'] ?? '',
        $data['payment_method'] ?? '',
        (float)($data['total_payable'] ?? 0),
        $addonsJson,
        max(0, (int)($data['passengers'] ?? 0)),
        $data['status'] ?? 'CONFIRMED',
        $data['status_label'] ?? '',
        $data['locked_until'] ?? null,
    ]);
}

/**
 * Confirm a PENDING_PAYMENT booking when payment succeeds within the 10-minute hold window.
 *
 * @param PDO    $pdo
 * @param string $ref
 * @param int    $userId
 * @param string $statusLabel
 * @param string $paymentMethod
 * @return bool
 */
function completePendingBooking($pdo, $ref, $userId, $statusLabel, $paymentMethod = '')
{
    $now = date('Y-m-d H:i:s');
    if ($paymentMethod !== '') {
        $sql = "UPDATE bookings
                SET status = 'CONFIRMED',
                    status_label = ?,
                    payment_method = ?,
                    locked_until = NULL
                WHERE ref = ?
                  AND user_id = ?
                  AND status = 'PENDING_PAYMENT'
                  AND locked_until IS NOT NULL
                  AND locked_until > ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$statusLabel, $paymentMethod, $ref, (int)$userId, $now]);
    } else {
        $sql = "UPDATE bookings
                SET status = 'CONFIRMED',
                    status_label = ?,
                    locked_until = NULL
                WHERE ref = ?
                  AND user_id = ?
                  AND status = 'PENDING_PAYMENT'
                  AND locked_until IS NOT NULL
                  AND locked_until > ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$statusLabel, $ref, (int)$userId, $now]);
    }

    return $stmt->rowCount() > 0;
}

/**
 * Check whether a booking's pick-up time has already passed.
 *
 * [US-21] Past-pickup bookings are no longer upcoming and cannot be self-cancelled.
 *
 * @param array    $booking
 * @param int|null $nowTs
 * @return bool
 */
function isBookingPickupPassed($booking, $nowTs = null)
{
    $nowTs = $nowTs ?? time();
    $pickupTs = strtotime((string)($booking['pickup_at'] ?? ''));
    return $pickupTs === false || $nowTs >= $pickupTs;
}

/**
 * Check whether a customer is allowed to self-cancel a booking online.
 * Only CONFIRMED bookings at least 24 hours before pick-up can be self-cancelled
 * (including bookings created via Call Centre), with no cancellation reason required.
 *
 * [US-21 AC1/AC2] [US-16 AC3] Online self-cancellation eligibility and 24-hour rule.
 *
 * @param array    $booking
 * @param int|null $nowTs
 * @return array{allowed: bool, reason: string} reason: 'ok' | 'not_cancellable' | 'pickup_passed' | 'within_24h'
 */
function canSelfCancelBooking($booking, $nowTs = null)
{
    $nowTs = $nowTs ?? time();
    if (strtoupper((string)($booking['status'] ?? '')) !== 'CONFIRMED') {
        return ['allowed' => false, 'reason' => 'not_cancellable'];
    }
    if (isBookingPickupPassed($booking, $nowTs)) {
        return ['allowed' => false, 'reason' => 'pickup_passed'];
    }
    $pickupTs = strtotime((string)$booking['pickup_at']);
    if ($nowTs > $pickupTs - 24 * 3600) {
        return ['allowed' => false, 'reason' => 'within_24h'];
    }
    return ['allowed' => true, 'reason' => 'ok'];
}

/**
 * Cancel a CONFIRMED booking (enforcing the 24-hour rule server-side) or release a
 * 10-minute PENDING_PAYMENT hold immediately.
 *
 * [US-21 AC1/AC2] Server-side 24-hour cancellation enforcement.
 *
 * @param PDO      $pdo
 * @param string   $ref
 * @param int      $userId
 * @param int|null $nowTs
 * @return bool
 */
function cancelBookingRecord($pdo, $ref, $userId, $nowTs = null)
{
    $nowTs = $nowTs ?? time();
    $booking = findBookingByRef($pdo, $ref);
    if (!$booking || (int)$booking['user_id'] !== (int)$userId) {
        return false;
    }

    if ($booking['status'] === 'PENDING_PAYMENT') {
        // Release unpaid 10-minute hold immediately without applying the 24-hour rule.
        $stmt = $pdo->prepare("UPDATE bookings
                SET status = 'CANCELLED',
                    status_label = 'Payment Hold Cancelled',
                    locked_until = NULL
                WHERE ref = ? AND user_id = ? AND status = 'PENDING_PAYMENT'");
        $stmt->execute([$ref, (int)$userId]);
        return $stmt->rowCount() > 0;
    }

    if (!canSelfCancelBooking($booking, $nowTs)['allowed']) {
        return false;
    }

    // Guard on pickup_at in SQL in case the booking schedule changed concurrently.
    $sql = "UPDATE bookings
            SET status = 'CANCELLED',
                status_label = 'Booking Cancelled (Refunded)',
                locked_until = NULL
            WHERE ref = ? AND user_id = ? AND status = 'CONFIRMED' AND pickup_at = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ref, (int)$userId, (string)$booking['pickup_at']]);

    return $stmt->rowCount() > 0;
}

/**
 * Permanently delete a CANCELLED or EXPIRED booking from customer history.
 *
 * @param PDO    $pdo
 * @param string $ref
 * @param int    $userId
 * @return bool
 */
function deleteBookingRecord($pdo, $ref, $userId)
{
    $sql = "DELETE FROM bookings
            WHERE ref = ? AND user_id = ? AND status IN ('CANCELLED', 'EXPIRED')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ref, (int)$userId]);

    return $stmt->rowCount() > 0;
}

// ========================================================
// LOCATION DIRECTORY & JOURNEY VALIDATION
// ========================================================

/**
 * Fetch supported London service-area locations for autocomplete suggestions.
 *
 * [US-10] Supported location directory.
 *
 * @param PDO $pdo
 * @return array
 */
function getSupportedLocations($pdo)
{
    $stmt = $pdo->query("SELECT id, label, keywords FROM locations WHERE is_supported = 1 ORDER BY label ASC");
    return $stmt->fetchAll();
}

/**
 * Normalize a location search query for matching.
 *
 * @param string $input
 * @return string
 */
function normalizeLocationQuery($input)
{
    $clean = trim((string)$input);
    $clean = preg_replace('/\s+/', ' ', $clean);
    return strtolower($clean);
}

/**
 * Find a location record matching the query by exact label or partial label/keywords.
 *
 * @param PDO    $pdo
 * @param string $input
 * @return array|null
 */
function findLocationByQuery($pdo, $input)
{
    $query = normalizeLocationQuery($input);
    if ($query === '') {
        return null;
    }

    // Prefer exact label match before falling back to partial keyword match.
    $exactStmt = $pdo->prepare("SELECT id, label, keywords, is_supported FROM locations WHERE LOWER(label) = ? LIMIT 1");
    $exactStmt->execute([$query]);
    $exact = $exactStmt->fetch();
    if ($exact) {
        return $exact;
    }

    // Flexible match against label or keywords.
    $like = '%' . $query . '%';
    $likeStmt = $pdo->prepare("
        SELECT id, label, keywords, is_supported
        FROM locations
        WHERE LOWER(label) LIKE ? OR LOWER(keywords) LIKE ?
        ORDER BY is_supported DESC, id ASC
        LIMIT 1
    ");
    $likeStmt->execute([$like, $like]);
    $match = $likeStmt->fetch();

    return $match ?: null;
}

/**
 * Validate passenger count entered by Call Centre staff against vehicle seat capacity.
 *
 * [US-12b AC2/AC3] Passenger count limits per vehicle.
 *
 * @param int|string $passengers
 * @param array      $vehicle
 * @return string Error message or '' if valid
 */
function getPassengerCountError($passengers, $vehicle)
{
    $seats = max(1, (int)($vehicle['seats'] ?? 4));
    $count = (int)$passengers;
    if ($count < 1) {
        return 'Please enter the number of passengers (at least 1).';
    }
    if ($count > $seats) {
        return 'This vehicle seats up to ' . $seats . ' passengers. Please reduce the number of passengers or choose a larger vehicle.';
    }
    return '';
}

/**
 * Verify that all required Step 2 journey fields are populated for the selected service.
 * Shared between GET Step 3 and POST payment submission.
 *
 * [US-10 AC4/AC5] Required journey fields per service type.
 *
 * @param string $service
 * @param string $chauffeurType
 * @param array  $fields
 * @return bool
 */
function hasRequiredJourneyFields($service, $chauffeurType, $fields)
{
    $get = function ($key) use ($fields) {
        return trim((string)($fields[$key] ?? ''));
    };

    if ($service === 'self_drive') {
        return $get('pickup') !== '';
    }
    if ($chauffeurType === 'airport') {
        return $get('airport') !== '' && $get('terminal') !== '' && $get('gate') !== ''
            && $get('return_location') !== ''
            && (empty($fields['meet_greet']) || $get('meet_greet_name') !== '');
    }
    if ($chauffeurType === 'hotel') {
        return $get('hotel_name') !== '' && $get('pickup') !== '' && $get('return_location') !== '';
    }
    if ($chauffeurType === 'daily') {
        return $get('pickup') !== '';
    }
    if ($chauffeurType === 'long_journey') {
        return $get('pickup') !== '' && $get('return_location') !== '';
    }
    return false;
}

/**
 * Validate pick-up and drop-off locations against the supported London service area
 * and enforce distinct pick-up/drop-off for point-to-point Chauffeur journeys.
 *
 * [US-10 AC3] [US-12b AC3] Service area validation and distinct chauffeur endpoints.
 *
 * @param PDO    $pdo
 * @param string $service
 * @param string $chauffeurType
 * @param string $pickupInput
 * @param string $dropoffInput
 * @return array{valid: bool, error: string, pickupLabel: string, dropoffLabel: string}
 */
function validateBookingLocations($pdo, $service, $chauffeurType, $pickupInput, $dropoffInput = '')
{
    $pickupLoc = findLocationByQuery($pdo, $pickupInput);
    if (!$pickupLoc) {
        return [
            'valid' => false,
            'error' => 'Pick-up location not recognised. Please enter a valid London street, station, or landmark.',
            'pickupLabel' => '',
            'dropoffLabel' => '',
        ];
    }

    if ((int)$pickupLoc['is_supported'] !== 1) {
        return [
            'valid' => false,
            'error' => 'Pick-up location is outside our supported London service area.',
            'pickupLabel' => '',
            'dropoffLabel' => '',
        ];
    }

    $dropoffClean = trim((string)$dropoffInput);

    // Self-Drive and Chauffeur Daily Hire allow an empty drop-off location.
    if ($dropoffClean === '') {
        if ($service === 'self_drive') {
            return [
                'valid' => true,
                'error' => '',
                'pickupLabel' => $pickupLoc['label'],
                'dropoffLabel' => $pickupLoc['label'],
            ];
        }
        if ($chauffeurType === 'daily') {
            return [
                'valid' => true,
                'error' => '',
                'pickupLabel' => $pickupLoc['label'],
                'dropoffLabel' => 'As directed by passenger',
            ];
        }
        return [
            'valid' => false,
            'error' => 'Please enter a valid drop-off destination.',
            'pickupLabel' => '',
            'dropoffLabel' => '',
        ];
    }

    $dropoffLoc = findLocationByQuery($pdo, $dropoffClean);
    if (!$dropoffLoc) {
        return [
            'valid' => false,
            'error' => 'Drop-off location not recognised. Please enter a valid London street, station, or landmark.',
            'pickupLabel' => '',
            'dropoffLabel' => '',
        ];
    }

    if ((int)$dropoffLoc['is_supported'] !== 1) {
        return [
            'valid' => false,
            'error' => 'Drop-off location is outside our supported London service area.',
            'pickupLabel' => '',
            'dropoffLabel' => '',
        ];
    }

    // Chauffeur Drive (except Daily Hire) disallows identical pick-up and drop-off locations.
    if ($service === 'chauffeur' && $chauffeurType !== 'daily' && (int)$pickupLoc['id'] === (int)$dropoffLoc['id']) {
        return [
            'valid' => false,
            'error' => 'For Chauffeur Drive, pick-up and drop-off locations cannot be the same.',
            'pickupLabel' => '',
            'dropoffLabel' => '',
        ];
    }

    return [
        'valid' => true,
        'error' => '',
        'pickupLabel' => $pickupLoc['label'],
        'dropoffLabel' => $dropoffLoc['label'],
    ];
}

// ========================================================
// CALL CENTRE CUSTOMER LOOKUP, VERIFICATION & ONBOARDING
// ========================================================

/**
 * Normalize a phone number by stripping spaces, hyphens, and parentheses.
 *
 * @param string $phone
 * @return string
 */
function normalizePhoneNumber($phone)
{
    return preg_replace('/[\s\-\(\)]+/', '', trim((string)$phone));
}

/**
 * Find a user record by ID (used to populate Customer Details on receipts).
 *
 * [US-19 AC3] Customer details lookup for receipt rendering.
 *
 * @param PDO $pdo
 * @param int $userId
 * @return array|null
 */
function findUserById($pdo, $userId)
{
    $id = (int)$userId;
    if ($id <= 0) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT id, full_name, email, phone, address, dob, role, is_active, created_at
        FROM users
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    return $user ?: null;
}

/**
 * Verify that the Call Centre's active acting_customer session still exists in DB
 * and refresh its cached profile fields; clears the session if deleted.
 *
 * @param PDO $pdo
 * @return bool
 */
function refreshActingCustomer($pdo)
{
    if (empty($_SESSION['acting_customer']['id'])) {
        return true;
    }

    $row = findUserById($pdo, (int)$_SESSION['acting_customer']['id']);
    if (!$row || ($row['role'] ?? 'customer') !== 'customer') {
        unset($_SESSION['acting_customer'], $_SESSION['call_centre_notice']);
        return false;
    }

    // Sync latest profile details in case the customer updated them elsewhere.
    $_SESSION['acting_customer']['full_name'] = $row['full_name'];
    $_SESSION['acting_customer']['email'] = $row['email'];
    $_SESSION['acting_customer']['phone'] = $row['phone'] ?? '';
    $_SESSION['acting_customer']['address'] = $row['address'] ?? '';
    $_SESSION['acting_customer']['dob'] = $row['dob'] ?? '';
    return true;
}

/**
 * Find a customer account by email address or normalized phone number.
 *
 * [US-12a] Call Centre customer lookup.
 *
 * @param PDO    $pdo
 * @param string $keyword
 * @return array|null
 */
function findUserByEmailOrPhone($pdo, $keyword)
{
    $clean = trim((string)$keyword);
    if ($clean === '') {
        return null;
    }

    // Prioritize exact email match before falling back to normalized phone lookup.
    $stmt = $pdo->prepare("
        SELECT id, full_name, email, phone, address, dob, card_number, card_expiry, role, is_active, created_at
        FROM users
        WHERE role = 'customer' AND LOWER(email) = LOWER(?)
        LIMIT 1
    ");
    $stmt->execute([$clean]);
    $user = $stmt->fetch();
    if ($user) {
        return $user;
    }

    // Fall back to normalized phone number comparison.
    $normalizedInput = normalizePhoneNumber($clean);
    if ($normalizedInput === '') {
        return null;
    }

    $stmt = $pdo->query("
        SELECT id, full_name, email, phone, address, dob, card_number, card_expiry, role, is_active, created_at
        FROM users
        WHERE role = 'customer' AND phone <> ''
    ");
    foreach ($stmt->fetchAll() as $row) {
        if (normalizePhoneNumber($row['phone']) === $normalizedInput) {
            return $row;
        }
    }

    return null;
}

/**
 * Verify a caller's identity by matching Full Name and Date of Birth before unlocking their profile.
 *
 * [US-24a AC2] Two-factor caller identity verification.
 *
 * @param array|null $user
 * @param string     $fullNameInput
 * @param string     $secondaryInput
 * @return bool
 */
function verifyCustomerIdentity($user, $fullNameInput, $secondaryInput)
{
    if (!$user || empty($user['id'])) {
        return false;
    }

    $normName = function ($val) {
        return strtolower(preg_replace('/\s+/', ' ', trim((string)$val)));
    };

    if ($normName($fullNameInput) === '' || $normName($fullNameInput) !== $normName($user['full_name'] ?? '')) {
        return false;
    }

    $secClean = trim((string)$secondaryInput);
    if ($secClean === '') {
        return false;
    }

    $storedDob = trim((string)($user['dob'] ?? ''));
    $inputDobIso = normalizeDobToIso($secClean);
    return $storedDob !== '' && $inputDobIso !== '' && $inputDobIso === $storedDob;
}

/**
 * Generate a compliant default password (8+ chars, uppercase, lowercase, digit, special char).
 *
 * @return string
 */
function generateDefaultCustomerPassword()
{
    $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lower = 'abcdefghjkmnpqrstuvwxyz';
    $digits = '23456789';
    $special = '!@#$%*';
    $all = $upper . $lower . $digits;

    $chars = [
        $upper[random_int(0, strlen($upper) - 1)],
        $lower[random_int(0, strlen($lower) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
        $special[random_int(0, strlen($special) - 1)],
    ];

    for ($i = 0; $i < 6; $i++) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }

    shuffle($chars);
    return implode('', $chars);
}

/**
 * Quickly provision an active customer account for an unregistered phone caller,
 * enforcing email/UK-phone uniqueness and issuing a temporary password.
 *
 * [US-24b AC2-AC6] Call Centre quick customer registration.
 *
 * @param PDO   $pdo
 * @param array $data
 * @return array
 */
function createQuickActiveUser($pdo, $data)
{
    $fullName = trim((string)($data['full_name'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $phone = trim((string)($data['phone'] ?? ''));
    $address = trim((string)($data['address'] ?? ''));
    $dobInput = trim((string)($data['dob'] ?? ''));
    $dobIso = normalizeDobToIso($dobInput);

    if ($fullName === '' || $email === '' || $phone === '' || $dobInput === '') {
        return ['ok' => false, 'error' => 'Please fill in all required customer details (Full Name, Email, Phone, Date of Birth).'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Please enter a valid email address.'];
    }
    if ($dobIso === '') {
        return ['ok' => false, 'error' => 'Please enter a valid Date of Birth in DD/MM/YYYY or YYYY-MM-DD format.'];
    }

    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
    $checkStmt->execute([$email]);
    if ($checkStmt->fetch()) {
        return ['ok' => false, 'error' => 'An account with this email already exists. Please search and verify the existing customer instead.'];
    }
    // Normalize UK prefixes (+44 / 0044 / 0) so equivalent numbers are treated as duplicates.
    $ukPhone = function ($value) {
        return preg_replace('/^(\+44|0044)/', '0', normalizePhoneNumber($value));
    };
    $phoneNorm = $ukPhone($phone);
    if ($phoneNorm !== '') {
        foreach ($pdo->query("SELECT phone FROM users WHERE phone <> ''")->fetchAll(PDO::FETCH_COLUMN) as $existingPhone) {
            if ($ukPhone($existingPhone) === $phoneNorm) {
                return ['ok' => false, 'error' => 'An account with this phone number already exists. Please search and verify the existing customer instead.'];
            }
        }
    }

    $plainPassword = generateDefaultCustomerPassword();
    $hash = password_hash($plainPassword, PASSWORD_DEFAULT);

    $insertStmt = $pdo->prepare("
        INSERT INTO users (full_name, email, phone, address, dob, card_number, card_expiry, role, password_hash, is_active, activation_token)
        VALUES (?, ?, ?, ?, ?, '', '', 'customer', ?, 1, '')
    ");
    $insertStmt->execute([$fullName, $email, $phone, $address, $dobIso, $hash]);

    $newId = (int)$pdo->lastInsertId();
    try {
        // Column is added by database/ecar_admin_staff.sql.
        $pdo->prepare("UPDATE users SET must_change_password = 1 WHERE id = ?")->execute([$newId]);
    } catch (Throwable $e) {
    }
    $fetchStmt = $pdo->prepare("SELECT id, full_name, email, phone, address, dob, card_number, card_expiry, role, is_active, created_at FROM users WHERE id = ? LIMIT 1");
    $fetchStmt->execute([$newId]);
    $user = $fetchStmt->fetch();

    return [
        'ok' => true,
        'user' => $user,
        'default_password' => $plainPassword,
    ];
}

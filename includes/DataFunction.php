<?php
/**
 * Các hàm xử lý logic đặt xe (Tầng 2)
 */

date_default_timezone_set('Europe/London');

// Hàm phụ: Tạo mốc giờ mặc định chẵn 30 phút (sau hiện tại ít nhất 1 tiếng, thuê 3 tiếng)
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

// Hàm 1: Kiểm tra ngày giờ nhận/trả xe và tính số giờ thuê (bước 0.5h, tối thiểu 3h, đặt trước tối thiểu 30p)
function parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime)
{
    $pickupStr = trim($pickupDate) . ' ' . trim($pickupTime);
    $returnStr = trim($returnDate) . ' ' . trim($returnTime);

    $pickupTimestamp = strtotime($pickupStr);
    $returnTimestamp = strtotime($returnStr);

    // Kiểm tra định dạng ngày giờ hợp lệ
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

    // Kiểm tra thời gian nhận xe không ở quá khứ và cách hiện tại ít nhất 30 phút (US-09a AC1, US-10 AC2)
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

    // Kiểm tra giờ trả xe phải sau giờ nhận xe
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

    // Kiểm tra thời lượng thuê tối thiểu 3 giờ (US-09a AC1, US-11b AC1)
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

    // Tính tổng số giờ theo bội số 0.5h (30 phút)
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

// Hàm 2: Đổi số giờ sang chữ dễ đọc (vd: "3 Hours Rental (3h)", "3.5 Hours Rental (3.5h)")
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

// Hàm 3: Kiểm tra 1 chiếc xe có trống trong khoảng thời gian khách chọn không
function isVehicleAvailable($carId, $reqStart, $reqEnd, $bookings, $ignoreRef = '')
{
    $now = time();

    foreach ($bookings as $booking) {
        $status = strtoupper($booking['status'] ?? '');

        // Bỏ qua đơn đã hủy hoặc đã hết hạn giữ xe
        if ($status === 'CANCELLED' || $status === 'EXPIRED') {
            continue;
        }

        // Bỏ qua chính đơn đang thanh toán lại (nếu có)
        if ($ignoreRef !== '' && ($booking['ref'] ?? '') === $ignoreRef) {
            continue;
        }

        // Với đơn đang chờ thanh toán (PENDING_PAYMENT), chỉ khóa xe nếu còn trong hạn 10 phút
        if ($status === 'PENDING_PAYMENT') {
            $lockedUntil = $booking['locked_until'] ?? '';
            $lockedTs = $lockedUntil !== '' ? strtotime($lockedUntil) : false;
            if ($lockedTs === false || $lockedTs <= $now) {
                continue;
            }
        }

        // Bỏ qua nếu không phải xe đang xét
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

        // Nếu hai khoảng thời gian bị giao nhau -> xe đã bận
        if ($bStart < $reqEnd && $bEnd > $reqStart) {
            return false;
        }
    }

    return true;
}

// Helper: Kiểm tra xe có hỗ trợ loại dịch vụ (self_drive / chauffeur) hay không
function vehicleSupportsService($vehicle, $service = 'all')
{
    if ($service === '' || $service === 'all') {
        return true;
    }
    $serviceType = $vehicle['serviceType'] ?? 'both';
    if ($serviceType !== 'both' && $serviceType !== $service) {
        return false;
    }
    // Hire with Driver: xe lấy từ DB phải có tài xế đang Available
    if ($service === 'chauffeur' && array_key_exists('driver', $vehicle)) {
        return !empty($vehicle['driver']) && ($vehicle['driver']['status'] ?? 'Available') === 'Available';
    }
    return true;
}

// Helper: Trích xuất hãng xe (Brand) từ tên xe để lọc ở trang duyệt xe (US-09a AC2)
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

// Helper: Chuẩn hóa dữ liệu 1 dòng từ bảng cars (+ LEFT JOIN drivers) thành cấu trúc chuẩn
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

// Lấy danh sách xe từ MySQL (kèm thông tin tài xế), có thể lọc theo service ('self_drive' | 'chauffeur' | 'all')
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
        // Hire with Driver: xe phải có tài xế đang Available (xe chưa có tài xế thì không cho đặt có tài xế)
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

// Lấy chi tiết 1 xe kèm tài xế theo car_id từ MySQL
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

// Hàm 4: Lọc ra danh sách tất cả các xe đang trống (theo Car Size và Service Type nếu có chọn)
function getAvailableVehicles($vehicles, $reqStart, $reqEnd, $bookings, $carSize = 'all', $service = 'all')
{
    $availableList = [];

    foreach ($vehicles as $vehicle) {
        // Lọc theo loại dịch vụ (self_drive / chauffeur) nếu xe có serviceType
        if (!vehicleSupportsService($vehicle, $service)) {
            continue;
        }

        // Nếu người dùng chọn 1 car size cụ thể thì lọc theo category đó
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

// Hàm 4a: Sắp xếp danh sách xe theo lựa chọn của khách ở Step 1
// $sort: 'default' | 'rating_desc' | 'price_asc' | 'price_desc' | 'seats_desc'
function sortVehicles($vehicles, $sort = 'default', $service = 'self_drive')
{
    if ($sort === 'default' || count($vehicles) < 2) {
        return $vehicles;
    }

    // Giá theo ngày đúng với loại dịch vụ đang xem (Chauffeur dùng chauffeurPrice)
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
            // Cùng số ghế thì xe rẻ hơn đứng trước
            return $cmp !== 0 ? $cmp : ($rateOf($a) <=> $rateOf($b));
        }
        $cmp = $rateOf($a) <=> $rateOf($b);
        if ($sort === 'price_desc') {
            $cmp = -$cmp;
        }
        // Cùng giá thì sắp theo tên để thứ tự luôn ổn định
        return $cmp !== 0 ? $cmp : strcmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
    });

    return $vehicles;
}

// Hàm 4c: Lọc xe theo số ghế, hãng xe (brand) và rating tối thiểu (US-09a AC2)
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

// Helper: Lấy danh sách hãng xe duy nhất để đổ vào dropdown filter (US-09a AC2)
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

// Helper: Chọn 1 xe được đề xuất có rating cao nhất trong danh sách xe còn trống (US-09a AC5)
function getHighestRatedRecommendedCar($availableVehicles)
{
    if (empty($availableVehicles)) {
        return null;
    }
    $sorted = sortVehicles($availableVehicles, 'rating_desc');
    return $sorted[0] ?? null;
}

// Hàm 4b: Tìm các khung giờ lân cận còn xe trống khi khung giờ hiện tại hết xe (US-11a)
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

// Hàm 5: Tìm thông tin 1 xe theo id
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
 * Kiểm tra đơn có được giảm 15% đặt online không (US-11b AC2).
 * - MỌI đơn đặt online đều được giảm 15% trên Net (không còn giới hạn "lần đầu").
 * - Call Centre ($isCallCentreMode = true) / đặt trực tiếp: không giảm.
 * - Đơn sửa đổi online (US-20 AC2) vẫn giữ mức giảm vì vẫn là kênh online.
 * Giữ nguyên chữ ký hàm ($pdo, $activeUser) để không phải sửa nơi gọi.
 */
function isEligibleForFirstOnlineBookingDiscount($pdo, $activeUser, $isCallCentreMode = false)
{
    return !$isCallCentreMode;
}

// Hàm 6: Tính tiền thuê xe theo giờ (US-11b: Net = hourly rate * hours + fixed add-ons; Online -15%, sau đó + VAT 20%)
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

    // Phụ phí khứ hồi cho dịch vụ đường dài (Long Journey Round Trip)
    if (!empty($extraOptions['round_trip'])) {
        $baseFare = round($baseFare * 1.8, 2);
    }

    // Tính tiền phụ kiện / dịch vụ đi kèm (thu 1 lần cố định theo chuyến)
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
        $addonsTotal += 15.0; // Phí Meet & Greet đón tại sảnh sân bay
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
    $discount = $applyDiscount ? round($subtotal * 0.15, 2) : 0.0; // Giảm 15% đặt online (nếu áp dụng)
    $afterDiscount = round($subtotal - $discount, 2);
    $vat = round($afterDiscount * 0.20, 2);       // Thuế VAT 20%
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

// Đơn có đặt qua kênh online không (US-11b AC2). Call Centre / trả tiền tại chỗ = không phải online
function isOnlineChannelBooking($booking)
{
    $channel = strtoupper(trim((string)($booking['channel'] ?? '')));
    if ($channel !== '') {
        return $channel === 'ONLINE';
    }
    return !in_array($booking['paymentMethod'] ?? '', ['Pay to Driver', 'Pay at Pickup'], true);
}

// Số giờ tính tiền từ pickup_at / return_at đã lưu (giống parseRentalSchedule: làm tròn lên 0.5h, tối thiểu 3h). 0 = không xác định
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
 * Tính lại chi tiết hóa đơn (US-19 AC3/AC5) từ dữ liệu đơn: giá/giờ của xe, số giờ, add-on, kênh đặt.
 * - Tính lại bằng calculateRentalPrice() và chọn phương án khớp đúng tổng tiền đã thu
 *   (online: có giảm 15%; đơn online cũ trước khi bỏ luật "lần đầu" có thể không giảm; Call Centre: không giảm).
 * - Nếu không tính lại được (thiếu xe / giá xe đã đổi) thì tách ngược từ tổng tiền theo đúng kênh đặt.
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

    // Dự phòng: tách ngược từ tổng tiền theo kênh đặt (online -15%, còn lại không giảm)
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

// Nhận diện hãng thẻ từ dãy số (US-17a AC2: chỉ chấp nhận VISA, Mastercard, American Express)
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

// Thuật toán Luhn để kiểm tra số thẻ hợp lệ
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

// Thẻ test luôn bị ngân hàng từ chối, dùng để demo luồng Payment Failed + Hold 10 phút (US-17a AC2)
const DEMO_DECLINED_CARD = '4000000000000002';

// Kiểm tra số thẻ, ngày hết hạn (MM/YY) và CVV trước khi thanh toán (US-17a AC2)
// Trả về ['valid', 'errors' => [field => message], 'brand', 'brandLabel', 'last4', 'testDecline']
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
        // Thẻ còn hiệu lực đến hết ngày cuối cùng của tháng hết hạn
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

// Check password strength: at least 8 chars, 1 uppercase, 1 number, 1 special character (US-01a AC2 & US-04 AC4)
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

// Check if Date of Birth (DoB) is at least 17 years old as of today (US-01a AC2 & US-09a AC1)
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

// Keep isAtLeast18() alias calling isAtLeast17() for backwards compatibility
function isAtLeast18($dob)
{
    return isAtLeast17($dob);
}

// Check if a signed-in customer has a DoB on file and is under 17 (cannot access Hire without Driver - US-09a AC1)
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

// Prevent browser caching on protected pages so Back button after Sign Out cannot reopen them (US-02 AC6)
function sendNoCacheHeaders()
{
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }
}

// Check if user meets requirements to proceed to payment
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

// Hàm 8b: Kiểm tra hồ sơ khách hàng đã đầy đủ thông tin liên hệ chưa (US-01a)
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

// Hàm 8c: Chuyển ngày sinh DD/MM/YYYY hoặc YYYY-MM-DD sang YYYY-MM-DD hợp lệ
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

// Hàm 9: Lấy tên hiển thị của loại dịch vụ đặt xe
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
// TẦNG DỮ LIỆU BOOKING (MYSQL - KHÓA XE 10 PHÚT)
// ========================================================

// 1. Tự động mở khóa các đơn PENDING_PAYMENT đã quá 10 phút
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

// 2. Đổi 1 dòng dữ liệu từ MySQL thành mảng dễ dùng cho giao diện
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

// 3. Lấy các đơn đang giữ xe (CONFIRMED hoặc PENDING_PAYMENT) để kiểm tra trùng lịch
function getBookingsForAvailability($pdo)
{
    // Trước khi kiểm tra, dọn dẹp các đơn đã hết hạn 10 phút
    expireStalePendingBookings($pdo);

    $sql = "SELECT ref, user_id, car_id, pickup_at, return_at, status, locked_until
            FROM bookings
            WHERE status IN ('CONFIRMED', 'PENDING_PAYMENT')";
    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}

// 4. Lấy danh sách đơn đặt xe của user đang đăng nhập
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

// 5. Tìm 1 đơn đặt xe theo mã ref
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

// 6. Thêm 1 đơn đặt xe mới vào MySQL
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

// 7. Khi user thanh toán lại thành công trong 10 phút -> đổi sang CONFIRMED và bỏ khóa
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

// Giờ nhận xe đã qua chưa (đơn đã qua giờ nhận xe không còn là "Upcoming" và không được hủy - US-21)
function isBookingPickupPassed($booking, $nowTs = null)
{
    $nowTs = $nowTs ?? time();
    $pickupTs = strtotime((string)($booking['pickup_at'] ?? ''));
    return $pickupTs === false || $nowTs >= $pickupTs;
}

/**
 * Khách có được tự hủy đơn online không (US-21 AC1/AC2, US-16 AC3).
 * - Chỉ đơn CONFIRMED; được hủy khi now <= giờ nhận xe - 24h (áp dụng cả đơn tạo qua Call Centre).
 * - Không yêu cầu lý do hủy.
 * Trả về ['allowed' => bool, 'reason' => 'ok' | 'not_cancellable' | 'pickup_passed' | 'within_24h'].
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

// 8. Hủy đơn đặt xe (hoặc hủy giữ xe 10 phút để mở khóa ngay)
// Đơn CONFIRMED: kiểm tra lại luật 24h ở server ngay lúc khách xác nhận hủy (US-21 AC1/AC2)
function cancelBookingRecord($pdo, $ref, $userId, $nowTs = null)
{
    $nowTs = $nowTs ?? time();
    $booking = findBookingByRef($pdo, $ref);
    if (!$booking || (int)$booking['user_id'] !== (int)$userId) {
        return false;
    }

    if ($booking['status'] === 'PENDING_PAYMENT') {
        // Hủy giữ xe 10 phút (chưa thanh toán) - không áp dụng luật 24h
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

    // Điều kiện pickup_at trong SQL chặn thêm trường hợp đơn bị đổi giờ giữa lúc đọc và lúc cập nhật
    $sql = "UPDATE bookings
            SET status = 'CANCELLED',
                status_label = 'Booking Cancelled (Refunded)',
                locked_until = NULL
            WHERE ref = ? AND user_id = ? AND status = 'CONFIRMED' AND pickup_at = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ref, (int)$userId, (string)$booking['pickup_at']]);

    return $stmt->rowCount() > 0;
}

// 9. Xóa đơn đã hủy hoặc đã hết hạn khỏi lịch sử
function deleteBookingRecord($pdo, $ref, $userId)
{
    $sql = "DELETE FROM bookings
            WHERE ref = ? AND user_id = ? AND status IN ('CANCELLED', 'EXPIRED')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ref, (int)$userId]);

    return $stmt->rowCount() > 0;
}

// ========================================================
// TẦNG DỮ LIỆU ĐỊA ĐIỂM (MYSQL - LOCATION VALIDATION US-10)
// ========================================================

// 1. Lấy danh sách địa điểm hợp lệ (trong vùng phục vụ London) để gợi ý
function getSupportedLocations($pdo)
{
    $stmt = $pdo->query("SELECT id, label, keywords FROM locations WHERE is_supported = 1 ORDER BY label ASC");
    return $stmt->fetchAll();
}

// 2. Chuẩn hóa chuỗi tìm kiếm địa điểm
function normalizeLocationQuery($input)
{
    $clean = trim((string)$input);
    $clean = preg_replace('/\s+/', ' ', $clean);
    return strtolower($clean);
}

// 3. Tìm địa điểm khớp theo label hoặc keywords trong bảng locations
function findLocationByQuery($pdo, $input)
{
    $query = normalizeLocationQuery($input);
    if ($query === '') {
        return null;
    }

    // Ưu tiên khớp chính xác label trước
    $exactStmt = $pdo->prepare("SELECT id, label, keywords, is_supported FROM locations WHERE LOWER(label) = ? LIMIT 1");
    $exactStmt->execute([$query]);
    $exact = $exactStmt->fetch();
    if ($exact) {
        return $exact;
    }

    // Tìm khớp linh hoạt theo label hoặc keywords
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

// 3b. Kiểm tra các trường bắt buộc ở Step 2 theo từng loại dịch vụ (US-10 AC4/AC5).
// Dùng chung cho GET Step 3 và POST thanh toán. Trả về true nếu đủ thông tin.
// Kiểm tra số hành khách nhân viên Call Centre nhập (US-12b AC2/AC3: passenger limits).
// Trả về '' nếu hợp lệ, ngược lại là thông báo lỗi.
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

// 4. Kiểm tra hợp lệ điểm đón & điểm trả theo quy tắc US-10 AC3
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

    // Self-Drive hoặc Chauffeur Daily Hire cho phép bỏ trống điểm trả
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

    // Chauffeur Drive (trừ Daily Hire) không cho phép điểm đón và điểm trả trùng nhau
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
// TẦNG DỮ LIỆU CALL CENTRE (US-12a, US-24a, US-24b)
// ========================================================

// 1. Chuẩn hóa số điện thoại để so khớp linh hoạt (bỏ khoảng trắng, dấu gạch, ngoặc)
function normalizePhoneNumber($phone)
{
    return preg_replace('/[\s\-\(\)]+/', '', trim((string)$phone));
}

// 1b. Tìm user theo ID để lấy Customer Details cho Receipt (US-19 AC3)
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

// 1c. Kiểm tra lại khách Call Centre đang mở (session acting_customer) còn tồn tại trong DB không.
// Nếu khách đã bị xóa -> đóng hồ sơ và trả về false để controller báo cho nhân viên.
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

    // Đồng bộ thông tin mới nhất (phòng trường hợp hồ sơ được sửa ở nơi khác)
    $_SESSION['acting_customer']['full_name'] = $row['full_name'];
    $_SESSION['acting_customer']['email'] = $row['email'];
    $_SESSION['acting_customer']['phone'] = $row['phone'] ?? '';
    $_SESSION['acting_customer']['address'] = $row['address'] ?? '';
    $_SESSION['acting_customer']['dob'] = $row['dob'] ?? '';
    return true;
}

// 2. Tìm khách hàng theo Email hoặc Số điện thoại (US-12a)
function findUserByEmailOrPhone($pdo, $keyword)
{
    $clean = trim((string)$keyword);
    if ($clean === '') {
        return null;
    }

    // Ưu tiên tìm chính xác theo email nếu có dạng email hoặc khớp cột email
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

    // Tìm theo số điện thoại đã chuẩn hóa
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

// 3. Xác minh danh tính người gọi: Họ tên + Ngày sinh (US-24a AC2)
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

// 4. Sinh mật khẩu mặc định đạt chuẩn bảo mật (8+ ký tự, có chữ hoa, số, ký tự đặc biệt)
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

// 5. Tạo nhanh tài khoản Active cho khách gọi điện chưa có tài khoản (US-24b)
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
    // So khớp SĐT theo chuẩn UK: +44 / 0044 / 0 là cùng một số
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
        // Cột có sau khi import ecar_admin_staff.sql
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

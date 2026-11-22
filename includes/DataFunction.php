<?php
/**
 * Các hàm xử lý logic đặt xe (Tầng 2)
 */

// Hàm 1: Kiểm tra ngày giờ nhận/trả xe và tính số giờ, số ngày thuê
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
            'error' => 'Ngày giờ nhận hoặc trả xe không hợp lệ.',
            'pickupTimestamp' => 0,
            'returnTimestamp' => 0,
            'pickupStr' => '',
            'returnStr' => '',
            'pickupDisplay' => $pickupStr,
            'returnDisplay' => $returnStr,
            'hours' => 0,
            'days' => 1,
            'durationLabel' => '',
        ];
    }

    // Kiểm tra giờ trả xe phải sau giờ nhận xe
    if ($returnTimestamp <= $pickupTimestamp) {
        return [
            'valid' => false,
            'error' => 'Thời gian trả xe phải sau thời gian nhận xe.',
            'pickupTimestamp' => $pickupTimestamp,
            'returnTimestamp' => $returnTimestamp,
            'pickupStr' => date('Y-m-d H:i', $pickupTimestamp),
            'returnStr' => date('Y-m-d H:i', $returnTimestamp),
            'pickupDisplay' => date('d/m/Y H:i', $pickupTimestamp),
            'returnDisplay' => date('d/m/Y H:i', $returnTimestamp),
            'hours' => 0,
            'days' => 1,
            'durationLabel' => 'Invalid return time',
        ];
    }

    // Tính tổng số giờ và số ngày thuê (làm tròn lên)
    $diffSeconds = $returnTimestamp - $pickupTimestamp;
    $hours = (int)ceil($diffSeconds / 3600);
    if ($hours < 1) {
        $hours = 1;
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

// Hàm 2: Đổi số giờ sang chữ dễ đọc (vd: "1 Day Rental (24h)")
function formatRentalDurationLabel($totalHours)
{
    if ($totalHours < 24) {
        $unit = ($totalHours === 1) ? ' Hour Rental (' : ' Hours Rental (';
        return $totalHours . $unit . $totalHours . 'h)';
    }

    $days = (int)floor($totalHours / 24);
    $remHours = $totalHours % 24;
    $dayLabel = $days . (($days === 1) ? ' Day' : ' Days');

    if ($remHours === 0) {
        return $dayLabel . ' Rental (' . $totalHours . 'h)';
    }

    return $dayLabel . ' ' . $remHours . 'h Rental (' . $totalHours . 'h)';
}

// Hàm 3: Kiểm tra 1 chiếc xe có trống trong khoảng thời gian khách chọn không
function isVehicleAvailable($carId, $reqStart, $reqEnd, $bookings)
{
    foreach ($bookings as $booking) {
        // Bỏ qua đơn đã hủy
        if (($booking['status'] ?? '') === 'CANCELLED') {
            continue;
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

// Hàm 4: Lọc ra danh sách tất cả các xe đang trống (và đúng Car Size nếu có chọn)
function getAvailableVehicles($vehicles, $reqStart, $reqEnd, $bookings, $carSize = 'all')
{
    $availableList = [];

    foreach ($vehicles as $vehicle) {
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

// Hàm 4b: Tìm các khung giờ lân cận còn xe trống khi khung giờ hiện tại hết xe (US-11a)
function findAlternativeSchedules($vehicles, $reqStart, $reqEnd, $bookings, $carSize = 'all', $limit = 4)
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
        $available = getAvailableVehicles($vehicles, $altStart, $altEnd, $bookings, $carSize);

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

// Hàm 6: Tính tiền thuê xe (hỗ trợ cả Self-Drive và phụ phí Chauffeur)
function calculateRentalPrice($vehicle, $rentalDays, $childSeat = false, $extraDriver = false, $applyDiscount = true, $extraOptions = [])
{
    $days = ($rentalDays < 1) ? 1 : (int)$rentalDays;
    $dailyRate = (float)($vehicle['grossPrice'] ?? 0);
    $baseFare = $dailyRate * $days;

    // Phụ phí khứ hồi cho dịch vụ đường dài (Long Journey Round Trip)
    if (!empty($extraOptions['round_trip'])) {
        $baseFare = $baseFare * 1.8;
    }

    // Tính tiền phụ kiện / dịch vụ đi kèm
    $addonsTotal = 0.0;
    if ($childSeat) {
        $addonsTotal += 5.0 * $days;
    }
    if ($extraDriver) {
        $addonsTotal += 10.0 * $days;
    }
    if (!empty($extraOptions['meet_greet'])) {
        $addonsTotal += 15.0; // Phí Meet & Greet đón tại sảnh sân bay
    }

    $subtotal = $baseFare + $addonsTotal;
    $discount = $applyDiscount ? ($subtotal * 0.15) : 0.0; // Giảm 15% đặt online (nếu áp dụng)
    $afterDiscount = $subtotal - $discount;
    $vat = $afterDiscount * 0.20;       // Thuế VAT 20%
    $totalPayable = $afterDiscount + $vat;

    return [
        'dailyRate' => $dailyRate,
        'baseFare' => $baseFare,
        'addonsTotal' => $addonsTotal,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'vat' => $vat,
        'totalPayable' => $totalPayable,
    ];
}

// Hàm 7: Kiểm tra ngày sinh (DoB) có đủ 18 tuổi tính đến hôm nay chưa
function isAtLeast18($dob)
{
    $dob = trim((string)$dob);
    if ($dob === '') {
        return false;
    }

    $birthTimestamp = strtotime($dob);
    if ($birthTimestamp === false) {
        return false;
    }

    // Cộng thêm 18 năm vào ngày sinh, nếu <= thời điểm hiện tại thì đã đủ 18 tuổi
    $eighteenthBirthday = strtotime('+18 years', $birthTimestamp);
    if ($eighteenthBirthday === false) {
        return false;
    }

    return $eighteenthBirthday <= time();
}

// Hàm 8: Kiểm tra user có đủ điều kiện sang bước thanh toán không
function canProceedToSelfDrivePayment($user, $serviceType = 'self_drive')
{
    if (empty($user)) {
        return false;
    }

    if ($serviceType === 'self_drive') {
        return isAtLeast18($user['dob'] ?? '');
    }

    // Dịch vụ Chauffeur (có tài xế) chỉ cần đã đăng nhập
    return true;
}

// Hàm 8b: Kiểm tra hồ sơ khách hàng đã đầy đủ thông tin liên hệ chưa (US-01a)
function isUserProfileComplete($user)
{
    if (empty($user) || !is_array($user)) {
        return false;
    }

    $requiredFields = ['full_name', 'email', 'phone', 'dob', 'postcode'];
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

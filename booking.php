<?php
/**
 * Controller: Xử lý đặt xe 3 bước cho cả Self-Drive và Chauffeur Drive (Tầng 3)
 * Route: /booking.php
 */

session_start();

require_once __DIR__ . '/includes/vehicles.php';
require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';

$pdo = getDbConnection();
$existingBookings = getBookingsForAvailability($pdo);

// ========================================================
// 1. XỬ LÝ KHI KHÁCH BẤM THANH TOÁN Ở STEP 3 (POST)
// ========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'process_payment') {
    $service = ($_POST['service'] ?? 'self_drive') === 'chauffeur' ? 'chauffeur' : 'self_drive';
    $chauffeurType = trim($_POST['chauffeur_type'] ?? 'airport');

    // Chốt chặn bảo mật: Phải đăng nhập & hoàn thiện hồ sơ (và đủ 18 tuổi nếu thuê xe tự lái)
    if (empty($_SESSION['user'])) {
        header('Location: login.php?redirect=' . urlencode('booking.php?step=1'));
        exit;
    }
    if (!isUserProfileComplete($_SESSION['user'])) {
        header('Location: login.php?mode=profile&redirect=' . urlencode('booking.php?step=1'));
        exit;
    }
    if (!canProceedToSelfDrivePayment($_SESSION['user'], $service)) {
        header('Location: booking.php?step=2&service=' . urlencode($service) . '&car_id=' . urlencode(trim($_POST['car_id'] ?? '')));
        exit;
    }

    $carId = trim($_POST['car_id'] ?? '');
    $selectedVehicle = findVehicleById($vehicles, $carId);
    $vehName = $selectedVehicle ? $selectedVehicle['name'] : ($_POST['veh_name'] ?? 'Executive Saloon');

    // Xác định điểm đón & điểm trả theo từng loại dịch vụ
    $pickup = trim($_POST['pickup'] ?? 'London Heathrow Airport (LHR)');
    $returnLocation = trim($_POST['return_location'] ?? '');
    if ($service === 'chauffeur' && $chauffeurType === 'airport') {
        $airport = trim($_POST['airport'] ?? 'Heathrow Airport (LHR)');
        $terminal = trim($_POST['terminal'] ?? '');
        $pickup = $terminal !== '' ? ($airport . ' (' . $terminal . ')') : $airport;
    }
    if ($returnLocation === '') {
        $returnLocation = ($service === 'chauffeur' && $chauffeurType === 'daily') ? 'As directed' : $pickup;
    }

    $pickupDate = trim($_POST['pickup_date'] ?? date('Y-m-d'));
    $pickupTime = trim($_POST['pickup_time'] ?? '13:00');
    $returnDate = trim($_POST['return_date'] ?? date('Y-m-d', strtotime('+1 day')));
    $returnTime = trim($_POST['return_time'] ?? '10:00');
    $childSeat = !empty($_POST['addon_child_seat']);
    $extraDriver = !empty($_POST['addon_extra_driver']);

    $extraOptions = [
        'meet_greet' => ($service === 'chauffeur' && $chauffeurType === 'airport' && !empty($_POST['meet_greet'])),
        'round_trip' => ($service === 'chauffeur' && $chauffeurType === 'long_journey' && ($_POST['trip_type'] ?? 'one_way') === 'round_trip'),
    ];

    $schedule = parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime);
    $rentalDays = $schedule['valid'] ? $schedule['days'] : 1;

    // Tính lại tổng tiền ở phía server cho an toàn
    if ($selectedVehicle) {
        $pricing = calculateRentalPrice($selectedVehicle, $rentalDays, $childSeat, $extraDriver, true, $extraOptions);
        $totalPayable = $pricing['totalPayable'];
    } else {
        $totalAmount = (float)($_POST['total_amount'] ?? 40.80);
        $totalPayable = $totalAmount * 0.85 * 1.20;
    }

    $driverFullName = trim($_SESSION['user']['full_name'] ?? 'Lead Driver');
    $userId = (int)($_SESSION['user']['id'] ?? 0);
    $userEmail = trim($_SESSION['user']['email'] ?? '');
    $refPrefix = ($service === 'chauffeur') ? 'LDN-' : 'PHC-';
    $ref = $refPrefix . strtoupper(substr(uniqid(), -5));

    $serviceLabel = getServiceLabel($service, $chauffeurType);
    $bookingType = ($service === 'chauffeur') ? 'Executive Chauffeur Drive' : 'Self-Drive Car Rental';
    $paymentMethod = ($_POST['payment_method'] ?? 'visa') === 'paypal' ? 'PayPal •••• 9012' : 'VISA •••• 4242';
    $paymentOutcome = ($_POST['payment_outcome'] ?? 'success') === 'fail' ? 'fail' : 'success';

    $targetCarId = $selectedVehicle ? $selectedVehicle['id'] : $carId;
    $pickupAtStr = $schedule['valid'] ? $schedule['pickupStr'] : ($pickupDate . ' ' . $pickupTime);
    $returnAtStr = $schedule['valid'] ? $schedule['returnStr'] : ($returnDate . ' ' . $returnTime);
    $holdRef = trim($_POST['hold_ref'] ?? '');

    // Helper: dựng URL quay lại Step 3 khi thanh toán lỗi để hiện giao diện Payment Failed
    $buildStep3FailUrl = function ($refCode) use (
        $service, $chauffeurType, $targetCarId, $pickup, $returnLocation,
        $pickupDate, $pickupTime, $returnDate, $returnTime,
        $childSeat, $extraDriver, $extraOptions
    ) {
        $params = [
            'step' => 3,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'car_id' => $targetCarId,
            'pickup' => trim($_POST['pickup'] ?? $pickup),
            'return_location' => trim($_POST['return_location'] ?? ''),
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $returnTime,
            'airport' => trim($_POST['airport'] ?? ''),
            'terminal' => trim($_POST['terminal'] ?? ''),
            'gate' => trim($_POST['gate'] ?? ''),
            'hotel_name' => trim($_POST['hotel_name'] ?? ''),
            'trip_type' => trim($_POST['trip_type'] ?? 'one_way'),
            'payment_failed' => 1,
            'hold_ref' => $refCode,
        ];
        if ($childSeat) $params['addon_child_seat'] = 1;
        if ($extraDriver) $params['addon_extra_driver'] = 1;
        if (!empty($extraOptions['meet_greet'])) $params['meet_greet'] = 1;
        return 'booking.php?' . http_build_query($params);
    };

    // Trường hợp A: Khách đang thử thanh toán lại từ màn hình Payment Failed (đã có hold_ref)
    if ($holdRef !== '') {
        $existingHold = findBookingByRef($pdo, $holdRef);
        if (!$existingHold || (int)$existingHold['user_id'] !== $userId || $existingHold['status'] !== 'PENDING_PAYMENT' || (int)$existingHold['lockedUntilTs'] <= time()) {
            header('Location: activities.php?expired=1&ref=' . urlencode($holdRef));
            exit;
        }

        if ($paymentOutcome === 'fail') {
            // Vẫn lỗi -> giữ nguyên mốc khóa 10 phút cũ và báo lại ở Step 3
            header('Location: ' . $buildStep3FailUrl($holdRef));
            exit;
        }

        $statusLabel = ($service === 'chauffeur') ? 'Confirmed & Chauffeur Allocated' : 'Confirmed & Allocated';
        if (completePendingBooking($pdo, $holdRef, $userId, $statusLabel, $paymentMethod)) {
            header('Location: booking-confirmed.php?ref=' . urlencode($holdRef));
        } else {
            header('Location: activities.php?expired=1&ref=' . urlencode($holdRef));
        }
        exit;
    }

    // Trường hợp B: Khách bấm thanh toán lần đầu
    // Bước 1: Kiểm tra lại xe còn trống không (tránh trường hợp người khác vừa đặt hoặc đang khóa 10p)
    $freshBookings = getBookingsForAvailability($pdo);
    $isCarFree = true;
    if ($targetCarId !== '' && $schedule['valid']) {
        $isCarFree = isVehicleAvailable($targetCarId, $schedule['pickupTimestamp'], $schedule['returnTimestamp'], $freshBookings);
    }

    if (!$isCarFree) {
        $redirectParams = http_build_query([
            'step' => 1,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $returnTime,
            'unavailable' => 1,
        ]);
        header('Location: booking.php?' . $redirectParams);
        exit;
    }

    // Bước 2: Xác định trạng thái đơn dựa theo kết quả thanh toán
    if ($paymentOutcome === 'fail') {
        // Thanh toán gặp sự cố -> khóa xe 10 phút (600 giây) để user thanh toán lại
        $status = 'PENDING_PAYMENT';
        $statusLabel = 'Payment Pending (10m Hold)';
        $lockedUntil = date('Y-m-d H:i:s', time() + 600);
    } else {
        // Thanh toán thành công -> chốt đơn luôn
        $status = 'CONFIRMED';
        $statusLabel = ($service === 'chauffeur') ? 'Confirmed & Chauffeur Allocated' : 'Confirmed & Allocated';
        $lockedUntil = null;
    }

    // Bước 3: Lưu đơn vào MySQL
    createBookingRecord($pdo, [
        'ref' => $ref,
        'user_id' => $userId,
        'user_email' => $userEmail,
        'car_id' => $targetCarId,
        'type' => $bookingType,
        'service_title' => $serviceLabel . ' (' . $vehName . ')',
        'pickup' => $pickup,
        'dropoff' => $returnLocation,
        'pickup_at' => $pickupAtStr,
        'return_at' => $returnAtStr,
        'schedule' => $schedule['valid']
            ? $schedule['pickupDisplay'] . ' → ' . $schedule['returnDisplay']
            : date('d/m/Y') . ' at ' . $pickupTime,
        'duration_label' => $schedule['valid'] ? $schedule['durationLabel'] : '1 Day Rental',
        'vehicle_type' => $vehName,
        'driver_name' => ($service === 'chauffeur') ? 'Chauffeur Assigned · ' . $driverFullName : ($driverFullName . ' (DVLA Verified)'),
        'driver_vehicle' => $vehName . ' (LD26 ECV)',
        'payment_method' => $paymentMethod,
        'total_payable' => round($totalPayable, 2),
        'status' => $status,
        'status_label' => $statusLabel,
        'locked_until' => $lockedUntil,
    ]);

    // Bước 4: Nếu lỗi -> ở lại Step 3 hiện giao diện Payment Failed; nếu thành công -> sang trang Booking Confirmed & Hóa đơn (US-19)
    if ($paymentOutcome === 'fail') {
        header('Location: ' . $buildStep3FailUrl($ref));
    } else {
        header('Location: booking-confirmed.php?ref=' . urlencode($ref));
    }
    exit;
}

// ========================================================
// 2. XỬ LÝ KHI HIỂN THỊ GIAO DIỆN CÁC BƯỚC (GET)
// ========================================================
$step = (int)($_GET['step'] ?? 1);
if ($step < 1 || $step > 3) {
    $step = 1;
}

$service = ($_GET['service'] ?? 'self_drive') === 'chauffeur' ? 'chauffeur' : 'self_drive';
$chauffeurType = trim($_GET['chauffeur_type'] ?? 'airport');
if (!in_array($chauffeurType, ['airport', 'hotel', 'daily', 'long_journey'], true)) {
    $chauffeurType = 'airport';
}
$serviceLabel = getServiceLabel($service, $chauffeurType);

// Lấy thông tin ngày giờ & địa điểm khách đã nhập (không tự điền sẵn pickup để bắt buộc khách nhập ở Step 2)
$pickupStation = trim($_GET['pickup'] ?? '');
$returnLocation = trim($_GET['return_location'] ?? '');
$effectiveReturnLocation = ($returnLocation !== '') ? $returnLocation : $pickupStation;

// Thông tin riêng cho Chauffeur (Step 2 -> Step 3)
$airport = trim($_GET['airport'] ?? 'Heathrow Airport (LHR)');
$terminal = trim($_GET['terminal'] ?? 'Terminal 2');
$gate = trim($_GET['gate'] ?? '');
$hotelName = trim($_GET['hotel_name'] ?? '');
$tripType = ($_GET['trip_type'] ?? 'one_way') === 'round_trip' ? 'round_trip' : 'one_way';
$meetGreet = isset($_GET['meet_greet']);

if ($service === 'chauffeur' && $chauffeurType === 'airport' && !empty($_GET['airport'])) {
    $pickupStation = $terminal !== '' ? ($airport . ' (' . $terminal . ')') : $airport;
    if ($gate !== '') {
        $pickupStation .= ' · ' . $gate;
    }
    $effectiveReturnLocation = ($returnLocation !== '') ? $returnLocation : 'Central London';
} elseif ($service === 'chauffeur' && $chauffeurType === 'daily' && $returnLocation === '') {
    $effectiveReturnLocation = 'As directed by passenger';
}

$pickupDate = trim($_GET['pickup_date'] ?? date('Y-m-d'));
$pickupTime = trim($_GET['pickup_time'] ?? '13:00');
$returnDate = trim($_GET['return_date'] ?? date('Y-m-d', strtotime('+1 day')));
$returnTime = trim($_GET['return_time'] ?? '10:00');
$carSize = trim($_GET['car_size'] ?? 'all');

// Kiểm tra ngày giờ hợp lệ
$schedule = parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime);

// Lọc danh sách xe còn trống trong khoảng thời gian này (kèm lọc theo Car Size)
$availableVehicles = [];
$alternativeSchedules = [];
if ($schedule['valid']) {
    $availableVehicles = getAvailableVehicles(
        $vehicles,
        $schedule['pickupTimestamp'],
        $schedule['returnTimestamp'],
        $existingBookings,
        $carSize
    );

    if ($step === 1 && empty($availableVehicles)) {
        $alternativeSchedules = findAlternativeSchedules(
            $vehicles,
            $schedule['pickupTimestamp'],
            $schedule['returnTimestamp'],
            $existingBookings,
            $carSize
        );
    }
}

// Tìm xe mà khách đã bấm chọn (nếu đang ở Step 2 hoặc Step 3)
$carId = trim($_GET['car_id'] ?? '');
$holdRef = trim($_GET['hold_ref'] ?? '');
$paymentFailed = !empty($_GET['payment_failed']);
$activeHoldBooking = null;
if ($holdRef !== '' && !empty($_SESSION['user'])) {
    $foundHold = findBookingByRef($pdo, $holdRef);
    $currentUid = (int)($_SESSION['user']['id'] ?? 0);
    if ($foundHold && (int)$foundHold['user_id'] === $currentUid && $foundHold['status'] === 'PENDING_PAYMENT' && (int)$foundHold['lockedUntilTs'] > time()) {
        $activeHoldBooking = $foundHold;
    }
}
$serverNowTs = time();

$selectedVehicle = null;
if ($carId !== '') {
    $selectedVehicle = findVehicleById($vehicles, $carId);
}

// Nếu vào Step 2 hoặc 3 mà chưa chọn xe (hoặc xe đã bị đặt mất) -> quay về Step 1
if ($step > 1) {
    $isStillAvailable = false;
    if ($selectedVehicle && $schedule['valid']) {
        $ignoreRef = $activeHoldBooking ? $activeHoldBooking['ref'] : '';
        $isStillAvailable = isVehicleAvailable(
            $selectedVehicle['id'],
            $schedule['pickupTimestamp'],
            $schedule['returnTimestamp'],
            $existingBookings,
            $ignoreRef
        );
    }

    if (!$isStillAvailable) {
        $step = 1;
        $selectedVehicle = null;
        $carId = '';
    }
}

// Chỉnh lại thời điểm yêu cầu đăng nhập: khi khách bắt đầu đặt xe (Step >= 2)
// Step 1 (duyệt & xem xe) không cần đăng nhập (US-06a).
if ($step >= 2) {
    $currentBookingUrl = 'booking.php?' . http_build_query($_GET);
    if (empty($_SESSION['user'])) {
        header('Location: login.php?redirect=' . urlencode($currentBookingUrl));
        exit;
    }
    if (!isUserProfileComplete($_SESSION['user'])) {
        header('Location: login.php?mode=profile&redirect=' . urlencode($currentBookingUrl));
        exit;
    }
}

// Kiểm tra các phụ kiện khách chọn thêm
$childSeat = isset($_GET['addon_child_seat']);
$extraDriver = isset($_GET['addon_extra_driver']);

$extraOptions = [
    'meet_greet' => ($service === 'chauffeur' && $chauffeurType === 'airport' && $meetGreet),
    'round_trip' => ($service === 'chauffeur' && $chauffeurType === 'long_journey' && $tripType === 'round_trip'),
];

// Tính bảng giá cho xe đang chọn
$pricing = null;
if ($selectedVehicle) {
    $pricing = calculateRentalPrice($selectedVehicle, $schedule['days'], $childSeat, $extraDriver, true, $extraOptions);
}

// Chuỗi URL dùng chung để giữ ngày giờ & loại dịch vụ khi chuyển bước
$scheduleQueryParams = http_build_query([
    'service' => $service,
    'chauffeur_type' => $chauffeurType,
    'pickup' => $pickupStation,
    'return_location' => $returnLocation,
    'pickup_date' => $pickupDate,
    'pickup_time' => $pickupTime,
    'return_date' => $returnDate,
    'return_time' => $returnTime,
    'car_size' => $carSize,
]);

// Check Step 2 form, login status and age (>= 17) before proceeding to Step 3 (Payment)
$ageError = '';
if ($step === 3) {
    $missingRequired = false;
    if ($service === 'self_drive') {
        if ($pickupStation === '') {
            $missingRequired = true;
        }
    } elseif ($chauffeurType === 'airport') {
        if ($airport === '' || $terminal === '' || $gate === '' || $returnLocation === '') {
            $missingRequired = true;
        }
    } elseif ($chauffeurType === 'hotel') {
        if ($hotelName === '' || $pickupStation === '' || $returnLocation === '') {
            $missingRequired = true;
        }
    } elseif ($chauffeurType === 'daily') {
        if ($pickupStation === '') {
            $missingRequired = true;
        }
    } elseif ($chauffeurType === 'long_journey') {
        if ($pickupStation === '' || $returnLocation === '') {
            $missingRequired = true;
        }
    }

    if ($missingRequired) {
        $step = 2;
        $ageError = 'Please fill in all required fields (*) before continuing to payment.';
    } else {
        $step3Params = [
            'step' => 3,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'car_id' => $carId,
            'pickup' => $pickupStation,
            'return_location' => $returnLocation,
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $returnTime,
            'car_size' => $carSize,
            'airport' => $airport,
            'terminal' => $terminal,
            'gate' => $gate,
            'hotel_name' => $hotelName,
            'trip_type' => $tripType,
        ];
        if ($childSeat) $step3Params['addon_child_seat'] = 1;
        if ($extraDriver) $step3Params['addon_extra_driver'] = 1;
        if ($meetGreet) $step3Params['meet_greet'] = 1;

        $targetStep3Url = 'booking.php?' . http_build_query($step3Params);

        if (empty($_SESSION['user'])) {
            header('Location: login.php?redirect=' . urlencode($targetStep3Url));
            exit;
        }

        if (!canProceedToSelfDrivePayment($_SESSION['user'], $service)) {
            $step = 2;
            $ageError = 'You must be at least 17 years old to rent a self-drive vehicle. You can still use your account for Chauffeur Drive.';
        } elseif ($selectedVehicle && $pricing && $schedule['valid'] && !$activeHoldBooking) {
            // Theo workflow: khi khách vào Step 3 thanh toán, tự động giữ xe 10 phút với đồng hồ đếm ngược
            $currentUid = (int)($_SESSION['user']['id'] ?? 0);
            $currentEmail = trim($_SESSION['user']['email'] ?? '');
            $pickupAtStr = $schedule['pickupStr'];
            $returnAtStr = $schedule['returnStr'];

            // Kiểm tra xem user này đã có sẵn 1 đơn giữ xe 10p cho đúng xe & lịch này chưa (tránh tạo trùng khi F5)
            foreach ($existingBookings as $eb) {
                if (
                    strtoupper($eb['status'] ?? '') === 'PENDING_PAYMENT' &&
                    (int)($eb['user_id'] ?? 0) === $currentUid &&
                    ($eb['car_id'] ?? '') === $selectedVehicle['id'] &&
                    ($eb['pickup_at'] ?? '') === $pickupAtStr &&
                    ($eb['return_at'] ?? '') === $returnAtStr
                ) {
                    $activeHoldBooking = findBookingByRef($pdo, $eb['ref']);
                    break;
                }
            }

            // Nếu chưa có -> tạo đơn PENDING_PAYMENT mới khóa xe đúng 10 phút (600 giây)
            if (!$activeHoldBooking) {
                $refPrefix = ($service === 'chauffeur') ? 'LDN-' : 'PHC-';
                $newHoldRef = $refPrefix . strtoupper(substr(uniqid(), -5));
                $driverFullName = trim($_SESSION['user']['full_name'] ?? 'Lead Driver');
                $vehName = $selectedVehicle['name'];
                $finalDropoff = $effectiveReturnLocation !== '' ? $effectiveReturnLocation : $pickupStation;
                $bookingType = ($service === 'chauffeur') ? 'Executive Chauffeur Drive' : 'Self-Drive Car Rental';

                createBookingRecord($pdo, [
                    'ref' => $newHoldRef,
                    'user_id' => $currentUid,
                    'user_email' => $currentEmail,
                    'car_id' => $selectedVehicle['id'],
                    'type' => $bookingType,
                    'service_title' => $serviceLabel . ' (' . $vehName . ')',
                    'pickup' => $pickupStation,
                    'dropoff' => $finalDropoff,
                    'pickup_at' => $pickupAtStr,
                    'return_at' => $returnAtStr,
                    'schedule' => $schedule['pickupDisplay'] . ' → ' . $schedule['returnDisplay'],
                    'duration_label' => $schedule['durationLabel'],
                    'vehicle_type' => $vehName,
                    'driver_name' => ($service === 'chauffeur') ? 'Chauffeur Assigned · ' . $driverFullName : ($driverFullName . ' (DVLA Verified)'),
                    'driver_vehicle' => $vehName . ' (LD26 ECV)',
                    'payment_method' => 'VISA •••• 4242',
                    'total_payable' => round($pricing['totalPayable'], 2),
                    'status' => 'PENDING_PAYMENT',
                    'status_label' => 'Payment Pending (10m Hold)',
                    'locked_until' => date('Y-m-d H:i:s', time() + 600),
                ]);

                $activeHoldBooking = findBookingByRef($pdo, $newHoldRef);
            }
        }
    }
}

// Hiển thị giao diện
include __DIR__ . '/templates/booking.html.php';

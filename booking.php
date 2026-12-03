<?php
/**
 * Controller: Xử lý đặt xe 3 bước cho cả Self-Drive và Chauffeur Drive (Tầng 3)
 * Route: /booking.php
 */

session_start();

require_once __DIR__ . '/includes/vehicles.php';
require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';
require_once __DIR__ . '/includes/AdminFunction.php';
require_once __DIR__ . '/includes/Mailer.php';

if ((int)($_GET['step'] ?? 1) >= 2 || $_SERVER['REQUEST_METHOD'] === 'POST') {
    sendNoCacheHeaders();
}

$pdo = getDbConnection();
$dbVehicles = getVehiclesFromDb($pdo, 'all');
if (!empty($dbVehicles)) {
    $vehicles = $dbVehicles;
}
$existingBookings = getBookingsForAvailability($pdo);
$supportedLocations = getSupportedLocations($pdo);

// Khách Call Centre đang mở đã bị xóa khỏi DB -> quay về Call Centre Desk
if (!empty($_SESSION['staff']) && !refreshActingCustomer($pdo)) {
    header('Location: call-centre.php');
    exit;
}

// Xác định chế độ Call Centre Staff (đặt hộ khách hàng qua điện thoại - US-12b)
$isStaffLoggedIn = !empty($_SESSION['staff']) && ($_SESSION['staff']['role'] ?? '') === 'staff';
$isCallCentreMode = $isStaffLoggedIn && !empty($_SESSION['acting_customer']);
$activeBookingUser = $isCallCentreMode ? $_SESSION['acting_customer'] : ($_SESSION['user'] ?? null);
$applyOnlineDiscount = isEligibleForFirstOnlineBookingDiscount($pdo, $activeBookingUser, $isCallCentreMode);

// Tài khoản tạo qua Call Centre phải đổi mật khẩu mặc định trước khi tự đặt xe (US-24b AC6)
if (!$isCallCentreMode && !empty($_SESSION['user']['must_change_password'])) {
    header('Location: login.php?mode=change_password&redirect=' . urlencode('booking.php?' . http_build_query($_GET)));
    exit;
}

// ========================================================
// 1. XỬ LÝ KHI KHÁCH BẤM THANH TOÁN Ở STEP 3 (POST)
// ========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'process_payment') {
    $service = ($_POST['service'] ?? 'self_drive') === 'chauffeur' ? 'chauffeur' : 'self_drive';
    $chauffeurType = trim($_POST['chauffeur_type'] ?? 'airport');

    // Chốt chặn bảo mật: Phải đăng nhập (hoặc Staff đã chọn khách) & hoàn thiện hồ sơ (và đủ 17 tuổi nếu thuê xe tự lái)
    if ($isStaffLoggedIn && empty($_SESSION['acting_customer'])) {
        header('Location: call-centre.php');
        exit;
    }
    if (empty($activeBookingUser)) {
        header('Location: login.php?redirect=' . urlencode('booking.php?step=1'));
        exit;
    }
    if (!$isCallCentreMode && (int)($activeBookingUser['is_active'] ?? 1) !== 1) {
        header('Location: login.php?mode=activate_sent&redirect=' . urlencode('booking.php?step=1'));
        exit;
    }
    if (!$isCallCentreMode && !isUserProfileComplete($activeBookingUser)) {
        header('Location: login.php?mode=profile&redirect=' . urlencode('booking.php?step=1'));
        exit;
    }
    if (!canProceedToSelfDrivePayment($activeBookingUser, $service)) {
        header('Location: booking.php?step=2&service=' . urlencode($service) . '&car_id=' . urlencode(trim($_POST['car_id'] ?? '')));
        exit;
    }

    $carId = trim($_POST['car_id'] ?? '');
    $selectedVehicle = findVehicleWithDriverById($pdo, $carId);
    if (!$selectedVehicle) {
        $selectedVehicle = findVehicleById($vehicles, $carId);
    }

    // Xe không tồn tại hoặc không hỗ trợ dịch vụ đã chọn -> không cho thanh toán (không bao giờ dùng giá do client gửi lên)
    if (!$selectedVehicle || !vehicleSupportsService($selectedVehicle, $service)) {
        header('Location: booking.php?' . http_build_query([
            'step' => 1,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'pickup_date' => trim($_POST['pickup_date'] ?? ''),
            'pickup_time' => trim($_POST['pickup_time'] ?? ''),
            'return_date' => trim($_POST['return_date'] ?? ''),
            'return_time' => trim($_POST['return_time'] ?? ''),
            'unavailable' => 1,
        ]));
        exit;
    }
    $vehName = $selectedVehicle['name'];

    // Kiểm tra lại các trường bắt buộc và vùng phục vụ ở phía server (US-10 AC3/AC5).
    // Nếu sai -> quay lại GET Step 3, nơi đó sẽ đưa khách về Step 2 kèm thông báo lỗi.
    $journeyFields = [
        'pickup' => trim($_POST['pickup'] ?? ''),
        'return_location' => trim($_POST['return_location'] ?? ''),
        'airport' => trim($_POST['airport'] ?? ''),
        'terminal' => trim($_POST['terminal'] ?? ''),
        'gate' => trim($_POST['gate'] ?? ''),
        'hotel_name' => trim($_POST['hotel_name'] ?? ''),
        'meet_greet' => !empty($_POST['meet_greet']) && $service === 'chauffeur' && $chauffeurType === 'airport',
        'meet_greet_name' => trim($_POST['meet_greet_name'] ?? ''),
    ];
    $locPickupInput = ($service === 'chauffeur' && $chauffeurType === 'airport') ? $journeyFields['airport'] : $journeyFields['pickup'];
    $locValidation = hasRequiredJourneyFields($service, $chauffeurType, $journeyFields)
        ? validateBookingLocations($pdo, $service, $chauffeurType, $locPickupInput, $journeyFields['return_location'])
        : ['valid' => false];
    if (!$locValidation['valid']) {
        $backParams = array_merge($journeyFields, [
            'step' => 3,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'car_id' => $carId,
            'pickup_date' => trim($_POST['pickup_date'] ?? ''),
            'pickup_time' => trim($_POST['pickup_time'] ?? ''),
            'return_date' => trim($_POST['return_date'] ?? ''),
            'return_time' => trim($_POST['return_time'] ?? ''),
            'trip_type' => trim($_POST['trip_type'] ?? 'one_way'),
        ]);
        if (empty($backParams['meet_greet'])) {
            unset($backParams['meet_greet'], $backParams['meet_greet_name']);
        } else {
            $backParams['meet_greet'] = 1;
        }
        header('Location: booking.php?' . http_build_query($backParams));
        exit;
    }

    // Xác định điểm đón & điểm trả theo từng loại dịch vụ
    // Dùng tên địa điểm chuẩn từ bảng locations thay vì chuỗi client gửi lên
    $pickup = $locValidation['pickupLabel'];
    $returnLocation = $locValidation['dropoffLabel'];
    if ($service === 'chauffeur' && $chauffeurType === 'airport') {
        $airport = $journeyFields['airport'];
        $terminal = $journeyFields['terminal'];
        $pickup = $terminal !== '' ? ($airport . ' (' . $terminal . ')') : $airport;
    }

    $pickupDate = trim($_POST['pickup_date'] ?? date('Y-m-d'));
    $pickupTime = trim($_POST['pickup_time'] ?? '13:00');
    $returnDate = trim($_POST['return_date'] ?? date('Y-m-d', strtotime('+1 day')));
    $returnTime = trim($_POST['return_time'] ?? '10:00');
    // Ghế trẻ em dùng được cho mọi dịch vụ, tối đa 2 ghế (US-09b AC2)
    $childSeatQty = max(0, min(2, (int)($_POST['addon_child_seat'] ?? 0)));
    $extraDriver = ($service === 'self_drive') && !empty($_POST['addon_extra_driver']);
    // Số hành khách: nhân viên Call Centre phải nhập, không vượt quá số ghế của xe (US-12b AC2/AC3)
    $passengers = max(0, (int)($_POST['passengers'] ?? 0));
    $passengerError = $isCallCentreMode ? getPassengerCountError($passengers, $selectedVehicle) : '';
    if ($passengerError !== '') {
        // Quay lại GET Step 3 -> bị đẩy về Step 2 kèm thông báo lỗi
        header('Location: booking.php?' . http_build_query(array_merge($journeyFields, [
            'step' => 3,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'car_id' => $carId,
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $returnTime,
            'trip_type' => trim($_POST['trip_type'] ?? 'one_way'),
            'passengers' => $passengers,
            'meet_greet' => $journeyFields['meet_greet'] ? 1 : null,
        ])));
        exit;
    }
    $meetGreet = ($service === 'chauffeur' && $chauffeurType === 'airport' && !empty($_POST['meet_greet']));
    $meetGreetName = $meetGreet ? trim($_POST['meet_greet_name'] ?? '') : '';
    if ($meetGreet && $meetGreetName === '') {
        header('Location: booking.php?' . http_build_query([
            'step' => 2,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'car_id' => $carId,
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $returnTime,
            'airport' => trim($_POST['airport'] ?? ''),
            'terminal' => trim($_POST['terminal'] ?? ''),
            'gate' => trim($_POST['gate'] ?? ''),
            'return_location' => trim($_POST['return_location'] ?? ''),
            'meet_greet' => 1,
        ]));
        exit;
    }

    $extraOptions = [
        'service' => $service,
        'meet_greet' => $meetGreet,
        'meet_greet_name' => $meetGreetName,
        'round_trip' => ($service === 'chauffeur' && $chauffeurType === 'long_journey' && ($_POST['trip_type'] ?? 'one_way') === 'round_trip'),
    ];

    $schedule = parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime);
    if (!$schedule['valid']) {
        header('Location: booking.php?step=1&service=' . urlencode($service) . '&pickup_date=' . urlencode($pickupDate) . '&pickup_time=' . urlencode($pickupTime) . '&return_date=' . urlencode($returnDate) . '&return_time=' . urlencode($returnTime));
        exit;
    }
    $rentalHours = (float)$schedule['hours'];

    // Tính lại tổng tiền ở phía server cho an toàn (Call Centre áp dụng Standard Gross Tariff - không giảm 15%)
    $pricing = calculateRentalPrice($selectedVehicle, $rentalHours, $childSeatQty, $extraDriver, $applyOnlineDiscount, $extraOptions);
    $totalPayable = $pricing['totalPayable'];
    $addonItems = $pricing['addonItems'] ?? [];

    $driverFullName = trim($activeBookingUser['full_name'] ?? 'Lead Driver');
    $userId = (int)($activeBookingUser['id'] ?? 0);
    $userEmail = trim($activeBookingUser['email'] ?? '');
    $refPrefix = ($service === 'chauffeur') ? 'LDN-' : 'PHC-';
    $ref = $refPrefix . strtoupper(substr(uniqid(), -5));

    $serviceLabel = getServiceLabel($service, $chauffeurType);
    $bookingType = ($service === 'chauffeur') ? 'Executive Chauffeur Drive' : 'Self-Drive Car Rental';
    // $paymentOutcome: 'success' | 'fail' (thẻ bị từ chối) | 'cancel' (khách hủy ở cửa sổ PayPal)
    $cardCheck = null;
    if ($isCallCentreMode) {
        // US-12b AC4: phương thức thanh toán của đơn Call Centre luôn là Pay at Pickup (staff không chọn)
        $paymentMethodKey = 'pay_at_pickup';
        $paymentMethod = 'Pay at Pickup';
        $paymentOutcome = 'success';
    } else {
        $paymentMethodKey = ($_POST['payment_method'] ?? 'card') === 'paypal' ? 'paypal' : 'card';
        $rawOutcome = (string)($_POST['payment_outcome'] ?? 'success');

        if ($paymentMethodKey === 'paypal') {
            $paymentMethod = 'PayPal (' . $userEmail . ')';
            // US-17b AC3: chỉ trừ tiền khi khách đã bấm "Approve" trong cửa sổ PayPal; bấm Cancel -> không trừ tiền
            if ($rawOutcome === 'cancel' || ($_POST['paypal_authorised'] ?? '') !== '1') {
                $paymentOutcome = 'cancel';
            } else {
                $paymentOutcome = $rawOutcome === 'fail' ? 'fail' : 'success';
            }
        } else {
            // US-17a AC2: kiểm tra số thẻ (VISA / Mastercard / Amex), ngày hết hạn và CVV trước khi thanh toán
            $cardCheck = validateCardPayment($_POST['card_number'] ?? '', $_POST['card_expiry'] ?? '', $_POST['card_cvv'] ?? '');
            $paymentMethod = $cardCheck['brandLabel'] . ' •••• ' . $cardCheck['last4'];
            $paymentOutcome = $rawOutcome === 'fail' ? 'fail' : 'success';

            // Thẻ test 4000 0000 0000 0002 và tài khoản demo fail@ecar.co.uk luôn bị từ chối
            // để test luồng Hold 10 phút; khách có thể chuyển sang PayPal để thanh toán lại.
            if ($cardCheck['testDecline'] || strtolower($userEmail) === 'fail@ecar.co.uk') {
                $paymentOutcome = 'fail';
            }
        }
    }
    $failReason = $paymentOutcome === 'cancel' ? 'cancelled' : 'declined';

    $targetCarId = $selectedVehicle['id'];
    $pickupAtStr = $schedule['valid'] ? $schedule['pickupStr'] : ($pickupDate . ' ' . $pickupTime);
    $returnAtStr = $schedule['valid'] ? $schedule['returnStr'] : ($returnDate . ' ' . $returnTime);
    $holdRef = trim($_POST['hold_ref'] ?? '');

    // Helper: dựng URL quay lại Step 3 khi thanh toán lỗi để hiện giao diện Payment Failed
    // $refCode rỗng = chưa có đơn giữ xe (vd: nhập sai thông tin thẻ ngay lần đầu) -> quay lại Step 3 bình thường
    $buildStep3FailUrl = function ($refCode, $reason = 'declined') use (
        $service, $chauffeurType, $targetCarId, $pickup, $returnLocation,
        $pickupDate, $pickupTime, $returnDate, $returnTime,
        $childSeatQty, $extraDriver, $extraOptions, $meetGreetName, $passengers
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
        ];
        if ($refCode !== '') {
            $params['payment_failed'] = $reason;
            $params['hold_ref'] = $refCode;
        }
        if ($childSeatQty > 0) $params['addon_child_seat'] = $childSeatQty;
        if ($extraDriver) $params['addon_extra_driver'] = 1;
        if ($passengers > 0) $params['passengers'] = $passengers;
        if (!empty($extraOptions['meet_greet'])) {
            $params['meet_greet'] = 1;
            $params['meet_greet_name'] = $meetGreetName;
        }
        return 'booking.php?' . http_build_query($params);
    };

    // Thông tin thẻ không hợp lệ -> chưa gửi đi thanh toán, quay lại Step 3 báo lỗi từng ô (US-17a AC2).
    // Không tạo đơn mới; nếu đang có đơn giữ xe thì giữ nguyên.
    if ($cardCheck !== null && !$cardCheck['valid']) {
        $_SESSION['payment_form_error'] = [
            'errors' => $cardCheck['errors'],
            'card_number' => trim((string)($_POST['card_number'] ?? '')),
            'card_expiry' => trim((string)($_POST['card_expiry'] ?? '')),
        ];
        header('Location: ' . $buildStep3FailUrl($holdRef));
        exit;
    }

    // Trường hợp A: Khách đang thử thanh toán lại từ màn hình Payment Failed (đã có hold_ref)
    if ($holdRef !== '') {
        $existingHold = findBookingByRef($pdo, $holdRef);
        if (!$existingHold || (int)$existingHold['user_id'] !== $userId || $existingHold['status'] !== 'PENDING_PAYMENT' || (int)$existingHold['lockedUntilTs'] <= time()) {
            header('Location: activities.php?expired=1&ref=' . urlencode($holdRef));
            exit;
        }

        if ($paymentOutcome !== 'success') {
            // Vẫn lỗi / khách hủy PayPal -> giữ nguyên mốc khóa 10 phút cũ và báo lại ở Step 3
            $failUrl = $buildStep3FailUrl($holdRef, $failReason);
            $_SESSION['hold_resume_url'][$holdRef] = $failUrl;
            header('Location: ' . $failUrl);
            exit;
        }

        $statusLabel = ($service === 'chauffeur') ? 'Confirmed & Chauffeur Allocated' : 'Confirmed & Allocated';
        if (completePendingBooking($pdo, $holdRef, $userId, $statusLabel, $paymentMethod)) {
            unset($_SESSION['hold_resume_url'][$holdRef]);
            $confirmedBooking = findBookingByRef($pdo, $holdRef);
            if ($confirmedBooking && $userEmail !== '') {
                $mailRes = sendBookingConfirmationEmail($confirmedBooking, $userEmail, $driverFullName);
                $_SESSION['booking_email_status'][$holdRef] = [
                    'sent' => !empty($mailRes['ok']),
                    'error' => (string)($mailRes['error'] ?? ''),
                    'sent_at' => time(),
                ];
            }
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
    if ($paymentOutcome !== 'success') {
        // Thẻ bị từ chối hoặc khách hủy PayPal (không trừ tiền) -> khóa xe 10 phút (600 giây) để user thanh toán lại (US-11a AC5)
        $status = 'PENDING_PAYMENT';
        $statusLabel = $paymentOutcome === 'cancel' ? 'Payment Pending (PayPal Cancelled · 10m Hold)' : 'Payment Pending (10m Hold)';
        $lockedUntil = date('Y-m-d H:i:s', time() + 600);
    } else {
        // Thanh toán thành công -> chốt đơn luôn
        $status = 'CONFIRMED';
        if ($isCallCentreMode) {
            $statusLabel = 'Confirmed · ' . $paymentMethod;
        } else {
            $statusLabel = ($service === 'chauffeur') ? 'Confirmed & Chauffeur Allocated' : 'Confirmed & Allocated';
        }
        $lockedUntil = null;
    }

    $assignedDriverText = $driverFullName . ' (DVLA Verified)';
    if ($service === 'chauffeur') {
        $chauffeurName = $selectedVehicle['driver']['fullName'] ?? '';
        $chauffeurBadge = $selectedVehicle['driver']['tflBadgeNo'] ?? '';
        if ($chauffeurName !== '') {
            $assignedDriverText = $chauffeurName . ($chauffeurBadge !== '' ? ' (' . $chauffeurBadge . ')' : ' (TFL Chauffeur)');
        } else {
            $assignedDriverText = 'Chauffeur Assigned · ' . $driverFullName;
        }
    }
    $vehiclePlate = !empty($selectedVehicle['registrationPlate']) ? $selectedVehicle['registrationPlate'] : 'LD26 ECV';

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
        'duration_label' => $schedule['durationLabel'],
        'vehicle_type' => $vehName,
        'driver_name' => $assignedDriverText,
        'driver_vehicle' => $vehName . ' (' . $vehiclePlate . ')',
        'payment_method' => $paymentMethod,
        'total_payable' => round($totalPayable, 2),
        'addons' => $addonItems,
        'passengers' => $passengers,
        'status' => $status,
        'status_label' => $statusLabel,
        'locked_until' => $lockedUntil,
    ]);

    // Ghi kênh đặt xe (ONLINE / CALL_CENTRE) + nhân viên tạo đơn cho báo cáo Back Office (US-12b, US-32a)
    if ($isCallCentreMode && adminColumnExists($pdo, 'bookings', 'channel')) {
        $pdo->prepare("UPDATE bookings SET channel = 'CALL_CENTRE', created_by_staff_id = ? WHERE ref = ?")
            ->execute([(int)($_SESSION['staff']['id'] ?? 0), $ref]);
    }

    // Bước 4: Nếu lỗi -> ở lại Step 3 hiện giao diện Payment Failed; nếu thành công -> gửi email xác nhận & sang trang Booking Confirmed (US-18a, US-19)
    if ($paymentOutcome !== 'success') {
        // Lưu lại URL Step 3 của đơn giữ xe để nút "Complete Payment" ở My Bookings đưa khách về đúng chỗ thanh toán lại
        $failUrl = $buildStep3FailUrl($ref, $failReason);
        $_SESSION['hold_resume_url'][$ref] = $failUrl;
        header('Location: ' . $failUrl);
    } else {
        $confirmedBooking = findBookingByRef($pdo, $ref);
        if ($confirmedBooking && $userEmail !== '') {
            $mailRes = sendBookingConfirmationEmail($confirmedBooking, $userEmail, $driverFullName);
            $_SESSION['booking_email_status'][$ref] = [
                'sent' => !empty($mailRes['ok']),
                'error' => (string)($mailRes['error'] ?? ''),
                'sent_at' => time(),
            ];
        }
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
$isUnder17 = isCustomerUnder17($activeBookingUser);
$showUnder17Banner = !empty($_GET['under17_blocked']);
if ($isUnder17 && $service === 'self_drive') {
    $redirectParams = $_GET;
    $redirectParams['service'] = 'chauffeur';
    $redirectParams['under17_blocked'] = 1;
    unset($redirectParams['car_id']);
    header('Location: booking.php?' . http_build_query($redirectParams));
    exit;
}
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
$meetGreetName = trim($_GET['meet_greet_name'] ?? '');

if ($service === 'chauffeur' && $chauffeurType === 'airport' && !empty($_GET['airport'])) {
    $pickupStation = $terminal !== '' ? ($airport . ' (' . $terminal . ')') : $airport;
    if ($gate !== '') {
        $pickupStation .= ' · ' . $gate;
    }
    $effectiveReturnLocation = ($returnLocation !== '') ? $returnLocation : 'Central London';
} elseif ($service === 'chauffeur' && $chauffeurType === 'daily' && $returnLocation === '') {
    $effectiveReturnLocation = 'As directed by passenger';
}

$defaultTimes = getDefaultRentalTimestamps();
$defaultPickupTs = $defaultTimes['pickup'];
$defaultReturnTs = $defaultTimes['return'];

$pickupDate = trim($_GET['pickup_date'] ?? date('Y-m-d', $defaultPickupTs));
$pickupTime = trim($_GET['pickup_time'] ?? date('H:i', $defaultPickupTs));
$returnDate = trim($_GET['return_date'] ?? date('Y-m-d', $defaultReturnTs));
$returnTime = trim($_GET['return_time'] ?? date('H:i', $defaultReturnTs));
$carSize = trim($_GET['car_size'] ?? 'all');
$filterSeats = (int)($_GET['seats'] ?? 0);
if (!in_array($filterSeats, [0, 4, 7], true)) {
    $filterSeats = 0;
}
$filterBrand = trim($_GET['brand'] ?? 'all');
$filterMinRating = (float)($_GET['min_rating'] ?? 0);
if (!in_array($filterMinRating, [0.0, 4.5, 4.8, 4.9], true)) {
    $filterMinRating = 0.0;
}
$sort = trim($_GET['sort'] ?? 'rating_desc');
if (!in_array($sort, ['default', 'rating_desc', 'price_asc', 'price_desc', 'seats_desc'], true)) {
    $sort = 'rating_desc';
}
$availableBrands = getAvailableCarBrands($vehicles);

// Kiểm tra ngày giờ hợp lệ
$schedule = parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime);
if (!$schedule['valid']) {
    $step = 1;
}

// Lọc danh sách xe còn trống trong khoảng thời gian này (kèm lọc theo Car Size, Seats, Brand, Rating)
$availableVehicles = [];
$alternativeSchedules = [];
if ($schedule['valid']) {
    $baseAvailableVehicles = getAvailableVehicles(
        $vehicles,
        $schedule['pickupTimestamp'],
        $schedule['returnTimestamp'],
        $existingBookings,
        $carSize,
        $service
    );

    $availableVehicles = filterVehicles($baseAvailableVehicles, [
        'seats' => $filterSeats,
        'brand' => $filterBrand,
        'min_rating' => $filterMinRating,
    ]);
    $availableVehicles = sortVehicles($availableVehicles, $sort, $service);

    if ($step === 1 && empty($baseAvailableVehicles)) {
        $alternativeSchedules = findAlternativeSchedules(
            $vehicles,
            $schedule['pickupTimestamp'],
            $schedule['returnTimestamp'],
            $existingBookings,
            $carSize,
            4,
            $service
        );
    }
}

// Tìm xe mà khách đã bấm chọn (nếu đang ở Step 2 hoặc Step 3)
$carId = trim($_GET['car_id'] ?? '');
$holdRef = trim($_GET['hold_ref'] ?? '');
$paymentFailed = !empty($_GET['payment_failed']);
// 'declined' = thẻ bị từ chối, 'cancelled' = khách hủy ở cửa sổ PayPal (không bị trừ tiền)
$paymentFailReason = ($_GET['payment_failed'] ?? '') === 'cancelled' ? 'cancelled' : 'declined';
// Lỗi nhập thẻ từ lần POST trước (chỉ hiện 1 lần)
$paymentFormError = $_SESSION['payment_form_error'] ?? null;
unset($_SESSION['payment_form_error']);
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
    $selectedVehicle = findVehicleWithDriverById($pdo, $carId);
    if (!$selectedVehicle) {
        $selectedVehicle = findVehicleById($vehicles, $carId);
    }
    if ($selectedVehicle && !vehicleSupportsService($selectedVehicle, $service)) {
        $selectedVehicle = null;
    }
}

// Nếu vào Step 2 hoặc 3 mà chưa chọn xe (hoặc xe đã bị đặt mất) -> quay về Step 1
$showUnavailableBanner = !empty($_GET['unavailable']);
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
        if ($selectedVehicle) {
            $showUnavailableBanner = true;
        }
        $step = 1;
        $selectedVehicle = null;
        $carId = '';
        if ($schedule['valid'] && empty($availableVehicles)) {
            $alternativeSchedules = findAlternativeSchedules(
                $vehicles,
                $schedule['pickupTimestamp'],
                $schedule['returnTimestamp'],
                $existingBookings,
                $carSize
            );
        }
    }
}

// Chỉnh lại thời điểm yêu cầu đăng nhập: khi khách bắt đầu đặt xe (Step >= 2)
// Step 1 (duyệt & xem xe) không cần đăng nhập (US-06a).
// Nếu là Staff tổng đài nhưng chưa chọn khách -> đưa về call-centre.php.
if ($step >= 2) {
    $currentBookingUrl = 'booking.php?' . http_build_query($_GET);
    if ($isStaffLoggedIn && empty($_SESSION['acting_customer'])) {
        header('Location: call-centre.php');
        exit;
    }
    if (empty($activeBookingUser)) {
        header('Location: login.php?redirect=' . urlencode($currentBookingUrl));
        exit;
    }
    if (!$isCallCentreMode && (int)($activeBookingUser['is_active'] ?? 1) !== 1) {
        header('Location: login.php?mode=activate_sent&redirect=' . urlencode($currentBookingUrl));
        exit;
    }
    if (!$isCallCentreMode && !isUserProfileComplete($activeBookingUser)) {
        header('Location: login.php?mode=profile&redirect=' . urlencode($currentBookingUrl));
        exit;
    }
}

// Kiểm tra các phụ kiện khách chọn thêm
$childSeatQty = max(0, min(2, (int)($_GET['addon_child_seat'] ?? 0)));
$childSeat = $childSeatQty > 0;
// Số hành khách (chỉ hỏi khi nhân viên Call Centre tạo đơn - US-12b AC2)
$passengers = max(0, (int)($_GET['passengers'] ?? 0));
$extraDriver = ($service === 'self_drive') && isset($_GET['addon_extra_driver']);

$extraOptions = [
    'service' => $service,
    'meet_greet' => ($service === 'chauffeur' && $chauffeurType === 'airport' && $meetGreet),
    'meet_greet_name' => $meetGreetName,
    'round_trip' => ($service === 'chauffeur' && $chauffeurType === 'long_journey' && $tripType === 'round_trip'),
];

// Tính bảng giá cho xe đang chọn
$pricing = null;
if ($selectedVehicle) {
    $rentalHours = $schedule['valid'] ? (float)$schedule['hours'] : 3.0;
    $pricing = calculateRentalPrice($selectedVehicle, $rentalHours, $childSeatQty, $extraDriver, $applyOnlineDiscount, $extraOptions);
}

// Điền sẵn số thẻ / ngày hết hạn đã lưu trong My Profile (CVV không bao giờ được lưu)
$cardFormErrors = $paymentFormError['errors'] ?? [];
$cardNumberValue = $paymentFormError['card_number'] ?? trim((string)($activeBookingUser['card_number'] ?? ''));
$cardExpiryValue = $paymentFormError['card_expiry'] ?? trim((string)($activeBookingUser['card_expiry'] ?? ''));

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
    'seats' => $filterSeats,
    'brand' => $filterBrand,
    'min_rating' => $filterMinRating,
    'sort' => $sort,
]);

// Check Step 2 form, login status and age (>= 17) before proceeding to Step 3 (Payment)
$ageError = '';
if ($step === 3) {
    $missingRequired = !hasRequiredJourneyFields($service, $chauffeurType, [
        'pickup' => $pickupStation,
        'return_location' => $returnLocation,
        'airport' => $airport,
        'terminal' => $terminal,
        'gate' => $gate,
        'hotel_name' => $hotelName,
        'meet_greet' => $meetGreet,
        'meet_greet_name' => $meetGreetName,
    ]);

    if ($missingRequired) {
        $step = 2;
        $ageError = 'Please fill in all required fields (*) before continuing to payment.';
    } else {
        $locPickupInput = ($service === 'chauffeur' && $chauffeurType === 'airport') ? $airport : $pickupStation;
        $locValidation = validateBookingLocations($pdo, $service, $chauffeurType, $locPickupInput, $returnLocation);

        $passengerError = $isCallCentreMode ? getPassengerCountError($passengers, $selectedVehicle) : '';

        if (!$locValidation['valid']) {
            $step = 2;
            $ageError = $locValidation['error'];
        } elseif ($passengerError !== '') {
            $step = 2;
            $ageError = $passengerError;
        } else {
            if ($service !== 'chauffeur' || $chauffeurType !== 'airport') {
                $pickupStation = $locValidation['pickupLabel'];
            }
            $effectiveReturnLocation = $locValidation['dropoffLabel'];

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
        if ($childSeatQty > 0) $step3Params['addon_child_seat'] = $childSeatQty;
        if ($extraDriver) $step3Params['addon_extra_driver'] = 1;
        if ($passengers > 0) $step3Params['passengers'] = $passengers;
        if ($meetGreet) {
            $step3Params['meet_greet'] = 1;
            $step3Params['meet_greet_name'] = $meetGreetName;
        }

        $targetStep3Url = 'booking.php?' . http_build_query($step3Params);

        if (empty($activeBookingUser)) {
            header('Location: ' . ($isStaffLoggedIn ? 'call-centre.php' : 'login.php?redirect=' . urlencode($targetStep3Url)));
            exit;
        }

        if (!canProceedToSelfDrivePayment($activeBookingUser, $service)) {
            $step = 2;
            $ageError = 'Customer must be at least 17 years old to rent a self-drive vehicle. Chauffeur Drive is still available.';
        }
        // Hướng B: Không tự động khóa xe 10 phút khi vừa vào GET Step 3.
        // Chỉ tạo PENDING_PAYMENT và khóa xe 10 phút khi khách bấm thanh toán bị lỗi (POST process_payment -> fail).
        }
    }
}

// Hiển thị giao diện
include __DIR__ . '/templates/booking.html.php';

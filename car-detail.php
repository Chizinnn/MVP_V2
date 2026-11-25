<?php
/**
 * Controller: Trang chi tiết xe (Car Details Page)
 * Route: /car-detail.php?car_id=...
 */

session_start();

require_once __DIR__ . '/includes/vehicles.php';
require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';

$pdo = getDbConnection();
$existingBookings = getBookingsForAvailability($pdo);

// Lấy thông tin ngày giờ từ URL (nếu thiếu thì dùng mặc định; giữ pickup rỗng nếu chưa chọn để khách nhập ở Step 2)
$pickupStation = trim($_GET['pickup'] ?? '');
$pickupDate = trim($_GET['pickup_date'] ?? date('Y-m-d'));
$pickupTime = trim($_GET['pickup_time'] ?? '13:00');
$returnDate = trim($_GET['return_date'] ?? date('Y-m-d', strtotime('+1 day')));
$returnTime = trim($_GET['return_time'] ?? '10:00');
$carSize = trim($_GET['car_size'] ?? 'all');
$service = $_GET['service'] ?? 'self_drive';
if (!in_array($service, ['self_drive', 'chauffeur'], true)) {
    $service = 'self_drive';
}
$chauffeurType = $_GET['chauffeur_type'] ?? 'airport';
if (!in_array($chauffeurType, ['airport', 'hotel', 'daily', 'long_journey'], true)) {
    $chauffeurType = 'airport';
}
$fromPage = trim($_GET['from'] ?? '');

// Chuỗi URL để giữ lại lịch trình khi quay về hoặc chuyển sang Step 2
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

// Tìm xe theo car_id (hỗ trợ cả id dự phòng)
$carId = trim($_GET['car_id'] ?? $_GET['id'] ?? '');
$car = null;
if ($carId !== '') {
    $car = findVehicleById($vehicles, $carId);
}

// Nếu không tìm thấy xe -> quay lại danh sách xe ở Step 1
if (!$car) {
    header('Location: booking.php?step=1&' . $scheduleQueryParams);
    exit;
}

// Kiểm tra lịch trình và trạng thái còn trống của xe
$schedule = parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime);
$rentalDays = $schedule['valid'] ? $schedule['days'] : 1;

$isAvailable = false;
if ($schedule['valid']) {
    $isAvailable = isVehicleAvailable(
        $car['id'],
        $schedule['pickupTimestamp'],
        $schedule['returnTimestamp'],
        $existingBookings
    );
}

// Tính bảng giá chung (chưa áp dụng discount ở trang xem chi tiết)
$pricing = calculateRentalPrice($car, $rentalDays, false, false, false);

// Hiển thị giao diện chi tiết xe
include __DIR__ . '/templates/car-detail.html.php';

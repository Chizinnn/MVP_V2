<?php
/**
 * Tầng 2 (Back-Office): Logic cho Admin & Staff Portal
 * Cần import database/ecar_admin_staff.sql trước (bảng staff_roles, role_permissions, audit_logs, enquiries...).
 *
 * US-36 Staff accounts & roles · US-37 Audit · US-26 Fleet records · US-27a Booking lookup
 * US-06 Enquiry inbox · US-32a/b Reports & loyal customers
 */

// ========================================================
// 1. SCHEMA & PHÂN QUYỀN
// ========================================================

// Kiểm tra bảng có tồn tại không (cache theo request)
function adminTableExists($pdo, $table)
{
    static $cache = [];
    if (!array_key_exists($table, $cache)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
        $stmt->execute([$table]);
        $cache[$table] = ((int)$stmt->fetchColumn()) > 0;
    }
    return $cache[$table];
}

// Kiểm tra cột có tồn tại không (cache theo request)
function adminColumnExists($pdo, $table, $column)
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (!array_key_exists($key, $cache)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $column]);
        $cache[$key] = ((int)$stmt->fetchColumn()) > 0;
    }
    return $cache[$key];
}

// Back-office chỉ chạy khi đã import file ecar_admin_staff.sql
function adminSchemaReady($pdo)
{
    foreach (['staff_roles', 'role_permissions', 'audit_logs', 'enquiries', 'booking_notes', 'reviews'] as $table) {
        if (!adminTableExists($pdo, $table)) {
            return false;
        }
    }
    return adminColumnExists($pdo, 'users', 'staff_role') && adminColumnExists($pdo, 'bookings', 'channel');
}

// Danh sách các mục (section) của back-office để dựng sidebar
function adminSections()
{
    return [
        'dashboard'   => ['label' => 'Overview',        'hint' => 'Today at a glance',              'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'call_centre' => ['label' => 'Call Centre Desk', 'hint' => 'Verify callers & phone bookings', 'icon' => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z'],
        'bookings'    => ['label' => 'Bookings',         'hint' => 'Lookup, notes & history',        'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
        'enquiries'   => ['label' => 'Enquiry Inbox',    'hint' => 'Customer tickets & replies',     'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
        'fleet'       => ['label' => 'Fleet & Drivers',  'hint' => 'Vehicles, MOT & TFL badges',     'icon' => 'M8 7h8m-8 4h8m-6 8l-2 2m8-2l2 2M6 3h12a2 2 0 012 2v10a2 2 0 01-2 2H6a2 2 0 01-2-2V5a2 2 0 012-2z'],
        'reports'     => ['label' => 'Reports',          'hint' => 'Popular cars & loyal customers', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        'staff'       => ['label' => 'Staff Accounts',   'hint' => 'Roles & access status',          'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
        'audit'       => ['label' => 'Audit Log',        'hint' => 'Read-only system activity',      'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
    ];
}

// Lấy danh sách vai trò staff (US-36 AC3)
function getStaffRoles($pdo)
{
    $rows = $pdo->query("SELECT code, label, description FROM staff_roles ORDER BY sort_order, label")->fetchAll();
    $roles = [];
    foreach ($rows as $row) {
        $roles[$row['code']] = $row;
    }
    return $roles;
}

// Quyền của 1 vai trò: [section => can_edit]
function getRolePermissions($pdo, $roleCode)
{
    $stmt = $pdo->prepare("SELECT section, can_edit FROM role_permissions WHERE role_code = ?");
    $stmt->execute([(string)$roleCode]);
    $perms = [];
    foreach ($stmt->fetchAll() as $row) {
        $perms[$row['section']] = (int)$row['can_edit'] === 1;
    }
    return $perms;
}

// Toàn bộ ma trận quyền (hiển thị trên trang Staff Accounts)
function getPermissionMatrix($pdo)
{
    $matrix = [];
    foreach ($pdo->query("SELECT role_code, section, can_edit FROM role_permissions")->fetchAll() as $row) {
        $matrix[$row['role_code']][$row['section']] = (int)$row['can_edit'] === 1;
    }
    return $matrix;
}

// Staff có được mở / chỉnh sửa section này không (US-36 AC4)
function staffCan($permissions, $section, $needEdit = false)
{
    if (!array_key_exists($section, $permissions)) {
        return false;
    }
    return $needEdit ? $permissions[$section] : true;
}

// Trang mặc định sau khi staff đăng nhập
function staffHomeUrl($staffRole)
{
    return ($staffRole === 'call_centre' || $staffRole === '' || $staffRole === null) ? 'call-centre.php' : 'admin.php';
}

// Lấy lại hồ sơ staff mới nhất từ DB (để role/status thay đổi có hiệu lực ngay - US-36 AC6)
function loadStaffAccount($pdo, $userId)
{
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'staff' LIMIT 1");
    $stmt->execute([(int)$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// ========================================================
// 2. AUDIT LOG (US-37)
// ========================================================

// Ghi 1 dòng audit. Không bao giờ làm hỏng nghiệp vụ chính nếu ghi lỗi.
function logAudit($pdo, $actor, $action, $area, $targetType = '', $targetId = '', $details = '')
{
    try {
        if (!adminTableExists($pdo, 'audit_logs')) {
            return;
        }
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (actor_user_id, actor_name, actor_role, action, area, target_type, target_id, details, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            !empty($actor['id']) ? (int)$actor['id'] : null,
            (string)($actor['full_name'] ?? 'System'),
            (string)($actor['staff_role'] ?? ($actor['role'] ?? '')),
            mb_substr((string)$action, 0, 64),
            mb_substr((string)$area, 0, 32),
            mb_substr((string)$targetType, 0, 32),
            mb_substr((string)$targetId, 0, 64),
            (string)$details,
            substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
    } catch (Throwable $e) {
        // Bỏ qua: audit không được chặn thao tác của staff
    }
}

function listAuditLogs($pdo, $filters = [], $limit = 150)
{
    $where = [];
    $params = [];
    if (!empty($filters['actor'])) {
        $where[] = 'actor_user_id = ?';
        $params[] = (int)$filters['actor'];
    }
    if (!empty($filters['area'])) {
        $where[] = 'area = ?';
        $params[] = $filters['area'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(action LIKE ? OR target_id LIKE ? OR details LIKE ?)';
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like, $like);
    }
    if (!empty($filters['from'])) {
        $where[] = 'created_at >= ?';
        $params[] = $filters['from'] . ' 00:00:00';
    }
    if (!empty($filters['to'])) {
        $where[] = 'created_at <= ?';
        $params[] = $filters['to'] . ' 23:59:59';
    }
    $sql = "SELECT * FROM audit_logs" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY created_at DESC, id DESC LIMIT " . (int)$limit;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getAuditFilterOptions($pdo)
{
    return [
        'actors' => $pdo->query("SELECT DISTINCT actor_user_id AS id, actor_name AS name FROM audit_logs WHERE actor_user_id IS NOT NULL ORDER BY actor_name")->fetchAll(),
        'areas' => $pdo->query("SELECT DISTINCT area FROM audit_logs ORDER BY area")->fetchAll(PDO::FETCH_COLUMN),
    ];
}

// ========================================================
// 3. TIỆN ÍCH CHUNG
// ========================================================

function maskEmailAddress($email)
{
    $parts = explode('@', (string)$email);
    if (count($parts) !== 2) {
        return (string)$email;
    }
    return substr($parts[0], 0, 2) . str_repeat('*', max(3, strlen($parts[0]) - 2)) . '@' . $parts[1];
}

function maskPhoneNumber($phone)
{
    $clean = trim((string)$phone);
    if (strlen($clean) <= 4) {
        return $clean;
    }
    return str_repeat('*', max(4, strlen($clean) - 4)) . substr($clean, -4);
}

// "Hôm nay" theo đồng hồ MySQL (cùng nguồn với created_at để tính SLA / báo cáo không lệch múi giờ)
function dbToday($pdo)
{
    return (string)$pdo->query("SELECT CURDATE()")->fetchColumn();
}

function dbNowMinute($pdo)
{
    return (string)$pdo->query("SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i')")->fetchColumn();
}

function isValidIsoDate($value)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$value, $m)) {
        return false;
    }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

// ========================================================
// 4. DASHBOARD
// ========================================================

function getDashboardStats($pdo)
{
    expireStalePendingBookings($pdo);
    $nowMinute = dbNowMinute($pdo);
    $today = dbToday($pdo);

    $one = function ($sql, $params = []) use ($pdo) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    };

    $bookings = $one("
        SELECT
          SUM(status = 'CONFIRMED' AND pickup_at >= ?) AS upcoming,
          SUM(status IN ('CONFIRMED','COMPLETED') AND LEFT(pickup_at, 10) = ?) AS today,
          SUM(status = 'PENDING_PAYMENT') AS pending,
          SUM(status = 'COMPLETED' AND LEFT(pickup_at, 10) >= ? - INTERVAL 30 DAY) AS completed30,
          COALESCE(SUM(CASE WHEN status = 'COMPLETED' AND LEFT(pickup_at, 10) >= ? - INTERVAL 30 DAY THEN total_payable END), 0) AS revenue30
        FROM bookings
    ", [$nowMinute, $today, $today, $today]);

    $enquiries = $one("
        SELECT SUM(status <> 'Resolved') AS open_total,
               SUM(status <> 'Resolved' AND priority = 'High') AS high,
               SUM(status <> 'Resolved' AND TIMESTAMPDIFF(HOUR, created_at, NOW()) >= 24) AS overdue
        FROM enquiries
    ");

    $fleet = $one("
        SELECT SUM(status = 'Available') AS available,
               SUM(status = 'Maintenance') AS maintenance,
               SUM(status = 'Deactivated') AS deactivated,
               SUM(mot_expiry IS NOT NULL AND mot_expiry <= CURDATE() + INTERVAL 30 DAY) AS mot_due,
               COUNT(*) AS total
        FROM cars
    ");

    $drivers = $one("
        SELECT SUM(status = 'Available') AS available,
               SUM(tfl_expiry IS NOT NULL AND tfl_expiry <= CURDATE() + INTERVAL 30 DAY) AS tfl_due,
               COUNT(*) AS total
        FROM drivers
    ");

    // Số chuyến hoàn thành 14 ngày gần nhất (biểu đồ cột nhỏ)
    $stmt = $pdo->prepare("
        SELECT LEFT(pickup_at, 10) AS d, COUNT(*) AS trips, SUM(total_payable) AS revenue
        FROM bookings
        WHERE status = 'COMPLETED' AND LEFT(pickup_at, 10) BETWEEN ? - INTERVAL 13 DAY AND ?
        GROUP BY d
    ");
    $stmt->execute([$today, $today]);
    $byDay = [];
    foreach ($stmt->fetchAll() as $row) {
        $byDay[$row['d']] = $row;
    }
    $trend = [];
    $base = strtotime($today);
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} day", $base));
        $trend[] = [
            'date' => $d,
            'label' => date('d M', strtotime($d)),
            'trips' => (int)($byDay[$d]['trips'] ?? 0),
            'revenue' => (float)($byDay[$d]['revenue'] ?? 0),
        ];
    }

    $upcomingList = $pdo->prepare("
        SELECT b.ref, b.vehicle_type, b.pickup, b.pickup_at, b.channel, u.full_name
        FROM bookings b LEFT JOIN users u ON u.id = b.user_id
        WHERE b.status = 'CONFIRMED' AND b.pickup_at >= ?
        ORDER BY b.pickup_at ASC LIMIT 5
    ");
    $upcomingList->execute([$nowMinute]);

    return [
        'bookings' => array_map('floatval', $bookings ?: []),
        'enquiries' => array_map('intval', $enquiries ?: []),
        'fleet' => array_map('intval', $fleet ?: []),
        'drivers' => array_map('intval', $drivers ?: []),
        'trend' => $trend,
        'upcoming' => $upcomingList->fetchAll(),
        'recentAudit' => listAuditLogs($pdo, [], 6),
    ];
}

// ========================================================
// 5. STAFF ACCOUNTS (US-36)
// ========================================================

function listStaffAccounts($pdo, $filters = [])
{
    $where = ["u.role = 'staff'"];
    $params = [];
    if (!empty($filters['role'])) {
        $where[] = 'u.staff_role = ?';
        $params[] = $filters['role'];
    }
    if (!empty($filters['status'])) {
        $where[] = 'u.account_status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(u.full_name LIKE ? OR u.email LIKE ?)';
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like);
    }
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.email, u.phone, u.staff_role, u.account_status, u.last_login_at, u.created_at, r.label AS role_label
        FROM users u LEFT JOIN staff_roles r ON r.code = u.staff_role
        WHERE " . implode(' AND ', $where) . "
        ORDER BY FIELD(u.account_status, 'Active', 'Suspended', 'Deactivated'), r.sort_order, u.full_name
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function createStaffAccount($pdo, $data, $roles)
{
    $name = trim((string)($data['full_name'] ?? ''));
    $email = strtolower(trim((string)($data['email'] ?? '')));
    $phone = trim((string)($data['phone'] ?? ''));
    $role = (string)($data['staff_role'] ?? '');

    if ($name === '' || $email === '' || $role === '') {
        return ['ok' => false, 'error' => 'Full name, email and role are required.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Please enter a valid email address.'];
    }
    if (!isset($roles[$role])) {
        return ['ok' => false, 'error' => 'Please choose a valid staff role.'];
    }
    $check = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1");
    $check->execute([$email]);
    if ($check->fetch()) {
        return ['ok' => false, 'error' => 'An account with this email already exists.'];
    }

    $tempPassword = generateDefaultCustomerPassword();
    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, email, phone, address, dob, role, staff_role, account_status, password_hash, is_active, must_change_password)
        VALUES (?, ?, ?, '', '', 'staff', ?, 'Active', ?, 1, 1)
    ");
    $stmt->execute([$name, $email, $phone, $role, password_hash($tempPassword, PASSWORD_DEFAULT)]);

    return ['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'email' => $email, 'temp_password' => $tempPassword];
}

function updateStaffAccount($pdo, $actor, $targetId, $field, $value, $roles)
{
    $target = loadStaffAccount($pdo, $targetId);
    if (!$target) {
        return ['ok' => false, 'error' => 'Staff account not found.'];
    }
    // Không cho admin tự khóa / tự hạ quyền chính mình
    if ((int)$target['id'] === (int)$actor['id']) {
        return ['ok' => false, 'error' => 'You cannot change your own role or status.'];
    }

    if ($field === 'staff_role') {
        if (!isset($roles[$value])) {
            return ['ok' => false, 'error' => 'Invalid role.'];
        }
        $old = $target['staff_role'];
        $pdo->prepare("UPDATE users SET staff_role = ? WHERE id = ?")->execute([$value, $target['id']]);
        return ['ok' => true, 'target' => $target, 'old' => $roles[$old]['label'] ?? (string)$old, 'new' => $roles[$value]['label']];
    }

    if ($field === 'account_status') {
        if (!in_array($value, ['Active', 'Deactivated', 'Suspended'], true)) {
            return ['ok' => false, 'error' => 'Invalid status.'];
        }
        $old = $target['account_status'];
        $pdo->prepare("UPDATE users SET account_status = ? WHERE id = ?")->execute([$value, $target['id']]);
        return ['ok' => true, 'target' => $target, 'old' => $old, 'new' => $value];
    }

    return ['ok' => false, 'error' => 'Unsupported change.'];
}

// ========================================================
// 6. FLEET & DRIVERS (US-26)
// ========================================================

function listFleetVehicles($pdo, $filters = [])
{
    $nowMinute = dbNowMinute($pdo);
    $where = [];
    $params = [$nowMinute];
    if (!empty($filters['status'])) {
        $where[] = 'c.status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['category'])) {
        $where[] = 'c.category = ?';
        $params[] = $filters['category'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(c.name LIKE ? OR c.registration_plate LIKE ? OR c.id LIKE ?)';
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like, $like);
    }
    $stmt = $pdo->prepare("
        SELECT c.*, d.id AS driver_id, d.full_name AS driver_name, d.status AS driver_status,
               DATEDIFF(c.mot_expiry, CURDATE()) AS mot_days_left,
               (SELECT COUNT(*) FROM bookings b
                 WHERE b.car_id = c.id AND b.status IN ('CONFIRMED','PENDING_PAYMENT') AND b.return_at >= ?) AS upcoming_trips
        FROM cars c LEFT JOIN drivers d ON d.car_id = c.id
        " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
        ORDER BY FIELD(c.status, 'Maintenance', 'Available', 'Deactivated'), FIELD(c.category, 'saloon', 'estate', 'mpv', 'ev', 'vip'), c.name
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function listFleetDrivers($pdo)
{
    $nowMinute = dbNowMinute($pdo);
    $stmt = $pdo->prepare("
        SELECT d.*, c.name AS car_name, c.registration_plate, c.status AS car_status,
               DATEDIFF(d.tfl_expiry, CURDATE()) AS tfl_days_left,
               (SELECT COUNT(*) FROM bookings b
                 WHERE b.car_id = d.car_id AND b.status IN ('CONFIRMED','PENDING_PAYMENT') AND b.return_at >= ?) AS upcoming_trips,
               (SELECT ROUND(AVG(r.rating_driver), 2) FROM reviews r WHERE r.driver_id = d.id) AS review_avg
        FROM drivers d LEFT JOIN cars c ON c.id = d.car_id
        ORDER BY FIELD(d.status, 'Suspended', 'Off-duty', 'Busy', 'En-route', 'Available'), d.full_name
    ");
    $stmt->execute([$nowMinute]);
    return $stmt->fetchAll();
}

// Xe hỗ trợ chauffeur nhưng chưa có tài xế (để gán khi thêm tài xế mới)
function listCarsWithoutDriver($pdo)
{
    return $pdo->query("
        SELECT c.id, c.name, c.registration_plate FROM cars c
        LEFT JOIN drivers d ON d.car_id = c.id
        WHERE d.id IS NULL AND c.service_type IN ('chauffeur', 'both') AND c.status <> 'Deactivated'
        ORDER BY c.name
    ")->fetchAll();
}

function normaliseUkPlate($plate)
{
    $clean = strtoupper(preg_replace('/\s+/', '', (string)$plate));
    if (!preg_match('/^[A-Z]{2}[0-9]{2}[A-Z]{3}$/', $clean)) {
        return '';
    }
    return substr($clean, 0, 4) . ' ' . substr($clean, 4);
}

function countUpcomingTripsForCar($pdo, $carId)
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE car_id = ? AND status IN ('CONFIRMED','PENDING_PAYMENT') AND return_at >= ?");
    $stmt->execute([$carId, dbNowMinute($pdo)]);
    return (int)$stmt->fetchColumn();
}

// Đổi trạng thái xe (AC4, AC6: không được ngưng xe đang có chuyến sắp tới; xe hết MOT không được Available)
function updateVehicleStatus($pdo, $carId, $newStatus)
{
    if (!in_array($newStatus, ['Available', 'Maintenance', 'Deactivated'], true)) {
        return ['ok' => false, 'error' => 'Invalid vehicle status.'];
    }
    $stmt = $pdo->prepare("SELECT id, name, status, mot_expiry FROM cars WHERE id = ? LIMIT 1");
    $stmt->execute([$carId]);
    $car = $stmt->fetch();
    if (!$car) {
        return ['ok' => false, 'error' => 'Vehicle not found.'];
    }
    if ($car['status'] === $newStatus) {
        return ['ok' => false, 'error' => 'Vehicle is already ' . $newStatus . '.'];
    }
    if ($newStatus !== 'Available') {
        $upcoming = countUpcomingTripsForCar($pdo, $carId);
        if ($upcoming > 0) {
            return ['ok' => false, 'error' => $car['name'] . ' has ' . $upcoming . ' upcoming trip(s). Reassign them before taking it off the road.'];
        }
    }
    if ($newStatus === 'Available' && !empty($car['mot_expiry']) && $car['mot_expiry'] < dbToday($pdo)) {
        return ['ok' => false, 'error' => 'MOT expired on ' . date('d/m/Y', strtotime($car['mot_expiry'])) . '. Renew the MOT before making this vehicle available.'];
    }
    $pdo->prepare("UPDATE cars SET status = ?, updated_at = NOW() WHERE id = ?")->execute([$newStatus, $carId]);
    return ['ok' => true, 'car' => $car, 'old' => $car['status'], 'new' => $newStatus];
}

// Kiểm tra dữ liệu xe (dùng chung cho thêm mới & cập nhật) - US-26 AC2
function validateVehicleInput($pdo, $data, $ignoreCarId = '')
{
    $errors = [];
    $plate = normaliseUkPlate($data['registration_plate'] ?? '');
    if ($plate === '') {
        $errors[] = 'Registration must follow the UK format, e.g. LD24 ABC.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM cars WHERE REPLACE(registration_plate, ' ', '') = ? AND id <> ? LIMIT 1");
        $stmt->execute([str_replace(' ', '', $plate), (string)$ignoreCarId]);
        if ($stmt->fetch()) {
            $errors[] = 'Registration ' . $plate . ' is already used by another vehicle.';
        }
    }
    $mot = trim((string)($data['mot_expiry'] ?? ''));
    if (!isValidIsoDate($mot) || $mot <= dbToday($pdo)) {
        $errors[] = 'MOT expiry must be a valid future date.';
    }
    $seats = (int)($data['seats'] ?? 0);
    if ($seats < 2 || $seats > 8) {
        $errors[] = 'Passenger capacity must be between 2 and 8.';
    }
    $gross = (float)($data['gross_price'] ?? 0);
    $chauffeur = (float)($data['chauffeur_price'] ?? 0);
    if ($gross <= 0 || $chauffeur <= 0) {
        $errors[] = 'Hourly rates must be greater than £0.00.';
    }
    $colour = trim((string)($data['colour'] ?? ''));
    if ($colour === '') {
        $errors[] = 'Colour is required.';
    }
    return [$errors, $plate];
}

function updateVehicleRecord($pdo, $carId, $data)
{
    $stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ? LIMIT 1");
    $stmt->execute([$carId]);
    $car = $stmt->fetch();
    if (!$car) {
        return ['ok' => false, 'error' => 'Vehicle not found.'];
    }
    [$errors, $plate] = validateVehicleInput($pdo, $data, $carId);
    if ($errors) {
        return ['ok' => false, 'error' => implode(' ', $errors)];
    }
    $pdo->prepare("
        UPDATE cars SET registration_plate = ?, colour = ?, mot_expiry = ?, seats = ?, bags = ?, gross_price = ?, chauffeur_price = ?, updated_at = NOW()
        WHERE id = ?
    ")->execute([
        $plate,
        trim((string)$data['colour']),
        $data['mot_expiry'],
        (int)$data['seats'],
        max(0, (int)($data['bags'] ?? $car['bags'])),
        round((float)$data['gross_price'], 2),
        round((float)$data['chauffeur_price'], 2),
        $carId,
    ]);
    return ['ok' => true, 'car' => $car];
}

function createVehicleRecord($pdo, $data)
{
    $make = trim((string)($data['make'] ?? ''));
    $model = trim((string)($data['model'] ?? ''));
    $category = (string)($data['category'] ?? '');
    $service = (string)($data['service_type'] ?? '');
    $categories = ['saloon' => 'Class A', 'estate' => 'Class B', 'mpv' => 'Class C', 'ev' => 'Class E', 'vip' => 'Class VIP'];

    $errors = [];
    if ($make === '' || $model === '') {
        $errors[] = 'Make and model are required.';
    }
    if (!isset($categories[$category])) {
        $errors[] = 'Choose a vehicle category.';
    }
    if (!in_array($service, ['self_drive', 'chauffeur', 'both'], true)) {
        $errors[] = 'Choose a service type.';
    }
    [$vErrors, $plate] = validateVehicleInput($pdo, $data);
    $errors = array_merge($errors, $vErrors);
    if ($errors) {
        return ['ok' => false, 'error' => implode(' ', $errors)];
    }

    $baseId = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($make . ' ' . $model)), '-');
    $id = $baseId;
    $suffix = 2;
    $exists = $pdo->prepare("SELECT 1 FROM cars WHERE id = ?");
    while (true) {
        $exists->execute([$id]);
        if (!$exists->fetch()) {
            break;
        }
        $id = $baseId . '-' . $suffix++;
    }

    $isSelfDrive = $service === 'self_drive';
    $image = trim((string)($data['image_url'] ?? ''));
    if ($image === '' || !filter_var($image, FILTER_VALIDATE_URL)) {
        $image = 'https://images.unsplash.com/photo-1494976388531-d1058494cdd8?q=80&w=800&auto=format&fit=crop';
    }

    $pdo->prepare("
        INSERT INTO cars (id, name, make, model, category, class_code, class_badge, service_type, seats, bags, fuel_type, transmission,
                          registration_plate, mot_expiry, colour, gross_price, chauffeur_price, description, amenities, image_url, tags, status)
        VALUES (?, ?, ?, ?, ?, ?, 'New to Fleet', ?, ?, ?, ?, 'Automatic', ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available')
    ")->execute([
        $id,
        $make . ' ' . $model,
        $make,
        $model,
        $category,
        $categories[$category],
        $service,
        (int)$data['seats'],
        max(0, (int)($data['bags'] ?? 2)),
        trim((string)($data['fuel_type'] ?? '')) ?: 'Hybrid',
        $plate,
        $data['mot_expiry'],
        trim((string)$data['colour']),
        round((float)$data['gross_price'], 2),
        round((float)$data['chauffeur_price'], 2),
        trim((string)($data['description'] ?? '')),
        $isSelfDrive ? 'Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt' : 'TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait',
        $image,
        strtolower($make . ',' . $model . ',' . $category),
    ]);

    return ['ok' => true, 'id' => $id, 'name' => $make . ' ' . $model];
}

function updateDriverRecord($pdo, $driverId, $data)
{
    $stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$driverId]);
    $driver = $stmt->fetch();
    if (!$driver) {
        return ['ok' => false, 'error' => 'Driver not found.'];
    }
    $status = (string)($data['status'] ?? $driver['status']);
    $tfl = trim((string)($data['tfl_expiry'] ?? ''));
    $phone = trim((string)($data['phone'] ?? $driver['phone']));
    $shiftDays = trim((string)($data['shift_days'] ?? $driver['shift_days']));
    $shiftHours = trim((string)($data['shift_hours'] ?? $driver['shift_hours']));

    if (!in_array($status, ['Available', 'En-route', 'Busy', 'Off-duty', 'Suspended'], true)) {
        return ['ok' => false, 'error' => 'Invalid driver status.'];
    }
    if (!isValidIsoDate($tfl)) {
        return ['ok' => false, 'error' => 'TFL badge expiry must be a valid date.'];
    }
    // TFL hết hạn thì không được kích hoạt (US-26 AC2)
    if ($status === 'Available' && $tfl < dbToday($pdo)) {
        return ['ok' => false, 'error' => 'TFL PHV badge has expired. Renew it before setting the driver to Available.'];
    }
    if (!isValidUkMobile($phone)) {
        return ['ok' => false, 'error' => 'Enter a valid UK mobile number, e.g. +44 7700 900123.'];
    }

    $pdo->prepare("UPDATE drivers SET status = ?, tfl_expiry = ?, phone = ?, shift_days = ?, shift_hours = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$status, $tfl, $phone, $shiftDays ?: 'Mon-Fri', $shiftHours ?: '07:00-19:00', $driver['id']]);

    $warning = '';
    if ($status === 'Suspended' && $driver['status'] !== 'Suspended') {
        $upcoming = countUpcomingTripsForCar($pdo, $driver['car_id']);
        if ($upcoming > 0) {
            $warning = $upcoming . ' upcoming trip(s) on this vehicle now need a replacement chauffeur.';
        }
    }
    return ['ok' => true, 'driver' => $driver, 'old' => $driver['status'], 'new' => $status, 'warning' => $warning];
}

function isValidUkMobile($phone)
{
    $digits = preg_replace('/[\s\-\(\)]/', '', (string)$phone);
    return (bool)preg_match('/^(\+447\d{9}|07\d{9})$/', $digits);
}

function createDriverRecord($pdo, $data)
{
    $name = trim((string)($data['full_name'] ?? ''));
    $phone = trim((string)($data['phone'] ?? ''));
    $licence = strtoupper(preg_replace('/\s+/', '', (string)($data['licence_number'] ?? '')));
    $badge = strtoupper(trim((string)($data['tfl_badge_no'] ?? '')));
    $tfl = trim((string)($data['tfl_expiry'] ?? ''));
    $carId = trim((string)($data['car_id'] ?? ''));

    $errors = [];
    if ($name === '') {
        $errors[] = 'Driver name is required.';
    }
    if (!isValidUkMobile($phone)) {
        $errors[] = 'Enter a valid UK mobile number.';
    }
    if (!preg_match('/^[A-Z0-9]{16}$/', $licence)) {
        $errors[] = 'UK driving licence number must be 16 letters/digits.';
    }
    if ($badge === '') {
        $errors[] = 'TFL PHV badge number is required.';
    }
    if (!isValidIsoDate($tfl) || $tfl <= dbToday($pdo)) {
        $errors[] = 'TFL badge expiry must be a future date.';
    }
    if ($errors) {
        return ['ok' => false, 'error' => implode(' ', $errors)];
    }

    $dup = $pdo->prepare("SELECT id FROM drivers WHERE licence_number = ? LIMIT 1");
    $dup->execute([$licence]);
    if ($dup->fetch()) {
        return ['ok' => false, 'error' => 'This driving licence number is already registered.'];
    }
    $freeCars = array_column(listCarsWithoutDriver($pdo), 'id');
    if (!in_array($carId, $freeCars, true)) {
        return ['ok' => false, 'error' => 'Choose a chauffeur vehicle that has no assigned driver.'];
    }

    $pdo->prepare("
        INSERT INTO drivers (car_id, full_name, phone, licence_number, tfl_badge_no, tfl_expiry, experience_years, languages, rating, bio, status, shift_days, shift_hours)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 5.00, ?, 'Available', ?, ?)
    ")->execute([
        $carId,
        $name,
        $phone,
        $licence,
        $badge,
        $tfl,
        max(0, (int)($data['experience_years'] ?? 3)),
        trim((string)($data['languages'] ?? '')) ?: 'English',
        trim((string)($data['bio'] ?? '')),
        trim((string)($data['shift_days'] ?? '')) ?: 'Mon-Fri',
        trim((string)($data['shift_hours'] ?? '')) ?: '07:00-19:00',
    ]);
    return ['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'name' => $name];
}

// ========================================================
// 7. BOOKING LOOKUP (US-27a)
// ========================================================

function searchBookingsForStaff($pdo, $query, $status = '', $channel = '')
{
    expireStalePendingBookings($pdo);
    $where = [];
    $params = [];
    $query = trim((string)$query);
    if ($query !== '') {
        $like = '%' . $query . '%';
        $likeCompact = '%' . preg_replace('/\s+/', '', $query) . '%';
        $where[] = "(b.ref LIKE ? OR b.user_email LIKE ? OR u.full_name LIKE ? OR REPLACE(u.phone, ' ', '') LIKE ? OR REPLACE(c.registration_plate, ' ', '') LIKE ?)";
        array_push($params, $like, $like, $like, $likeCompact, $likeCompact);
    }
    if ($status !== '') {
        $where[] = 'b.status = ?';
        $params[] = $status;
    }
    if ($channel !== '') {
        $where[] = 'b.channel = ?';
        $params[] = $channel;
    }
    $stmt = $pdo->prepare("
        SELECT b.*, u.full_name AS customer_name, u.phone AS customer_phone, c.registration_plate, c.category
        FROM bookings b
        LEFT JOIN users u ON u.id = b.user_id
        LEFT JOIN cars c ON c.id = b.car_id
        " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
        ORDER BY b.pickup_at DESC, b.id DESC
        LIMIT 60
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getBookingDetailForStaff($pdo, $ref)
{
    $stmt = $pdo->prepare("
        SELECT b.*, u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone, u.vip_tag,
               c.registration_plate, c.colour, c.category, s.full_name AS created_by_name
        FROM bookings b
        LEFT JOIN users u ON u.id = b.user_id
        LEFT JOIN cars c ON c.id = b.car_id
        LEFT JOIN users s ON s.id = b.created_by_staff_id
        WHERE b.ref = ? LIMIT 1
    ");
    $stmt->execute([$ref]);
    $booking = $stmt->fetch();
    if (!$booking) {
        return null;
    }

    $notes = $pdo->prepare("SELECT n.*, u.full_name AS staff_name FROM booking_notes n LEFT JOIN users u ON u.id = n.staff_id WHERE n.booking_ref = ? ORDER BY n.created_at DESC, n.id DESC");
    $notes->execute([$ref]);

    $comms = [];
    if (adminTableExists($pdo, 'communications')) {
        $c = $pdo->prepare("SELECT * FROM communications WHERE booking_ref = ? ORDER BY created_at DESC, id DESC");
        $c->execute([$ref]);
        $comms = $c->fetchAll();
    }

    $audit = $pdo->prepare("SELECT * FROM audit_logs WHERE target_type = 'booking' AND target_id = ? ORDER BY created_at DESC, id DESC LIMIT 20");
    $audit->execute([$ref]);

    $review = $pdo->prepare("SELECT * FROM reviews WHERE booking_ref = ? LIMIT 1");
    $review->execute([$ref]);

    return [
        'booking' => $booking,
        'notes' => $notes->fetchAll(),
        'communications' => $comms,
        'audit' => $audit->fetchAll(),
        'review' => $review->fetch() ?: null,
    ];
}

function addBookingNote($pdo, $ref, $staffId, $note)
{
    $note = trim((string)$note);
    if ($note === '') {
        return ['ok' => false, 'error' => 'Note cannot be empty.'];
    }
    if (mb_strlen($note) > 1000) {
        return ['ok' => false, 'error' => 'Notes are limited to 1,000 characters.'];
    }
    $exists = $pdo->prepare("SELECT 1 FROM bookings WHERE ref = ?");
    $exists->execute([$ref]);
    if (!$exists->fetch()) {
        return ['ok' => false, 'error' => 'Booking not found.'];
    }
    $pdo->prepare("INSERT INTO booking_notes (booking_ref, staff_id, note) VALUES (?, ?, ?)")->execute([$ref, (int)$staffId, $note]);
    return ['ok' => true];
}

// ========================================================
// 8. ENQUIRY INBOX (US-06)
// ========================================================

function listEnquiries($pdo, $filters = [])
{
    $where = [];
    $params = [];
    foreach (['status', 'category', 'priority'] as $field) {
        if (!empty($filters[$field])) {
            $where[] = "e.$field = ?";
            $params[] = $filters[$field];
        }
    }
    if (!empty($filters['mine'])) {
        $where[] = 'e.assignee_staff_id = ?';
        $params[] = (int)$filters['mine'];
    }
    if (!empty($filters['q'])) {
        $like = '%' . $filters['q'] . '%';
        $where[] = '(e.ticket_code LIKE ? OR e.name LIKE ? OR e.email LIKE ? OR e.booking_ref LIKE ? OR e.subject LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like);
    }
    $stmt = $pdo->prepare("
        SELECT e.*, s.full_name AS assignee_name,
               TIMESTAMPDIFF(MINUTE, e.created_at, NOW()) AS age_minutes,
               (SELECT COUNT(*) FROM enquiry_messages m WHERE m.enquiry_id = e.id) AS message_count
        FROM enquiries e LEFT JOIN users s ON s.id = e.assignee_staff_id
        " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
        ORDER BY FIELD(e.status, 'Open', 'In Progress', 'Resolved'), (e.priority = 'High') DESC, e.created_at ASC
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getEnquiryWithThread($pdo, $id)
{
    $stmt = $pdo->prepare("
        SELECT e.*, s.full_name AS assignee_name, TIMESTAMPDIFF(MINUTE, e.created_at, NOW()) AS age_minutes
        FROM enquiries e LEFT JOIN users s ON s.id = e.assignee_staff_id
        WHERE e.id = ? LIMIT 1
    ");
    $stmt->execute([(int)$id]);
    $ticket = $stmt->fetch();
    if (!$ticket) {
        return null;
    }
    $msgs = $pdo->prepare("SELECT m.*, u.full_name AS staff_name FROM enquiry_messages m LEFT JOIN users u ON u.id = m.staff_id WHERE m.enquiry_id = ? ORDER BY m.created_at ASC, m.id ASC");
    $msgs->execute([$ticket['id']]);
    $ticket['messages'] = $msgs->fetchAll();
    return $ticket;
}

// Badge SLA: > 12h vàng, > 24h đỏ (chỉ với ticket chưa Resolved)
function enquirySlaLevel($ticket)
{
    if (($ticket['status'] ?? '') === 'Resolved') {
        return '';
    }
    $hours = ((int)($ticket['age_minutes'] ?? 0)) / 60;
    if ($hours > 24) {
        return 'red';
    }
    if ($hours > 12) {
        return 'amber';
    }
    return '';
}

function formatAgeMinutes($minutes)
{
    $minutes = max(0, (int)$minutes);
    if ($minutes < 60) {
        return $minutes . 'm';
    }
    if ($minutes < 1440) {
        return floor($minutes / 60) . 'h ' . ($minutes % 60) . 'm';
    }
    return floor($minutes / 1440) . 'd ' . floor(($minutes % 1440) / 60) . 'h';
}

function enquiryReplyTemplates()
{
    return [
        'general' => "Hi [FIRST_NAME],\n\nThank you for contacting ECAR. [ANSWER]\n\nKind regards,\n[STAFF_NAME] - ECAR Support",
        'booking' => "Hi [FIRST_NAME],\n\nThank you for your message about booking [BOOKING_REF]. [ANSWER]\n\nYou can manage your trip any time from My Bookings.\n\nKind regards,\n[STAFF_NAME] - ECAR Support",
        'apology' => "Hi [FIRST_NAME],\n\nI'm sorry about your experience on booking [BOOKING_REF]. [ANSWER]\n\nAs a goodwill gesture, please use code SORRY10 for 10% off your next journey.\n\nKind regards,\n[STAFF_NAME] - ECAR Support",
    ];
}

// Nhận ticket (Open -> In Progress). Ticket đã có người nhận thì người thứ 2 nhận thông báo (US-06 AC6)
function assignEnquiryToStaff($pdo, $ticketId, $staff)
{
    $ticket = getEnquiryWithThread($pdo, $ticketId);
    if (!$ticket) {
        return ['ok' => false, 'error' => 'Ticket not found.'];
    }
    if ($ticket['status'] === 'Resolved') {
        return ['ok' => false, 'error' => 'Resolved tickets cannot be reassigned until they are reopened.'];
    }
    if (!empty($ticket['assignee_staff_id']) && (int)$ticket['assignee_staff_id'] !== (int)$staff['id']) {
        return ['ok' => false, 'error' => 'Already assigned to ' . ($ticket['assignee_name'] ?? 'another staff member') . '.'];
    }
    $stmt = $pdo->prepare("
        UPDATE enquiries SET assignee_staff_id = ?, status = 'In Progress', updated_at = NOW()
        WHERE id = ? AND status <> 'Resolved' AND (assignee_staff_id IS NULL OR assignee_staff_id = ?)
    ");
    $stmt->execute([(int)$staff['id'], (int)$ticket['id'], (int)$staff['id']]);
    if ($stmt->rowCount() === 0 && (int)($ticket['assignee_staff_id'] ?? 0) !== (int)$staff['id']) {
        return ['ok' => false, 'error' => 'Already assigned to another staff member.'];
    }
    return ['ok' => true, 'ticket' => $ticket];
}

// Trả lời ticket -> gửi email (giả lập), đánh dấu Resolved, lưu vào thread (US-06 AC3/AC4)
function replyToEnquiry($pdo, $ticketId, $staff, $body, $isAdmin = false)
{
    $ticket = getEnquiryWithThread($pdo, $ticketId);
    if (!$ticket) {
        return ['ok' => false, 'error' => 'Ticket not found.'];
    }
    if ($ticket['status'] === 'Resolved') {
        return ['ok' => false, 'error' => 'This ticket is already resolved. Reopen it to send another reply.'];
    }
    if (!empty($ticket['assignee_staff_id']) && (int)$ticket['assignee_staff_id'] !== (int)$staff['id'] && !$isAdmin) {
        return ['ok' => false, 'error' => 'Only ' . ($ticket['assignee_name'] ?? 'the assignee') . ' can reply to this ticket.'];
    }
    $body = trim(str_replace("\r\n", "\n", (string)$body));
    if ($body === '') {
        return ['ok' => false, 'error' => 'Reply cannot be empty.'];
    }
    if (mb_strlen($body) > 5000) {
        return ['ok' => false, 'error' => 'Replies are limited to 5,000 characters.'];
    }
    if (preg_match('/\[[A-Z_]+\]/', $body, $m)) {
        return ['ok' => false, 'error' => 'Fill in the template placeholder ' . $m[0] . ' before sending.'];
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO enquiry_messages (enquiry_id, sender_type, staff_id, body) VALUES (?, 'staff', ?, ?)")
            ->execute([(int)$ticket['id'], (int)$staff['id'], $body]);
        $pdo->prepare("
            UPDATE enquiries SET status = 'Resolved', assignee_staff_id = COALESCE(assignee_staff_id, ?), resolved_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ")->execute([(int)$staff['id'], (int)$ticket['id']]);
        if (adminTableExists($pdo, 'communications')) {
            $pdo->prepare("
                INSERT INTO communications (booking_ref, user_id, staff_id, channel, recipient, subject, body, delivery_status)
                VALUES (?, ?, ?, 'EMAIL', ?, ?, ?, 'Sent')
            ")->execute([
                (string)$ticket['booking_ref'],
                $ticket['user_id'] ?: null,
                (int)$staff['id'],
                $ticket['email'],
                'Re: ' . ($ticket['subject'] ?: $ticket['ticket_code']) . ' [' . $ticket['ticket_code'] . ']',
                $body,
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'Reply could not be sent. Your draft is kept below - please retry.'];
    }
    return ['ok' => true, 'ticket' => $ticket];
}

function reopenEnquiry($pdo, $ticketId)
{
    $ticket = getEnquiryWithThread($pdo, $ticketId);
    if (!$ticket || $ticket['status'] !== 'Resolved') {
        return ['ok' => false, 'error' => 'Only resolved tickets can be reopened.'];
    }
    $newStatus = !empty($ticket['assignee_staff_id']) ? 'In Progress' : 'Open';
    $pdo->prepare("UPDATE enquiries SET status = ?, resolved_at = NULL, updated_at = NOW() WHERE id = ?")->execute([$newStatus, $ticket['id']]);
    return ['ok' => true, 'ticket' => $ticket, 'status' => $newStatus];
}

// ========================================================
// 9. REPORTS (US-32a) & LOYAL CUSTOMERS (US-32b)
// ========================================================

function resolveReportRange($pdo, $preset, $from, $to)
{
    $today = dbToday($pdo);
    $presets = ['7d' => 6, '30d' => 29, '90d' => 89];
    if (isset($presets[$preset])) {
        return ['preset' => $preset, 'from' => date('Y-m-d', strtotime("-{$presets[$preset]} day", strtotime($today))), 'to' => $today, 'error' => ''];
    }
    if ($preset === 'all') {
        return ['preset' => 'all', 'from' => '2000-01-01', 'to' => '2099-12-31', 'error' => ''];
    }
    if ($preset === 'custom') {
        if (!isValidIsoDate($from) || !isValidIsoDate($to)) {
            return ['preset' => '30d', 'from' => date('Y-m-d', strtotime('-29 day', strtotime($today))), 'to' => $today, 'error' => 'Please choose a valid start and end date.'];
        }
        if ($to < $from) {
            return ['preset' => '30d', 'from' => date('Y-m-d', strtotime('-29 day', strtotime($today))), 'to' => $today, 'error' => 'End date must be after start date.'];
        }
        return ['preset' => 'custom', 'from' => $from, 'to' => $to, 'error' => ''];
    }
    return resolveReportRange($pdo, '30d', '', '');
}

function getFleetReport($pdo, $from, $to)
{
    $range = [$from, $to];

    $kpiStmt = $pdo->prepare("
        SELECT SUM(status = 'COMPLETED') AS completed,
               COALESCE(SUM(CASE WHEN status = 'COMPLETED' THEN total_payable END), 0) AS revenue,
               SUM(status = 'CANCELLED') AS cancelled,
               COALESCE(SUM(CASE WHEN status = 'CANCELLED' THEN total_payable END), 0) AS cancelled_value,
               COUNT(DISTINCT CASE WHEN status = 'COMPLETED' THEN car_id END) AS vehicles_used,
               SUM(status = 'COMPLETED' AND channel = 'ONLINE') AS online_trips,
               SUM(status = 'COMPLETED' AND channel <> 'ONLINE') AS phone_trips
        FROM bookings WHERE LEFT(pickup_at, 10) BETWEEN ? AND ?
    ");
    $kpiStmt->execute($range);
    $kpi = $kpiStmt->fetch();

    $activeVehicles = (int)$pdo->query("SELECT COUNT(*) FROM cars WHERE status <> 'Deactivated'")->fetchColumn();
    $completed = (int)($kpi['completed'] ?? 0);
    $revenue = (float)($kpi['revenue'] ?? 0);
    $used = (int)($kpi['vehicles_used'] ?? 0);

    $catStmt = $pdo->prepare("
        SELECT c.category, COUNT(b.id) AS trips, COALESCE(SUM(b.total_payable), 0) AS revenue
        FROM cars c
        LEFT JOIN bookings b ON b.car_id = c.id AND b.status = 'COMPLETED' AND LEFT(b.pickup_at, 10) BETWEEN ? AND ?
        GROUP BY c.category
        ORDER BY FIELD(c.category, 'saloon', 'estate', 'mpv', 'ev', 'vip')
    ");
    $catStmt->execute($range);

    $seatStmt = $pdo->prepare("
        SELECT CASE WHEN c.seats >= 7 THEN '7-8 Seater' ELSE '4-Seater' END AS seat_group, COUNT(*) AS trips
        FROM bookings b JOIN cars c ON c.id = b.car_id
        WHERE b.status = 'COMPLETED' AND LEFT(b.pickup_at, 10) BETWEEN ? AND ?
        GROUP BY seat_group
    ");
    $seatStmt->execute($range);
    $seatGroups = ['4-Seater' => 0, '7-8 Seater' => 0];
    foreach ($seatStmt->fetchAll() as $row) {
        $seatGroups[$row['seat_group']] = (int)$row['trips'];
    }

    $topStmt = $pdo->prepare("
        SELECT c.id, c.name, c.category, c.registration_plate, COUNT(b.id) AS trips, SUM(b.total_payable) AS revenue,
               ROUND(AVG(r.rating_overall), 1) AS rating
        FROM bookings b
        JOIN cars c ON c.id = b.car_id
        LEFT JOIN reviews r ON r.booking_ref = b.ref
        WHERE b.status = 'COMPLETED' AND LEFT(b.pickup_at, 10) BETWEEN ? AND ?
        GROUP BY c.id, c.name, c.category, c.registration_plate
        ORDER BY trips DESC, revenue DESC
        LIMIT 8
    ");
    $topStmt->execute($range);

    return [
        'completed' => $completed,
        'revenue' => $revenue,
        'cancelled' => (int)($kpi['cancelled'] ?? 0),
        'cancelledValue' => (float)($kpi['cancelled_value'] ?? 0),
        'revenuePerVehicle' => $activeVehicles > 0 ? $revenue / $activeVehicles : 0,
        'idlePercent' => $activeVehicles > 0 ? round((($activeVehicles - $used) / $activeVehicles) * 100, 1) : 0,
        'activeVehicles' => $activeVehicles,
        'onlineTrips' => (int)($kpi['online_trips'] ?? 0),
        'phoneTrips' => (int)($kpi['phone_trips'] ?? 0),
        'byCategory' => $catStmt->fetchAll(),
        'bySeats' => $seatGroups,
        'topVehicles' => $topStmt->fetchAll(),
    ];
}

function loyaltyTierFor($completedTrips)
{
    $n = (int)$completedTrips;
    if ($n >= 10) {
        return 'Gold';
    }
    if ($n >= 5) {
        return 'Silver';
    }
    if ($n >= 1) {
        return 'Bronze';
    }
    return '';
}

function getLoyalCustomers($pdo, $tier = '', $sort = 'trips')
{
    $rows = $pdo->query("
        SELECT u.id, u.full_name, u.email, u.vip_tag, u.marketing_opt_in,
               SUM(b.status = 'COMPLETED') AS completed,
               COALESCE(SUM(CASE WHEN b.status = 'COMPLETED' THEN b.total_payable END), 0) AS spend,
               MAX(CASE WHEN b.status = 'COMPLETED' THEN LEFT(b.pickup_at, 10) END) AS last_trip,
               DATEDIFF(CURDATE(), MAX(CASE WHEN b.status = 'COMPLETED' THEN LEFT(b.pickup_at, 10) END)) AS days_inactive,
               ROUND(AVG(CASE WHEN b.status = 'COMPLETED' THEN DATEDIFF(LEFT(b.pickup_at, 10), DATE(b.created_at)) END), 1) AS lead_days
        FROM users u
        JOIN bookings b ON b.user_id = u.id
        WHERE u.role = 'customer'
        GROUP BY u.id, u.full_name, u.email, u.vip_tag, u.marketing_opt_in
        HAVING completed > 0
    ")->fetchAll();

    $list = [];
    foreach ($rows as $row) {
        $row['tier'] = loyaltyTierFor($row['completed']);
        if ($tier !== '' && $row['tier'] !== $tier) {
            continue;
        }
        $list[] = $row;
    }
    usort($list, function ($a, $b) use ($sort) {
        if ($sort === 'spend') {
            return (float)$b['spend'] <=> (float)$a['spend'];
        }
        return [(int)$b['completed'], (float)$b['spend']] <=> [(int)$a['completed'], (float)$a['spend']];
    });
    return $list;
}

// Gắn / gỡ VIP (chỉ Silver hoặc Gold - US-32b AC2)
function setCustomerVipTag($pdo, $userId, $enable)
{
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.vip_tag, SUM(b.status = 'COMPLETED') AS completed
        FROM users u LEFT JOIN bookings b ON b.user_id = u.id
        WHERE u.id = ? AND u.role = 'customer'
        GROUP BY u.id, u.full_name, u.vip_tag
    ");
    $stmt->execute([(int)$userId]);
    $customer = $stmt->fetch();
    if (!$customer) {
        return ['ok' => false, 'error' => 'Customer not found.'];
    }
    $tier = loyaltyTierFor($customer['completed']);
    if ($enable && !in_array($tier, ['Silver', 'Gold'], true)) {
        return ['ok' => false, 'error' => 'VIP Priority can only be applied to Silver or Gold customers.'];
    }
    $pdo->prepare("UPDATE users SET vip_tag = ? WHERE id = ?")->execute([$enable ? 1 : 0, $customer['id']]);
    return ['ok' => true, 'customer' => $customer, 'tier' => $tier];
}

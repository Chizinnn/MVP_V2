<?php
/**
 * Tầng 2 (Staff Portal): Logic cho Admin & Staff theo docs/ECar_MVP_AC_Final.docx
 * Cần import database/ecar_admin_staff.sql trước (bảng staff_roles, role_permissions, customer_access_logs).
 *
 * US-36  Manage Staff Accounts and Access (Admin)
 * US-12a Ghi lại lần staff mở hồ sơ khách (AC3)
 */

// ========================================================
// 1. SCHEMA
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

// Staff portal chỉ chạy khi đã import file ecar_admin_staff.sql
function adminSchemaReady($pdo)
{
    foreach (['staff_roles', 'role_permissions', 'customer_access_logs'] as $table) {
        if (!adminTableExists($pdo, $table)) {
            return false;
        }
    }
    return adminColumnExists($pdo, 'users', 'staff_role') && adminColumnExists($pdo, 'users', 'account_status');
}

// ========================================================
// 2. VAI TRÒ & PHÂN QUYỀN (US-36 AC3, AC4, AC6)
// ========================================================

// Các chức năng của staff portal (dựng sidebar)
function adminSections()
{
    return [
        'dashboard'   => ['label' => 'Overview',          'hint' => 'Your account & tools',            'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'call_centre' => ['label' => 'Call Centre Desk',  'hint' => 'Verify callers & phone bookings', 'icon' => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z'],
        'staff'       => ['label' => 'Staff Management',  'hint' => 'Accounts, roles & status',        'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
        'drivers'     => ['label' => 'Drivers',           'hint' => 'Add, view & remove drivers',      'icon' => 'M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
}

// Danh sách vai trò staff (US-36 AC3)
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

// Staff có được mở / chỉnh sửa chức năng này không (US-36 AC4)
function staffCan($permissions, $section, $needEdit = false)
{
    if (!array_key_exists($section, $permissions)) {
        return false;
    }
    return $needEdit ? $permissions[$section] : true;
}

// Vai trò có được đăng nhập Staff Portal không: chỉ vai trò có quyền trong role_permissions
// (Manager / Operations chỉ là hồ sơ nhân viên, không có tài khoản đăng nhập)
function roleHasPortalAccess($pdo, $roleCode)
{
    static $cache = [];
    $roleCode = (string)$roleCode;
    if (!array_key_exists($roleCode, $cache)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM role_permissions WHERE role_code = ?");
        $stmt->execute([$roleCode]);
        $cache[$roleCode] = (int)$stmt->fetchColumn() > 0;
    }
    return $cache[$roleCode];
}

// Các vai trò được đăng nhập (để hiện trên giao diện)
function getPortalRoleCodes($pdo)
{
    return $pdo->query("SELECT DISTINCT role_code FROM role_permissions")->fetchAll(PDO::FETCH_COLUMN);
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
// 3. US-12a AC3: GHI LẠI LẦN MỞ HỒ SƠ KHÁCH (staff ID, customer ID, thời điểm)
// ========================================================

function logCustomerAccess($pdo, $staffId, $customerId)
{
    try {
        if (!adminTableExists($pdo, 'customer_access_logs')) {
            return;
        }
        $pdo->prepare("INSERT INTO customer_access_logs (staff_id, customer_id) VALUES (?, ?)")
            ->execute([(int)$staffId, (int)$customerId]);
    } catch (Throwable $e) {
        // Không chặn nghiệp vụ Call Centre nếu ghi lỗi
    }
}

// ========================================================
// 4. OVERVIEW
// ========================================================

function getPortalOverview($pdo, $staff)
{
    $staffCounts = $pdo->query("SELECT account_status, COUNT(*) FROM users WHERE role = 'staff' GROUP BY account_status")->fetchAll(PDO::FETCH_KEY_PAIR);

    $myBookings = ['today' => 0, 'total' => 0];
    if (adminColumnExists($pdo, 'bookings', 'created_by_staff_id')) {
        $stmt = $pdo->prepare("
            SELECT SUM(DATE(created_at) = CURDATE()) AS today, COUNT(*) AS total
            FROM bookings WHERE created_by_staff_id = ?
        ");
        $stmt->execute([(int)$staff['id']]);
        $row = $stmt->fetch() ?: [];
        $myBookings = ['today' => (int)($row['today'] ?? 0), 'total' => (int)($row['total'] ?? 0)];
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM customer_access_logs WHERE staff_id = ? AND DATE(accessed_at) = CURDATE()");
    $stmt->execute([(int)$staff['id']]);

    return [
        'staffCounts' => [
            'Active' => (int)($staffCounts['Active'] ?? 0),
            'Suspended' => (int)($staffCounts['Suspended'] ?? 0),
            'Deactivated' => (int)($staffCounts['Deactivated'] ?? 0),
        ],
        'myBookings' => $myBookings,
        'myVerificationsToday' => (int)$stmt->fetchColumn(),
    ];
}

// ========================================================
// 5. STAFF MANAGEMENT (US-36)
// ========================================================

// AC1: danh sách tài khoản staff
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

// AC2: tạo tài khoản staff bằng tên, email và vai trò
function createStaffAccount($pdo, $data, $roles)
{
    $name = trim((string)($data['full_name'] ?? ''));
    $email = strtolower(trim((string)($data['email'] ?? '')));
    $role = (string)($data['staff_role'] ?? '');

    if ($name === '' || $email === '' || $role === '') {
        return ['ok' => false, 'error' => 'Full name, email and role are required.'];
    }
    if (mb_strlen($name) > 100) {
        return ['ok' => false, 'error' => 'Full name must be 100 characters or fewer.'];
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

    // Vai trò có đăng nhập: mật khẩu tạm, bắt buộc đổi ở lần đăng nhập đầu tiên
    // Vai trò không đăng nhập (Manager / Operations): chỉ lưu hồ sơ, không có mật khẩu
    $canSignIn = roleHasPortalAccess($pdo, $role);
    $tempPassword = $canSignIn ? generateDefaultCustomerPassword() : '';
    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, email, phone, address, dob, role, staff_role, account_status, password_hash, is_active, must_change_password)
        VALUES (?, ?, '', '', '', 'staff', ?, 'Active', ?, 1, ?)
    ");
    $stmt->execute([$name, $email, $role, $canSignIn ? password_hash($tempPassword, PASSWORD_DEFAULT) : '', $canSignIn ? 1 : 0]);

    return ['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'email' => $email, 'role_label' => $roles[$role]['label'], 'temp_password' => $tempPassword, 'can_sign_in' => $canSignIn];
}

// AC3 / AC5: đổi vai trò hoặc trạng thái (Active / Deactivated / Suspended)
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
        if ($old === $value) {
            return ['ok' => false, 'error' => $target['full_name'] . ' already has this role.'];
        }
        $hadLogin = roleHasPortalAccess($pdo, $old);
        $getsLogin = roleHasPortalAccess($pdo, $value);
        $tempPassword = '';
        if ($getsLogin && !$hadLogin) {
            // Hồ sơ không đăng nhập -> vai trò có đăng nhập: cấp mật khẩu tạm
            $tempPassword = generateDefaultCustomerPassword();
            $pdo->prepare("UPDATE users SET staff_role = ?, password_hash = ?, must_change_password = 1 WHERE id = ?")
                ->execute([$value, password_hash($tempPassword, PASSWORD_DEFAULT), $target['id']]);
        } elseif (!$getsLogin) {
            // Vai trò không đăng nhập: xóa mật khẩu
            $pdo->prepare("UPDATE users SET staff_role = ?, password_hash = '', must_change_password = 0 WHERE id = ?")
                ->execute([$value, $target['id']]);
        } else {
            $pdo->prepare("UPDATE users SET staff_role = ? WHERE id = ?")->execute([$value, $target['id']]);
        }
        return [
            'ok' => true, 'target' => $target,
            'old' => $roles[$old]['label'] ?? (string)$old, 'new' => $roles[$value]['label'],
            'temp_password' => $tempPassword, 'login_removed' => $hadLogin && !$getsLogin,
        ];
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
// 6. DRIVERS: hồ sơ tài xế (không có tài khoản đăng nhập)
// ========================================================

// Tất cả xe có dịch vụ tài xế (chauffeur / both) + tài xế đang lái (nếu có)
function listAssignableCars($pdo)
{
    return $pdo->query("
        SELECT c.id, c.name, c.registration_plate, d.id AS driver_id, d.full_name AS driver_name
        FROM cars c
        LEFT JOIN drivers d ON d.car_id = c.id
        WHERE c.service_type IN ('chauffeur', 'both') AND c.status <> 'Deactivated'
        ORDER BY (d.id IS NOT NULL), c.name
    ")->fetchAll();
}

// Số chuyến Hire with Driver sắp tới của 1 xe (không đổi / xóa tài xế khi còn chuyến)
function countUpcomingChauffeurTrips($pdo, $carId)
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM bookings
        WHERE car_id = ? AND status IN ('CONFIRMED', 'PENDING_PAYMENT')
          AND pickup_at >= DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i')
          AND type LIKE '%Chauffeur%'
    ");
    $stmt->execute([(string)$carId]);
    return (int)$stmt->fetchColumn();
}

// Kiểm tra xe chọn cho tài xế: phải là xe có dịch vụ tài xế; nếu xe đang có tài xế khác
// thì tài xế đó sẽ bị bỏ xe (chỉ khi xe không còn chuyến sắp tới)
function checkVehicleForDriver($pdo, $carId, $driverId = 0)
{
    foreach (listAssignableCars($pdo) as $car) {
        if ($car['id'] !== $carId) {
            continue;
        }
        $replaces = ($car['driver_id'] && (int)$car['driver_id'] !== (int)$driverId) ? $car : null;
        if ($replaces && ($trips = countUpcomingChauffeurTrips($pdo, $carId)) > 0) {
            return ['ok' => false, 'error' => 'The ' . $car['name'] . ' has ' . $trips . ' upcoming Hire with Driver booking(s) with ' . $car['driver_name'] . '. Choose another vehicle or wait until those trips are completed.'];
        }
        return ['ok' => true, 'car' => $car, 'replaces' => $replaces];
    }
    return ['ok' => false, 'error' => 'Please choose a vehicle that offers Hire with Driver.'];
}

// Bỏ xe của tài xế đang lái xe này -> tài xế đó chuyển Off-duty (gọi trong transaction)
function releaseVehicleFromDriver($pdo, $carId, $exceptDriverId = 0)
{
    $pdo->prepare("
        UPDATE drivers SET car_id = NULL, status = IF(status = 'Suspended', 'Suspended', 'Off-duty')
        WHERE car_id = ? AND id <> ?
    ")->execute([(string)$carId, (int)$exceptDriverId]);
}

// Số di động UK: 07xxx xxxxxx hoặc +44 7xxx xxxxxx
function isValidUkMobile($phone)
{
    $digits = preg_replace('/[\s\-\(\)]+/', '', (string)$phone);
    return (bool)preg_match('/^(\+44|0044|0)7\d{9}$/', $digits);
}

// Kiểm tra thông tin tài xế khi Admin thêm tài xế
function validateDriverDetails($pdo, $data)
{
    $name = trim((string)($data['full_name'] ?? ''));
    $phone = trim((string)($data['driver_phone'] ?? ''));
    $badge = strtoupper(trim((string)($data['tfl_badge_no'] ?? '')));
    $expiry = trim((string)($data['tfl_expiry'] ?? ''));
    $experienceRaw = trim((string)($data['experience_years'] ?? ''));
    $languages = trim((string)($data['languages'] ?? ''));
    $carId = trim((string)($data['car_id'] ?? ''));

    if ($name === '' || $phone === '' || $badge === '' || $expiry === '' || $experienceRaw === '' || $languages === '') {
        return ['ok' => false, 'error' => 'Please fill in full name, mobile number, TFL PHV badge number, badge expiry, years of experience and languages.'];
    }
    if (mb_strlen($name) > 100) {
        return ['ok' => false, 'error' => 'Full name must be 100 characters or fewer.'];
    }
    if (!isValidUkMobile($phone)) {
        return ['ok' => false, 'error' => 'Please enter a valid UK mobile number (e.g. 07700 900123).'];
    }
    if (!preg_match('/^[A-Z0-9][A-Z0-9\-]{4,19}$/', $badge)) {
        return ['ok' => false, 'error' => 'TFL PHV badge number must be 5-20 letters, numbers or dashes (e.g. TFL-PHV-88601).'];
    }
    $dupe = $pdo->prepare("SELECT full_name FROM drivers WHERE UPPER(tfl_badge_no) = ? LIMIT 1");
    $dupe->execute([$badge]);
    $dupeName = $dupe->fetchColumn();
    if ($dupeName !== false) {
        return ['ok' => false, 'error' => 'TFL PHV badge ' . $badge . ' is already registered to ' . $dupeName . '.'];
    }
    $expiryDate = DateTime::createFromFormat('!Y-m-d', $expiry);
    if (!$expiryDate || $expiryDate->format('Y-m-d') !== $expiry) {
        return ['ok' => false, 'error' => 'Please enter a valid TFL badge expiry date.'];
    }
    $today = (string)$pdo->query("SELECT CURDATE()")->fetchColumn();
    if ($expiry <= $today) {
        return ['ok' => false, 'error' => 'The TFL PHV badge has expired. A driver needs a valid badge to be added.'];
    }
    if (!ctype_digit($experienceRaw) || (int)$experienceRaw > 50) {
        return ['ok' => false, 'error' => 'Years of experience must be a whole number between 0 and 50.'];
    }
    if (mb_strlen($languages) > 128) {
        return ['ok' => false, 'error' => 'Languages must be 128 characters or fewer.'];
    }
    $replaces = null;
    if ($carId !== '') {
        $carCheck = checkVehicleForDriver($pdo, $carId);
        if (!$carCheck['ok']) {
            return $carCheck;
        }
        $replaces = $carCheck['replaces'];
    }

    return [
        'ok' => true,
        'full_name' => $name,
        'phone' => $phone,
        'tfl_badge_no' => $badge,
        'tfl_expiry' => $expiry,
        'experience_years' => (int)$experienceRaw,
        'languages' => $languages,
        'car_id' => $carId,
        'replaces' => $replaces,
    ];
}

// Admin thêm tài xế (chỉ hồ sơ, tài xế không đăng nhập)
function createDriverProfile($pdo, $data)
{
    $driver = validateDriverDetails($pdo, $data);
    if (!$driver['ok']) {
        return $driver;
    }
    $hasCar = $driver['car_id'] !== '';
    $pdo->beginTransaction();
    try {
        // Xe đang có tài xế khác -> tài xế đó bỏ xe, chuyển Off-duty
        if ($hasCar) {
            releaseVehicleFromDriver($pdo, $driver['car_id']);
        }
        // Có xe -> Available; chưa có xe -> Off-duty (không nhận chuyến)
        $pdo->prepare("
            INSERT INTO drivers (car_id, full_name, phone, tfl_badge_no, tfl_expiry, experience_years, languages, bio, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, '', ?)
        ")->execute([
            $hasCar ? $driver['car_id'] : null,
            $driver['full_name'], $driver['phone'], $driver['tfl_badge_no'], $driver['tfl_expiry'],
            $driver['experience_years'], $driver['languages'], $hasCar ? 'Available' : 'Off-duty',
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'The driver could not be saved. Please check the details and try again.'];
    }
    return [
        'ok' => true,
        'name' => $driver['full_name'],
        'replaced' => $driver['replaces']['driver_name'] ?? '',
        'has_car' => $hasCar,
    ];
}

// Admin đổi / bỏ xe của tài xế. Có xe -> Available, không xe -> Off-duty
function assignDriverVehicle($pdo, $driverId, $carId)
{
    $stmt = $pdo->prepare("SELECT d.*, c.name AS car_name FROM drivers d LEFT JOIN cars c ON c.id = d.car_id WHERE d.id = ? LIMIT 1");
    $stmt->execute([(int)$driverId]);
    $driver = $stmt->fetch();
    if (!$driver) {
        return ['ok' => false, 'error' => 'Driver not found.'];
    }
    $carId = trim((string)$carId);
    $currentCar = (string)($driver['car_id'] ?? '');
    if ($carId === $currentCar) {
        return ['ok' => false, 'error' => $driver['full_name'] . ' already has this vehicle.'];
    }
    // Xe hiện tại còn chuyến Hire with Driver sắp tới -> không cho đổi
    if ($currentCar !== '' && ($trips = countUpcomingChauffeurTrips($pdo, $currentCar)) > 0) {
        return ['ok' => false, 'error' => $driver['full_name'] . ' has ' . $trips . ' upcoming Hire with Driver booking(s) on the ' . $driver['car_name'] . '. Complete them before changing the vehicle.'];
    }

    $replaces = null;
    $newCarName = '';
    if ($carId !== '') {
        $carCheck = checkVehicleForDriver($pdo, $carId, (int)$driver['id']);
        if (!$carCheck['ok']) {
            return $carCheck;
        }
        $replaces = $carCheck['replaces'];
        $newCarName = $carCheck['car']['name'];
    }

    $pdo->beginTransaction();
    try {
        if ($carId !== '') {
            releaseVehicleFromDriver($pdo, $carId, (int)$driver['id']);
            $pdo->prepare("UPDATE drivers SET car_id = ?, status = IF(status = 'Off-duty', 'Available', status) WHERE id = ?")
                ->execute([$carId, (int)$driver['id']]);
        } else {
            $pdo->prepare("UPDATE drivers SET car_id = NULL, status = IF(status = 'Suspended', 'Suspended', 'Off-duty') WHERE id = ?")
                ->execute([(int)$driver['id']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'The vehicle could not be changed. Please try again.'];
    }

    return [
        'ok' => true,
        'name' => $driver['full_name'],
        'car_name' => $newCarName,
        'replaced' => $replaces['driver_name'] ?? '',
    ];
}

// Admin xóa tài xế
function deleteDriverProfile($pdo, $driverId)
{
    $stmt = $pdo->prepare("
        SELECT d.*, c.name AS car_name
        FROM drivers d LEFT JOIN cars c ON c.id = d.car_id
        WHERE d.id = ? LIMIT 1
    ");
    $stmt->execute([(int)$driverId]);
    $driver = $stmt->fetch();
    if (!$driver) {
        return ['ok' => false, 'error' => 'Driver not found. It may already have been deleted.'];
    }

    // Không xóa khi xe của tài xế còn chuyến Hire with Driver sắp tới
    if (!empty($driver['car_id'])) {
        $count = countUpcomingChauffeurTrips($pdo, $driver['car_id']);
        if ($count > 0) {
            return ['ok' => false, 'error' => $driver['full_name'] . ' has ' . $count . ' upcoming Hire with Driver booking(s) on the ' . $driver['car_name'] . '. Reassign or complete them before deleting this driver.'];
        }
    }

    $pdo->prepare("DELETE FROM drivers WHERE id = ?")->execute([(int)$driver['id']]);
    return ['ok' => true, 'name' => $driver['full_name'], 'car_name' => $driver['car_name']];
}

// Danh sách tài xế cho mục Drivers
function listDriverProfiles($pdo, $filters = [])
{
    $where = [];
    $params = [];
    if (!empty($filters['q'])) {
        $where[] = '(d.full_name LIKE ? OR d.phone LIKE ? OR d.tfl_badge_no LIKE ? OR c.name LIKE ? OR c.registration_plate LIKE ?)';
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }
    if (!empty($filters['status'])) {
        $where[] = 'd.status = ?';
        $params[] = $filters['status'];
    }
    if (($filters['vehicle'] ?? '') === 'none') {
        $where[] = 'd.car_id IS NULL';
    }
    if (($filters['badge'] ?? '') === 'attention') {
        $where[] = '(d.tfl_expiry IS NULL OR d.tfl_expiry <= CURDATE() + INTERVAL 60 DAY)';
    }

    $stmt = $pdo->prepare("
        SELECT d.id, d.car_id, d.full_name, d.phone, d.tfl_badge_no, d.tfl_expiry, d.experience_years, d.languages, d.rating, d.status,
               DATEDIFF(d.tfl_expiry, CURDATE()) AS badge_days_left,
               c.name AS car_name, c.registration_plate
        FROM drivers d
        LEFT JOIN cars c ON c.id = d.car_id
        " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
        ORDER BY d.full_name
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Số liệu nhanh cho mục Drivers
function getDriverSummary($pdo)
{
    $row = $pdo->query("
        SELECT COUNT(*) AS total,
               SUM(status = 'Available') AS available,
               SUM(car_id IS NULL) AS no_vehicle,
               SUM(tfl_expiry IS NULL OR tfl_expiry <= CURDATE() + INTERVAL 60 DAY) AS badge_attention
        FROM drivers
    ")->fetch() ?: [];
    return array_map('intval', $row);
}

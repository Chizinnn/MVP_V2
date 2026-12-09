<?php
/**
 * Staff Portal Business Logic: Admin & Staff access control, staff management,
 * customer access auditing, and chauffeur driver management.
 * Requires database/ecar_admin_staff.sql (staff_roles, role_permissions, customer_access_logs).
 *
 * [US-36] Manage Staff Accounts and Access (Admin)
 * [US-12a AC3] Audit logging when staff opens a customer profile
 */

// ========================================================
// SCHEMA READINESS
// ========================================================

/**
 * Check whether a table exists in the active database (request-cached).
 *
 * @param PDO    $pdo
 * @param string $table
 * @return bool
 */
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

/**
 * Check whether a column exists on a given table (request-cached).
 *
 * @param PDO    $pdo
 * @param string $table
 * @param string $column
 * @return bool
 */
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

/**
 * Verify that the Staff Portal schema extension (ecar_admin_staff.sql) has been applied.
 *
 * @param PDO $pdo
 * @return bool
 */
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
// ROLES & PERMISSIONS
// ========================================================

/**
 * Return Staff Portal navigation sections and metadata for the sidebar.
 *
 * @return array<string, array{label: string, hint: string, icon: string}>
 */
function adminSections()
{
    return [
        'dashboard'   => ['label' => 'Overview',          'hint' => 'Your account & tools',            'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'call_centre' => ['label' => 'Call Centre Desk',  'hint' => 'Verify callers & phone bookings', 'icon' => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z'],
        'staff'       => ['label' => 'Staff Management',  'hint' => 'Accounts, roles & status',        'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
        'drivers'     => ['label' => 'Drivers',           'hint' => 'Add, view & remove drivers',      'icon' => 'M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
}

/**
 * Fetch all defined staff roles ordered for display.
 *
 * [US-36 AC3] Available staff roles.
 *
 * @param PDO $pdo
 * @return array<string, array>
 */
function getStaffRoles($pdo)
{
    $rows = $pdo->query("SELECT code, label, description FROM staff_roles ORDER BY sort_order, label")->fetchAll();
    $roles = [];
    foreach ($rows as $row) {
        $roles[$row['code']] = $row;
    }
    return $roles;
}

/**
 * Load section permissions for a role as [section => can_edit].
 *
 * @param PDO    $pdo
 * @param string $roleCode
 * @return array<string, bool>
 */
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

/**
 * Check whether a staff member can view or edit a portal section.
 *
 * [US-36 AC4] Enforce role-based section access and edit permissions.
 *
 * @param array<string, bool> $permissions
 * @param string              $section
 * @param bool                $needEdit
 * @return bool
 */
function staffCan($permissions, $section, $needEdit = false)
{
    if (!array_key_exists($section, $permissions)) {
        return false;
    }
    return $needEdit ? $permissions[$section] : true;
}

/**
 * Determine whether a role has Staff Portal login access.
 * Only roles with entries in role_permissions can sign in; non-portal roles
 * (e.g. Manager / Operations) exist as staff records only.
 *
 * @param PDO    $pdo
 * @param string $roleCode
 * @return bool
 */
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

/**
 * Return role codes that are permitted to sign in to the Staff Portal.
 *
 * @param PDO $pdo
 * @return string[]
 */
function getPortalRoleCodes($pdo)
{
    return $pdo->query("SELECT DISTINCT role_code FROM role_permissions")->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Return the default landing URL after staff sign-in based on their role.
 *
 * @param string|null $staffRole
 * @return string
 */
function staffHomeUrl($staffRole)
{
    return ($staffRole === 'call_centre' || $staffRole === '' || $staffRole === null) ? 'call-centre.php' : 'admin.php';
}

/**
 * Reload the latest staff account row from DB so role/status updates apply immediately.
 *
 * [US-36 AC6] Immediate enforcement of role or status changes on active sessions.
 *
 * @param PDO $pdo
 * @param int $userId
 * @return array|null
 */
function loadStaffAccount($pdo, $userId)
{
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'staff' LIMIT 1");
    $stmt->execute([(int)$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// ========================================================
// CUSTOMER ACCESS AUDIT LOGGING
// ========================================================

/**
 * Record an audit entry when a staff member opens a customer profile.
 *
 * [US-12a AC3] Log staff_id, customer_id, and access timestamp.
 *
 * @param PDO $pdo
 * @param int $staffId
 * @param int $customerId
 * @return void
 */
function logCustomerAccess($pdo, $staffId, $customerId)
{
    try {
        if (!adminTableExists($pdo, 'customer_access_logs')) {
            return;
        }
        $pdo->prepare("INSERT INTO customer_access_logs (staff_id, customer_id) VALUES (?, ?)")
            ->execute([(int)$staffId, (int)$customerId]);
    } catch (Throwable $e) {
        // Do not block Call Centre workflow if audit logging fails.
    }
}

// ========================================================
// PORTAL OVERVIEW
// ========================================================

/**
 * Aggregate staff account counts by status for the portal overview.
 *
 * @param PDO   $pdo
 * @param array $staff
 * @return array{staffCounts: array<string, int>}
 */
function getPortalOverview($pdo, $staff)
{
    $staffCounts = $pdo->query("SELECT account_status, COUNT(*) FROM users WHERE role = 'staff' GROUP BY account_status")->fetchAll(PDO::FETCH_KEY_PAIR);

    return [
        'staffCounts' => [
            'Active' => (int)($staffCounts['Active'] ?? 0),
            'Suspended' => (int)($staffCounts['Suspended'] ?? 0),
            'Deactivated' => (int)($staffCounts['Deactivated'] ?? 0),
        ],
    ];
}

// ========================================================
// STAFF MANAGEMENT
// ========================================================

/**
 * List staff accounts with optional role, status, and search filters.
 *
 * [US-36 AC1] View and filter staff account directory.
 *
 * @param PDO   $pdo
 * @param array $filters
 * @return array
 */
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

/**
 * Create a new staff account with name, email, role, and a temporary password
 * when the assigned role has portal sign-in access.
 *
 * [US-36 AC2/AC3] Staff account creation and role-based login provisioning.
 *
 * @param PDO   $pdo
 * @param array $data
 * @param array $roles
 * @return array
 */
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

    // Portal-enabled roles receive a temporary password requiring change on first login;
    // non-portal roles (Manager / Operations) are stored as profile-only records without a password.
    $canSignIn = roleHasPortalAccess($pdo, $role);
    $tempPassword = $canSignIn ? generateDefaultCustomerPassword() : '';
    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, email, phone, address, dob, role, staff_role, account_status, password_hash, is_active, must_change_password)
        VALUES (?, ?, '', '', '', 'staff', ?, 'Active', ?, 1, ?)
    ");
    $stmt->execute([$name, $email, $role, $canSignIn ? password_hash($tempPassword, PASSWORD_DEFAULT) : '', $canSignIn ? 1 : 0]);

    return ['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'email' => $email, 'role_label' => $roles[$role]['label'], 'temp_password' => $tempPassword, 'can_sign_in' => $canSignIn];
}

/**
 * Update a staff member's role or account status (Active / Deactivated / Suspended).
 * Prevents admins from modifying their own role or status.
 *
 * [US-36 AC3/AC5/AC6] Role reassignment and account status enforcement.
 *
 * @param PDO    $pdo
 * @param array  $actor
 * @param int    $targetId
 * @param string $field
 * @param string $value
 * @param array  $roles
 * @return array
 */
function updateStaffAccount($pdo, $actor, $targetId, $field, $value, $roles)
{
    $target = loadStaffAccount($pdo, $targetId);
    if (!$target) {
        return ['ok' => false, 'error' => 'Staff account not found.'];
    }
    // Prevent admins from locking or demoting themselves.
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
            // Promoting from a non-portal role to a portal role: issue a temporary password.
            $tempPassword = generateDefaultCustomerPassword();
            $pdo->prepare("UPDATE users SET staff_role = ?, password_hash = ?, must_change_password = 1 WHERE id = ?")
                ->execute([$value, password_hash($tempPassword, PASSWORD_DEFAULT), $target['id']]);
        } elseif (!$getsLogin) {
            // Demoting to a non-portal role: clear credentials.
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
// DRIVERS (PROFILE-ONLY RECORDS, NO PORTAL LOGIN)
// ========================================================

/**
 * List active chauffeur-capable vehicles along with their currently assigned driver.
 *
 * @param PDO $pdo
 * @return array
 */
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

/**
 * Count upcoming Hire with Driver bookings for a vehicle to guard against
 * reassigning or deleting a driver with active commitments.
 *
 * @param PDO    $pdo
 * @param string $carId
 * @return int
 */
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

/**
 * Validate whether a vehicle can be assigned to a driver.
 * Rejects vehicles with upcoming chauffeur trips assigned to another driver.
 *
 * @param PDO    $pdo
 * @param string $carId
 * @param int    $driverId
 * @return array
 */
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

/**
 * Unassign the current driver from a vehicle and mark them Off-duty (unless Suspended).
 * Must be called inside a database transaction.
 *
 * @param PDO    $pdo
 * @param string $carId
 * @param int    $exceptDriverId
 * @return void
 */
function releaseVehicleFromDriver($pdo, $carId, $exceptDriverId = 0)
{
    $pdo->prepare("
        UPDATE drivers SET car_id = NULL, status = IF(status = 'Suspended', 'Suspended', 'Off-duty')
        WHERE car_id = ? AND id <> ?
    ")->execute([(string)$carId, (int)$exceptDriverId]);
}

/**
 * Validate UK mobile phone format (07xxx xxxxxx or +44 7xxx xxxxxx).
 *
 * @param string $phone
 * @return bool
 */
function isValidUkMobile($phone)
{
    $digits = preg_replace('/[\s\-\(\)]+/', '', (string)$phone);
    return (bool)preg_match('/^(\+44|0044|0)7\d{9}$/', $digits);
}

/**
 * Validate driver profile fields, TFL PHV badge uniqueness/expiry, and optional vehicle assignment.
 *
 * @param PDO   $pdo
 * @param array $data
 * @return array
 */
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

/**
 * Create a chauffeur driver profile (profile-only; drivers do not sign in to the portal).
 *
 * @param PDO   $pdo
 * @param array $data
 * @return array
 */
function createDriverProfile($pdo, $data)
{
    $driver = validateDriverDetails($pdo, $data);
    if (!$driver['ok']) {
        return $driver;
    }
    $hasCar = $driver['car_id'] !== '';
    $pdo->beginTransaction();
    try {
        // Release the vehicle from any previous driver and transition them to Off-duty.
        if ($hasCar) {
            releaseVehicleFromDriver($pdo, $driver['car_id']);
        }
        // Assigned drivers start Available; unassigned drivers start Off-duty.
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

/**
 * Assign, change, or unassign a driver's vehicle.
 * Drivers with a vehicle become Available (when previously Off-duty); unassigned drivers become Off-duty.
 *
 * @param PDO    $pdo
 * @param int    $driverId
 * @param string $carId
 * @return array
 */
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
    // Block vehicle changes while the current vehicle has upcoming chauffeur bookings.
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

/**
 * Delete a driver profile if they have no upcoming Hire with Driver bookings.
 *
 * @param PDO $pdo
 * @param int $driverId
 * @return array
 */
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

    // Prevent deletion while the driver's assigned vehicle has upcoming chauffeur bookings.
    if (!empty($driver['car_id'])) {
        $count = countUpcomingChauffeurTrips($pdo, $driver['car_id']);
        if ($count > 0) {
            return ['ok' => false, 'error' => $driver['full_name'] . ' has ' . $count . ' upcoming Hire with Driver booking(s) on the ' . $driver['car_name'] . '. Reassign or complete them before deleting this driver.'];
        }
    }

    $pdo->prepare("DELETE FROM drivers WHERE id = ?")->execute([(int)$driver['id']]);
    return ['ok' => true, 'name' => $driver['full_name'], 'car_name' => $driver['car_name']];
}

/**
 * List driver profiles with optional search, status, vehicle, and TFL badge expiry filters.
 *
 * @param PDO   $pdo
 * @param array $filters
 * @return array
 */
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

/**
 * Return summary counts for the Drivers management dashboard.
 *
 * @param PDO $pdo
 * @return array<string, int>
 */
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

<?php
/**
 * Controller: ECAR Staff Portal (Admin & Staff) - theo docs/ECar_MVP_AC_Final.docx
 * Route: /admin.php?section=dashboard|staff   (Call Centre Desk = call-centre.php)
 *
 * Yêu cầu: đã import database/ecar_admin_staff.sql
 */

session_start();

require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';
require_once __DIR__ . '/includes/AdminFunction.php';

sendNoCacheHeaders();

if (empty($_SESSION['staff'])) {
    header('Location: login.php?redirect=' . urlencode('admin.php'));
    exit;
}

$pdo = getDbConnection();

// Chưa import file SQL mở rộng -> hiện hướng dẫn thay vì báo lỗi SQL
if (!adminSchemaReady($pdo)) {
    $staff = $_SESSION['staff'];
    include __DIR__ . '/templates/admin/setup.html.php';
    exit;
}

// Luôn đọc lại tài khoản từ DB: bị Suspend/Deactivate thì mất phiên ngay (US-36 AC6)
$account = loadStaffAccount($pdo, (int)($_SESSION['staff']['id'] ?? 0));
if (!$account || ($account['account_status'] ?? 'Active') !== 'Active') {
    unset($_SESSION['staff'], $_SESSION['acting_customer'], $_SESSION['call_centre_lookup']);
    header('Location: login.php?blocked=1');
    exit;
}
// Vai trò không có quyền đăng nhập (Manager / Operations chỉ là hồ sơ) -> đăng xuất
if (!roleHasPortalAccess($pdo, $account['staff_role'] ?: 'call_centre')) {
    unset($_SESSION['staff'], $_SESSION['acting_customer'], $_SESSION['call_centre_lookup']);
    header('Location: login.php?noaccess=1');
    exit;
}
// Mật khẩu tạm do Admin cấp phải được đổi ở lần đăng nhập đầu tiên
if ((int)($account['must_change_password'] ?? 0) === 1) {
    header('Location: login.php?mode=change_password');
    exit;
}

$roles = getStaffRoles($pdo);
$staffRole = $account['staff_role'] ?: 'call_centre';
$staff = [
    'id' => (int)$account['id'],
    'full_name' => $account['full_name'],
    'email' => $account['email'],
    'role' => 'staff',
    'staff_role' => $staffRole,
    'role_label' => $roles[$staffRole]['label'] ?? ucfirst(str_replace('_', ' ', $staffRole)),
];
$_SESSION['staff'] = array_merge($_SESSION['staff'], $staff);

$permissions = getRolePermissions($pdo, $staffRole);
$allSections = adminSections();
$navSections = array_filter($allSections, function ($key) use ($permissions) {
    return staffCan($permissions, $key);
}, ARRAY_FILTER_USE_KEY);

// ---------- Flash, CSRF, URL helpers ----------
if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
}
$csrfToken = $_SESSION['admin_csrf'];

function adminFlash($type, $title, $message = '')
{
    $_SESSION['admin_flash'][] = ['type' => $type, 'title' => $title, 'message' => $message];
}

function adminRedirect($url)
{
    if (!preg_match('#^admin\.php(\?.*)?$#', (string)$url)) {
        $url = 'admin.php';
    }
    header('Location: ' . $url);
    exit;
}

function adminUrl($params = [])
{
    $params = array_filter($params, function ($v) {
        return $v !== '' && $v !== null;
    });
    return 'admin.php' . ($params ? '?' . http_build_query($params) : '');
}

// ---------- Section routing & access control (US-36 AC4) ----------
$section = (string)($_GET['section'] ?? 'dashboard');
if (!isset($allSections[$section])) {
    $section = 'dashboard';
}
if (!staffCan($permissions, $section)) {
    adminFlash('error', 'Access denied', 'Your role (' . $staff['role_label'] . ') cannot open ' . $allSections[$section]['label'] . '.');
    if (!staffCan($permissions, 'dashboard')) {
        header('Location: ' . staffHomeUrl($staffRole));
        exit;
    }
    adminRedirect('admin.php');
}
if ($section === 'call_centre') {
    header('Location: call-centre.php');
    exit;
}
$canEdit = staffCan($permissions, $section, true);

// ========================================================
// POST ACTIONS (PRG: luôn redirect lại sau khi xử lý)
// ========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $returnUrl = (string)($_POST['return'] ?? adminUrl(['section' => $section]));

    if (!hash_equals($csrfToken, (string)($_POST['csrf'] ?? ''))) {
        adminFlash('error', 'Session expired', 'Please try again - the form security token did not match.');
        adminRedirect($returnUrl);
    }

    // Chỉ Admin được quản lý tài khoản & vai trò staff (US-36 AC6)
    $actionSections = [
        'staff_create' => 'staff', 'staff_update' => 'staff',
        'driver_create' => 'drivers', 'driver_delete' => 'drivers', 'driver_vehicle' => 'drivers',
    ];
    if (!isset($actionSections[$action]) || !staffCan($permissions, $actionSections[$action], true)) {
        adminFlash('error', 'Not permitted', 'Only a System Admin can manage staff accounts, roles and drivers.');
        adminRedirect($returnUrl);
    }

    switch ($action) {
        // AC2: tạo tài khoản staff
        case 'staff_create':
            $res = createStaffAccount($pdo, $_POST, $roles);
            if ($res['ok']) {
                adminFlash('success', $res['can_sign_in'] ? 'Staff account created' : 'Staff record added', $res['can_sign_in']
                    ? $res['email'] . ' (' . $res['role_label'] . ') · Login details emailed. Temporary password: ' . $res['temp_password']
                    : $res['email'] . ' (' . $res['role_label'] . ') · Record only, no login is created for this role.');
            } else {
                $_SESSION['admin_form']['staff_create'] = $_POST;
                adminFlash('error', 'Could not create account', $res['error']);
            }
            break;

        // AC3 / AC5: đổi vai trò hoặc trạng thái
        case 'staff_update':
            $field = (string)($_POST['field'] ?? '');
            $res = updateStaffAccount($pdo, $staff, (int)($_POST['user_id'] ?? 0), $field, (string)($_POST['value'] ?? ''), $roles);
            if ($res['ok']) {
                $label = $field === 'staff_role' ? 'Staff role changed' : 'Staff status changed';
                $msg = $res['target']['full_name'] . ': ' . $res['old'] . ' → ' . $res['new'];
                if (!empty($res['temp_password'])) {
                    $msg .= ' · Login created and emailed. Temporary password: ' . $res['temp_password'];
                } elseif (!empty($res['login_removed'])) {
                    $msg .= ' · Login removed (this role is a record only).';
                }
                adminFlash('success', $label, $msg);
            } else {
                adminFlash('error', 'Update failed', $res['error']);
            }
            break;

        // Mục Drivers: Admin thêm tài xế (tài xế không có tài khoản đăng nhập)
        case 'driver_create':
            $res = createDriverProfile($pdo, $_POST);
            if ($res['ok']) {
                adminFlash('success', 'Driver added', $res['name'] . ' added to Drivers'
                    . ($res['has_car'] ? ' and is Available.' : ' as Off-duty (no vehicle yet).')
                    . ($res['replaced'] !== '' ? ' ' . $res['replaced'] . ' no longer has a vehicle and is now Off-duty.' : ''));
            } else {
                $_SESSION['admin_form']['driver_create'] = $_POST;
                adminFlash('error', 'Could not add driver', $res['error']);
            }
            break;

        // Mục Drivers: Admin đổi / bỏ xe của tài xế
        case 'driver_vehicle':
            $res = assignDriverVehicle($pdo, (int)($_POST['driver_id'] ?? 0), (string)($_POST['car_id'] ?? ''));
            if ($res['ok']) {
                adminFlash('success', 'Vehicle updated', $res['car_name'] !== ''
                    ? $res['name'] . ' now drives the ' . $res['car_name'] . ' and is Available.' . ($res['replaced'] !== '' ? ' ' . $res['replaced'] . ' no longer has a vehicle and is now Off-duty.' : '')
                    : $res['name'] . ' no longer has a vehicle and is now Off-duty.');
            } else {
                adminFlash('error', 'Vehicle not changed', $res['error']);
            }
            break;

        // Mục Drivers: Admin xóa tài xế
        case 'driver_delete':
            $res = deleteDriverProfile($pdo, (int)($_POST['driver_id'] ?? 0));
            if ($res['ok']) {
                adminFlash('success', 'Driver deleted', $res['name'] . ' was removed' . ($res['car_name'] ? ' and the ' . $res['car_name'] . ' now has no driver' : '') . '.');
            } else {
                adminFlash('error', 'Driver not deleted', $res['error']);
            }
            break;
    }

    adminRedirect($returnUrl);
}

// ========================================================
// GET: chuẩn bị dữ liệu cho từng chức năng
// ========================================================
$flashes = $_SESSION['admin_flash'] ?? [];
unset($_SESSION['admin_flash']);
$oldForms = $_SESSION['admin_form'] ?? [];
unset($_SESSION['admin_form']);

$view = [];
switch ($section) {
    case 'dashboard':
        $view['overview'] = getPortalOverview($pdo, $staff);
        break;

    case 'drivers':
        $view['filters'] = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'status' => in_array($_GET['status'] ?? '', ['Available', 'En-route', 'Busy', 'Off-duty', 'Suspended'], true) ? $_GET['status'] : '',
            'badge' => ($_GET['badge'] ?? '') === 'attention' ? 'attention' : '',
            'vehicle' => ($_GET['vehicle'] ?? '') === 'none' ? 'none' : '',
        ];
        $view['drivers'] = listDriverProfiles($pdo, $view['filters']);
        $view['summary'] = getDriverSummary($pdo);
        $view['cars'] = listAssignableCars($pdo);
        $view['today'] = (string)$pdo->query("SELECT CURDATE()")->fetchColumn();
        break;

    case 'staff':
        $view['filters'] = [
            'role' => (string)($_GET['role'] ?? ''),
            'status' => (string)($_GET['status'] ?? ''),
            'q' => trim((string)($_GET['q'] ?? '')),
        ];
        $view['accounts'] = listStaffAccounts($pdo, $view['filters']);
        $view['portalRoles'] = getPortalRoleCodes($pdo);
        $view['statusCounts'] = $pdo->query("SELECT account_status, COUNT(*) FROM users WHERE role = 'staff' GROUP BY account_status")->fetchAll(PDO::FETCH_KEY_PAIR);
        break;
}

include __DIR__ . '/templates/admin/layout.html.php';

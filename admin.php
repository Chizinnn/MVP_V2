<?php
/**
 * Controller: ECAR Staff Portal (Admin & Staff).
 * Route: /admin.php?section=dashboard|staff|drivers (Call Centre Desk = call-centre.php)
 *
 * Requires database/ecar_admin_staff.sql to be imported.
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

// Show setup instructions instead of a SQL error when the Staff Portal schema is missing.
if (!adminSchemaReady($pdo)) {
    $staff = $_SESSION['staff'];
    include __DIR__ . '/templates/admin/setup.html.php';
    exit;
}

// [US-36 AC6] Reload staff account on every request; terminate session immediately if suspended or deactivated.
$account = loadStaffAccount($pdo, (int)($_SESSION['staff']['id'] ?? 0));
if (!$account || ($account['account_status'] ?? 'Active') !== 'Active') {
    unset($_SESSION['staff'], $_SESSION['acting_customer'], $_SESSION['call_centre_lookup']);
    header('Location: login.php?blocked=1');
    exit;
}
// Non-portal roles (Manager / Operations) are profile-only and cannot sign in.
if (!roleHasPortalAccess($pdo, $account['staff_role'] ?: 'call_centre')) {
    unset($_SESSION['staff'], $_SESSION['acting_customer'], $_SESSION['call_centre_lookup']);
    header('Location: login.php?noaccess=1');
    exit;
}
// Force password change on first login for admin-issued temporary passwords.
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

// [US-36 AC4] Enforce role-based section access (e.g. Call Centre cannot access Staff Management).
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
// POST ACTIONS (PRG: always redirect after processing)
// ========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $returnUrl = (string)($_POST['return'] ?? adminUrl(['section' => $section]));

    if (!hash_equals($csrfToken, (string)($_POST['csrf'] ?? ''))) {
        adminFlash('error', 'Session expired', 'Please try again - the form security token did not match.');
        adminRedirect($returnUrl);
    }

    // [US-36 AC6] Server-side guard: only System Admin can manage staff accounts and roles.
    $actionSections = [
        'staff_create' => 'staff', 'staff_update' => 'staff',
        'driver_create' => 'drivers', 'driver_delete' => 'drivers', 'driver_vehicle' => 'drivers',
    ];
    if (!isset($actionSections[$action]) || !staffCan($permissions, $actionSections[$action], true)) {
        adminFlash('error', 'Not permitted', 'Only a System Admin can manage staff accounts, roles and drivers.');
        adminRedirect($returnUrl);
    }

    switch ($action) {
        // [US-36 AC2] Create new staff account.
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

        // [US-36 AC3/AC5] Update staff role or account status.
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

        // Drivers section: create driver profile (profile-only, no portal login).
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

        // Drivers section: assign or unassign a driver's vehicle.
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

        // Drivers section: delete a driver profile.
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
// GET: Prepare view data for the active section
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

<?php
/**
 * Controller: ECAR Back-Office (Admin & Staff Portal)
 * Route: /admin.php?section=dashboard|bookings|enquiries|fleet|reports|staff|audit
 *
 * Yêu cầu: đã import database/ecar_admin_staff.sql
 */

session_start();

require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';
require_once __DIR__ . '/includes/AdminFunction.php';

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
    logAudit($pdo, $staff, 'Access denied', 'security', 'section', $section, 'Blocked by role permissions');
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

    // action => section cần quyền chỉnh sửa
    $actionSections = [
        'staff_create' => 'staff', 'staff_update' => 'staff',
        'vehicle_status' => 'fleet', 'vehicle_update' => 'fleet', 'vehicle_create' => 'fleet',
        'driver_update' => 'fleet', 'driver_create' => 'fleet',
        'booking_note' => 'bookings',
        'enquiry_assign' => 'enquiries', 'enquiry_reply' => 'enquiries', 'enquiry_reopen' => 'enquiries',
        'vip_tag' => 'reports',
    ];
    if (!isset($actionSections[$action]) || !staffCan($permissions, $actionSections[$action], true)) {
        adminFlash('error', 'Not permitted', 'Your role has read-only access to this area.');
        adminRedirect($returnUrl);
    }

    switch ($action) {
        // ----- US-36 Staff accounts -----
        case 'staff_create':
            $res = createStaffAccount($pdo, $_POST, $roles);
            if ($res['ok']) {
                logAudit($pdo, $staff, 'Staff account created', 'staff', 'user', $res['email'], 'Role: ' . ($roles[$_POST['staff_role']]['label'] ?? $_POST['staff_role']));
                adminFlash('success', 'Staff account created', 'Login details sent to ' . $res['email'] . '. Temporary password: ' . $res['temp_password']);
            } else {
                $_SESSION['admin_form']['staff_create'] = $_POST;
                adminFlash('error', 'Could not create account', $res['error']);
            }
            break;

        case 'staff_update':
            $field = (string)($_POST['field'] ?? '');
            $res = updateStaffAccount($pdo, $staff, (int)($_POST['user_id'] ?? 0), $field, (string)($_POST['value'] ?? ''), $roles);
            if ($res['ok']) {
                $label = $field === 'staff_role' ? 'Staff role changed' : 'Staff status changed';
                logAudit($pdo, $staff, $label, 'staff', 'user', $res['target']['email'], $res['old'] . ' -> ' . $res['new']);
                adminFlash('success', $label, $res['target']['full_name'] . ': ' . $res['old'] . ' → ' . $res['new']);
            } else {
                adminFlash('error', 'Update failed', $res['error']);
            }
            break;

        // ----- US-26 Fleet -----
        case 'vehicle_status':
            $res = updateVehicleStatus($pdo, (string)($_POST['car_id'] ?? ''), (string)($_POST['status'] ?? ''));
            if ($res['ok']) {
                logAudit($pdo, $staff, 'Vehicle status changed', 'fleet', 'car', $res['car']['id'], $res['old'] . ' -> ' . $res['new']);
                adminFlash('success', 'Vehicle updated', $res['car']['name'] . ' is now ' . $res['new'] . '.');
            } else {
                adminFlash('error', 'Status not changed', $res['error']);
            }
            break;

        case 'vehicle_update':
            $res = updateVehicleRecord($pdo, (string)($_POST['car_id'] ?? ''), $_POST);
            if ($res['ok']) {
                logAudit($pdo, $staff, 'Vehicle record updated', 'fleet', 'car', $res['car']['id'], 'Plate, MOT, capacity or rates edited');
                adminFlash('success', 'Vehicle saved', $res['car']['name'] . ' record updated.');
            } else {
                adminFlash('error', 'Vehicle not saved', $res['error']);
            }
            break;

        case 'vehicle_create':
            $res = createVehicleRecord($pdo, $_POST);
            if ($res['ok']) {
                logAudit($pdo, $staff, 'Vehicle added', 'fleet', 'car', $res['id'], $res['name']);
                adminFlash('success', 'Vehicle added to fleet', $res['name'] . ' is now Available.');
            } else {
                $_SESSION['admin_form']['vehicle_create'] = $_POST;
                adminFlash('error', 'Vehicle not added', $res['error']);
            }
            break;

        case 'driver_update':
            $res = updateDriverRecord($pdo, (int)($_POST['driver_id'] ?? 0), $_POST);
            if ($res['ok']) {
                logAudit($pdo, $staff, 'Driver record updated', 'fleet', 'driver', (string)$res['driver']['id'], $res['driver']['full_name'] . ': ' . $res['old'] . ' -> ' . $res['new']);
                adminFlash('success', 'Driver saved', $res['driver']['full_name'] . ' is ' . $res['new'] . '.');
                if ($res['warning'] !== '') {
                    adminFlash('warning', 'Reassignment needed', $res['warning']);
                }
            } else {
                adminFlash('error', 'Driver not saved', $res['error']);
            }
            break;

        case 'driver_create':
            $res = createDriverRecord($pdo, $_POST);
            if ($res['ok']) {
                logAudit($pdo, $staff, 'Driver added', 'fleet', 'driver', (string)$res['id'], $res['name']);
                adminFlash('success', 'Driver added', $res['name'] . ' is ready for dispatch.');
            } else {
                $_SESSION['admin_form']['driver_create'] = $_POST;
                adminFlash('error', 'Driver not added', $res['error']);
            }
            break;

        // ----- US-27a Booking notes -----
        case 'booking_note':
            $ref = (string)($_POST['ref'] ?? '');
            $res = addBookingNote($pdo, $ref, $staff['id'], (string)($_POST['note'] ?? ''));
            if ($res['ok']) {
                logAudit($pdo, $staff, 'Booking note added', 'bookings', 'booking', $ref, mb_substr(trim((string)$_POST['note']), 0, 120));
                adminFlash('success', 'Note saved', 'Internal note added to ' . $ref . '. Customers never see notes.');
            } else {
                adminFlash('error', 'Note not saved', $res['error']);
            }
            break;

        // ----- US-06 Enquiries -----
        case 'enquiry_assign':
            $res = assignEnquiryToStaff($pdo, (int)($_POST['ticket_id'] ?? 0), $staff);
            if ($res['ok']) {
                logAudit($pdo, $staff, 'Enquiry assigned', 'enquiries', 'enquiry', $res['ticket']['ticket_code'], 'Assigned to ' . $staff['full_name']);
                adminFlash('success', 'Ticket claimed', $res['ticket']['ticket_code'] . ' is now In Progress with you.');
            } else {
                adminFlash('error', 'Could not claim ticket', $res['error']);
            }
            break;

        case 'enquiry_reply':
            $ticketId = (int)($_POST['ticket_id'] ?? 0);
            $res = replyToEnquiry($pdo, $ticketId, $staff, (string)($_POST['body'] ?? ''), $staffRole === 'admin');
            if ($res['ok']) {
                unset($_SESSION['enquiry_draft'][$ticketId]);
                logAudit($pdo, $staff, 'Enquiry replied', 'enquiries', 'enquiry', $res['ticket']['ticket_code'], 'Reply emailed to ' . $res['ticket']['email'] . ' · Resolved');
                adminFlash('success', 'Reply sent to customer', $res['ticket']['ticket_code'] . ' marked Resolved.');
            } else {
                $_SESSION['enquiry_draft'][$ticketId] = (string)($_POST['body'] ?? '');
                adminFlash('error', 'Reply not sent', $res['error']);
            }
            break;

        case 'enquiry_reopen':
            $res = reopenEnquiry($pdo, (int)($_POST['ticket_id'] ?? 0));
            if ($res['ok']) {
                logAudit($pdo, $staff, 'Enquiry reopened', 'enquiries', 'enquiry', $res['ticket']['ticket_code'], 'Status -> ' . $res['status']);
                adminFlash('info', 'Ticket reopened', $res['ticket']['ticket_code'] . ' is ' . $res['status'] . ' again.');
            } else {
                adminFlash('error', 'Could not reopen', $res['error']);
            }
            break;

        // ----- US-32b VIP tag -----
        case 'vip_tag':
            $enable = ($_POST['enable'] ?? '0') === '1';
            $res = setCustomerVipTag($pdo, (int)($_POST['user_id'] ?? 0), $enable);
            if ($res['ok']) {
                logAudit($pdo, $staff, $enable ? 'VIP tag applied' : 'VIP tag removed', 'reports', 'user', (string)$res['customer']['id'], $res['customer']['full_name'] . ' · ' . $res['tier'] . ' tier');
                adminFlash('success', $enable ? 'VIP tag applied' : 'VIP tag removed', $res['customer']['full_name'] . ' (Customer #' . $res['customer']['id'] . ')');
            } else {
                adminFlash('error', 'VIP not changed', $res['error']);
            }
            break;
    }

    adminRedirect($returnUrl);
}

// ========================================================
// GET: chuẩn bị dữ liệu cho từng section
// ========================================================
$flashes = $_SESSION['admin_flash'] ?? [];
unset($_SESSION['admin_flash']);
$oldForms = $_SESSION['admin_form'] ?? [];
unset($_SESSION['admin_form']);

$view = [];
switch ($section) {
    case 'dashboard':
        $view['stats'] = getDashboardStats($pdo);
        break;

    case 'bookings':
        $q = trim((string)($_GET['q'] ?? ''));
        $status = (string)($_GET['status'] ?? '');
        $channel = (string)($_GET['channel'] ?? '');
        $searchError = ($q !== '' && mb_strlen($q) < 3) ? 'Enter at least 3 characters (booking ref, email, name, phone or plate).' : '';
        $view['q'] = $q;
        $view['status'] = $status;
        $view['channel'] = $channel;
        $view['searchError'] = $searchError;
        $view['results'] = $searchError === '' ? searchBookingsForStaff($pdo, $q, $status, $channel) : [];
        $view['detail'] = null;
        $ref = trim((string)($_GET['ref'] ?? ''));
        if ($ref !== '') {
            $view['detail'] = getBookingDetailForStaff($pdo, $ref);
            if ($view['detail'] && empty($flashes)) {
                logAudit($pdo, $staff, 'Booking viewed', 'bookings', 'booking', $ref, 'Opened booking drawer');
            }
            // Chỉ lộ đầy đủ liên hệ khi là Admin hoặc khách đã được xác minh ở Call Centre (US-27a AC2)
            $acting = $_SESSION['acting_customer'] ?? null;
            $view['revealContact'] = $view['detail'] && (
                $staffRole === 'admin' ||
                (!empty($acting['id']) && (int)$acting['id'] === (int)$view['detail']['booking']['user_id'])
            );
        }
        break;

    case 'enquiries':
        $filters = [
            'status' => (string)($_GET['status'] ?? ''),
            'category' => (string)($_GET['category'] ?? ''),
            'priority' => (string)($_GET['priority'] ?? ''),
            'q' => trim((string)($_GET['q'] ?? '')),
            'mine' => !empty($_GET['mine']) ? $staff['id'] : 0,
        ];
        $view['filters'] = $filters;
        $view['tickets'] = listEnquiries($pdo, $filters);
        $view['ticket'] = !empty($_GET['ticket']) ? getEnquiryWithThread($pdo, (int)$_GET['ticket']) : null;
        $view['draft'] = $view['ticket'] ? ($_SESSION['enquiry_draft'][(int)$view['ticket']['id']] ?? '') : '';
        $view['templates'] = enquiryReplyTemplates();
        $view['counts'] = $pdo->query("SELECT status, COUNT(*) n FROM enquiries GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
        break;

    case 'fleet':
        $view['tab'] = ($_GET['tab'] ?? 'vehicles') === 'drivers' ? 'drivers' : 'vehicles';
        $view['filters'] = [
            'status' => (string)($_GET['status'] ?? ''),
            'category' => (string)($_GET['category'] ?? ''),
            'q' => trim((string)($_GET['q'] ?? '')),
        ];
        $view['vehicles'] = listFleetVehicles($pdo, $view['filters']);
        $view['drivers'] = listFleetDrivers($pdo);
        $view['freeCars'] = listCarsWithoutDriver($pdo);
        $view['editCar'] = (string)($_GET['edit'] ?? '');
        $view['editDriver'] = (int)($_GET['driver'] ?? 0);
        $view['today'] = dbToday($pdo);
        break;

    case 'reports':
        $range = resolveReportRange($pdo, (string)($_GET['range'] ?? '30d'), (string)($_GET['from'] ?? ''), (string)($_GET['to'] ?? ''));
        if ($range['error'] !== '') {
            $flashes[] = ['type' => 'error', 'title' => 'Invalid date range', 'message' => $range['error']];
        }
        $view['range'] = $range;
        $view['report'] = getFleetReport($pdo, $range['from'], $range['to']);
        $view['tier'] = in_array($_GET['tier'] ?? '', ['Gold', 'Silver', 'Bronze'], true) ? $_GET['tier'] : '';
        $view['sort'] = ($_GET['sort'] ?? '') === 'spend' ? 'spend' : 'trips';
        $view['customers'] = getLoyalCustomers($pdo, $view['tier'], $view['sort']);
        break;

    case 'staff':
        $view['filters'] = [
            'role' => (string)($_GET['role'] ?? ''),
            'status' => (string)($_GET['status'] ?? ''),
            'q' => trim((string)($_GET['q'] ?? '')),
        ];
        $view['accounts'] = listStaffAccounts($pdo, $view['filters']);
        $view['matrix'] = getPermissionMatrix($pdo);
        $view['statusCounts'] = $pdo->query("SELECT account_status, COUNT(*) FROM users WHERE role = 'staff' GROUP BY account_status")->fetchAll(PDO::FETCH_KEY_PAIR);
        break;

    case 'audit':
        $view['filters'] = [
            'actor' => (string)($_GET['actor'] ?? ''),
            'area' => (string)($_GET['area'] ?? ''),
            'q' => trim((string)($_GET['q'] ?? '')),
            'from' => isValidIsoDate($_GET['from'] ?? '') ? $_GET['from'] : '',
            'to' => isValidIsoDate($_GET['to'] ?? '') ? $_GET['to'] : '',
        ];
        $view['logs'] = listAuditLogs($pdo, $view['filters']);
        $view['options'] = getAuditFilterOptions($pdo);
        break;
}

include __DIR__ . '/templates/admin/layout.html.php';

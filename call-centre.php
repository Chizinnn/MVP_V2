<?php
/**
 * Controller: Call Centre Staff Desk (US-12a, US-24a, US-24b)
 * Route: /call-centre.php
 */

session_start();

require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';
require_once __DIR__ . '/includes/AdminFunction.php';
require_once __DIR__ . '/includes/Mailer.php';

sendNoCacheHeaders();

if (empty($_SESSION['staff']) || ($_SESSION['staff']['role'] ?? '') !== 'staff') {
    header('Location: login.php?redirect=' . urlencode('call-centre.php'));
    exit;
}

// [US-36 AC4] Enforce role-based portal access when ecar_admin_staff.sql has been imported.
$hasBackOffice = false;
$pdoGuard = getDbConnection();
if (adminSchemaReady($pdoGuard)) {
    $hasBackOffice = true;
    $guardAccount = loadStaffAccount($pdoGuard, (int)($_SESSION['staff']['id'] ?? 0));
    if (!$guardAccount || ($guardAccount['account_status'] ?? 'Active') !== 'Active') {
        unset($_SESSION['staff'], $_SESSION['acting_customer'], $_SESSION['call_centre_lookup']);
        header('Location: login.php?blocked=1');
        exit;
    }
    if ((int)($guardAccount['must_change_password'] ?? 0) === 1) {
        header('Location: login.php?mode=change_password');
        exit;
    }
    $_SESSION['staff']['staff_role'] = $guardAccount['staff_role'] ?: 'call_centre';
    if (!staffCan(getRolePermissions($pdoGuard, $_SESSION['staff']['staff_role']), 'call_centre')) {
        $_SESSION['admin_flash'][] = ['type' => 'error', 'title' => 'Access denied', 'message' => 'The Call Centre Desk is only available to Call Centre staff and Admins.'];
        header('Location: admin.php');
        exit;
    }
}

// [US-12a AC4] [US-24a AC6] Close active customer profile and return contact details to masked state.
if (($_GET['action'] ?? '') === 'clear_customer') {
    unset($_SESSION['acting_customer'], $_SESSION['call_centre_lookup'], $_SESSION['call_centre_notice']);
    header('Location: call-centre.php');
    exit;
}

if (($_GET['action'] ?? '') === 'start_booking') {
    if (!empty($_SESSION['acting_customer'])) {
        header('Location: hero-ev.php');
        exit;
    }
    header('Location: call-centre.php');
    exit;
}

$staff = $_SESSION['staff'];
$pdo = getDbConnection();

// Automatically close the customer profile if the record was deleted from DB.
$actingCustomerRemoved = !refreshActingCustomer($pdo);

$searchKeyword = trim($_POST['search_keyword'] ?? '');
$error = '';
$success = '';
$showQuickCreate = false;
$quickCreateValues = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
    'dob' => '',
];

// [US-12a AC4] [US-24a AC1] Mask email and phone number until caller identity is verified.
$maskEmail = function (string $email): string {
    $parts = explode('@', $email);
    if (count($parts) !== 2) return $email;
    $local = $parts[0];
    $prefix = substr($local, 0, min(2, strlen($local)));
    return $prefix . str_repeat('*', max(3, strlen($local) - 2)) . '@' . $parts[1];
};

$maskPhone = function (string $phone): string {
    $clean = trim($phone);
    if (strlen($clean) <= 4) return $clean;
    return str_repeat('*', max(4, strlen($clean) - 4)) . substr($clean, -4);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';

    // [US-12a AC1/AC2] Search caller by email or phone; open Quick Register if not found.
    if ($postAction === 'search_caller') {
        unset($_SESSION['acting_customer'], $_SESSION['call_centre_lookup'], $_SESSION['call_centre_notice']);

        if ($searchKeyword === '') {
            $error = 'Please enter a customer email address or phone number to search.';
        } else {
            $found = findUserByEmailOrPhone($pdo, $searchKeyword);
            if ($found) {
                $_SESSION['call_centre_lookup'] = [
                    'id' => (int)$found['id'],
                    'email_masked' => $maskEmail($found['email'] ?? ''),
                    'phone_masked' => !empty($found['phone']) ? $maskPhone($found['phone']) : 'Not set',
                    'has_dob' => !empty($found['dob']),
                ];
                $success = 'Account found. Please verify caller identity (US-24a) before opening profile and booking history.';
            } else {
                $showQuickCreate = true;
                if (filter_var($searchKeyword, FILTER_VALIDATE_EMAIL)) {
                    $quickCreateValues['email'] = $searchKeyword;
                } else {
                    $quickCreateValues['phone'] = $searchKeyword;
                }
            }
        }
    }
    // [US-24a AC2/AC4/AC5] [US-12a AC3] Verify caller Full Name + DoB, unlock profile, and log access.
    elseif ($postAction === 'verify_caller') {
        $lookup = $_SESSION['call_centre_lookup'] ?? null;
        $verifyName = trim($_POST['verify_name'] ?? '');
        $verifySecondary = trim($_POST['verify_secondary'] ?? '');

        if (!$lookup || empty($lookup['id'])) {
            $error = 'Lookup session expired. Please search for the caller again.';
        } else {
            $stmt = $pdo->prepare("
                SELECT id, full_name, email, phone, address, dob, card_number, card_expiry, role, is_active, created_at
                FROM users
                WHERE id = ? AND role = 'customer'
                LIMIT 1
            ");
            $stmt->execute([(int)$lookup['id']]);
            $candidate = $stmt->fetch();

            if (!$candidate) {
                unset($_SESSION['call_centre_lookup']);
                $error = 'Customer record could not be found. Please search again.';
            } elseif (!verifyCustomerIdentity($candidate, $verifyName, $verifySecondary)) {
                $error = 'Identity verification failed. Full name and Date of Birth do not match our records.';
            } else {
                $_SESSION['acting_customer'] = [
                    'id' => (int)$candidate['id'],
                    'full_name' => $candidate['full_name'],
                    'email' => $candidate['email'],
                    'phone' => $candidate['phone'] ?? '',
                    'address' => $candidate['address'] ?? '',
                    'dob' => $candidate['dob'] ?? '',
                    'card_number' => $candidate['card_number'] ?? '',
                    'card_expiry' => $candidate['card_expiry'] ?? '',
                    'is_active' => (int)($candidate['is_active'] ?? 1),
                ];
                unset($_SESSION['call_centre_lookup'], $_SESSION['call_centre_notice']);
                $success = 'Caller identity verified. Profile and booking history unlocked.';
                // [US-12a AC3] Record staff ID, customer ID, and access timestamp.
                logCustomerAccess($pdo, (int)($_SESSION['staff']['id'] ?? 0), (int)$candidate['id']);
            }
        }
    }
    // [US-24b AC1-AC5] Quick-create an Active customer account, enforce unique email/phone, and email default password.
    elseif ($postAction === 'quick_create_customer') {
        $showQuickCreate = true;
        $quickCreateValues = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'dob' => trim($_POST['dob'] ?? ''),
        ];

        $res = createQuickActiveUser($pdo, $quickCreateValues);
        if (!$res['ok']) {
            $error = $res['error'];
        } else {
            $newUser = $res['user'];
            $_SESSION['acting_customer'] = [
                'id' => (int)$newUser['id'],
                'full_name' => $newUser['full_name'],
                'email' => $newUser['email'],
                'phone' => $newUser['phone'] ?? '',
                'address' => $newUser['address'] ?? '',
                'dob' => $newUser['dob'] ?? '',
                'card_number' => '',
                'card_expiry' => '',
                'is_active' => 1,
            ];
            // [US-24b AC5] Email login details and temporary password (falls back to on-screen notice when SMTP is off).
            if (isMailEnabled()) {
                $mailRes = sendCallCentreWelcomeEmail(
                    $newUser['email'],
                    (string)($newUser['full_name'] ?? ''),
                    $res['default_password'],
                    buildAbsoluteAppUrl('login.php')
                );
                $deliveryMode = !empty($mailRes['ok']) ? 'sent' : 'failed';
            } else {
                $deliveryMode = 'demo';
            }

            $_SESSION['call_centre_notice'] = [
                'email' => $newUser['email'],
                'phone' => $newUser['phone'],
                'delivery' => $deliveryMode,
                // Reveal temporary password to staff only when email delivery fails so it can be read over the phone.
                'default_password' => $deliveryMode === 'sent' ? '' : $res['default_password'],
            ];
            unset($_SESSION['call_centre_lookup']);
            $showQuickCreate = false;
            if ($deliveryMode === 'sent') {
                $success = 'Active customer account created. Login details and the default password have been emailed to ' . $newUser['email'] . '.';
            } elseif ($deliveryMode === 'failed') {
                $success = 'Active customer account created.';
                $error = 'The login email could not be sent. Please read the default password to the caller over the phone.';
            } else {
                $success = 'Active customer account created and default password dispatched via Email/SMS.';
            }
        }
    }
}

if ($actingCustomerRemoved && $error === '') {
    $error = 'The customer record you had open no longer exists. Please search for the caller again.';
}

$pendingLookup = $_SESSION['call_centre_lookup'] ?? null;
$actingCustomer = $_SESSION['acting_customer'] ?? null;
$dispatchNotice = $_SESSION['call_centre_notice'] ?? null;

$customerBookings = [];
if (!empty($actingCustomer)) {
    $customerBookings = getUserBookings($pdo, (int)$actingCustomer['id'], $actingCustomer['email'] ?? '');
}

include __DIR__ . '/templates/call-centre.html.php';

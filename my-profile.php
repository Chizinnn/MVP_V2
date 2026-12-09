<?php
/**
 * Controller: View and update customer profile.
 * Route: /my-profile.php
 *
 * [US-01b] My Profile management.
 */

session_start();

require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';

// [US-02 AC6] Prevent browser caching so Back after Sign Out cannot reopen the profile.
sendNoCacheHeaders();

// [US-01b AC6] Only signed-in customers may view or edit their own profile.
if (empty($_SESSION['user'])) {
    header('Location: login.php?redirect=my-profile.php');
    exit;
}

// [US-24b AC6] Customers created via Call Centre must change their default password first.
if (!empty($_SESSION['user']['must_change_password'])) {
    header('Location: login.php?mode=change_password&redirect=' . urlencode('my-profile.php'));
    exit;
}

$userId = (int)$_SESSION['user']['id'];
$pdo = getDbConnection();

// Fetch latest profile data for the currently signed-in customer
$stmt = $pdo->prepare('SELECT id, full_name, email, phone, address, dob, card_number, card_expiry, created_at FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$userRow = $stmt->fetch();

if (!$userRow) {
    unset($_SESSION['user']);
    header('Location: login.php');
    exit;
}

// Convert Date of Birth from YYYY-MM-DD to DD/MM/YYYY for display
$dobDisplay = '';
if (!empty($userRow['dob'])) {
    $ts = strtotime($userRow['dob']);
    if ($ts !== false) {
        $dobDisplay = date('d/m/Y', $ts);
    }
}

$formData = [
    'full_name'   => $userRow['full_name'] ?? '',
    'email'       => $userRow['email'] ?? '',
    'phone'       => $userRow['phone'] ?? '',
    'address'     => $userRow['address'] ?? '',
    'dob'         => $dobDisplay,
    'card_number' => $userRow['card_number'] ?? '',
    'card_expiry' => $userRow['card_expiry'] ?? '',
];

$fieldErrors = [];
$successMessage = '';
$isEditing = false;
$userBookings = getUserBookings($pdo, $userId, $userRow['email'] ?? '');
$bookingCount = count($userBookings);
$joinedDate = !empty($userRow['created_at']) ? date('d/m/Y', strtotime($userRow['created_at'])) : date('d/m/Y');

// [US-01b AC3/AC4/AC5] Validate contact details, check email uniqueness, and persist to DB and session.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isEditing = true;

    $formData['full_name']   = trim($_POST['full_name'] ?? '');
    $formData['email']       = trim($_POST['email'] ?? '');
    $formData['phone']       = trim($_POST['phone'] ?? '');
    $formData['address']     = trim($_POST['address'] ?? '');
    $formData['dob']         = trim($_POST['dob'] ?? '');
    $formData['card_number'] = trim($_POST['card_number'] ?? '');
    $formData['card_expiry'] = trim($_POST['card_expiry'] ?? '');

    // Validate required fields (AC2 & AC4)
    if ($formData['full_name'] === '') {
        $fieldErrors['full_name'] = 'Please enter your full name.';
    }

    if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $fieldErrors['email'] = 'Please enter a valid email address.';
    } else {
        // Ensure email is not used by another account
        $checkEmail = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $checkEmail->execute([$formData['email'], $userId]);
        if ($checkEmail->fetch()) {
            $fieldErrors['email'] = 'This email is already used by another account.';
        }
    }

    if ($formData['phone'] === '') {
        $fieldErrors['phone'] = 'Please enter your phone number.';
    }

    if ($formData['address'] === '') {
        $fieldErrors['address'] = 'Please enter your address.';
    }

    $dobIso = normalizeDobToIso($formData['dob']);
    if ($dobIso === '') {
        $fieldErrors['dob'] = 'Please enter a valid Date of Birth (DD/MM/YYYY).';
    }

    // Save to database and update session when valid (AC5)
    if (empty($fieldErrors)) {
        $updateStmt = $pdo->prepare(
            'UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, dob = ?, card_number = ?, card_expiry = ? WHERE id = ?'
        );
        $updateStmt->execute([
            $formData['full_name'],
            $formData['email'],
            $formData['phone'],
            $formData['address'],
            $dobIso,
            $formData['card_number'],
            $formData['card_expiry'],
            $userId,
        ]);

        $_SESSION['user']['full_name']   = $formData['full_name'];
        $_SESSION['user']['email']       = $formData['email'];
        $_SESSION['user']['phone']       = $formData['phone'];
        $_SESSION['user']['address']     = $formData['address'];
        $_SESSION['user']['dob']         = $dobIso;
        $_SESSION['user']['card_number'] = $formData['card_number'];
        $_SESSION['user']['card_expiry'] = $formData['card_expiry'];

        $successMessage = 'Your profile has been updated successfully.';
        $isEditing = false;
    }
}

include __DIR__ . '/templates/my-profile.html.php';

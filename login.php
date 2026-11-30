<?php
/**
 * Controller: User Authentication (Login, Register, Activation, Forgot/Reset Password, Profile Completion)
 * Route: /login.php
 */

session_start();

require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';

/**
 * Validates redirect target so only local relative paths are allowed.
 */
function sanitizeRedirect(string $target, string $default = 'hero-ev.php'): string
{
    $target = trim($target);
    if ($target === '' || preg_match('#^(?:https?:)?//#i', $target) || str_contains($target, "\n") || str_contains($target, "\r")) {
        return $default;
    }
    return $target;
}

/**
 * Builds an activation URL for local/MVP email simulation.
 */
function buildAuthActionUrl(string $mode, string $token, string $redirect): string
{
    return 'login.php?' . http_build_query([
        'mode' => $mode,
        'token' => $token,
        'redirect' => $redirect,
    ]);
}

$redirect = sanitizeRedirect($_GET['redirect'] ?? $_POST['redirect'] ?? 'hero-ev.php');

// Handle Logout
if (($_GET['action'] ?? '') === 'logout') {
    unset($_SESSION['user'], $_SESSION['staff'], $_SESSION['acting_customer']);
    header('Location: ' . $redirect);
    exit;
}

$allowedModes = ['login', 'register', 'activate_sent', 'activate', 'forgot', 'reset', 'profile'];
$mode = $_GET['mode'] ?? $_POST['mode'] ?? 'login';
if (!in_array($mode, $allowedModes, true)) {
    $mode = 'login';
}

// If already logged in as Call Centre Staff, go straight to Call Centre Desk
if (!empty($_SESSION['staff'])) {
    header('Location: call-centre.php');
    exit;
}

// Nếu đã đăng nhập rồi
if (!empty($_SESSION['user'])) {
    $isActiveUser = isset($_SESSION['user']['is_active']) ? (int)$_SESSION['user']['is_active'] : 1;
    $isBookingPage = (strpos($redirect, 'booking.php') !== false || strpos($redirect, 'activities.php') !== false);

    if ($mode === 'activate' || $mode === 'activate_sent') {
        // Giữ nguyên ở trang login để kích hoạt hoặc gửi lại email kích hoạt
    } elseif ($mode === 'profile') {
        if (isUserProfileComplete($_SESSION['user']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . $redirect);
            exit;
        }
    } elseif ($isActiveUser !== 1 && $isBookingPage) {
        $mode = 'activate_sent';
    } elseif (!isUserProfileComplete($_SESSION['user'])) {
        $mode = 'profile';
    } else {
        header('Location: ' . $redirect);
        exit;
    }
} elseif ($mode === 'profile') {
    $mode = 'login';
}

$error = '';
$success = '';
$demoEmailNotice = null;
$pendingActivationEmail = '';
if ($mode === 'activate_sent' && !empty($_SESSION['user']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $isActiveUser = isset($_SESSION['user']['is_active']) ? (int)$_SESSION['user']['is_active'] : 1;
    if ($isActiveUser !== 1) {
        $pendingActivationEmail = $_SESSION['user']['email'];
        $error = 'Your account is not activated yet. Please activate your account by email first before starting a booking, using My Bookings, or checking out.';
    }
}

$emailValue = trim($_POST['email'] ?? $_GET['email'] ?? '');
$fullNameValue = trim($_POST['full_name'] ?? ($_SESSION['user']['full_name'] ?? ''));
$phoneValue = trim($_POST['phone'] ?? ($_SESSION['user']['phone'] ?? ''));
$addressValue = trim($_POST['address'] ?? ($_SESSION['user']['address'] ?? ''));
$cardNumberValue = trim($_POST['card_number'] ?? ($_SESSION['user']['card_number'] ?? ''));
$cardExpiryValue = trim($_POST['card_expiry'] ?? ($_SESSION['user']['card_expiry'] ?? ''));
$dobValue = trim($_POST['dob'] ?? '');
if ($dobValue === '' && !empty($_SESSION['user']['dob'])) {
    $ts = strtotime($_SESSION['user']['dob']);
    if ($ts !== false) {
        $dobValue = date('d/m/Y', $ts);
    }
}

$tokenParam = trim($_GET['token'] ?? $_POST['token'] ?? '');

try {
    $pdo = getDbConnection();

    // Handle GET activation link (US-01b: Open activation link in email)
    if ($mode === 'activate' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        if ($tokenParam === '') {
            $error = 'Invalid or missing activation token.';
        } else {
            $stmt = $pdo->prepare('SELECT id, full_name, email, phone, address, dob, card_number, card_expiry, role, is_active FROM users WHERE activation_token = ? LIMIT 1');
            $stmt->execute([$tokenParam]);
            $user = $stmt->fetch();

            if ($user) {
                $upd = $pdo->prepare("UPDATE users SET is_active = 1, activation_token = '' WHERE id = ?");
                $upd->execute([$user['id']]);
                unset($_SESSION['staff'], $_SESSION['acting_customer']);
                $_SESSION['user'] = [
                    'id'          => (int)$user['id'],
                    'full_name'   => $user['full_name'],
                    'email'       => $user['email'],
                    'phone'       => $user['phone'] ?? '',
                    'address'     => $user['address'] ?? '',
                    'dob'         => $user['dob'] ?? '',
                    'card_number' => $user['card_number'] ?? '',
                    'card_expiry' => $user['card_expiry'] ?? '',
                    'role'        => 'customer',
                    'is_active'   => 1,
                ];
                header('Location: ' . $redirect);
                exit;
            } else {
                $error = 'Activation link is invalid or has already been used.';
            }
        }
    }

    // Validate GET reset token (US-04)
    $resetTokenValid = false;
    if ($mode === 'reset') {
        if ($tokenParam !== '') {
            $stmt = $pdo->prepare('SELECT id, email, reset_expires_at FROM users WHERE reset_token = ? LIMIT 1');
            $stmt->execute([$tokenParam]);
            $resetUser = $stmt->fetch();
            if ($resetUser && $resetUser['reset_expires_at'] !== '' && strtotime($resetUser['reset_expires_at']) >= time()) {
                $resetTokenValid = true;
            }
        }
        if (!$resetTokenValid && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $error = 'Password reset link is invalid or has expired. Please request a new one.';
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postAction = $_POST['action'] ?? $mode;

        if ($postAction === 'login') {
            $password = $_POST['password'] ?? '';
            if ($emailValue === '' || $password === '') {
                $error = 'Please enter both email and password.';
            } else {
                $stmt = $pdo->prepare('SELECT id, full_name, email, phone, address, dob, card_number, card_expiry, role, password_hash, is_active, activation_token FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$emailValue]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    if (($user['role'] ?? 'customer') === 'staff') {
                        unset($_SESSION['user'], $_SESSION['acting_customer']);
                        $_SESSION['staff'] = [
                            'id'        => (int)$user['id'],
                            'full_name' => $user['full_name'],
                            'email'     => $user['email'],
                            'role'      => 'staff',
                        ];

                        $staffTarget = ($redirect !== '' && $redirect !== 'hero-ev.php' && $redirect !== 'index.php')
                            ? $redirect
                            : 'call-centre.php';
                        header('Location: ' . $staffTarget);
                        exit;
                    } else {
                        // Cho phép đăng nhập (kể cả khi chưa kích hoạt email - US-02 AC3)
                        $isUserActive = isset($user['is_active']) ? (int)$user['is_active'] : 1;
                        unset($_SESSION['staff'], $_SESSION['acting_customer']);
                        $_SESSION['user'] = [
                            'id'          => (int)$user['id'],
                            'full_name'   => $user['full_name'],
                            'email'       => $user['email'],
                            'phone'       => $user['phone'] ?? '',
                            'address'     => $user['address'] ?? '',
                            'dob'         => $user['dob'] ?? '',
                            'card_number' => $user['card_number'] ?? '',
                            'card_expiry' => $user['card_expiry'] ?? '',
                            'role'        => 'customer',
                            'is_active'   => $isUserActive,
                        ];

                        // Nếu chưa kích hoạt mà vào thẳng trang đặt xe / My Bookings thì nhắc kích hoạt
                        $isBookingPage = (strpos($redirect, 'booking.php') !== false || strpos($redirect, 'activities.php') !== false);
                        if ($isUserActive !== 1 && $isBookingPage) {
                            header('Location: login.php?mode=activate_sent&redirect=' . urlencode($redirect));
                            exit;
                        }

                        if (!isUserProfileComplete($_SESSION['user'])) {
                            header('Location: ' . buildAuthActionUrl('profile', '', $redirect));
                            exit;
                        }

                        header('Location: ' . $redirect);
                        exit;
                    }
                } else {
                    $error = 'Invalid email or password.';
                }
            }
        } elseif ($postAction === 'register') {
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $dobNormalized = normalizeDobToIso($dobValue);
            $passwordError = getPasswordValidationError($password);

            if ($fullNameValue === '' || $emailValue === '' || $password === '' || $confirmPassword === '' || $dobValue === '') {
                $error = 'Please fill in all required fields.';
            } elseif ($dobNormalized === '') {
                $error = 'Please enter a valid Date of Birth in DD/MM/YYYY format (e.g. 15/08/2000).';
            } elseif (!isAtLeast17($dobNormalized)) {
                $error = 'You must be at least 17 years old to register.';
            } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } elseif ($passwordError !== '') {
                $error = $passwordError;
            } elseif ($password !== $confirmPassword) {
                $error = 'Passwords do not match.';
            } else {
                $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $checkStmt->execute([$emailValue]);

                if ($checkStmt->fetch()) {
                    $error = 'Email already registered.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $activationToken = bin2hex(random_bytes(16));
                    $insertStmt = $pdo->prepare(
                        'INSERT INTO users (full_name, email, phone, address, dob, card_number, card_expiry, password_hash, is_active, activation_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?)'
                    );
                    $insertStmt->execute([$fullNameValue, $emailValue, $phoneValue, $addressValue, $dobNormalized, $cardNumberValue, $cardExpiryValue, $hash, $activationToken]);

                    $mode = 'activate_sent';
                    $pendingActivationEmail = $emailValue;
                    $success = 'Account created! Please open the activation link sent to your email before signing in.';
                    $demoEmailNotice = [
                        'title' => 'Activation Email Sent',
                        'to' => $emailValue,
                        'link' => buildAuthActionUrl('activate', $activationToken, $redirect),
                        'linkLabel' => 'Open Activation Link →',
                    ];
                }
            }
        } elseif ($postAction === 'resend_activation') {
            $targetEmail = trim($_POST['email'] ?? '');
            if ($targetEmail === '' || !filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address to resend activation.';
                $mode = 'activate_sent';
            } else {
                $stmt = $pdo->prepare('SELECT id, email, is_active FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$targetEmail]);
                $user = $stmt->fetch();

                if (!$user) {
                    $error = 'No account found with that email address.';
                    $mode = 'activate_sent';
                } elseif ((int)$user['is_active'] === 1) {
                    $success = 'This account is already activated. You can sign in now.';
                    $emailValue = $user['email'];
                    $mode = 'login';
                } else {
                    $newToken = bin2hex(random_bytes(16));
                    $pdo->prepare('UPDATE users SET activation_token = ? WHERE id = ?')->execute([$newToken, $user['id']]);
                    $mode = 'activate_sent';
                    $pendingActivationEmail = $user['email'];
                    $success = 'A new activation email has been sent to ' . $user['email'] . '.';
                    $demoEmailNotice = [
                        'title' => 'Resent Activation Email',
                        'to' => $user['email'],
                        'link' => buildAuthActionUrl('activate', $newToken, $redirect),
                        'linkLabel' => 'Open Activation Link →',
                    ];
                }
            }
        } elseif ($postAction === 'forgot') {
            if ($emailValue === '' || !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter your registered email address.';
            } else {
                $stmt = $pdo->prepare('SELECT id, email FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$emailValue]);
                $user = $stmt->fetch();

                if ($user) {
                    $resetToken = bin2hex(random_bytes(16));
                    $expiresAt = date('Y-m-d H:i:s', time() + 3600);
                    $pdo->prepare('UPDATE users SET reset_token = ?, reset_expires_at = ? WHERE id = ?')
                        ->execute([$resetToken, $expiresAt, $user['id']]);

                    $demoEmailNotice = [
                        'title' => 'Password Reset Email',
                        'to' => $user['email'],
                        'link' => buildAuthActionUrl('reset', $resetToken, $redirect),
                        'linkLabel' => 'Reset Password Now →',
                    ];
                    $success = 'A password reset link has been sent to your email.';
                } else {
                    $error = 'Account does not exist.';
                }
            }
        } elseif ($postAction === 'reset') {
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $newPasswordError = getPasswordValidationError($newPassword);

            if (!$resetTokenValid) {
                $error = 'Password reset link is invalid or has expired.';
            } elseif ($newPasswordError !== '') {
                $error = $newPasswordError;
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'Passwords do not match.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = '', reset_expires_at = '' WHERE reset_token = ?")
                    ->execute([$newHash, $tokenParam]);

                $success = 'Password updated. Please sign in.';
                $mode = 'login';
            }
        } elseif ($postAction === 'profile' && !empty($_SESSION['user'])) {
            $dobNormalized = normalizeDobToIso($dobValue);
            $addressClean = trim($addressValue);
            $cardNumberClean = preg_replace('/\s+/', ' ', trim($cardNumberValue));
            $cardExpiryClean = trim($cardExpiryValue);

            if ($fullNameValue === '' || $phoneValue === '' || $addressClean === '' || $dobNormalized === '') {
                $error = 'Please complete all required contact fields (Full Name, Phone Number, Address, Date of Birth).';
                $mode = 'profile';
            } else {
                $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, address = ?, dob = ?, card_number = ?, card_expiry = ? WHERE id = ?')
                    ->execute([$fullNameValue, $phoneValue, $addressClean, $dobNormalized, $cardNumberClean, $cardExpiryClean, $_SESSION['user']['id']]);

                $_SESSION['user']['full_name'] = $fullNameValue;
                $_SESSION['user']['phone'] = $phoneValue;
                $_SESSION['user']['address'] = $addressClean;
                $_SESSION['user']['dob'] = $dobNormalized;
                $_SESSION['user']['card_number'] = $cardNumberClean;
                $_SESSION['user']['card_expiry'] = $cardExpiryClean;

                header('Location: ' . $redirect);
                exit;
            }
        }
    }
} catch (PDOException $e) {
    $error = 'Database connection error. Please check includes/DataConnection.php.';
}

include __DIR__ . '/templates/login.html.php';

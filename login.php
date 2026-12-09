<?php
/**
 * Controller: User Authentication (Login, Register, Activation, Forgot/Reset Password, Profile Completion)
 * Route: /login.php
 */

session_start();

require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';
require_once __DIR__ . '/includes/AdminFunction.php';
require_once __DIR__ . '/includes/Mailer.php';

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

/**
 * Send account activation email via SMTP, or fall back to the MVP Demo Email Inbox.
 * Returns 'sent' | 'failed' | 'demo'. On SMTP failure, never expose the link on screen.
 *
 * [US-01a AC4/AC5] Account activation email delivery.
 */
function deliverActivationEmail(string $toEmail, string $fullName, string $relativeLink, string $demoTitle, ?array &$demoEmailNotice): string
{
    if (!isMailEnabled()) {
        $demoEmailNotice = [
            'title' => $demoTitle,
            'to' => $toEmail,
            'link' => $relativeLink,
            'linkLabel' => 'Open Activation Link →',
        ];
        return 'demo';
    }

    $result = sendActivationEmail($toEmail, $fullName, buildAbsoluteAppUrl($relativeLink));
    return $result['ok'] ? 'sent' : 'failed';
}

$redirect = sanitizeRedirect($_GET['redirect'] ?? $_POST['redirect'] ?? 'hero-ev.php');

// [US-02 AC6] Sign out and clear the entire session so Back cannot reopen protected pages.
if (($_GET['action'] ?? '') === 'logout') {
    unset($_SESSION['user'], $_SESSION['staff'], $_SESSION['acting_customer']);
    header('Location: ' . $redirect);
    exit;
}

$allowedModes = ['login', 'register', 'activate_sent', 'activate', 'forgot', 'reset', 'profile', 'change_password'];
$mode = $_GET['mode'] ?? $_POST['mode'] ?? 'login';
if (!in_array($mode, $allowedModes, true)) {
    $mode = 'login';
}

// [US-24b AC6] [US-36 AC2] Require changing temporary passwords on first login (Call Centre customers & new staff).
$pwdChangeAccount = $_SESSION['staff'] ?? ($_SESSION['user'] ?? null);
if ($mode === 'change_password' && empty($pwdChangeAccount)) {
    $mode = 'login';
}
if (!empty($_SESSION['user']['must_change_password']) && $mode !== 'change_password') {
    header('Location: login.php?mode=change_password&redirect=' . urlencode($redirect));
    exit;
}

// If already logged in as staff, go straight to the staff home for their role
if (!empty($_SESSION['staff']) && $mode !== 'change_password') {
    header('Location: ' . staffHomeUrl($_SESSION['staff']['staff_role'] ?? 'call_centre'));
    exit;
}

// Redirect already signed-in users away from the login page.
if (!empty($_SESSION['user']) && $mode !== 'change_password') {
    $isActiveUser = isset($_SESSION['user']['is_active']) ? (int)$_SESSION['user']['is_active'] : 1;
    $isBookingPage = (strpos($redirect, 'booking.php') !== false || strpos($redirect, 'activities.php') !== false);

    if ($mode === 'activate' || $mode === 'activate_sent') {
        // Keep unactivated users on the login page to activate or resend the activation email.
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
$fieldErrors = [];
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

// [US-36 AC6] Staff account suspended or deactivated mid-session.
if (!empty($_GET['blocked'])) {
    $error = 'Your staff account has been suspended or deactivated. Please contact a System Admin.';
}
// Non-portal role (Manager / Operations) attempted to access Staff Portal.
if (!empty($_GET['noaccess'])) {
    $error = 'Your staff role does not have access to the staff portal. Please contact a System Admin.';
}

try {
    $pdo = getDbConnection();

    // [US-01a AC4/AC6] Handle GET email activation link; already-used links do not re-activate or auto-sign in.
    if ($mode === 'activate' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        if ($tokenParam === '') {
            $error = 'Invalid or missing activation token.';
        } else {
            $stmt = $pdo->prepare('SELECT id, full_name, email, phone, address, dob, card_number, card_expiry, role, is_active FROM users WHERE activation_token = ? LIMIT 1');
            $stmt->execute([$tokenParam]);
            $user = $stmt->fetch();

            if ($user && (int)$user['is_active'] === 1) {
                // [US-01a AC6] Already-used activation link: do not sign in, only confirm the account is active.
                $success = 'Your account is already activated. Please sign in.';
                $emailValue = $user['email'];
                $mode = 'login';
            } elseif ($user) {
                // Preserve activation token so clicking the link again shows "already activated" instead of an error.
                $upd = $pdo->prepare('UPDATE users SET is_active = 1 WHERE id = ?');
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

    // [US-04 AC3/AC6] Validate GET password reset token and 60-minute expiry.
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

        // [US-02 AC1/AC2] Authenticate credentials without revealing whether email or password was wrong.
        if ($postAction === 'login') {
            $password = $_POST['password'] ?? '';
            if ($emailValue === '' || $password === '') {
                $error = 'Please enter both email and password.';
            } else {
                // Use SELECT * to read staff_role / account_status when ecar_admin_staff.sql is installed.
                $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$emailValue]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    if (($user['role'] ?? 'customer') === 'staff' && ($user['account_status'] ?? 'Active') !== 'Active') {
                        // [US-36 AC6] Block suspended or deactivated staff accounts from signing in.
                        $error = 'This staff account is ' . strtolower($user['account_status']) . '. Please contact a System Admin.';
                    } elseif (($user['role'] ?? 'customer') === 'staff' && adminTableExists($pdo, 'role_permissions')
                        && !roleHasPortalAccess($pdo, !empty($user['staff_role']) ? $user['staff_role'] : 'call_centre')) {
                        // Manager / Operations are profile-only records without portal login.
                        $error = 'Your staff role does not have access to the staff portal. Please contact a System Admin.';
                    } elseif (($user['role'] ?? 'customer') === 'staff') {
                        unset($_SESSION['user'], $_SESSION['acting_customer']);
                        $staffRole = !empty($user['staff_role']) ? $user['staff_role'] : 'call_centre';
                        $_SESSION['staff'] = [
                            'id'         => (int)$user['id'],
                            'full_name'  => $user['full_name'],
                            'email'      => $user['email'],
                            'role'       => 'staff',
                            'staff_role' => $staffRole,
                        ];

                        if (array_key_exists('last_login_at', $user)) {
                            $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
                        }

                        if ((int)($user['must_change_password'] ?? 0) === 1) {
                            header('Location: login.php?mode=change_password');
                            exit;
                        }

                        $staffTarget = ($redirect !== '' && $redirect !== 'hero-ev.php' && $redirect !== 'index.php')
                            ? $redirect
                            : staffHomeUrl($staffRole);
                        header('Location: ' . $staffTarget);
                        exit;
                    } else {
                        // [US-02 AC3] Allow sign-in even if email activation is still pending.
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
                            'must_change_password' => (int)($user['must_change_password'] ?? 0),
                        ];

                        // [US-24b AC6] Force default password change for Call Centre-created customers.
                        if ($_SESSION['user']['must_change_password'] === 1) {
                            header('Location: login.php?mode=change_password&redirect=' . urlencode($redirect));
                            exit;
                        }

                        // Prompt activation if an unactivated user heads directly to booking or My Bookings.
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
        // [US-01a AC1/AC2/AC3/AC5] Register new customer account (5 fields, is_active=0) and send activation email.
        } elseif ($postAction === 'register') {
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $dobNormalized = normalizeDobToIso($dobValue);
            $passwordError = getPasswordValidationError($password);

            if ($fullNameValue === '') {
                $fieldErrors['full_name'] = 'Please enter your full name.';
            }
            if ($dobValue === '' || $dobNormalized === '') {
                $fieldErrors['dob'] = 'Please enter a valid Date of Birth in the past (DD/MM/YYYY).';
            }
            if ($emailValue === '' || !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
                $fieldErrors['email'] = 'Please enter a valid email address.';
            } else {
                $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $checkStmt->execute([$emailValue]);
                if ($checkStmt->fetch()) {
                    $fieldErrors['email'] = 'Email already registered.';
                }
            }
            if ($password === '' || $passwordError !== '') {
                $fieldErrors['password'] = $passwordError !== '' ? $passwordError : 'Invalid password.';
            }
            if ($confirmPassword === '' || $password !== $confirmPassword) {
                $fieldErrors['confirm_password'] = 'Passwords do not match.';
            }

            if (!empty($fieldErrors)) {
                $error = reset($fieldErrors);
            } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $activationToken = bin2hex(random_bytes(16));
                    $insertStmt = $pdo->prepare(
                        'INSERT INTO users (full_name, email, phone, address, dob, card_number, card_expiry, password_hash, is_active, activation_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?)'
                    );
                    $insertStmt->execute([$fullNameValue, $emailValue, $phoneValue, $addressValue, $dobNormalized, $cardNumberValue, $cardExpiryValue, $hash, $activationToken]);

                    $mode = 'activate_sent';
                    $pendingActivationEmail = $emailValue;
                    $activationLink = buildAuthActionUrl('activate', $activationToken, $redirect);
                    $sendResult = deliverActivationEmail($emailValue, $fullNameValue, $activationLink, 'Activation Email Sent', $demoEmailNotice);
                    if ($sendResult === 'sent') {
                        $success = 'Account created! We have sent an activation link to ' . $emailValue . '. It may take up to a minute to arrive. Please check your inbox (and Spam folder) to activate your account.';
                    } elseif ($sendResult === 'failed') {
                        $error = 'Account created, but we could not send the activation email right now. Please use "Resend activation email" below.';
                    } else {
                        $success = 'Account created! Please open the activation link sent to your email before signing in.';
                    }
            }
        // [US-01a AC5/AC6] Resend activation email while keeping the existing unused token valid.
        } elseif ($postAction === 'resend_activation') {
            $targetEmail = trim($_POST['email'] ?? '');
            if ($targetEmail === '' || !filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address to resend activation.';
                $mode = 'activate_sent';
            } else {
                $stmt = $pdo->prepare('SELECT id, full_name, email, is_active, activation_token FROM users WHERE email = ? LIMIT 1');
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
                    // Keep the existing unused token so previously sent activation emails remain valid.
                    $newToken = (string)($user['activation_token'] ?? '');
                    if ($newToken === '') {
                        $newToken = bin2hex(random_bytes(16));
                        $pdo->prepare('UPDATE users SET activation_token = ? WHERE id = ?')->execute([$newToken, $user['id']]);
                    }
                    $mode = 'activate_sent';
                    $pendingActivationEmail = $user['email'];
                    $activationLink = buildAuthActionUrl('activate', $newToken, $redirect);
                    $sendResult = deliverActivationEmail($user['email'], (string)($user['full_name'] ?? ''), $activationLink, 'Resent Activation Email', $demoEmailNotice);
                    if ($sendResult === 'failed') {
                        $error = 'We could not send the activation email right now. Please try again in a moment.';
                    } else {
                        $success = 'A new activation email has been sent to ' . $user['email'] . '. Please check your inbox (and Spam folder).';
                    }
                }
            }
        // [US-04 AC1/AC2] Request password reset email (returns "Account does not exist." if not found).
        } elseif ($postAction === 'forgot') {
            if ($emailValue === '' || !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter your registered email address.';
            } else {
                $stmt = $pdo->prepare('SELECT id, full_name, email, reset_token, reset_expires_at FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$emailValue]);
                $user = $stmt->fetch();

                if ($user) {
                    // Reuse an unexpired reset token so prior reset emails still work,
                    // while extending its expiry by 60 minutes from the latest request.
                    $existingToken = (string)($user['reset_token'] ?? '');
                    $existingExpiry = (string)($user['reset_expires_at'] ?? '');
                    $tokenStillValid = $existingToken !== '' && $existingExpiry !== '' && strtotime($existingExpiry) >= time();
                    $resetToken = $tokenStillValid ? $existingToken : bin2hex(random_bytes(16));
                    $expiresAt = date('Y-m-d H:i:s', time() + 3600);
                    $pdo->prepare('UPDATE users SET reset_token = ?, reset_expires_at = ? WHERE id = ?')
                        ->execute([$resetToken, $expiresAt, $user['id']]);

                    $resetLink = buildAuthActionUrl('reset', $resetToken, $redirect);
                    if (!isMailEnabled()) {
                        $demoEmailNotice = [
                            'title' => 'Password Reset Email',
                            'to' => $user['email'],
                            'link' => $resetLink,
                            'linkLabel' => 'Reset Password Now →',
                        ];
                        $success = 'A password reset link has been sent to your email.';
                    } else {
                        $sendResult = sendPasswordResetEmail($user['email'], (string)($user['full_name'] ?? ''), buildAbsoluteAppUrl($resetLink), 60);
                        if ($sendResult['ok']) {
                            $success = 'A password reset link has been sent to ' . $user['email'] . '. It may take up to a minute to arrive. Please check your inbox (and Spam folder). The link expires in 60 minutes.';
                        } else {
                            $error = 'We could not send the password reset email right now. Please try again in a moment.';
                        }
                    }
                } else {
                    $error = 'Account does not exist.';
                }
            }
        } elseif ($postAction === 'change_password' && !empty($pwdChangeAccount)) {
            $mode = 'change_password';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $newPasswordError = getPasswordValidationError($newPassword);

            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([(int)$pwdChangeAccount['id']]);
            $currentHash = (string)$stmt->fetchColumn();

            if ($newPasswordError !== '') {
                $error = $newPasswordError;
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'Passwords do not match.';
            } elseif ($currentHash !== '' && password_verify($newPassword, $currentHash)) {
                $error = 'Please choose a new password that is different from the temporary password.';
            } else {
                $pdo->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
                    ->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int)$pwdChangeAccount['id']]);

                if (!empty($_SESSION['staff'])) {
                    header('Location: ' . staffHomeUrl($_SESSION['staff']['staff_role'] ?? 'call_centre'));
                    exit;
                }
                $_SESSION['user']['must_change_password'] = 0;
                if (!isUserProfileComplete($_SESSION['user'])) {
                    header('Location: ' . buildAuthActionUrl('profile', '', $redirect));
                    exit;
                }
                header('Location: ' . $redirect);
                exit;
            }
        // [US-04 AC4/AC5] Validate and save new password, then invalidate the reset token.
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
        // [US-01b AC2/AC3/AC4/AC5] Complete required profile fields during booking and return to $redirect.
        } elseif ($postAction === 'profile' && !empty($_SESSION['user'])) {
            $profileEmailClean = trim((string)($_POST['email'] ?? ($_SESSION['user']['email'] ?? '')));
            $dobNormalized = normalizeDobToIso($dobValue);
            $addressClean = trim($addressValue);
            $cardNumberClean = preg_replace('/\s+/', ' ', trim($cardNumberValue));
            $cardExpiryClean = trim($cardExpiryValue);

            if ($fullNameValue === '') {
                $fieldErrors['full_name'] = 'Please enter your full name.';
            }
            if ($profileEmailClean === '' || !filter_var($profileEmailClean, FILTER_VALIDATE_EMAIL)) {
                $fieldErrors['email'] = 'Please enter a valid email address.';
            } else {
                $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
                $chk->execute([$profileEmailClean, (int)$_SESSION['user']['id']]);
                if ($chk->fetch()) {
                    $fieldErrors['email'] = 'This email is already used by another account.';
                }
            }
            if ($phoneValue === '') {
                $fieldErrors['phone'] = 'Please enter your phone number.';
            }
            if ($dobNormalized === '') {
                $fieldErrors['dob'] = 'Please enter a valid Date of Birth in DD/MM/YYYY format.';
            }
            if ($addressClean === '') {
                $fieldErrors['address'] = 'Please enter your address.';
            }

            if (!empty($fieldErrors)) {
                $error = 'Please complete all required contact fields correctly.';
                $mode = 'profile';
            } else {
                $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, dob = ?, card_number = ?, card_expiry = ? WHERE id = ?')
                    ->execute([$fullNameValue, $profileEmailClean, $phoneValue, $addressClean, $dobNormalized, $cardNumberClean, $cardExpiryClean, $_SESSION['user']['id']]);

                $_SESSION['user']['full_name'] = $fullNameValue;
                $_SESSION['user']['email'] = $profileEmailClean;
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

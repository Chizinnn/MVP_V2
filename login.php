<?php
/**
 * Controller: User Authentication (Login, Register, Logout)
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

$redirect = sanitizeRedirect($_GET['redirect'] ?? $_POST['redirect'] ?? 'hero-ev.php');

// Handle Logout
if (($_GET['action'] ?? '') === 'logout') {
    unset($_SESSION['user']);
    header('Location: ' . $redirect);
    exit;
}

// If already logged in, redirect immediately
if (!empty($_SESSION['user'])) {
    header('Location: ' . $redirect);
    exit;
}

$mode = ($_GET['mode'] ?? $_POST['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$error = '';
$emailValue = '';
$fullNameValue = '';
$phoneValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $pdo = getDbConnection();

        if ($mode === 'login') {
            if ($emailValue === '' || $password === '') {
                $error = 'Please enter both email and password.';
            } else {
                $stmt = $pdo->prepare('SELECT id, full_name, email, phone, password_hash FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$emailValue]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    $_SESSION['user'] = [
                        'id'        => (int)$user['id'],
                        'full_name' => $user['full_name'],
                        'email'     => $user['email'],
                        'phone'     => $user['phone'],
                    ];
                    header('Location: ' . $redirect);
                    exit;
                } else {
                    $error = 'Invalid email or password.';
                }
            }
        } else {
            // Register new account
            $fullNameValue = trim($_POST['full_name'] ?? '');
            $phoneValue = trim($_POST['phone'] ?? '');

            if ($fullNameValue === '' || $emailValue === '' || $password === '') {
                $error = 'Please fill in all required fields.';
            } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters.';
            } else {
                $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $checkStmt->execute([$emailValue]);

                if ($checkStmt->fetch()) {
                    $error = 'An account with this email already exists.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $insertStmt = $pdo->prepare(
                        'INSERT INTO users (full_name, email, phone, password_hash) VALUES (?, ?, ?, ?)'
                    );
                    $insertStmt->execute([$fullNameValue, $emailValue, $phoneValue, $hash]);

                    $_SESSION['user'] = [
                        'id'        => (int)$pdo->lastInsertId(),
                        'full_name' => $fullNameValue,
                        'email'     => $emailValue,
                        'phone'     => $phoneValue,
                    ];
                    header('Location: ' . $redirect);
                    exit;
                }
            }
        }
    } catch (PDOException $e) {
        $error = 'Database connection error. Please check includes/db.php and ensure database.sql is imported.';
    }
}

include __DIR__ . '/templates/login.html.php';

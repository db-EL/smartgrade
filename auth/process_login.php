<?php
// ============================================================
// FILE: auth/process_login.php — CSRF-protected login handler
// ============================================================
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/functions.php';

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/login.php'); exit;
}

// CSRF check
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    $_SESSION['login_error'] = 'Security token mismatch. Please try again.';
    header('Location: ../pages/login.php'); exit;
}
unset($_SESSION['csrf_token']); // rotate token

$email    = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    $_SESSION['login_error'] = 'Please enter your email and password.';
    header('Location: ../pages/login.php'); exit;
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id,fullname,email,password,role,is_active FROM users WHERE email=? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        $_SESSION['login_error'] = 'Incorrect email or password. Please try again.';
        logAudit(null, 'FAILED LOGIN', 'users', null, $email);
        header('Location: ../pages/login.php'); exit;
    }

    if (!$user['is_active']) {
        $_SESSION['login_error'] = 'Your account has been deactivated. Contact the administrator.';
        header('Location: ../pages/login.php'); exit;
    }

    // Set session
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['fullname'];
    $_SESSION['role']      = $user['role'];

    // Update last login
    $pdo->prepare("UPDATE users SET last_login=NOW() WHERE id=?")->execute([$user['id']]);
    logAudit($user['id'], 'LOGIN', 'users', $user['id']);

    // Remember me (30 days)
    if (!empty($_POST['remember'])) {
        setcookie('sg_remember', base64_encode($user['id'].':'.$user['role']), time()+60*60*24*30, '/', '', false, true);
    }

    // Redirect by role
    $map = [
        'admin'    => '../pages/dashboard-admin.php',
        'lecturer' => '../pages/dashboard-lecturer.php',
        'student'  => '../pages/dashboard-student.php',
    ];
    header('Location: '.($map[$user['role']] ?? '../pages/login.php'));

} catch (\Throwable $e) {
    $_SESSION['login_error'] = 'System error. Please try again later.';
    header('Location: ../pages/login.php');
}
exit;

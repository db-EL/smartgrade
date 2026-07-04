<?php
function require_auth(string|array $roles = []): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ../pages/login.php'); exit;
    }
    $roles = (array)$roles;
    if (!empty($roles) && !in_array($_SESSION['role'] ?? '', $roles, true)) {
        // Wrong role — redirect to their own dashboard
        $map=['admin'=>'dashboard-admin.php','lecturer'=>'dashboard-lecturer.php','student'=>'dashboard-student.php'];
        header('Location: '.($map[$_SESSION['role']] ?? 'login.php')); exit;
    }
}

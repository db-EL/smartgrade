<?php
// ============================================================
// FILE: auth/logout.php
// ============================================================
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/functions.php';

$uid = $_SESSION['user_id'] ?? null;
if ($uid) logAudit($uid, 'LOGOUT', 'users', $uid);

// Destroy session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
}
session_destroy();

// Clear remember cookie
setcookie('sg_remember','',time()-3600,'/','',false,true);

header('Location: ../pages/login.php');
exit;

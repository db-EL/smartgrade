<?php
// ============================================================
// FILE: setup/generate_passwords.php
// ONE-TIME UTILITY — Generate correct bcrypt hashes
// URL: http://localhost/smartgrade/setup/generate_passwords.php
//
// ⚠️ DELETE THIS FILE after first use!
// ============================================================

// Only allow local access
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1', 'localhost'])) {
    http_response_code(403);
    die('Access denied. This file can only be run from localhost.');
}

require_once '../includes/db.php';
require_once '../includes/functions.php';

$updated = false;
$message = '';

if (isset($_POST['update'])) {
    $adminPass    = $_POST['admin_pass']    ?? 'smartgrade2025';
    $lecturerPass = $_POST['lecturer_pass'] ?? 'smartgrade2025';
    $studentPass  = $_POST['student_pass']  ?? 'smartgrade2025';

    try {
        $pdo = getDB();

        $pairs = [
            ['admin@smartgrade.ng',    $adminPass],
            ['lecturer@smartgrade.ng', $lecturerPass],
            ['taiwo@student.edu.ng',   $studentPass],
            ['amaka@student.edu.ng',   $studentPass],
            ['fatima@student.edu.ng',  $studentPass],
        ];

        $stmt = $pdo->prepare("UPDATE users SET password=:pw WHERE email=:em");
        foreach ($pairs as [$email, $plain]) {
            $hash = password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
            $stmt->execute([':pw' => $hash, ':em' => $email]);
        }

        $updated = true;
        $message = '✅ All passwords updated successfully! You can now login.';
        logAudit(0, 'SETUP: Passwords updated', 'users');
    } catch (\Throwable $e) {
        $message = '❌ Error: ' . htmlspecialchars($e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>SmartGrade Setup — Set Passwords</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet"/>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:linear-gradient(135deg,#1a7a4a,#2ecc71);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem}
.card{background:white;border-radius:16px;padding:2.5rem;width:100%;max-width:480px;box-shadow:0 20px 60px rgba(0,0,0,.2)}
h1{font-family:'Poppins',sans-serif;font-size:1.4rem;font-weight:700;color:#0d1f15;margin-bottom:.25rem}
.subtitle{font-size:.85rem;color:#6b7c70;margin-bottom:2rem}
.warning{background:#fff3cd;border:1px solid #ffc107;border-radius:8px;padding:.875rem;font-size:.82rem;color:#856404;margin-bottom:1.5rem}
.field{margin-bottom:1rem}
label{display:block;font-size:.78rem;font-weight:600;color:#2c3e30;margin-bottom:.3rem;text-transform:uppercase;letter-spacing:.5px}
input[type=text],input[type=password]{width:100%;padding:.65rem .875rem;border:1.5px solid #e8f5e9;border-radius:8px;font-size:.9rem;font-family:'Inter',sans-serif;outline:none;transition:.2s}
input:focus{border-color:#1a7a4a;box-shadow:0 0 0 3px rgba(46,204,113,.2)}
.btn{width:100%;padding:.875rem;background:linear-gradient(135deg,#1a7a4a,#2ecc71);color:white;border:none;border-radius:10px;font-size:.95rem;font-family:'Poppins',sans-serif;font-weight:600;cursor:pointer;margin-top:.5rem;transition:.2s}
.btn:hover{transform:translateY(-1px);box-shadow:0 8px 25px rgba(26,122,74,.35)}
.success{background:#e8f5e9;border:1px solid #a5d6a7;border-radius:8px;padding:.875rem;color:#1b5e20;font-size:.875rem;margin-bottom:1rem}
.error{background:#ffebee;border:1px solid #ef9a9a;border-radius:8px;padding:.875rem;color:#c62828;font-size:.875rem;margin-bottom:1rem}
.divider{border-top:1px solid #e8f5e9;margin:1.5rem 0}
.creds{background:#f0faf4;border-radius:8px;padding:1rem;font-size:.82rem}
.creds table{width:100%;border-collapse:collapse}
.creds td{padding:.3rem .5rem}
.creds td:first-child{font-weight:600;color:#1a7a4a}
.delete-warn{margin-top:1.5rem;background:#ffebee;border-radius:8px;padding:.875rem;font-size:.78rem;color:#b71c1c}
a.back{display:inline-block;margin-top:1rem;color:#1a7a4a;font-size:.85rem;text-decoration:none;font-weight:500}
</style>
</head>
<body>
<div class="card">
  <h1>🔧 SmartGrade Setup</h1>
  <p class="subtitle">Set demo account passwords · Run once then delete this file</p>

  <?php if ($message): ?>
    <div class="<?= $updated ? 'success' : 'error' ?>"><?= $message ?></div>
  <?php endif; ?>

  <div class="warning">
    ⚠️ <strong>Local Access Only.</strong> This utility sets passwords for all demo accounts. Delete this file after use.
  </div>

  <form method="POST">
    <div class="field">
      <label>Admin Password</label>
      <input type="password" name="admin_pass" value="smartgrade2025" required/>
    </div>
    <div class="field">
      <label>Lecturer Password</label>
      <input type="password" name="lecturer_pass" value="smartgrade2025" required/>
    </div>
    <div class="field">
      <label>Student Password (all students)</label>
      <input type="password" name="student_pass" value="smartgrade2025" required/>
    </div>
    <button type="submit" name="update" class="btn">Set All Passwords</button>
  </form>

  <?php if ($updated): ?>
    <div class="divider"></div>
    <div class="creds">
      <strong style="display:block;margin-bottom:.5rem;color:#1a7a4a">✅ Login Credentials</strong>
      <table>
        <tr><td>Admin</td><td>admin@smartgrade.ng</td></tr>
        <tr><td>Lecturer</td><td>lecturer@smartgrade.ng</td></tr>
        <tr><td>Student</td><td>taiwo@student.edu.ng</td></tr>
      </table>
    </div>
    <div class="delete-warn">
      🗑️ <strong>Security:</strong> Delete <code>setup/generate_passwords.php</code> now that passwords are set.
    </div>
    <a href="../pages/login.php" class="back">→ Go to Login Page</a>
  <?php endif; ?>
</div>
</body>
</html>

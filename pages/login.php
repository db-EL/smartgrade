<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
if (!empty($_SESSION['user_id'])) {
    $map=['admin'=>'dashboard-admin.php','lecturer'=>'dashboard-lecturer.php','student'=>'dashboard-student.php'];
    header('Location: '.($map[$_SESSION['role']]??'dashboard-student.php')); exit;
}
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
$pageTitle = 'Login'; $assetBase = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0,viewport-fit=cover"/>
<title>Login — SmartGrade</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous"/>
<link rel="stylesheet" href="../css/main.css"/>
</head>
<body style="background:var(--off-white)">
<div class="toast-container"></div>

<div class="auth-page">
  <!-- Left panel -->
  <div class="auth-left">
    <div class="auth-left-content">
      <a href="../index.php" style="display:flex;align-items:center;gap:.75rem;text-decoration:none;margin-bottom:2.5rem">
        <div style="width:40px;height:40px;background:rgba(255,255,255,.15);border-radius:10px;display:flex;align-items:center;justify-content:center"><i class="fa-solid fa-layer-group" style="color:white;font-size:1rem"></i></div>
        <span style="font-family:'Poppins',sans-serif;font-size:1.2rem;font-weight:700;color:white">Smart<span style="color:var(--primary-light)">Grade</span></span>
      </a>
      <h2 style="margin-bottom:.75rem">Academic Results<br>Made Simple</h2>
      <p>Log in to access your personalised dashboard — whether you're an administrator, lecturer, or student.</p>
      <div class="auth-feature-list">
        <div class="auth-feature">
          <div class="auth-feature-icon"><i class="fa-solid fa-shield-halved" style="color:white"></i></div>
          <span class="auth-feature-text">Secure role-based access control</span>
        </div>
        <div class="auth-feature">
          <div class="auth-feature-icon"><i class="fa-solid fa-bolt" style="color:white"></i></div>
          <span class="auth-feature-text">Real-time GPA & CGPA calculation</span>
        </div>
        <div class="auth-feature">
          <div class="auth-feature-icon"><i class="fa-solid fa-scroll" style="color:white"></i></div>
          <span class="auth-feature-text">One-click transcript generation</span>
        </div>
        <div class="auth-feature">
          <div class="auth-feature-icon"><i class="fa-solid fa-chart-line" style="color:white"></i></div>
          <span class="auth-feature-text">Analytics dashboards & reports</span>
        </div>
      </div>
      <!-- Demo credentials box -->
      <!-- <div style="margin-top:2rem;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);border-radius:var(--radius);padding:1rem 1.25rem">
        <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:1.5px;color:rgba(255,255,255,.5);font-weight:600;margin-bottom:.75rem"><i class="fa-solid fa-key" style="margin-right:5px"></i>Demo Credentials</div>
        <div style="display:flex;flex-direction:column;gap:.5rem;font-size:.8rem">
          <div style="display:flex;justify-content:space-between;color:rgba(255,255,255,.8)">
            <span><i class="fa-solid fa-user-shield fa-fw" style="margin-right:4px;color:var(--primary-light)"></i>Admin:</span>
            <span style="font-family:monospace;font-size:.78rem">admin@smartgrade.ng</span>
          </div>
          <div style="display:flex;justify-content:space-between;color:rgba(255,255,255,.8)">
            <span><i class="fa-solid fa-chalkboard-user fa-fw" style="margin-right:4px;color:var(--primary-light)"></i>Lecturer:</span>
            <span style="font-family:monospace;font-size:.78rem">e.okafor@smartgrade.ng</span>
          </div>
          <div style="display:flex;justify-content:space-between;color:rgba(255,255,255,.8)">
            <span><i class="fa-solid fa-graduation-cap fa-fw" style="margin-right:4px;color:var(--primary-light)"></i>Student:</span>
            <span style="font-family:monospace;font-size:.78rem">c.obi@smartgrade.ng</span>
          </div>
          <div style="text-align:center;margin-top:.25rem;padding-top:.5rem;border-top:1px solid rgba(255,255,255,.1);color:rgba(255,255,255,.6);font-size:.75rem">
            Password: <strong style="color:white;font-family:monospace">smartgrade2025</strong>
          </div>
        </div>
      </div> -->
    </div>
  </div>

  <!-- Right panel -->
  <div class="auth-right">
    <div class="auth-card">
      <a href="../index.php" class="auth-logo">
        <div class="auth-logo-icon"><i class="fa-solid fa-layer-group" style="color:white;font-size:.9rem"></i></div>
        <span class="auth-logo-text">Smart<span>Grade</span></span>
      </a>
      <h3>Welcome back</h3>
      <p>Sign in to your account to continue</p>

      <?php if ($error): ?>
        <div class="flash-error"><i class="fa-solid fa-circle-xmark"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <!-- Role Tabs -->
      <div class="auth-tabs" style="margin-bottom:1.5rem">
        <button class="auth-tab active" data-role="admin"    onclick="setTab('admin',this)"><i class="fa-solid fa-user-shield fa-fw"></i> Admin</button>
        <button class="auth-tab"        data-role="lecturer" onclick="setTab('lecturer',this)"><i class="fa-solid fa-chalkboard-user fa-fw"></i> Lecturer</button>
        <button class="auth-tab"        data-role="student"  onclick="setTab('student',this)"><i class="fa-solid fa-graduation-cap fa-fw"></i> Student</button>
      </div>

      <form method="POST" action="../auth/process_login.php" data-validate id="loginForm">
        <?php
        // CSRF token
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        ?>
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="expected_role" id="expectedRole" value="admin">

        <div class="form-group">
          <label class="form-label"><i class="fa-solid fa-envelope fa-fw" style="color:var(--primary);margin-right:4px"></i>Email Address</label>
          <div class="input-icon-wrap">
            <i class="fa-solid fa-envelope input-icon"></i>
            <input type="email" class="form-control" name="email" id="emailField"
                   placeholder="Enter your email address" required autocomplete="email"
                   value="admin@smartgrade.ng"/>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" style="display:flex;justify-content:space-between">
            <span><i class="fa-solid fa-lock fa-fw" style="color:var(--primary);margin-right:4px"></i>Password</span>
            <a href="#" style="font-size:.78rem;color:var(--primary);text-decoration:none;font-weight:400">Forgot password?</a>
          </label>
          <div class="input-icon-wrap" style="position:relative">
            <i class="fa-solid fa-lock input-icon"></i>
            <input type="password" class="form-control" name="password" id="pwField"
                   placeholder="Enter your password" required autocomplete="current-password"
                   value="smartgrade2025" style="padding-right:2.8rem"/>
            <button type="button" onclick="togglePw()" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);padding:4px" title="Show/hide password">
              <i class="fa-solid fa-eye" id="pwIcon"></i>
            </button>
          </div>
        </div>

        <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1.5rem">
          <input type="checkbox" id="rememberMe" name="remember" style="width:15px;height:15px;accent-color:var(--primary)">
          <label for="rememberMe" style="font-size:.82rem;color:var(--muted);cursor:pointer">Remember me for 30 days</label>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;font-size:.95rem;padding:.85rem">
          <i class="fa-solid fa-right-to-bracket"></i> Sign In
        </button>
      </form>

      <div style="text-align:center;margin-top:1.5rem;font-size:.82rem;color:var(--muted)">
        Need an account?
        <a href="register.php" style="color:var(--primary);font-weight:600;text-decoration:none">Register here <i class="fa-solid fa-arrow-right fa-sm"></i></a>
      </div>

      <div style="text-align:center;margin-top:1rem">
        <a href="../index.php" style="font-size:.78rem;color:var(--muted);text-decoration:none"><i class="fa-solid fa-house fa-sm" style="margin-right:3px"></i>Back to Home</a>
      </div>
    </div>
  </div>
</div>

<script src="../js/main.js"></script>
<script>
const emails = {
  admin:    'admin@smartgrade.ng',
  lecturer: 'e.okafor@smartgrade.ng',
  student:  'c.obi@smartgrade.ng'
};

function setTab(role, btn) {
  document.querySelectorAll('.auth-tab').forEach(t=>t.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById('expectedRole').value = role;
  
  // Clear the fields instead of auto-loading the demo credentials
  document.getElementById('emailField').value   = '';
  document.getElementById('pwField').value      = '';
}

function togglePw() {
  const f = document.getElementById('pwField');
  const i = document.getElementById('pwIcon');
  if (f.type==='password') { f.type='text'; i.className='fa-solid fa-eye-slash'; }
  else { f.type='password'; i.className='fa-solid fa-eye'; }
}
<?php if ($error): ?>
window.addEventListener('DOMContentLoaded',()=>showToast('<?= addslashes($error) ?>','error',4000));
<?php endif; ?>
</script>
</body>
</html>

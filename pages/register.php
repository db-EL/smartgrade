<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
if (!empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }

// Handle POST registration
$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once '../includes/functions.php';
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $firstname = sanitize($_POST['firstname'] ?? '');
        $lastname  = sanitize($_POST['lastname']  ?? '');
        $email     = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password  = $_POST['password'] ?? '';
        $confirm   = $_POST['confirm']  ?? '';
        $role      = in_array($_POST['role'] ?? '', ['student','lecturer']) ? $_POST['role'] : 'student';
        $deptId    = (int)($_POST['department_id'] ?? 0);
        $level     = (int)($_POST['level'] ?? 100);

        if (!$firstname || !$lastname)    $errors[] = 'Full name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (strlen($password) < 8)        $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm)       $errors[] = 'Passwords do not match.';
        if (!$deptId)                     $errors[] = 'Please select a department.';

        if (empty($errors)) {
            $pdo = getDB();
            $check = $pdo->prepare("SELECT id FROM users WHERE email=:email");
            $check->execute([':email' => $email]);
            if ($check->fetch()) {
                $errors[] = 'This email address is already registered.';
            } else {
                $pdo->beginTransaction();
                try {
                    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                    $stmt = $pdo->prepare("INSERT INTO users (fullname,email,password,role) VALUES (:fn,:em,:pw,:rl)");
                    $stmt->execute([':fn' => "$firstname $lastname", ':em' => $email, ':pw' => $hash, ':rl' => $role]);
                    $userId = (int)$pdo->lastInsertId();

                    if ($role === 'student') {
                        $matric = 'STU/' . date('Y') . '/' . str_pad($userId, 4, '0', STR_PAD_LEFT);
                        $pdo->prepare("INSERT INTO students (user_id,matric_number,department_id,level,entry_session) VALUES (:uid,:mat,:did,:lvl,:ses)")
                            ->execute([':uid'=>$userId,':mat'=>$matric,':did'=>$deptId,':lvl'=>$level,':ses'=>date('Y').'/'.(date('Y')+1)]);
                    }
                    $pdo->commit();
                    $_SESSION['flash_success'] = 'Account created successfully! Please sign in.';
                    header('Location: login.php');
                    exit;
                } catch (\Throwable $e) {
                    $pdo->rollBack();
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

// Load departments for select
$departments = [];
try {
    require_once '../includes/db.php';
    $departments = getDB()->query("SELECT id,name FROM departments ORDER BY name")->fetchAll();
} catch (\Throwable $e) { /* DB not yet set up — show empty list */ }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Register — SmartGrade</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous"/>
<link rel="stylesheet" href="../css/main.css"/>
<style>
.step-dot{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;transition:var(--transition-fast);flex-shrink:0;}
.step-dot.done{background:var(--primary);color:white;}
.step-dot.active{background:var(--primary-light);color:white;box-shadow:0 0 0 4px var(--accent-glow);}
.step-dot.pending{background:var(--light-bg);color:var(--muted);border:2px solid var(--border);}
.step-line{flex:1;height:2px;background:var(--border);}
.step-line.done{background:var(--primary);}
.step-panel{display:none;}
.step-panel.active{display:block;}
.strength-bar{height:4px;border-radius:2px;background:var(--light-bg);margin-top:.4rem;overflow:hidden;}
.strength-fill{height:100%;border-radius:2px;transition:width .4s ease,background .4s ease;}
.error-list{background:#ffebee;border:1px solid #ef9a9a;border-radius:var(--radius-sm);padding:.75rem 1rem;margin-bottom:1.25rem;}
.error-list li{color:#c62828;font-size:.82rem;list-style:disc;margin-left:1.2rem;}
.role-option{border:2px solid var(--border);border-radius:var(--radius);padding:.875rem;text-align:center;cursor:pointer;transition:var(--transition-fast);}
.role-option.selected{border-color:var(--primary);background:var(--light-green);}
</style>
</head>
<body>
<div class="auth-page">
  <div class="auth-left">
    <div class="auth-left-content">
      <a href="../index.php" style="display:inline-flex;align-items:center;gap:8px;color:rgba(255,255,255,.7);text-decoration:none;font-size:.875rem;margin-bottom:2rem">← Back to home</a>
      <h2>Join SmartGrade today</h2>
      <p>Create your account to access automated grading, real-time GPA tracking, and instant transcripts.</p>
      <div class="auth-feature-list">
        <div class="auth-feature"><div class="auth-feature-icon">🎯</div><div class="auth-feature-text">Automated grade assignment the moment scores are entered</div></div>
        <div class="auth-feature"><div class="auth-feature-icon">📈</div><div class="auth-feature-text">Real-time semester GPA and cumulative CGPA tracking</div></div>
        <div class="auth-feature"><div class="auth-feature-icon">📄</div><div class="auth-feature-text">Printable academic transcripts with one click</div></div>
        <div class="auth-feature"><div class="auth-feature-icon">🔒</div><div class="auth-feature-text">Secure, role-based access for all users</div></div>
      </div>
    </div>
  </div>

  <div class="auth-right" style="align-items:flex-start;padding-top:3rem;overflow-y:auto">
    <div class="auth-card" style="max-width:460px">
      <a href="../index.php" class="auth-logo">
        <div class="auth-logo-icon"><svg width="22" height="22" fill="white" viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg></div>
        <span class="auth-logo-text">Smart<span>Grade</span></span>
      </a>
      <h3>Create Account</h3>
      <p>Fill in your details to register</p>

      <?php if (!empty($errors)): ?>
        <ul class="error-list"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>

      <!-- Role Selector -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:1.5rem">
        <div class="role-option selected" id="opt-student" onclick="selectRole('student')">
          <div style="font-size:1.5rem;margin-bottom:.25rem">🎓</div>
          <div style="font-weight:600;font-size:.875rem;color:var(--primary)">Student</div>
        </div>
        <div class="role-option" id="opt-lecturer" onclick="selectRole('lecturer')">
          <div style="font-size:1.5rem;margin-bottom:.25rem">👨‍🏫</div>
          <div style="font-weight:600;font-size:.875rem;color:var(--muted)">Lecturer</div>
        </div>
      </div>

      <form method="POST" action="register.php" id="regForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"/>
        <input type="hidden" name="role" id="roleInput" value="student"/>

        <!-- Step 1 -->
        <div class="step-panel active" id="step1">
          <div class="form-row">
            <div class="form-group"><label class="form-label">First Name</label><input type="text" class="form-control" name="firstname" placeholder="Taiwo" required value="<?= htmlspecialchars($_POST['firstname']??'') ?>"/></div>
            <div class="form-group"><label class="form-label">Last Name</label><input type="text" class="form-control" name="lastname" placeholder="Abiodun" required value="<?= htmlspecialchars($_POST['lastname']??'') ?>"/></div>
          </div>
          <div class="form-group"><label class="form-label">Email Address</label><input type="email" class="form-control" name="email" placeholder="you@university.edu.ng" required value="<?= htmlspecialchars($_POST['email']??'') ?>"/></div>
          <div class="form-group"><label class="form-label">Phone Number</label><input type="tel" class="form-control" name="phone" placeholder="+234 800 000 0000" value="<?= htmlspecialchars($_POST['phone']??'') ?>"/></div>
        </div>

        <!-- Step 2 -->
        <div class="step-panel" id="step2">
          <div class="form-group">
            <label class="form-label">Department</label>
            <select class="form-control" name="department_id" required>
              <option value="">Select your department</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?= $d['id'] ?>" <?= ($_POST['department_id']??'')==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['name']) ?></option>
              <?php endforeach; ?>
              <?php if (empty($departments)): ?>
                <option value="1">Computer Science</option>
                <option value="2">Electrical Engineering</option>
                <option value="3">Mathematics</option>
                <option value="4">Physics</option>
              <?php endif; ?>
            </select>
          </div>
          <div class="form-group" id="levelGroup">
            <label class="form-label">Current Level</label>
            <select class="form-control" name="level">
              <option value="100">100 Level</option><option value="200">200 Level</option>
              <option value="300" selected>300 Level</option><option value="400">400 Level</option>
            </select>
          </div>
          <div class="form-group" id="rankGroup" style="display:none">
            <label class="form-label">Academic Rank</label>
            <select class="form-control" name="rank">
              <option>Assistant Lecturer</option><option>Lecturer II</option><option>Lecturer I</option>
              <option>Senior Lecturer</option><option>Associate Professor</option><option>Professor</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Academic Session</label>
            <select class="form-control" name="session">
              <option>2024/2025</option><option>2023/2024</option>
            </select>
          </div>
        </div>

        <!-- Step 3 -->
        <div class="step-panel" id="step3">
          <div class="form-group">
            <label class="form-label">Create Password</label>
            <input type="password" class="form-control" name="password" id="password" placeholder="Min 8 characters" oninput="checkStrength(this.value)" required/>
            <div class="strength-bar"><div class="strength-fill" id="strengthFill" style="width:0%"></div></div>
            <div class="form-hint" id="strengthText">Enter a password to check strength</div>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm Password</label>
            <input type="password" class="form-control" name="confirm" id="confirm" placeholder="Re-enter password" oninput="checkMatch()" required/>
            <div class="form-hint" id="matchText"></div>
          </div>
          <div style="background:var(--light-bg);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.875rem;font-size:.78rem;color:var(--muted)">
            By creating an account, you agree to SmartGrade's <a href="#" style="color:var(--primary)">Terms of Use</a> and <a href="#" style="color:var(--primary)">Privacy Policy</a>.
          </div>
        </div>

        <div style="display:flex;gap:.75rem;margin-top:1.25rem">
          <button type="button" class="btn btn-secondary" id="prevBtn" style="display:none" onclick="prevStep()">← Back</button>
          <button type="button" class="btn btn-primary" id="nextBtn" style="flex:1;justify-content:center" onclick="nextStep()">Continue →</button>
        </div>
      </form>

      <!-- Step Dots -->
      <div style="display:flex;align-items:center;gap:0;margin-top:1.5rem">
        <div class="step-dot active" id="dot1">1</div>
        <div class="step-line" id="line1"></div>
        <div class="step-dot pending" id="dot2">2</div>
        <div class="step-line" id="line2"></div>
        <div class="step-dot pending" id="dot3">3</div>
      </div>
      <div style="display:flex;justify-content:space-between;margin-top:.3rem;font-size:.68rem;color:var(--muted)">
        <span>Personal Info</span><span>Academic Info</span><span>Password</span>
      </div>
      <div style="text-align:center;margin-top:1.5rem;font-size:.875rem;color:var(--muted)">
        Already have an account? <a href="login.php" style="color:var(--primary);font-weight:600">Sign in</a>
      </div>
    </div>
  </div>
</div>

<div class="toast-container"></div>
<script src="../js/main.js"></script>
<script>
let currentStep = 1;
function selectRole(role) {
  document.getElementById('roleInput').value = role;
  ['student','lecturer'].forEach(r => {
    const el = document.getElementById('opt-'+r);
    el.classList.toggle('selected', r===role);
    el.querySelector('div:last-child').style.color = r===role ? 'var(--primary)' : 'var(--muted)';
  });
  document.getElementById('levelGroup').style.display = role==='student' ? '' : 'none';
  document.getElementById('rankGroup').style.display  = role==='lecturer' ? '' : 'none';
}
function goStep(n) {
  document.querySelectorAll('.step-panel').forEach(p => p.classList.remove('active'));
  document.getElementById('step'+n).classList.add('active');
  for(let i=1;i<=3;i++){
    const dot = document.getElementById('dot'+i);
    dot.className='step-dot '+(i<n?'done':i===n?'active':'pending');
    dot.textContent = i<n ? '✓' : i;
    if(i<3) document.getElementById('line'+i).className='step-line '+(i<n?'done':'');
  }
  document.getElementById('prevBtn').style.display = n>1?'':'none';
  document.getElementById('nextBtn').textContent = n===3?'Create Account ✓':'Continue →';
  currentStep = n;
}
function nextStep() {
  if(currentStep < 3) goStep(currentStep+1);
  else document.getElementById('regForm').submit();
}
function prevStep() { if(currentStep>1) goStep(currentStep-1); }
function checkStrength(val) {
  let s=0;
  if(val.length>=8)s++; if(/[A-Z]/.test(val))s++; if(/[0-9]/.test(val))s++; if(/[^A-Za-z0-9]/.test(val))s++;
  const w=['0%','25%','50%','75%','100%'],c=['','#e74c3c','#f39c12','#f39c12','#2ecc71'],t=['','Weak','Fair','Good','Strong'];
  document.getElementById('strengthFill').style.cssText=`width:${w[s]};background:${c[s]}`;
  document.getElementById('strengthText').textContent=s?'Password strength: '+t[s]:'';
}
function checkMatch() {
  const p=document.getElementById('password').value, c=document.getElementById('confirm').value, el=document.getElementById('matchText');
  if(!c){el.textContent='';return;}
  if(p===c){el.textContent='✅ Passwords match';el.style.color='var(--primary)';}
  else{el.textContent='❌ Passwords do not match';el.style.color='var(--danger)';}
}
</script>
</body>
</html>

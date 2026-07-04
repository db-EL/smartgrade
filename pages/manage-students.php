<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth('admin');
$activeMenu = 'students';
$user       = currentUser();
$pageTitle  = 'Manage Students';
$assetBase  = '../';

$flash = ''; $flashType = '';

// ── ADD STUDENT ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='add_student') {
    if (!verifyCsrf($_POST['csrf_token']??'')) {
        $flash = 'Invalid security token.'; $flashType = 'error';
    } else {
        $fn      = sanitize($_POST['fullname']??'');
        $email   = filter_var(trim($_POST['email']??''), FILTER_SANITIZE_EMAIL);
        $pw      = $_POST['password']??'';
        $deptId  = (int)($_POST['department_id']??0);
        $level   = (int)($_POST['level']??100);
        $gender  = in_array($_POST['gender']??'',['male','female','other'])?$_POST['gender']:'male';
        $session = sanitize($_POST['entry_session']??'2024/2025');
        // FIX #3: Generate matric in DE.YYYY/NNNN format
        $year    = substr($session, 0, 4);

        if (!$fn||!$email||strlen($pw)<8||!$deptId) {
            $flash = 'Please fill all required fields (password min 8 chars).'; $flashType='error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $flash = 'Please enter a valid email address.'; $flashType='error';
        } else {
            try {
                $pdo = getDB();
                // Check email unique
                if ($pdo->prepare("SELECT id FROM users WHERE email=?")->execute([$email]) &&
                    $pdo->prepare("SELECT id FROM users WHERE email=?")->execute([$email]) &&
                    $pdo->query("SELECT id FROM users WHERE email='".addslashes($email)."'")->rowCount()>0) {
                    $flash = 'This email is already registered.'; $flashType='error';
                } else {
                    $pdo->beginTransaction();
                    $hash = password_hash($pw, PASSWORD_BCRYPT, ['cost'=>12]);
                    $pdo->prepare("INSERT INTO users (fullname,email,password,role) VALUES (?,?,?,'student')")
                        ->execute([$fn,$email,$hash]);
                    $userId = (int)$pdo->lastInsertId();

                    // FIX #3: Generate DE.YYYY/NNNN matric number
                    $lastId = $pdo->query("SELECT MAX(id) FROM students")->fetchColumn() ?: 0;
                    $seqNum = str_pad($lastId + 1 + 6000, 4, '0', STR_PAD_LEFT);
                    $matric = "DE.$year/$seqNum";

                    $pdo->prepare("INSERT INTO students (user_id,matric_number,department_id,level,entry_session,gender) VALUES (?,?,?,?,?,?)")
                        ->execute([$userId,$matric,$deptId,$level,$session,$gender]);
                    $pdo->commit();
                    logAudit($user['id'],'ADD STUDENT','students',$userId);
                    $flash = "Student added! Matric: <strong>$matric</strong>"; $flashType='success';
                }
            } catch(\Throwable $e) {
                if(isset($pdo)) $pdo->rollBack();
                if(str_contains($e->getMessage(),'Duplicate'))
                    $flash = 'Email or matric number already exists.';
                else $flash = 'Error: '.$e->getMessage();
                $flashType='error';
            }
        }
    }
}

// ── DELETE STUDENT ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete_student') {
    if (verifyCsrf($_POST['csrf_token']??'')) {
        $sid = (int)($_POST['student_id']??0);
        try {
            $pdo=getDB();
            $row=$pdo->prepare("SELECT user_id FROM students WHERE id=?");
            $row->execute([$sid]); $r=$row->fetch();
            if ($r) {
                $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$r['user_id']]);
                logAudit($user['id'],'DELETE STUDENT','students',$sid);
                $flash='Student deleted successfully.'; $flashType='success';
            }
        } catch(\Throwable $e) { $flash='Cannot delete: student has existing results.'; $flashType='error'; }
    }
}

// ── LOAD DATA ─────────────────────────────────────────────────
try {
    $pdo   = getDB();
    $depts = $pdo->query("SELECT id,name,code,faculty FROM departments ORDER BY faculty,name")->fetchAll();

    $search  = sanitize($_GET['q']??'');
    $deptFil = (int)($_GET['dept']??0);
    $levFil  = (int)($_GET['level']??0);

    $where = ['1=1']; $params = [];
    if ($search)  { $where[]="(u.fullname LIKE ? OR s.matric_number LIKE ? OR u.email LIKE ?)"; $like="%$search%"; $params=[$like,$like,$like]; }
    if ($deptFil) { $where[]="s.department_id=?"; $params[]=$deptFil; }
    if ($levFil)  { $where[]="s.level=?"; $params[]=$levFil; }

    $stmt = $pdo->prepare("
        SELECT s.id,s.matric_number,s.level,s.gender,s.entry_session,
               u.fullname,u.email,u.is_active,u.created_at,
               d.name as dept_name,d.code as dept_code,d.faculty,
               COALESCE(g.cgpa,0) as cgpa, COALESCE(g.classification,'N/A') as classification
        FROM students s
        JOIN users u ON s.user_id=u.id
        JOIN departments d ON s.department_id=d.id
        LEFT JOIN gpa_records g ON g.student_id=s.id
        WHERE ".implode(' AND ',$where)."
        ORDER BY s.id DESC LIMIT 50");
    $stmt->execute($params);
    $students = $stmt->fetchAll();
    $totalCount = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
} catch(\Throwable $e) {
    $students=[]; $totalCount=0;
    $depts=[['id'=>1,'name'=>'Computer Engineering','code'=>'CPE','faculty'=>'Faculty of Engineering & Technology']];
}
$gradeCls=['A'=>'grade-a','B'=>'grade-b','C'=>'grade-c','D'=>'grade-d','E'=>'grade-d','F'=>'grade-f'];
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="dashboard-layout" id="dashLayout">
<?php include '../includes/sidebar.php'; ?>
<main class="dashboard-main">
  <div class="dashboard-topbar">
    <div style="display:flex;align-items:center;gap:.875rem">
      <button class="topbar-btn" onclick="toggleSidebar()" aria-label="Toggle sidebar"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title"><i class="fa-solid fa-users" style="color:var(--primary);margin-right:.4rem"></i>Manage Students</div>
    </div>
    <div class="topbar-right">
      <button onclick="openModal('addStudentModal')" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-user-plus"></i> Add Student
      </button>
    </div>
  </div>

  <div class="dashboard-content">
    <?php if ($flash): ?>
      <div class="flash-<?= $flashType ?>"><i class="fa-solid fa-<?= $flashType==='success'?'circle-check':'circle-xmark' ?>"></i> <?= $flash ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stat-cards-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:1.25rem">
      <div class="stat-card-dash reveal"><div class="stat-card-header"><div class="stat-card-icon green"><i class="fa-solid fa-users"></i></div></div><div class="stat-card-value" data-target="<?= $totalCount ?>">0</div><div class="stat-card-label">Total Students</div></div>
      <div class="stat-card-dash reveal reveal-delay-1"><div class="stat-card-header"><div class="stat-card-icon blue"><i class="fa-solid fa-building-columns"></i></div></div><div class="stat-card-value"><?= count(array_unique(array_column($students,'dept_code'))) ?: '—' ?></div><div class="stat-card-label">Departments</div></div>
      <div class="stat-card-dash reveal reveal-delay-2"><div class="stat-card-header"><div class="stat-card-icon orange"><i class="fa-solid fa-chart-line"></i></div></div><div class="stat-card-value"><?= $students ? number_format(array_sum(array_column($students,'cgpa'))/max(count($students),1),2) : '—' ?></div><div class="stat-card-label">Avg CGPA</div></div>
      <div class="stat-card-dash reveal reveal-delay-3"><div class="stat-card-header"><div class="stat-card-icon purple"><i class="fa-solid fa-id-card"></i></div></div><div class="stat-card-value"><?= count(array_filter($students,fn($s)=>$s['is_active'])) ?></div><div class="stat-card-label">Active</div></div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" class="filter-bar reveal">
      <div class="filter-group" style="flex:2;min-width:180px">
        <label class="filter-label"><i class="fa-solid fa-magnifying-glass"></i> Search</label>
        <input type="text" class="form-control" name="q" placeholder="Name, matric or email…" value="<?= htmlspecialchars($search) ?>" style="font-size:.84rem;padding:.45rem .875rem">
      </div>
      <div class="filter-group">
        <label class="filter-label">Department</label>
        <select class="filter-select" name="dept">
          <option value="">All Departments</option>
          <?php foreach($depts as $d): ?>
            <option value="<?= $d['id'] ?>" <?= $deptFil==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-group">
        <label class="filter-label">Level</label>
        <select class="filter-select" name="level">
          <option value="">All Levels</option>
          <?php foreach([100,200,300,400,500] as $l): ?>
            <option value="<?= $l ?>" <?= $levFil==$l?'selected':'' ?>><?= $l ?>L</option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
      <a href="manage-students.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-rotate-left"></i> Reset</a>
    </form>

    <!-- Table -->
    <div style="background:white;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden" class="reveal">
      <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem">
        <span style="font-family:'Poppins',sans-serif;font-size:.95rem;font-weight:600">
          Students
          <span style="background:var(--light-green);color:var(--primary);border:1px solid var(--border);border-radius:50px;padding:2px 10px;font-size:.75rem;font-weight:600;margin-left:.5rem"><?= count($students) ?> shown</span>
        </span>
        <button onclick="exportTableCSV('studentsTable','students.csv')" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-file-csv"></i> Export CSV
        </button>
      </div>
      <div style="overflow-x:auto;-webkit-overflow-scrolling:touch">
        <table class="data-table" id="studentsTable">
          <thead>
            <tr>
              <th><i class="fa-solid fa-user fa-fw"></i> Student</th>
              <th>Matric No.</th>
              <th>Department</th>
              <th style="text-align:center">Level</th>
              <th>Email</th>
              <th style="text-align:center">CGPA</th>
              <th style="text-align:center">Status</th>
              <th style="text-align:center">Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($students)): ?>
            <tr><td colspan="8" style="text-align:center;padding:3rem;color:var(--muted)">
              <i class="fa-solid fa-users-slash" style="font-size:2rem;display:block;margin-bottom:.75rem"></i>
              No students found. <a href="?">Clear filters</a> or <button class="btn btn-primary btn-sm" onclick="openModal('addStudentModal')" style="margin-left:.5rem"><i class="fa-solid fa-plus"></i> Add Student</button>
            </td></tr>
          <?php else: foreach($students as $s):
            $cgpa = (float)$s['cgpa'];
            $cgpaColor = $cgpa>=4.5?'var(--primary)':($cgpa>=3.5?'#1565c0':($cgpa>=2.4?'#e65100':'var(--danger)'));
          ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:.65rem">
                  <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-light));display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:700;color:white;flex-shrink:0">
                    <?= strtoupper(substr($s['fullname'],0,1).(strpos($s['fullname'],' ')!==false?substr($s['fullname'],strpos($s['fullname'],' ')+1,1):'')) ?>
                  </div>
                  <div>
                    <div style="font-weight:600;font-size:.84rem"><?= htmlspecialchars($s['fullname']) ?></div>
                    <div style="font-size:.7rem;color:var(--muted)"><?= htmlspecialchars($s['entry_session']) ?></div>
                  </div>
                </div>
              </td>
              <td style="font-family:'Poppins',sans-serif;font-weight:700;font-size:.82rem;color:var(--primary)"><?= htmlspecialchars($s['matric_number']) ?></td>
              <td>
                <div style="font-size:.82rem;font-weight:500"><?= htmlspecialchars($s['dept_name']) ?></div>
                <div style="font-size:.7rem;color:var(--muted)"><?= htmlspecialchars($s['faculty']) ?></div>
              </td>
              <td style="text-align:center">
                <span style="background:var(--light-green);color:var(--primary);border-radius:50px;padding:3px 10px;font-size:.75rem;font-weight:600"><?= $s['level'] ?>L</span>
              </td>
              <td style="font-size:.8rem;color:var(--muted)"><?= htmlspecialchars($s['email']) ?></td>
              <td style="text-align:center;font-weight:800;color:<?= $cgpaColor ?>;font-size:.9rem"><?= $cgpa>0?number_format($cgpa,2):'—' ?></td>
              <td style="text-align:center">
                <span class="status-badge <?= $s['is_active']?'status-active':'status-inactive' ?>">
                  <i class="fa-solid fa-circle" style="font-size:.45rem;vertical-align:middle;margin-right:3px"></i>
                  <?= $s['is_active']?'Active':'Inactive' ?>
                </span>
              </td>
              <td style="text-align:center">
                <div style="display:flex;gap:.3rem;justify-content:center">
                  <button class="action-btn" title="View results" onclick="showToast('Viewing <?= addslashes(explode(' ',$s['fullname'])[0]) ?>\'s results','info',2000)">
                    <i class="fa-solid fa-eye"></i>
                  </button>
                  <button class="action-btn" title="Edit student" onclick="showToast('Edit mode coming soon','info',2000)">
                    <i class="fa-solid fa-pen-to-square"></i>
                  </button>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($s['fullname'])) ?>? This will remove all their results too.')">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete_student">
                    <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                    <button type="submit" class="action-btn" style="color:var(--danger)" title="Delete student">
                      <i class="fa-solid fa-trash"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>
</div>

<!-- ADD STUDENT MODAL -->
<div class="modal-overlay" id="addStudentModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fa-solid fa-user-plus" style="color:var(--primary);margin-right:.5rem"></i>Add New Student</div>
      <button class="modal-close" onclick="closeModal('addStudentModal')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div style="background:var(--light-green);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.82rem;color:var(--primary)">
      <i class="fa-solid fa-id-card" style="margin-right:5px"></i>
      Matric number will be auto-generated in format: <strong>DE.YYYY/NNNN</strong>
    </div>
    <form method="POST" data-validate>
      <?= csrfField() ?>
      <input type="hidden" name="action" value="add_student">
      <div class="form-row">
        <div class="form-group"><label class="form-label">Full Name <span style="color:var(--danger)">*</span></label><input type="text" class="form-control" name="fullname" placeholder="Surname Firstname Othername" required></div>
        <div class="form-group"><label class="form-label">Gender <span style="color:var(--danger)">*</span></label>
          <select class="form-control" name="gender"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Email Address <span style="color:var(--danger)">*</span></label><input type="email" class="form-control" name="email" placeholder="student@university.edu.ng" required></div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Department <span style="color:var(--danger)">*</span></label>
          <select class="form-control" name="department_id" required>
            <option value="">Select Department</option>
            <?php
            $currentFaculty='';
            foreach($depts as $d):
              if($d['faculty']!==$currentFaculty): $currentFaculty=$d['faculty']; ?>
              <optgroup label="<?= htmlspecialchars($d['faculty']) ?>">
            <?php endif; ?>
            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['code'].' – '.$d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Level</label>
          <select class="form-control" name="level">
            <?php foreach([100,200,300,400,500] as $l): ?><option value="<?= $l ?>"><?= $l ?> Level</option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Entry Session <span style="color:var(--danger)">*</span></label>
          <select class="form-control" name="entry_session">
            <option>2024/2025</option><option>2023/2024</option><option>2022/2023</option><option>2021/2022</option>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Password <span style="color:var(--danger)">*</span></label>
          <input type="password" class="form-control" name="password" placeholder="Min 8 characters" required minlength="8">
        </div>
      </div>
      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" class="btn btn-primary" style="flex:1;justify-content:center"><i class="fa-solid fa-user-plus"></i> Add Student</button>
        <button type="button" class="btn btn-secondary" onclick="closeModal('addStudentModal')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<div class="toast-container"></div>
<style>
.action-btn{background:none;border:1px solid var(--border);border-radius:var(--radius-sm);padding:5px 8px;cursor:pointer;font-size:.8rem;color:var(--muted);transition:var(--transition-fast);min-width:30px;min-height:30px}
.action-btn:hover{background:var(--primary);color:white;border-color:var(--primary)}
.action-btn[style*="danger"]:hover{background:var(--danger);border-color:var(--danger);color:white}
</style>
<script src="../js/main.js"></script>
<?php if($flashType==='success'): ?>
<script>window.addEventListener('DOMContentLoaded',()=>showToast('<?= addslashes(strip_tags($flash)) ?>','success'));</script>
<?php endif; ?>
</body>
</html>

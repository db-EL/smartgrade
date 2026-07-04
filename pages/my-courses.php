<?php
// ============================================================
// FILE: pages/my-courses.php — FIX #2: Lecturers add own courses
// ============================================================
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth('lecturer');
$activeMenu = 'mycourses';
$user = currentUser();
$pageTitle = 'My Courses';
$assetBase = '../';

$flash = ''; $flashType = '';

// Handle Add Course (FIX #2)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_course') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $flash = 'Invalid security token.'; $flashType = 'error';
    } else {
        $code    = strtoupper(trim($_POST['course_code'] ?? ''));
        $name    = sanitize($_POST['course_name'] ?? '');
        $units   = (int)($_POST['credit_units'] ?? 3);
        $level   = (int)($_POST['level'] ?? 100);
        $sem     = in_array($_POST['semester']??'',['first','second']) ? $_POST['semester'] : 'first';
        $sesId   = (int)($_POST['session_id'] ?? 0);
        $deptId  = (int)($_POST['department_id'] ?? 0);

        if (!$code || !$name || !$sesId || !$deptId) {
            $flash = 'Please fill all required fields.'; $flashType = 'error';
        } else {
            try {
                $pdo = getDB();
                $stmt = $pdo->prepare("INSERT INTO courses (course_code,course_name,credit_units,department_id,lecturer_id,level,semester,session_id) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$code,$name,$units,$deptId,$user['id'],$level,$sem,$sesId]);
                logAudit($user['id'],'ADD COURSE','courses',(int)$pdo->lastInsertId());
                $flash = "Course $code added successfully!"; $flashType = 'success';
            } catch(\Throwable $e) {
                if (str_contains($e->getMessage(),'Duplicate')) {
                    $flash = "Course code $code already exists for this session."; $flashType = 'error';
                } else {
                    $flash = 'Error: ' . $e->getMessage(); $flashType = 'error';
                }
            }
        }
    }
}

// Handle Delete Course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_course') {
    $cid = (int)($_POST['course_id'] ?? 0);
    try {
        $pdo = getDB();
        $pdo->prepare("DELETE FROM courses WHERE id=? AND lecturer_id=?")->execute([$cid,$user['id']]);
        $flash = 'Course removed.'; $flashType = 'success';
    } catch(\Throwable $e) {
        $flash = 'Cannot delete: course has existing results.'; $flashType = 'error';
    }
}

try {
    $pdo      = getDB();
    $sessions = $pdo->query("SELECT * FROM academic_sessions ORDER BY id DESC")->fetchAll();
    $depts    = $pdo->query("SELECT id, name, code FROM departments ORDER BY name")->fetchAll();
    $courses  = $pdo->prepare("
        SELECT c.*, d.name as dept_name, d.code as dept_code, a.session_name,
               (SELECT COUNT(*) FROM results r WHERE r.course_id=c.id) as result_count
        FROM courses c
        JOIN departments d ON c.department_id=d.id
        JOIN academic_sessions a ON c.session_id=a.id
        WHERE c.lecturer_id=?
        ORDER BY a.id DESC, c.level, c.course_code");
    $courses->execute([$user['id']]);
    $courses = $courses->fetchAll();
    $currentSession = $pdo->query("SELECT id,session_name FROM academic_sessions WHERE is_current=1 LIMIT 1")->fetch();
} catch(\Throwable $e) {
    $sessions=[]; $depts=[]; $courses=[];
    $currentSession=['id'=>3,'session_name'=>'2024/2025'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?>
<style>
.course-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:1.25rem}
.course-card{background:white;border:1px solid var(--border);border-radius:var(--radius-lg);padding:1.5rem;transition:var(--transition);position:relative;overflow:hidden}
.course-card::before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,var(--primary),var(--primary-light));transform:scaleX(0);transform-origin:left;transition:var(--transition)}
.course-card:hover{transform:translateY(-4px);box-shadow:var(--card-shadow-hover);border-color:var(--border-strong)}
.course-card:hover::before{transform:scaleX(1)}
.course-card-code{font-family:'Poppins',sans-serif;font-size:1.05rem;font-weight:800;color:var(--primary);margin-bottom:.25rem}
.course-card-name{font-size:.875rem;color:var(--body-text);font-weight:500;margin-bottom:.875rem;line-height:1.4}
.course-tags{display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem}
.ctag{font-size:.7rem;padding:3px 8px;border-radius:50px;font-weight:600}
.ctag-unit{background:var(--light-green);color:var(--primary)}
.ctag-level{background:#e3f2fd;color:#1565c0}
.ctag-sem{background:#f3e5f5;color:#7b1fa2}
.ctag-res{background:#fff3e0;color:#e65100}
.course-card-actions{display:flex;gap:.5rem}
</style>
</head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="dashboard-layout" id="dashLayout">
<?php include '../includes/sidebar.php'; ?>
<main class="dashboard-main">
  <div class="dashboard-topbar">
    <div style="display:flex;align-items:center;gap:.875rem">
      <button class="topbar-btn" onclick="toggleSidebar()" aria-label="Toggle sidebar"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title"><i class="fa-solid fa-book-open" style="color:var(--primary);margin-right:.4rem"></i>My Courses</div>
    </div>
    <div class="topbar-right">
      <button onclick="openModal('addCourseModal')" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus"></i> Add New Course
      </button>
    </div>
  </div>

  <div class="dashboard-content">
    <?php if ($flash): ?>
      <div class="flash-<?= $flashType ?>" style="margin-bottom:1.25rem">
        <i class="fa-solid fa-<?= $flashType==='success'?'circle-check':'circle-xmark' ?>"></i>
        <?= htmlspecialchars($flash) ?>
      </div>
    <?php endif; ?>

    <!-- Stats row -->
    <div class="stat-cards-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem">
      <div class="stat-card-dash reveal">
        <div class="stat-card-header"><div class="stat-card-icon blue"><i class="fa-solid fa-book-open"></i></div></div>
        <div class="stat-card-value"><?= count($courses) ?></div>
        <div class="stat-card-label">Total My Courses</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-1">
        <div class="stat-card-header"><div class="stat-card-icon green"><i class="fa-solid fa-file-lines"></i></div></div>
        <div class="stat-card-value"><?= array_sum(array_column($courses,'result_count')) ?></div>
        <div class="stat-card-label">Results Submitted</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-2">
        <div class="stat-card-header"><div class="stat-card-icon orange"><i class="fa-solid fa-hourglass-half"></i></div></div>
        <div class="stat-card-value"><?= count(array_filter($courses, fn($c)=>$c['result_count']==0)) ?></div>
        <div class="stat-card-label">Pending Submission</div>
      </div>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:.75rem">
      <h3 style="font-size:1rem;font-weight:600"><i class="fa-solid fa-list" style="color:var(--primary);margin-right:.4rem"></i>All My Courses</h3>
      <button onclick="openModal('addCourseModal')" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-circle-plus"></i> Add Course
      </button>
    </div>

    <?php if (empty($courses)): ?>
      <div style="text-align:center;padding:4rem 2rem;background:white;border-radius:var(--radius-lg);border:1px solid var(--border)">
        <i class="fa-solid fa-book-open" style="font-size:3rem;color:var(--border-strong);margin-bottom:1rem;display:block"></i>
        <h3 style="font-size:1.1rem;margin-bottom:.5rem">No courses yet</h3>
        <p style="color:var(--muted);margin-bottom:1.5rem">You haven't added any courses for this session.</p>
        <button onclick="openModal('addCourseModal')" class="btn btn-primary">
          <i class="fa-solid fa-plus"></i> Add Your First Course
        </button>
      </div>
    <?php else: ?>
      <div class="course-grid">
        <?php foreach($courses as $i => $c): ?>
        <div class="course-card reveal reveal-delay-<?= min($i%4+1,4) ?>">
          <div class="course-card-code"><?= htmlspecialchars($c['course_code']) ?></div>
          <div class="course-card-name"><?= htmlspecialchars($c['course_name']) ?></div>
          <div class="course-tags">
            <span class="ctag ctag-unit"><i class="fa-solid fa-hashtag"></i> <?= $c['credit_units'] ?> Units</span>
            <span class="ctag ctag-level"><i class="fa-solid fa-layer-group"></i> <?= $c['level'] ?>L</span>
            <span class="ctag ctag-sem"><?= ucfirst($c['semester']) ?> Sem</span>
            <span class="ctag ctag-res"><i class="fa-solid fa-file-lines"></i> <?= $c['result_count'] ?> results</span>
          </div>
          <div style="font-size:.78rem;color:var(--muted);margin-bottom:1rem">
            <i class="fa-solid fa-building-columns" style="margin-right:4px"></i><?= htmlspecialchars($c['dept_name']) ?>
            &nbsp;·&nbsp;
            <i class="fa-regular fa-calendar" style="margin-right:4px"></i><?= htmlspecialchars($c['session_name']) ?>
          </div>
          <div class="course-card-actions">
            <a href="enter-scores.php?course_id=<?= $c['id'] ?>" class="btn btn-primary btn-sm" style="flex:1;justify-content:center">
              <i class="fa-solid fa-pen-to-square"></i> Enter Scores
            </a>
            <?php if ($c['result_count'] == 0): ?>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete <?= htmlspecialchars($c['course_code']) ?>?')">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="delete_course">
              <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Delete course">
                <i class="fa-solid fa-trash"></i>
              </button>
            </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>
</div>

<!-- ADD COURSE MODAL -->
<div class="modal-overlay" id="addCourseModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fa-solid fa-book-medical" style="color:var(--primary);margin-right:.5rem"></i>Add New Course</div>
      <button class="modal-close" onclick="closeModal('addCourseModal')" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST" data-validate>
      <?= csrfField() ?>
      <input type="hidden" name="action" value="add_course">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Course Code <span style="color:var(--danger)">*</span></label>
          <input type="text" class="form-control" name="course_code" placeholder="e.g. CPE 401" required maxlength="15"
                 style="text-transform:uppercase">
        </div>
        <div class="form-group">
          <label class="form-label">Credit Units <span style="color:var(--danger)">*</span></label>
          <select class="form-control" name="credit_units" required>
            <option value="1">1 Unit</option><option value="2">2 Units</option>
            <option value="3" selected>3 Units</option><option value="4">4 Units</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Course Title <span style="color:var(--danger)">*</span></label>
        <input type="text" class="form-control" name="course_name" placeholder="e.g. Advanced Microprocessors" required maxlength="200">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Department <span style="color:var(--danger)">*</span></label>
          <select class="form-control" name="department_id" required>
            <option value="">Select department</option>
            <?php foreach($depts as $d): ?>
              <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['code'].' — '.$d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Level <span style="color:var(--danger)">*</span></label>
          <select class="form-control" name="level" required>
            <option value="100">100 Level</option><option value="200">200 Level</option>
            <option value="300" selected>300 Level</option><option value="400">400 Level</option>
            <option value="500">500 Level</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Semester <span style="color:var(--danger)">*</span></label>
          <select class="form-control" name="semester" required>
            <option value="first">First Semester</option>
            <option value="second">Second Semester</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Session <span style="color:var(--danger)">*</span></label>
          <select class="form-control" name="session_id" required>
            <?php foreach($sessions as $s): ?>
              <option value="<?= $s['id'] ?>" <?= $s['is_current']?'selected':'' ?>>
                <?= htmlspecialchars($s['session_name']) ?>
              </option>
            <?php endforeach; ?>
            <?php if(empty($sessions)): ?>
              <option value="3">2024/2025</option>
            <?php endif; ?>
          </select>
        </div>
      </div>
      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" class="btn btn-primary" style="flex:1;justify-content:center">
          <i class="fa-solid fa-plus"></i> Add Course
        </button>
        <button type="button" class="btn btn-secondary" onclick="closeModal('addCourseModal')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<div class="toast-container"></div>
<script src="../js/main.js"></script>
<?php if ($flash && $flashType==='success'): ?>
<script>window.addEventListener('DOMContentLoaded',()=>showToast('<?= addslashes($flash) ?>','success'));</script>
<?php endif; ?>
</body>
</html>

<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth('lecturer');
$activeMenu = 'dashboard';
$user       = currentUser();
$pageTitle  = 'Lecturer Dashboard';
$assetBase  = '../';

try {
    $pdo = getDB();
    $session = $pdo->query("SELECT id,session_name FROM academic_sessions WHERE is_current=1 LIMIT 1")->fetch();
    $sesId   = $session ? (int)$session['id'] : 3;
    $sesName = $session ? $session['session_name'] : '2024/2025';

    $courses = $pdo->prepare("
        SELECT c.*, d.name as dept_name, d.code as dept_code,
               (SELECT COUNT(*) FROM results r WHERE r.course_id=c.id) as result_count,
               (SELECT COUNT(DISTINCT s.id) FROM students s WHERE s.department_id=c.department_id AND s.level=c.level) as student_count
        FROM courses c
        JOIN departments d ON c.department_id=d.id
        WHERE c.lecturer_id=? AND c.session_id=? AND c.is_active=1
        ORDER BY c.level, c.semester, c.course_code");
    $courses->execute([$user['id'], $sesId]);
    $courses = $courses->fetchAll();

    $totalStudents = array_sum(array_column($courses,'student_count'));
    $submitted     = array_filter($courses, fn($c)=>$c['result_count']>0);
    $pending       = array_filter($courses, fn($c)=>$c['result_count']==0);

    // My recent submissions
    $recentSubs = $pdo->prepare("
        SELECT c.course_code, u.fullname as student, r.total_score, r.grade, r.updated_at
        FROM results r JOIN courses c ON r.course_id=c.id
        JOIN students s ON r.student_id=s.id JOIN users u ON s.user_id=u.id
        WHERE c.lecturer_id=? ORDER BY r.updated_at DESC LIMIT 6");
    $recentSubs->execute([$user['id']]);
    $recentSubs = $recentSubs->fetchAll();

} catch(\Throwable $e) {
    $sesName='2024/2025'; $courses=[]; $totalStudents=0; $submitted=[]; $pending=[];
    $recentSubs=[];
}

// Demo data
if (empty($courses)) {
    $courses = [
        ['id'=>1,'course_code'=>'CPE 301','course_name'=>'Digital Electronics','credit_units'=>3,'level'=>300,'semester'=>'first','dept_name'=>'Computer Engineering','dept_code'=>'CPE','result_count'=>24,'student_count'=>42],
        ['id'=>2,'course_code'=>'CPE 303','course_name'=>'Microprocessors & Microcontrollers','credit_units'=>3,'level'=>300,'semester'=>'first','dept_name'=>'Computer Engineering','dept_code'=>'CPE','result_count'=>0,'student_count'=>42],
        ['id'=>3,'course_code'=>'CPE 307','course_name'=>'Embedded Systems Design','credit_units'=>3,'level'=>300,'semester'=>'first','dept_name'=>'Computer Engineering','dept_code'=>'CPE','result_count'=>0,'student_count'=>42],
        ['id'=>4,'course_code'=>'CPE 308','course_name'=>'VLSI Design','credit_units'=>2,'level'=>300,'semester'=>'second','dept_name'=>'Computer Engineering','dept_code'=>'CPE','result_count'=>0,'student_count'=>38],
    ];
    $totalStudents=42; $submitted=array_filter($courses,fn($c)=>$c['result_count']>0);
    $pending=array_filter($courses,fn($c)=>$c['result_count']==0);
}
$gradeCls=['A'=>'grade-a','B'=>'grade-b','C'=>'grade-c','D'=>'grade-d','E'=>'grade-d','F'=>'grade-f'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include '../includes/head.php'; ?>
<style>
/* Base overrides to handle fluid grid distribution */
.stat-cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1.25rem;
  width: 100%;
}

/* Fluid structure containers for layout wrappers */
.dashboard-bottom-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.table-responsive-scroll {
  width: 100%;
  overflow-x: auto;
  overflow-y: hidden;
  -webkit-overflow-scrolling: touch;
}

.table-responsive-scroll .data-table {
  width: 100%;
  min-width: 400px; /* Safeguards clear structural rendering when space drops */
}

/* Mobile responsive layout structural rules */
@media (max-width: 992px) {
  .dashboard-topbar {
    flex-wrap: wrap;
    gap: 0.75rem;
    padding: 1rem !important;
    height: auto !important;
  }
  .dashboard-bottom-grid {
    grid-template-columns: 1fr; /* Safely collapse double layout block rows to single columns */
  }
}

@media (max-width: 600px) {
  .dashboard-content {
    padding: 0.75rem !important;
  }
  .topbar-right {
    width: 100%;
    display: flex;
    gap: 0.5rem;
  }
  .topbar-right .btn {
    flex: 1;
    justify-content: center;
    font-size: 0.75rem;
    padding: 0.5rem;
  }
}
</style>
</head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="dashboard-layout" id="dashLayout">
<?php include '../includes/sidebar.php'; ?>
<main class="dashboard-main">
  <div class="dashboard-topbar">
    <div style="display:flex;align-items:center;gap:.875rem">
      <button class="topbar-btn" onclick="toggleSidebar()" aria-label="Toggle sidebar">
        <i class="fa-solid fa-bars"></i>
      </button>
      <div>
        <div class="topbar-title"><i class="fa-solid fa-chalkboard-user" style="color:var(--primary);margin-right:.4rem"></i>Lecturer Dashboard</div>
        <div style="font-size:.72rem;color:var(--muted)"><?= htmlspecialchars($sesName) ?> Academic Session</div>
      </div>
    </div>
    <div class="topbar-right">
      <a href="my-courses.php" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-book-open"></i> My Courses
      </a>
      <a href="enter-scores.php" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-pen-to-square"></i> Enter Scores
      </a>
    </div>
  </div>

  <div class="dashboard-content">
    <!-- Welcome -->
    <div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary));border-radius:var(--radius-lg);padding:1.5rem 1.75rem;color:white;margin-bottom:1.25rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem" class="reveal">
      <div style="display:flex;align-items:center;gap:1rem">
        <div style="width:52px;height:52px;background:rgba(255,255,255,.15);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0">
          <i class="fa-solid fa-chalkboard-user"></i>
        </div>
        <div>
          <h2 style="font-size:1.1rem;font-weight:700;color:white;margin-bottom:.2rem">
            Welcome, <?= htmlspecialchars(explode(' ',$user['fullname'])[0]) ?>!
          </h2>
          <p style="font-size:.82rem;color:rgba(255,255,255,.75)">
            You have <strong><?= count($pending) ?></strong> course(s) with pending score submissions.
          </p>
        </div>
      </div>
      <a href="my-courses.php" class="btn btn-sm" style="background:rgba(255,255,255,.15);color:white;border:1px solid rgba(255,255,255,.3)">
        <i class="fa-solid fa-circle-plus"></i> Add New Course
      </a>
    </div>

    <!-- Stat Cards -->
    <div class="stat-cards-grid">
      <div class="stat-card-dash reveal">
        <div class="stat-card-header"><div class="stat-card-icon blue"><i class="fa-solid fa-book-open"></i></div><div class="stat-card-trend">This semester</div></div>
        <div class="stat-card-value"><?= count($courses) ?></div>
        <div class="stat-card-label">My Courses</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-1">
        <div class="stat-card-header"><div class="stat-card-icon green"><i class="fa-solid fa-users"></i></div></div>
        <div class="stat-card-value" data-target="<?= $totalStudents ?>">0</div>
        <div class="stat-card-label">Total Students</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-2">
        <div class="stat-card-header"><div class="stat-card-icon orange"><i class="fa-solid fa-circle-check"></i></div></div>
        <div class="stat-card-value"><?= count($submitted) ?></div>
        <div class="stat-card-label">Results Submitted</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-3">
        <div class="stat-card-header"><div class="stat-card-icon purple"><i class="fa-solid fa-hourglass-half"></i></div></div>
        <div class="stat-card-value"><?= count($pending) ?></div>
        <div class="stat-card-label">Pending Submission</div>
      </div>
    </div>

    <!-- Courses Grid -->
    <div style="margin-bottom:1.5rem">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:.75rem">
        <h3 style="font-size:.95rem;font-weight:600">
          <i class="fa-solid fa-book-open" style="color:var(--primary);margin-right:.4rem"></i>
          My Courses — <?= htmlspecialchars($sesName) ?>
        </h3>
        <a href="my-courses.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-circle-plus"></i> Add Course</a>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,260px),1fr));gap:1rem">
        <?php foreach($courses as $i=>$c):
          $done = $c['result_count'] > 0;
          $pct  = $c['student_count']>0 ? round($c['result_count']/$c['student_count']*100) : 0;
        ?>
        <div class="dashboard-card reveal reveal-delay-<?= min($i%4+1,4) ?>" style="position:relative; transition:var(--transition)">
          <div style="position:absolute;top:0;left:0;right:0;height:3px;background:<?= $done?'linear-gradient(90deg,var(--primary),var(--primary-light))':'var(--border)' ?>;border-radius:var(--radius-lg) var(--radius-lg) 0 0"></div>
          <div class="card-body" style="padding:1.25rem">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:.75rem">
              <div>
                <div style="font-family:'Poppins',sans-serif;font-size:1rem;font-weight:700;color:var(--primary)"><?= htmlspecialchars($c['course_code']) ?></div>
                <div style="font-size:.8rem;color:var(--body-text);font-weight:500;margin-top:2px;line-height:1.35"><?= htmlspecialchars($c['course_name']) ?></div>
              </div>
              <span class="status-badge <?= $done?'status-active':'status-pending' ?>" style="flex-shrink:0;margin-left:.5rem">
                <?= $done?'<i class="fa-solid fa-check"></i> Done':'<i class="fa-solid fa-clock"></i> Pending' ?>
              </span>
            </div>
            <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.875rem">
              <span style="font-size:.7rem;padding:2px 8px;border-radius:50px;font-weight:600;background:var(--light-green);color:var(--primary)"><i class="fa-solid fa-hashtag"></i> <?= $c['credit_units'] ?>u</span>
              <span style="font-size:.7rem;padding:2px 8px;border-radius:50px;font-weight:600;background:#e3f2fd;color:#1565c0"><i class="fa-solid fa-layer-group"></i> <?= $c['level'] ?>L</span>
              <span style="font-size:.7rem;padding:2px 8px;border-radius:50px;font-weight:600;background:#f3e5f5;color:#7b1fa2"><?= ucfirst($c['semester']) ?></span>
            </div>
            <!-- Progress bar -->
            <div style="margin-bottom:.875rem">
              <div style="display:flex;justify-content:space-between;font-size:.72rem;color:var(--muted);margin-bottom:3px">
                <span><?= $c['result_count'] ?> / <?= $c['student_count'] ?> students scored</span>
                <span><?= $pct ?>%</span>
              </div>
              <div style="height:5px;background:var(--light-green);border-radius:3px;overflow:hidden">
                <div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,var(--primary),var(--primary-light));border-radius:3px;transition:width 1s ease"></div>
              </div>
            </div>
            <a href="enter-scores.php?course_id=<?= $c['id'] ?>" class="btn btn-primary btn-sm" style="width:100%;justify-content:center">
              <i class="fa-solid fa-<?= $done?'pen':'plus' ?>-<?= $done?'to-square':'circle' ?>"></i>
              <?= $done?'Edit Scores':'Enter Scores' ?>
            </a>
          </div>
        </div>
        <?php endforeach; ?>

        <!-- Add Course card -->
        <a href="my-courses.php" style="border:2px dashed var(--border);border-radius:var(--radius-lg);padding:1.5rem;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.75rem;color:var(--muted);text-decoration:none;transition:var(--transition-fast);min-height:180px" class="reveal" onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)';this.style.background='var(--light-green)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--muted)';this.style.background='transparent'">
          <i class="fa-solid fa-circle-plus" style="font-size:2rem"></i>
          <span style="font-size:.875rem;font-weight:600">Add New Course</span>
        </a>
      </div>
    </div>

    <!-- Bottom row (Uses fluid multi-column classes) -->
    <div class="dashboard-bottom-grid">
      <!-- Recent Submissions -->
      <div class="dashboard-card reveal">
        <div class="card-header">
          <span class="card-title"><i class="fa-solid fa-clock-rotate-left" style="color:var(--primary);margin-right:6px"></i>Recent Submissions</span>
        </div>
        <div class="card-body" style="padding:0">
          <?php if(empty($recentSubs)): ?>
            <div style="text-align:center;padding:2rem;color:var(--muted)">
              <i class="fa-solid fa-inbox" style="font-size:1.5rem;display:block;margin-bottom:.5rem"></i>
              No submissions yet this session
            </div>
          <?php else: ?>
            <div class="table-responsive-scroll">
              <table class="data-table" style="font-size:.8rem">
                <thead><tr><th>Course</th><th>Student</th><th>Score</th><th>Grade</th></tr></thead>
                <tbody>
                <?php foreach($recentSubs as $r): ?>
                  <tr>
                    <td style="font-weight:600;color:var(--primary)"><?= htmlspecialchars($r['course_code']) ?></td>
                    <td><?= htmlspecialchars(explode(' ',$r['student'])[0]) ?></td>
                    <td style="font-weight:700"><?= $r['total_score'] ?></td>
                    <td><span class="grade-badge <?= $gradeCls[$r['grade']]??'' ?>"><?= $r['grade'] ?></span></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Quick Links -->
      <div class="dashboard-card reveal reveal-delay-2">
        <div class="card-header"><span class="card-title"><i class="fa-solid fa-bolt" style="color:var(--primary);margin-right:6px"></i>Quick Actions</span></div>
        <div class="card-body" style="padding:.875rem">
          <div style="display:flex;flex-direction:column;gap:.625rem">
            <a href="my-courses.php" class="btn btn-primary" style="justify-content:center"><i class="fa-solid fa-circle-plus"></i> Add / Manage Courses</a>
            <a href="enter-scores.php" class="btn btn-secondary" style="justify-content:center"><i class="fa-solid fa-pen-to-square"></i> Enter Scores</a>
            <a href="results.php" class="btn btn-secondary" style="justify-content:center"><i class="fa-solid fa-file-lines"></i> View My Results</a>
          </div>
        </div>
      </div>
    </div>

  </div>
</main>
</div>
<div class="toast-container"></div>
<script src="../js/main.js"></script>
</body>
</html>
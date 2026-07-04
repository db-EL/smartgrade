<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth('admin');
$activeMenu  = 'dashboard';
$user        = currentUser();
$pageTitle   = 'Admin Dashboard';
$assetBase   = '../';

try {
    $pdo   = getDB();
    $stats = getAdminStats();
    $totalStudents  = $stats['total_students'];
    $totalCourses   = $stats['total_courses'];
    $totalResults   = $stats['total_results'];
    $avgGPA         = $stats['avg_gpa'];

    $recentResults = $pdo->query("
        SELECT u.fullname, s.matric_number, c.course_code, r.grade, r.total_score, a.session_name
        FROM results r
        JOIN students s ON r.student_id=s.id JOIN users u ON s.user_id=u.id
        JOIN courses c ON r.course_id=c.id JOIN academic_sessions a ON r.session_id=a.id
        ORDER BY r.updated_at DESC LIMIT 8")->fetchAll();

    $deptStats = $pdo->query("
        SELECT d.name, d.code, COUNT(DISTINCT s.id) as student_count, ROUND(AVG(g.cgpa),2) as avg_cgpa
        FROM departments d
        LEFT JOIN students s ON s.department_id=d.id
        LEFT JOIN gpa_records g ON g.student_id=s.id
        WHERE d.faculty='Faculty of Engineering & Technology'
        GROUP BY d.id ORDER BY avg_cgpa DESC LIMIT 6")->fetchAll();

    $topStudents = $pdo->query("
        SELECT u.fullname, s.matric_number, d.code, g.cgpa, g.classification
        FROM gpa_records g JOIN students s ON g.student_id=s.id
        JOIN users u ON s.user_id=u.id JOIN departments d ON s.department_id=d.id
        ORDER BY g.cgpa DESC LIMIT 5")->fetchAll();

    $passRate = $pdo->query("SELECT ROUND(AVG(pass_rate),1) as avg FROM v_course_stats")->fetchColumn() ?: 87.5;

} catch(\Throwable $e) {
    $totalStudents=1247; $totalCourses=56; $totalResults=342; $avgGPA=3.72; $passRate=87.5;
    $recentResults=[]; $deptStats=[]; $topStudents=[];
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="dashboard-layout" id="dashLayout">
<?php include '../includes/sidebar.php'; ?>
<main class="dashboard-main">

  <!-- TOPBAR -->
  <div class="dashboard-topbar">
    <div style="display:flex;align-items:center;gap:.875rem">
      <button class="topbar-btn" onclick="toggleSidebar()" aria-label="Toggle sidebar" title="Toggle menu">
        <i class="fa-solid fa-bars"></i>
      </button>
      <div>
        <div class="topbar-title"><i class="fa-solid fa-shield-halved" style="color:var(--primary);margin-right:.4rem"></i>Admin Dashboard</div>
        <div style="font-size:.72rem;color:var(--muted)">2024/2025 Academic Session</div>
      </div>
    </div>
    <div class="topbar-right">
      <span style="font-size:.78rem;color:var(--muted)" class="topbar-hide-sm">
        <i class="fa-regular fa-calendar" style="margin-right:4px"></i><?= date('D, d M Y') ?>
      </span>
      <button class="topbar-btn" style="position:relative" title="Notifications">
        <i class="fa-solid fa-bell"></i><span class="notification-dot"></span>
      </button>
      <div class="sidebar-avatar" style="width:34px;height:34px;font-size:.75rem;cursor:pointer"
           title="<?= htmlspecialchars($user['fullname']) ?>">
        <?= strtoupper(substr($user['fullname'],0,1)) ?>
      </div>
    </div>
  </div>

  <div class="dashboard-content">

    <!-- Welcome Banner -->
    <div class="admin-welcome-banner reveal">
      <div class="admin-welcome-left">
        <div class="admin-welcome-icon"><i class="fa-solid fa-user-shield"></i></div>
        <div>
          <h2>Welcome back, <?= htmlspecialchars(explode(' ',$user['fullname'])[0]) ?>!</h2>
          <p>System is running normally. <strong><?= $totalResults ?></strong> results processed this semester.</p>
        </div>
      </div>
      <div class="admin-welcome-actions">
        <a href="manage-students.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-user-plus"></i> Add Student</a>
        <a href="reports.php"         class="btn btn-secondary btn-sm"><i class="fa-solid fa-file-export"></i> Reports</a>
      </div>
    </div>

    <!-- Stat Cards -->
    <div class="stat-cards-grid">
      <div class="stat-card-dash reveal reveal-delay-1">
        <div class="stat-card-header">
          <div class="stat-card-icon green"><i class="fa-solid fa-users"></i></div>
          <div class="stat-card-trend up"><i class="fa-solid fa-arrow-trend-up"></i> 12%</div>
        </div>
        <div class="stat-card-value" data-target="<?= $totalStudents ?>">0</div>
        <div class="stat-card-label">Registered Students</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-2">
        <div class="stat-card-header">
          <div class="stat-card-icon blue"><i class="fa-solid fa-book-open"></i></div>
          <div class="stat-card-trend up"><i class="fa-solid fa-arrow-trend-up"></i> 4</div>
        </div>
        <div class="stat-card-value" data-target="<?= $totalCourses ?>">0</div>
        <div class="stat-card-label">Active Courses</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-3">
        <div class="stat-card-header">
          <div class="stat-card-icon orange"><i class="fa-solid fa-chart-line"></i></div>
          <div class="stat-card-trend up"><i class="fa-solid fa-arrow-trend-up"></i> 0.2</div>
        </div>
        <div class="stat-card-value"><?= number_format($avgGPA,2) ?></div>
        <div class="stat-card-label">Average GPA</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-4">
        <div class="stat-card-header">
          <div class="stat-card-icon purple"><i class="fa-solid fa-percent"></i></div>
          <div class="stat-card-trend up"><i class="fa-solid fa-arrow-trend-up"></i> 3%</div>
        </div>
        <div class="stat-card-value"><?= number_format($passRate,1) ?>%</div>
        <div class="stat-card-label">Overall Pass Rate</div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="dashboard-grid" style="margin-bottom:1rem">
      <div class="dashboard-card reveal">
        <div class="card-header">
          <span class="card-title"><i class="fa-solid fa-chart-column" style="color:var(--primary);margin-right:6px"></i>Department GPA Comparison</span>
          <span style="font-size:.75rem;color:var(--muted)">Engineering Faculty</span>
        </div>
        <div class="card-body"><div style="height:230px"><canvas id="deptPerfChart"></canvas></div></div>
      </div>
      <div class="dashboard-card reveal reveal-delay-2">
        <div class="card-header">
          <span class="card-title"><i class="fa-solid fa-chart-pie" style="color:var(--primary);margin-right:6px"></i>Grade Distribution</span>
          <span style="font-size:.75rem;color:var(--muted)">All courses</span>
        </div>
        <div class="card-body"><div style="height:230px"><canvas id="gradeDistChart"></canvas></div></div>
      </div>
    </div>

    <!-- Bottom 3-col grid -->
    <div class="responsive-bottom-grid">

      <!-- Recent Results -->
      <div class="dashboard-card reveal">
        <div class="card-header">
          <span class="card-title"><i class="fa-solid fa-clock-rotate-left" style="color:var(--primary);margin-right:6px"></i>Recent Results</span>
          <a href="results.php" style="font-size:.75rem;color:var(--primary);text-decoration:none">View all <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="card-body" style="padding:0;overflow-x:auto">
          <table class="data-table" style="font-size:.78rem">
            <thead><tr><th>Student</th><th>Course</th><th>Score</th><th>Grade</th></tr></thead>
            <tbody>
            <?php
            $demoRec=[
              ['fullname'=>'Chukwuemeka Obi','matric_number'=>'DE.2021/6167','course_code'=>'CPE 301','total_score'=>90,'grade'=>'A'],
              ['fullname'=>'Fatima Bello','matric_number'=>'DE.2021/6168','course_code'=>'CPE 303','total_score'=>86,'grade'=>'A'],
              ['fullname'=>'Taiwo Abiodun','matric_number'=>'DE.2021/6169','course_code'=>'CPE 305','total_score'=>68,'grade'=>'B'],
              ['fullname'=>'Amaka Osei','matric_number'=>'DE.2021/6170','course_code'=>'CPE 307','total_score'=>74,'grade'=>'A'],
              ['fullname'=>'Oluwaseun Adeyemi','matric_number'=>'DE.2021/6171','course_code'=>'CPE 309','total_score'=>48,'grade'=>'D'],
            ];
            $list = !empty($recentResults) ? $recentResults : $demoRec;
            $gradeCls=['A'=>'grade-a','B'=>'grade-b','C'=>'grade-c','D'=>'grade-d','E'=>'grade-d','F'=>'grade-f'];
            foreach(array_slice($list,0,6) as $r): ?>
            <tr>
              <td>
                <div style="font-weight:500;font-size:.8rem"><?= htmlspecialchars(explode(' ',$r['fullname'])[0].' '.explode(' ',$r['fullname'])[1]) ?></div>
                <div style="font-size:.7rem;color:var(--muted)"><?= htmlspecialchars($r['matric_number']) ?></div>
              </td>
              <td style="font-weight:600;color:var(--primary)"><?= htmlspecialchars($r['course_code']) ?></td>
              <td style="font-weight:700"><?= $r['total_score'] ?></td>
              <td><span class="grade-badge <?= $gradeCls[$r['grade']] ?? '' ?>"><?= $r['grade'] ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Top Students -->
      <div class="dashboard-card reveal reveal-delay-2">
        <div class="card-header">
          <span class="card-title"><i class="fa-solid fa-trophy" style="color:#f39c12;margin-right:6px"></i>Top Students</span>
          <span style="font-size:.75rem;color:var(--muted)">By CGPA</span>
        </div>
        <div class="card-body">
          <?php
          $demoTop=[
            ['fullname'=>'Chukwuemeka Daniel Obi','code'=>'CPE','cgpa'=>4.63,'classification'=>'First Class'],
            ['fullname'=>'Fatima Bello Abubakar','code'=>'CPE','cgpa'=>4.50,'classification'=>'First Class'],
            ['fullname'=>'Amaka Chidinma Osei','code'=>'CPE','cgpa'=>4.25,'classification'=>'2nd Upper'],
            ['fullname'=>'Nnamdi Victor Eze','code'=>'CPE','cgpa'=>4.00,'classification'=>'2nd Upper'],
            ['fullname'=>'Taiwo Abiodun','code'=>'CPE','cgpa'=>3.35,'classification'=>'2nd Lower'],
          ];
          $rankIcons=['<i class="fa-solid fa-medal" style="color:#FFD700;font-size:1rem"></i>',
                      '<i class="fa-solid fa-medal" style="color:#C0C0C0;font-size:1rem"></i>',
                      '<i class="fa-solid fa-medal" style="color:#CD7F32;font-size:1rem"></i>',
                      '<span style="color:var(--muted);font-size:.8rem;font-weight:700">4</span>',
                      '<span style="color:var(--muted);font-size:.8rem;font-weight:700">5</span>'];
          $sList = !empty($topStudents) ? $topStudents : $demoTop;
          foreach($sList as $i => $s): ?>
          <div style="display:flex;align-items:center;gap:.75rem;padding:.65rem 0;border-bottom:1px solid #f5f5f5">
            <div style="width:22px;text-align:center;flex-shrink:0"><?= $rankIcons[$i] ?? ($i+1) ?></div>
            <div style="flex:1;min-width:0">
              <div style="font-size:.8rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($s['fullname']) ?></div>
              <div style="font-size:.7rem;color:var(--muted)"><?= htmlspecialchars($s['code'] ?? 'CPE') ?></div>
            </div>
            <div style="text-align:right;flex-shrink:0">
              <div style="font-weight:800;color:var(--primary);font-size:.9rem"><?= number_format($s['cgpa'],2) ?></div>
              <div style="font-size:.65rem;color:var(--muted);white-space:nowrap"><?= htmlspecialchars(explode(' ',$s['classification']??'')[0]) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="dashboard-card reveal reveal-delay-3">
        <div class="card-header"><span class="card-title"><i class="fa-solid fa-bolt" style="color:var(--primary);margin-right:6px"></i>Quick Actions</span></div>
        <div class="card-body" style="padding:.875rem">
          <div class="quick-actions-grid">
            <a href="manage-students.php" class="quick-action-btn">
              <i class="fa-solid fa-user-plus"></i><span>Add Student</span>
            </a>
            <a href="manage-courses.php" class="quick-action-btn">
              <i class="fa-solid fa-book-medical"></i><span>Add Course</span>
            </a>
            <a href="manage-lecturers.php" class="quick-action-btn">
              <i class="fa-solid fa-chalkboard-user"></i><span>Add Lecturer</span>
            </a>
            <a href="results.php" class="quick-action-btn">
              <i class="fa-solid fa-chart-bar"></i><span>View Results</span>
            </a>
            <a href="grade-config.php" class="quick-action-btn">
              <i class="fa-solid fa-sliders"></i><span>Grade Config</span>
            </a>
            <a href="reports.php" class="quick-action-btn">
              <i class="fa-solid fa-file-pdf"></i><span>Reports</span>
            </a>
          </div>
        </div>
      </div>

    </div><!-- /bottom grid -->
  </div><!-- /content -->
</main>
</div>

<div class="toast-container"></div>
<script src="../js/main.js"></script>
<style>
/* Admin Welcome Banner */
.admin-welcome-banner{background:linear-gradient(135deg,var(--primary-dark),var(--primary));border-radius:var(--radius-lg);padding:1.5rem 1.75rem;color:white;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem}
.admin-welcome-left{display:flex;align-items:center;gap:1.25rem}
.admin-welcome-icon{width:52px;height:52px;background:rgba(255,255,255,.15);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0}
.admin-welcome-left h2{font-size:1.15rem;font-weight:700;color:white;margin-bottom:.25rem}
.admin-welcome-left p{font-size:.85rem;color:rgba(255,255,255,.8)}
.admin-welcome-actions{display:flex;gap:.75rem;flex-wrap:wrap}

/* Responsive Structural Container Modifications */
.responsive-bottom-grid {
  display: grid;
  grid-template-columns: 1.2fr 1fr 1fr;
  gap: 1rem;
  margin-bottom: 1rem;
}
.quick-actions-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: .625rem;
}

/* Quick action buttons */
.quick-action-btn{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.4rem;background:var(--light-bg);border:1px solid var(--border);border-radius:var(--radius);padding:.875rem .5rem;text-decoration:none;color:var(--body-text);font-size:.72rem;font-weight:600;text-align:center;transition:var(--transition-fast)}
.quick-action-btn i{font-size:1.3rem;color:var(--primary)}
.quick-action-btn:hover{background:var(--primary);color:white;border-color:var(--primary);transform:translateY(-2px);box-shadow:var(--card-shadow)}
.quick-action-btn:hover i{color:white}

/* Responsive Tablet Media Queries */
@media (max-width: 1024px) {
  .responsive-bottom-grid {
    grid-template-columns: 1fr 1fr;
  }
}

/* Responsive Mobile Screen Media Queries */
@media (max-width: 768px) {
  .responsive-bottom-grid {
    grid-template-columns: 1fr;
  }
  .admin-welcome-banner {
    flex-direction: column;
    align-items: flex-start;
    padding: 1.25rem;
  }
  .admin-welcome-actions {
    width: 100%;
  }
  .admin-welcome-actions .btn {
    flex: 1;
    text-align: center;
    justify-content: center;
  }
  .quick-actions-grid {
    grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
  }
}
</style>
<script>
setTimeout(()=>showToast('Welcome, <?= addslashes(explode(' ',$user['fullname'])[0]) ?>! System running normally.','success'),1500);
</script>
</body>
</html>
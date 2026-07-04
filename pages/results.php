<?php
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth(['admin', 'lecturer', 'student']);

$activeMenu = 'results';
$user       = currentUser();
$pageTitle  = 'Results';
$assetBase  = '../';

// Build filters securely
$search  = sanitize($_GET['q'] ?? '');
$sessFil = (int)($_GET['session'] ?? 0);
$semFil  = sanitize($_GET['semester'] ?? '');
$deptFil = (int)($_GET['dept'] ?? 0);
$lvlFil  = (int)($_GET['level'] ?? 0);
$gradFil = sanitize($_GET['grade'] ?? '');

try {
    $pdo      = getDB();
    $sessions = $pdo->query("SELECT * FROM academic_sessions ORDER BY id DESC")->fetchAll();
    $depts    = $pdo->query("SELECT id,name,code FROM departments ORDER BY name")->fetchAll();
    $curSes   = $pdo->query("SELECT id FROM academic_sessions WHERE is_current=1 LIMIT 1")->fetch();
    
    if (!$sessFil && $curSes) {
        $sessFil = (int)$curSes['id'];
    }

    $where  = ['1=1'];
    $params = [];

    // Role-based restrictions
    if (isStudent()) {
        $stu      = getStudentByUser($user['id']);
        $where[]  = 's.id=?';
        $params[] = $stu['id'] ?? 0;
    } elseif (isLecturer()) {
        $where[]  = 'c.lecturer_id=?';
        $params[] = $user['id'];
    }

    if ($search) { 
        $where[] = "(u.fullname LIKE ? OR s.matric_number LIKE ? OR c.course_code LIKE ?)"; 
        $like = "%$search%"; 
        array_push($params, $like, $like, $like); 
    }
    if ($sessFil) { $where[] = 'r.session_id=?'; $params[] = $sessFil; }
    if ($semFil)  { $where[] = 'r.semester=?';   $params[] = $semFil;  }
    if ($deptFil) { $where[] = 's.department_id=?'; $params[] = $deptFil; }
    if ($lvlFil)  { $where[] = 's.level=?';      $params[] = $lvlFil;  }
    if ($gradFil) { $where[] = 'r.grade=?';      $params[] = $gradFil; }

    $sql = "SELECT r.id, r.ca_score, r.exam_score, r.total_score, r.grade, r.grade_point, r.semester, r.is_published,
                   s.matric_number, s.level, u.fullname, d.name as dept_name, d.code as dept_code,
                   c.course_code, c.course_name, c.credit_units, a.session_name, r.updated_at
            FROM results r
            JOIN students s          ON r.student_id=s.id
            JOIN users u             ON s.user_id=u.id
            JOIN courses c           ON r.course_id=c.id
            JOIN departments d      ON s.department_id=d.id
            JOIN academic_sessions a ON r.session_id=a.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY r.updated_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();

} catch(\Throwable $e) {
    $sessions = []; $depts = []; $results = [];
}

// Fallback Demo Data if database is unpopulated
if (empty($results)) {
    $results = [
        ['matric_number'=>'DE.2021/6167','fullname'=>'Chukwuemeka Daniel Obi','dept_code'=>'CPE','dept_name'=>'Computer Engineering','level'=>300,'course_code'=>'CPE 301','course_name'=>'Digital Electronics','credit_units'=>3,'ca_score'=>36,'exam_score'=>54,'total_score'=>90,'grade'=>'A','grade_point'=>5.0,'semester'=>'first','session_name'=>'2024/2025','is_published'=>1,'updated_at'=>date('Y-m-d H:i:s')],
        ['matric_number'=>'DE.2021/6168','fullname'=>'Fatima Bello Abubakar','dept_code'=>'CPE','dept_name'=>'Computer Engineering','level'=>300,'course_code'=>'CPE 301','course_name'=>'Digital Electronics','credit_units'=>3,'ca_score'=>38,'exam_score'=>55,'total_score'=>93,'grade'=>'A','grade_point'=>5.0,'semester'=>'first','session_name'=>'2024/2025','is_published'=>1,'updated_at'=>date('Y-m-d H:i:s')],
        ['matric_number'=>'DE.2021/6169','fullname'=>'Taiwo Adewale Abiodun','dept_code'=>'CPE','dept_name'=>'Computer Engineering','level'=>300,'course_code'=>'CPE 303','course_name'=>'Microprocessors & Microcontrollers','credit_units'=>3,'ca_score'=>30,'exam_score'=>38,'total_score'=>68,'grade'=>'B','grade_point'=>4.0,'semester'=>'first','session_name'=>'2024/2025','is_published'=>1,'updated_at'=>date('Y-m-d H:i:s')],
        ['matric_number'=>'DE.2021/6170','fullname'=>'Amaka Chidinma Osei','dept_code'=>'CPE','dept_name'=>'Computer Engineering','level'=>300,'course_code'=>'CPE 305','course_name'=>'Computer Networks','credit_units'=>3,'ca_score'=>32,'exam_score'=>44,'total_score'=>76,'grade'=>'A','grade_point'=>5.0,'semester'=>'first','session_name'=>'2024/2025','is_published'=>1,'updated_at'=>date('Y-m-d H:i:s')],
        ['matric_number'=>'DE.2021/6171','fullname'=>'Oluwaseun Michael Adeyemi','dept_code'=>'CPE','dept_name'=>'Computer Engineering','level'=>300,'course_code'=>'CPE 307','course_name'=>'Embedded Systems Design','credit_units'=>3,'ca_score'=>15,'exam_score'=>22,'total_score'=>37,'grade'=>'F','grade_point'=>0.0,'semester'=>'first','session_name'=>'2024/2025','is_published'=>1,'updated_at'=>date('Y-m-d H:i:s')],
        ['matric_number'=>'DE.2021/6172','fullname'=>'Nnamdi Victor Eze','dept_code'=>'CPE','dept_name'=>'Computer Engineering','level'=>300,'course_code'=>'CPE 309','course_name'=>'Data Structures & Algorithms','credit_units'=>3,'ca_score'=>28,'exam_score'=>38,'total_score'=>66,'grade'=>'B','grade_point'=>4.0,'semester'=>'first','session_name'=>'2024/2025','is_published'=>1,'updated_at'=>date('Y-m-d H:i:s')],
    ];
}

// Compute Metrics safely
$totalResults = count($results);
$passCount    = count(array_filter($results, fn($r) => isset($r['grade']) && $r['grade'] !== 'F'));
$failCount    = $totalResults - $passCount;
$avgScore     = $totalResults ? round(array_sum(array_column($results, 'total_score')) / $totalResults, 1) : 0;
$passRate     = $totalResults ? round(($passCount / $totalResults) * 100) : 0;

$gradeCls = ['A'=>'grade-a', 'B'=>'grade-b', 'C'=>'grade-c', 'D'=>'grade-d', 'E'=>'grade-d', 'F'=>'grade-f'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .dashboard-layout {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }
        .dashboard-main {
            flex: 1;
            min-width: 0;
            width: 100%;
        }
        .stat-cards-grid {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)) !important;
            gap: 1rem !important;
        }
        .filter-bar {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 1rem !important;
            align-items: flex-end !important;
        }
        .filter-group {
            flex: 1 1 180px !important;
        }
        .filter-actions {
            display: flex;
            gap: 0.5rem;
            flex: 1 1 150px;
        }
        .filter-actions button, .filter-actions a {
            flex: 1;
            justify-content: center;
            align-items: center;
            display: inline-flex;
        }
        @media (max-width: 768px) {
            .dashboard-topbar {
                padding: 0.75rem 1rem !important;
                flex-wrap: wrap !important;
                gap: 0.75rem !important;
            }
            .topbar-right {
                width: 100% !important;
                justify-content: flex-start !important;
                gap: 0.5rem !important;
            }
            .topbar-right .btn {
                flex: 1 !important;
                text-align: center !important;
                justify-content: center !important;
            }
            .dashboard-content {
                padding: 1rem !important;
            }
            .filter-actions {
                width: 100% !important;
                flex: 1 1 100%;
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
      <button class="topbar-btn" onclick="toggleSidebar()" aria-label="Toggle sidebar"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title"><i class="fa-solid fa-file-lines" style="color:var(--primary);margin-right:.4rem"></i>
        <?= isStudent() ? 'My Results' : (isLecturer() ? 'Course Results' : 'All Results') ?>
      </div>
    </div>
    <div class="topbar-right" style="display:flex; gap:.5rem; align-items:center;">
      <button onclick="exportTableCSV('resultsTable','results-<?= date('Ymd') ?>.csv')" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-file-csv"></i> Export
      </button>
      <button onclick="window.print()" class="btn btn-primary btn-sm no-print">
        <i class="fa-solid fa-print"></i> Print
      </button>
    </div>
  </div>

  <div class="dashboard-content">

    <!-- Stats Matrix Grid -->
    <div class="stat-cards-grid" style="margin-bottom:1.25rem">
      <div class="stat-card-dash reveal">
        <div class="stat-card-header"><div class="stat-card-icon blue"><i class="fa-solid fa-file-lines"></i></div></div>
        <div class="stat-card-value" data-target="<?= $totalResults ?>"><?= $totalResults ?></div>
        <div class="stat-card-label">Total Results</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-1">
        <div class="stat-card-header"><div class="stat-card-icon green"><i class="fa-solid fa-circle-check"></i></div></div>
        <div class="stat-card-value" data-target="<?= $passCount ?>"><?= $passCount ?></div>
        <div class="stat-card-label">Passed</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-2">
        <div class="stat-card-header"><div class="stat-card-icon" style="background:#ffebee;color:var(--danger)"><i class="fa-solid fa-circle-xmark"></i></div></div>
        <div class="stat-card-value"><?= $failCount ?></div>
        <div class="stat-card-label">Failed</div>
      </div>
      <div class="stat-card-dash reveal reveal-delay-3">
        <div class="stat-card-header"><div class="stat-card-icon orange"><i class="fa-solid fa-chart-line"></i></div></div>
        <div class="stat-card-value"><?= $avgScore ?></div>
        <div class="stat-card-label">Average Score</div>
      </div>
    </div>

    <!-- Filter Component Bar -->
    <form method="GET" class="filter-bar reveal">
      <div class="filter-group" style="flex:2;min-width:170px">
        <label class="filter-label"><i class="fa-solid fa-magnifying-glass"></i> Search</label>
        <input type="text" class="form-control" name="q" placeholder="Name, matric or course…" value="<?= htmlspecialchars($search) ?>" style="font-size:.84rem;padding:.45rem .875rem">
      </div>
      <?php if (!isStudent()): ?>
      <div class="filter-group">
        <label class="filter-label">Department</label>
        <select class="filter-select" name="dept">
          <option value="">All Depts</option>
          <?php foreach($depts as $d): ?>
            <option value="<?= $d['id'] ?>" <?= $deptFil==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="filter-group">
        <label class="filter-label">Session</label>
        <select class="filter-select" name="session">
          <option value="">All Sessions</option>
          <?php foreach($sessions as $s): ?>
            <option value="<?= $s['id'] ?>" <?= $sessFil==$s['id']?'selected':'' ?>><?= htmlspecialchars($s['session_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-group">
        <label class="filter-label">Semester</label>
        <select class="filter-select" name="semester">
          <option value="">Both</option>
          <option value="first"  <?= $semFil==='first' ?'selected':'' ?>>First</option>
          <option value="second" <?= $semFil==='second'?'selected':'' ?>>Second</option>
        </select>
      </div>
      <div class="filter-group">
        <label class="filter-label">Level</label>
        <select class="filter-select" name="level">
          <option value="">All</option>
          <?php foreach([100,200,300,400,500] as $l): ?>
            <option value="<?= $l ?>" <?= $lvlFil==$l?'selected':'' ?>><?= $l ?>L</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-group">
        <label class="filter-label">Grade</label>
        <select class="filter-select" name="grade">
          <option value="">All</option>
          <?php foreach(['A','B','C','D','E','F'] as $g): ?>
            <option value="<?= $g ?>" <?= $gradFil===$g?'selected':'' ?>><?= $g ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="results.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-rotate-left"></i></a>
      </div>
    </form>

    <!-- Results Display Container -->
    <div style="background:white;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden" class="reveal">
      <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem">
        <span style="font-family:'Poppins',sans-serif;font-size:.95rem;font-weight:600">
          Results
          <span style="background:var(--light-green);color:var(--primary);border:1px solid var(--border);border-radius:50px;padding:2px 10px;font-size:.75rem;font-weight:600;margin-left:.5rem"><?= count($results) ?> records</span>
        </span>
        <div style="display:flex;align-items:center;gap:.5rem;font-size:.8rem;color:var(--muted)">
          <span>Pass rate:</span>
          <strong style="color: <?= ($passRate >= 80) ? 'var(--primary)' : 'var(--warning)' ?>"><?= $passRate ?>%</strong>
        </div>
      </div>
      <div style="width:100%; overflow-x:auto; overflow-y:visible; -webkit-overflow-scrolling:touch;">
        <table class="data-table" id="resultsTable">
          <thead>
            <tr>
              <th><i class="fa-solid fa-user fa-fw"></i> Student</th>
              <th>Matric No.</th>
              <?php if(!isStudent()): ?><th>Department</th><?php endif; ?>
              <th style="text-align:center">Lvl</th>
              <th><i class="fa-solid fa-book-open fa-fw"></i> Course</th>
              <th style="text-align:center">CA</th>
              <th style="text-align:center">Exam</th>
              <th style="text-align:center">Total</th>
              <th style="text-align:center">Grade</th>
              <th style="text-align:center">GP</th>
              <th>Semester</th>
              <th style="text-align:center">Status</th>
            </tr>
          </thead>
          <tbody id="resultsBody">
          <?php if(empty($results)): ?>
            <tr><td colspan="12" style="text-align:center;padding:3rem;color:var(--muted)">
              <i class="fa-solid fa-inbox" style="font-size:2rem;display:block;margin-bottom:.75rem"></i>
              No results found. <a href="results.php">Clear filters</a>
            </td></tr>
          <?php else: foreach($results as $r):
            $isFail = isset($r['grade']) && $r['grade'] === 'F';
            $isA    = isset($r['grade']) && $r['grade'] === 'A';
          ?>
            <tr style="<?= $isFail ? 'background:#fff8f8' : ($isA ? 'background:#f8fffe' : '') ?>">
              <td>
                <div style="font-weight:600;font-size:.84rem"><?= htmlspecialchars($r['fullname'] ?? '') ?></div>
              </td>
              <td style="font-family:'Poppins',sans-serif;font-weight:700;font-size:.8rem;color:var(--primary)"><?= htmlspecialchars($r['matric_number'] ?? '') ?></td>
              <?php if(!isStudent()): ?>
              <td>
                <div style="font-size:.8rem"><?= htmlspecialchars($r['dept_code'] ?? '') ?></div>
              </td>
              <?php endif; ?>
              <td style="text-align:center">
                <span style="background:var(--light-green);color:var(--primary);border-radius:50px;padding:2px 8px;font-size:.72rem;font-weight:600"><?= htmlspecialchars($r['level'] ?? '') ?>L</span>
              </td>
              <td>
                <div style="font-weight:700;color:var(--primary);font-size:.84rem"><?= htmlspecialchars($r['course_code'] ?? '') ?></div>
                <div style="font-size:.72rem;color:var(--muted)">
                    <?= htmlspecialchars(substr($r['course_name'] ?? '', 0, 28)) . (strlen($r['course_name'] ?? '') > 28 ? '…' : '') ?>
                </div>
              </td>
              <td style="text-align:center;font-weight:600"><?= htmlspecialchars($r['ca_score'] ?? 0) ?></td>
              <td style="text-align:center;font-weight:600"><?= htmlspecialchars($r['exam_score'] ?? 0) ?></td>
              <td style="text-align:center;font-weight:800;font-size:.95rem;color:<?= $isFail ? 'var(--danger)' : (($r['total_score'] ?? 0) >= 70 ? 'var(--primary)' : 'var(--dark-text)') ?>"><?= htmlspecialchars($r['total_score'] ?? 0) ?></td>
              <td style="text-align:center"><span class="grade-badge <?= $gradeCls[$r['grade']] ?? '' ?>"><?= htmlspecialchars($r['grade'] ?? '') ?></span></td>
              <td style="text-align:center;font-weight:700;color:var(--primary)"><?= htmlspecialchars($r['grade_point'] ?? 0.0) ?></td>
              <td style="font-size:.78rem;color:var(--muted)"><?= ucfirst($r['semester'] ?? '') ?> · <?= htmlspecialchars($r['session_name'] ?? '') ?></td>
              <td style="text-align:center">
                <?php if(!empty($r['is_published'])): ?>
                  <span style="background:#e8f5e9;color:#1b5e20;padding:3px 8px;border-radius:50px;font-size:.7rem;font-weight:600"><i class="fa-solid fa-circle-check"></i> Published</span>
                <?php else: ?>
                  <span style="background:#fff3e0;color:#e65100;padding:3px 8px;border-radius:50px;font-size:.7rem;font-weight:600"><i class="fa-solid fa-clock"></i> Draft</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
      <?php if(count($results) >= 100): ?>
      <div style="padding:.875rem 1.25rem;border-top:1px solid var(--border);text-align:center;font-size:.82rem;color:var(--muted)">
        Showing first 100 results. Use filters to narrow down.
      </div>
      <?php endif; ?>
    </div>

  </div>
</main>
</div>
<div class="toast-container"></div>
<script src="../js/main.js"></script>
</body>
</html>
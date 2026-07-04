<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth('student');
$activeMenu = 'dashboard';
$user       = currentUser();
$pageTitle  = 'Student Dashboard';
$assetBase  = '../';

try {
    $student  = getStudentByUser($user['id']);
    $pdo      = getDB();
    $session  = $pdo->query("SELECT id FROM academic_sessions WHERE is_current=1 LIMIT 1")->fetch();
    $sessionId = $session ? (int)$session['id'] : 3;
    $results   = getStudentResults($student['id'] ?? 1, $sessionId, 'first');
    $gpaData   = calculateGPA($student['id'] ?? 1, $sessionId, 'first');
    $cgpaData  = calculateCGPA($student['id'] ?? 1);
    // GPA history
    $gpaHistory = $pdo->prepare("
        SELECT g.semester, a.session_name, g.gpa
        FROM gpa_records g
        JOIN academic_sessions a ON g.session_id=a.id
        WHERE g.student_id=?
        ORDER BY a.id, g.semester");
    $gpaHistory->execute([$student['id'] ?? 1]);
    $gpaHistory = $gpaHistory->fetchAll();
} catch(\Throwable $e) {
    $student  = ['matric_number'=>'DE.2021/6167','level'=>300,'department_name'=>'Computer Engineering','faculty'=>'Faculty of Engineering & Technology'];
    $results  = [];
    $gpaData  = ['gpa'=>4.63,'total_units'=>20,'total_points'=>92.5,'courses'=>[]];
    $cgpaData = ['cgpa'=>4.63,'classification'=>'First Class Honours'];
    $gpaHistory = [];
}

// Demo results (Computer Engineering - FIX #6)
if (empty($results)) {
    $results = [
        ['course_code'=>'CPE 301','course_name'=>'Digital Electronics','credit_units'=>3,'ca_score'=>36,'exam_score'=>54,'total_score'=>90,'grade'=>'A','grade_point'=>5.0,'quality_points'=>15.0],
        ['course_code'=>'CPE 303','course_name'=>'Microprocessors & Microcontrollers','credit_units'=>3,'ca_score'=>34,'exam_score'=>48,'total_score'=>82,'grade'=>'A','grade_point'=>5.0,'quality_points'=>15.0],
        ['course_code'=>'CPE 305','course_name'=>'Computer Networks & Communication','credit_units'=>3,'ca_score'=>30,'exam_score'=>38,'total_score'=>68,'grade'=>'B','grade_point'=>4.0,'quality_points'=>12.0],
        ['course_code'=>'CPE 307','course_name'=>'Embedded Systems Design','credit_units'=>3,'ca_score'=>32,'exam_score'=>44,'total_score'=>76,'grade'=>'A','grade_point'=>5.0,'quality_points'=>15.0],
        ['course_code'=>'CPE 309','course_name'=>'Data Structures & Algorithms','credit_units'=>3,'ca_score'=>28,'exam_score'=>40,'total_score'=>68,'grade'=>'B','grade_point'=>4.0,'quality_points'=>12.0],
        ['course_code'=>'MTH 301','course_name'=>'Numerical Methods for Engineers','credit_units'=>2,'ca_score'=>18,'exam_score'=>30,'total_score'=>48,'grade'=>'D','grade_point'=>2.0,'quality_points'=>4.0],
        ['course_code'=>'EEE 303','course_name'=>'Signals & Systems','credit_units'=>2,'ca_score'=>30,'exam_score'=>42,'total_score'=>72,'grade'=>'A','grade_point'=>5.0,'quality_points'=>10.0],
        ['course_code'=>'GST 301','course_name'=>'Entrepreneurship & Innovation','credit_units'=>1,'ca_score'=>8,'exam_score'=>16,'total_score'=>24,'grade'=>'B','grade_point'=>4.0,'quality_points'=>4.0],
    ];
}
if (empty($gpaHistory)) {
    $gpaHistory = [
        ['session_name'=>'2021/2022','semester'=>'first', 'gpa'=>3.20],
        ['session_name'=>'2021/2022','semester'=>'second','gpa'=>3.50],
        ['session_name'=>'2022/2023','semester'=>'first', 'gpa'=>3.80],
        ['session_name'=>'2022/2023','semester'=>'second','gpa'=>4.10],
        ['session_name'=>'2024/2025','semester'=>'first', 'gpa'=>4.63],
    ];
}
$gradeCls = ['A'=>'grade-a','B'=>'grade-b','C'=>'grade-c','D'=>'grade-d','E'=>'grade-d','F'=>'grade-f'];
$failCount = count(array_filter($results, fn($r)=>$r['grade']==='F'));
$passCount = count($results) - $failCount;
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?>
<style>
/* Responsive outer table wrapper */
.result-table-wrap {
  width: 100%;
  overflow-x: auto;
  overflow-y: hidden;
  -webkit-overflow-scrolling: touch;
  border-radius: var(--radius-lg);
}
.result-table-inner {
  min-width: 650px; /* Ensures text columns have breathing room on small viewports */
}
.result-row {
  display: grid;
  grid-template-columns: 2fr 65px 65px 65px 55px 60px;
  align-items: center;
  padding: .75rem 1.25rem;
  border-bottom: 1px solid #f5f5f5;
  font-size: .83rem;
  transition: background .2s;
}
.result-row:hover { background: var(--light-bg); }
.result-row.header {
  font-size: .7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .7px;
  color: var(--muted);
  background: var(--light-bg);
  border-bottom: 2px solid var(--border);
}
.result-row.distinction { background: #f0faf4; }
.result-row.failed { background: #fff5f5; }
.result-row.low-pass { background: #fffbf0; }

/* Responsive layout adjustments */
.stats-cards-grid {
  display: grid;
  grid-template-columns: 180px 1fr 1fr;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

@media(max-width: 992px) {
  .stats-cards-grid {
    grid-template-columns: 1fr 1fr; /* Move layout out of 3 columns on tablets */
  }
  .stats-cards-grid > :first-child {
    grid-column: span 2; /* Let the CGPA Ring span full width at top */
  }
}

@media(max-width: 600px) {
  .stats-cards-grid {
    grid-template-columns: 1fr; /* True single column stack on mobile phones */
  }
  .stats-cards-grid > :first-child {
    grid-column: span 1;
  }
  .dashboard-content {
    padding: 0.75rem !important;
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
        <div class="topbar-title"><i class="fa-solid fa-gauge-high" style="color:var(--primary);margin-right:.4rem"></i>Student Dashboard</div>
        <div style="font-size:.72rem;color:var(--muted)">300 Level · 2024/2025 Session</div>
      </div>
    </div>
    <div class="topbar-right">
      <a href="transcript.php" class="btn btn-primary btn-sm no-print">
        <i class="fa-solid fa-scroll"></i> Transcript
      </a>
    </div>
  </div>

  <div class="dashboard-content">

    <!-- Welcome -->
    <div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary));border-radius:var(--radius-lg);padding:1.5rem 1.75rem;color:white;margin-bottom:1.25rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem" class="reveal">
      <div style="display:flex;align-items:center;gap:1rem">
        <div style="width:52px;height:52px;background:rgba(255,255,255,.15);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0">
          <i class="fa-solid fa-graduation-cap"></i>
        </div>
        <div>
          <h2 style="font-size:1.1rem;font-weight:700;color:white;margin-bottom:.2rem">
            Welcome, <?= htmlspecialchars(explode(' ',$user['fullname'])[0]) ?>!
          </h2>
          <div style="font-size:.82rem;color:rgba(255,255,255,.75)">
            <i class="fa-solid fa-id-card" style="margin-right:4px"></i><?= htmlspecialchars($student['matric_number']??'DE.2021/6167') ?>
            &nbsp;·&nbsp;
            <i class="fa-solid fa-building-columns" style="margin-right:4px"></i><?= htmlspecialchars($student['department_name']??'Computer Engineering') ?>
          </div>
        </div>
      </div>
      <div style="display:flex;gap:1.5rem;text-align:center;flex-wrap:wrap">
        <div><div style="font-size:1.75rem;font-weight:800;color:white"><?= number_format($cgpaData['cgpa'],2) ?></div><div style="font-size:.72rem;color:rgba(255,255,255,.65)">CGPA</div></div>
        <div style="width:1px;background:rgba(255,255,255,.2)"></div>
        <div><div style="font-size:1.75rem;font-weight:800;color:white"><?= number_format($gpaData['gpa'],2) ?></div><div style="font-size:.72rem;color:rgba(255,255,255,.65)">Sem GPA</div></div>
        <div style="width:1px;background:rgba(255,255,255,.2)"></div>
        <div><div style="font-size:1.75rem;font-weight:800;color:white"><?= $gpaData['total_units'] ?></div><div style="font-size:.72rem;color:rgba(255,255,255,.65)">Units</div></div>
      </div>
    </div>

    <!-- 3-col top row (Uses the dynamic CSS grid wrapper class) -->
    <div class="stats-cards-grid">

      <!-- CGPA Ring -->
      <div class="dashboard-card reveal" style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:1.5rem 1rem">
        <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted);font-weight:600;margin-bottom:.75rem">Cumulative GPA</div>
        <div class="gpa-ring" data-gpa="<?= $cgpaData['cgpa'] ?>" style="width:130px;height:130px">
          <svg width="130" height="130" viewBox="0 0 130 130">
            <circle cx="65" cy="65" r="54" fill="none" stroke="#e8f5e9" stroke-width="10"/>
            <circle class="gpa-ring-progress" cx="65" cy="65" r="54" fill="none"
              stroke="url(#gpag)" stroke-width="10" stroke-linecap="round"/>
            <defs><linearGradient id="gpag" x1="0%" y1="0%" x2="100%" y2="0%">
              <stop offset="0%" stop-color="#1a7a4a"/>
              <stop offset="100%" stop-color="#2ecc71"/>
            </linearGradient></defs>
          </svg>
          <div style="text-align:center;z-index:1">
            <div style="font-family:'Poppins',sans-serif;font-size:1.6rem;font-weight:800;color:var(--primary)"><?= number_format($cgpaData['cgpa'],2) ?></div>
            <div style="font-size:.68rem;color:var(--muted)">/ 5.0</div>
          </div>
        </div>
        <div style="margin-top:.75rem;padding:.3rem .875rem;background:var(--light-green);color:var(--primary);border-radius:50px;font-size:.72rem;font-weight:600;border:1px solid var(--border);text-align:center">
          <?= htmlspecialchars($cgpaData['classification']) ?>
        </div>
      </div>

      <!-- Semester Summary -->
      <div class="dashboard-card reveal reveal-delay-1">
        <div class="card-header">
          <span class="card-title"><i class="fa-solid fa-calendar-check" style="color:var(--primary);margin-right:6px"></i>Semester Summary</span>
          <span style="font-size:.75rem;color:var(--muted)">300L · 1st Sem</span>
        </div>
        <div class="card-body">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.875rem">
            <div style="background:var(--light-bg);border-radius:var(--radius);padding:.875rem;text-align:center">
              <div style="font-size:1.6rem;font-weight:800;color:var(--primary);font-family:'Poppins',sans-serif"><?= number_format($gpaData['gpa'],2) ?></div>
              <div style="font-size:.72rem;color:var(--muted)">Semester GPA</div>
            </div>
            <div style="background:var(--light-bg);border-radius:var(--radius);padding:.875rem;text-align:center">
              <div style="font-size:1.6rem;font-weight:800;color:var(--primary);font-family:'Poppins',sans-serif"><?= $gpaData['total_units'] ?></div>
              <div style="font-size:.72rem;color:var(--muted)">Credit Units</div>
            </div>
            <div style="background:var(--light-bg);border-radius:var(--radius);padding:.875rem;text-align:center">
              <div style="font-size:1.6rem;font-weight:800;color:var(--primary);font-family:'Poppins',sans-serif"><?= $passCount ?></div>
              <div style="font-size:.72rem;color:var(--muted)">Courses Passed</div>
            </div>
            <div style="background:<?= $failCount>0?'#fff5f5':'var(--light-bg)' ?>;border-radius:var(--radius);padding:.875rem;text-align:center">
              <div style="font-size:1.6rem;font-weight:800;color:<?= $failCount>0?'var(--danger)':'var(--muted)' ?>;font-family:'Poppins',sans-serif"><?= $failCount ?></div>
              <div style="font-size:.72rem;color:var(--muted)">Failed</div>
            </div>
          </div>
          <div style="margin-top:.875rem;padding:.75rem;background:var(--light-green);border-radius:var(--radius-sm);display:flex;align-items:center;gap:.5rem;font-size:.82rem">
            <i class="fa-solid fa-circle-check" style="color:var(--primary)"></i>
            <strong style="color:var(--primary)">Quality Points: <?= number_format($gpaData['total_points'],1) ?></strong>
          </div>
        </div>
      </div>

      <!-- GPA Progress -->
      <div class="dashboard-card reveal reveal-delay-2">
        <div class="card-header">
          <span class="card-title"><i class="fa-solid fa-chart-line" style="color:var(--primary);margin-right:6px"></i>GPA Progress</span>
          <span style="font-size:.75rem;color:var(--muted)">All semesters</span>
        </div>
        <div class="card-body">
          <div style="height:140px"><canvas id="gpaTrendChart"></canvas></div>
          <div class="semester-gpa-list" style="margin-top:.875rem">
            <?php foreach($gpaHistory as $h):
              $label = substr($h['session_name'],0,4).'/'.(((int)substr($h['session_name'],0,4)+1)%100).' '.($h['semester']==='first'?'S1':'S2');
              $w = round($h['gpa']/5*100);
            ?>
            <div class="sem-gpa-item">
              <span class="sem-gpa-label" style="width:90px;font-size:.72rem"><?= $label ?></span>
              <div class="sem-gpa-bar"><div class="sem-gpa-fill" data-width="<?= $w ?>%" style="width:0%"></div></div>
              <span class="sem-gpa-value"><?= number_format($h['gpa'],2) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Results Table Wrapper Container -->
    <div style="background:white;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden" class="reveal">
      <div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary));padding:1rem 1.25rem;color:white;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem">
        <div style="font-family:'Poppins',sans-serif;font-size:.95rem;font-weight:700">
          <i class="fa-solid fa-table-list" style="margin-right:.4rem"></i>
          300 Level — 1st Semester 2024/2025 Results
        </div>
        <div class="no-print" style="display:flex;gap:.5rem">
          <button onclick="window.print()" class="btn btn-sm" style="background:rgba(255,255,255,.15);color:white;border:1px solid rgba(255,255,255,.3)">
            <i class="fa-solid fa-print"></i> Print
          </button>
          <a href="../api/export_results.php?session_id=3&semester=first" class="btn btn-sm" style="background:rgba(255,255,255,.15);color:white;border:1px solid rgba(255,255,255,.3)">
            <i class="fa-solid fa-file-csv"></i> CSV
          </a>
        </div>
      </div>

      <!-- Legend -->
      <div style="padding:.6rem 1.25rem;background:var(--light-bg);border-bottom:1px solid var(--border);display:flex;gap:1rem;font-size:.75rem;flex-wrap:wrap">
        <span style="display:flex;align-items:center;gap:.3rem"><span style="width:12px;height:12px;background:#f0faf4;border:1px solid #a5d6a7;border-radius:2px;display:inline-block"></span> Distinction</span>
        <span style="display:flex;align-items:center;gap:.3rem"><span style="width:12px;height:12px;background:#fff5f5;border:1px solid #ef9a9a;border-radius:2px;display:inline-block"></span> Failed</span>
        <span style="display:flex;align-items:center;gap:.3rem"><span style="width:12px;height:12px;background:#fffbf0;border:1px solid #ffe082;border-radius:2px;display:inline-block"></span> Low Pass</span>
      </div>

      <!-- Responsive Table Scrolling Architecture -->
      <div class="result-table-wrap">
        <div class="result-table-inner">
          
          <!-- Header row -->
          <div class="result-row header">
            <span><i class="fa-solid fa-book-open fa-fw" style="margin-right:.4rem"></i>Course</span>
            <span style="text-align:center">CA (40)</span>
            <span style="text-align:center">Exam (60)</span>
            <span style="text-align:center">Total</span>
            <span style="text-align:center">Grade</span>
            <span style="text-align:center">Points</span>
          </div>

          <?php foreach ($results as $r):
            $isDistinction = $r['grade']==='A';
            $isFail        = $r['grade']==='F';
            $isLow         = in_array($r['grade'],['D','E']);
            $rowClass = $isDistinction?'distinction':($isFail?'failed':($isLow?'low-pass':''));
          ?>
          <div class="result-row <?= $rowClass ?>">
            <span>
              <span style="font-family:'Poppins',sans-serif;font-weight:700;font-size:.85rem;color:<?= $isFail?'var(--danger)':($isDistinction?'var(--primary)':'var(--body-text)') ?>">
                <?= htmlspecialchars($r['course_code']) ?>
              </span>
              <span style="font-size:.78rem;color:var(--muted);margin-left:.3rem;display:block;margin-top:1px">
                <?= htmlspecialchars($r['course_name']) ?>
                <em style="font-style:normal;font-size:.7rem">(<?= $r['credit_units'] ?> units)</em>
              </span>
            </span>
            <span style="text-align:center"><?= $r['ca_score'] ?></span>
            <span style="text-align:center"><?= $r['exam_score'] ?></span>
            <span style="text-align:center;font-weight:800;font-size:.9rem;color:<?= $isFail?'var(--danger)':($r['total_score']>=70?'var(--primary)':'var(--body-text)') ?>">
              <?= $r['total_score'] ?>
            </span>
            <span style="text-align:center"><span class="grade-badge <?= $gradeCls[$r['grade']]??'' ?>"><?= $r['grade'] ?></span></span>
            <span style="text-align:center;font-weight:700;color:var(--primary)"><?= number_format($r['quality_points'],1) ?></span>
          </div>
          <?php endforeach; ?>

          <!-- Totals row -->
          <div class="result-row" style="background:var(--light-bg);font-weight:700;border-top:2px solid var(--border)">
            <span style="color:var(--primary)"><i class="fa-solid fa-sigma" style="margin-right:.4rem"></i>TOTALS / SEMESTER GPA</span>
            <span style="text-align:center"><?= array_sum(array_column($results,'ca_score')) ?></span>
            <span style="text-align:center"><?= array_sum(array_column($results,'exam_score')) ?></span>
            <span style="text-align:center"><?= array_sum(array_column($results,'total_score')) ?></span>
            <span style="text-align:center;color:var(--primary)">GPA</span>
            <span style="text-align:center;color:var(--primary);font-size:1rem"><?= number_format($gpaData['gpa'],2) ?></span>
          </div>

        </div>
      </div> <!-- /result-table-wrap -->

      <!-- Footer -->
      <div style="padding:.875rem 1.25rem;background:#f8fffe;border-top:1px solid var(--border);display:flex;align-items:center;flex-wrap:wrap;gap:1rem;font-size:.8rem">
        <span><i class="fa-solid fa-circle-info" style="color:var(--primary);margin-right:4px"></i><strong>Units:</strong> <?= $gpaData['total_units'] ?></span>
        <span><strong>Quality Pts:</strong> <?= number_format($gpaData['total_points'],1) ?></span>
        <span><strong>GPA:</strong> <strong style="color:var(--primary)"><?= number_format($gpaData['gpa'],2) ?></strong></span>
        <span style="margin-left:auto;padding:4px 14px;background:<?= $cgpaData['cgpa']>=4.5?'var(--primary)':($cgpaData['cgpa']>=3.5?'#1565c0':'var(--warning)') ?>;color:white;border-radius:50px;font-weight:600;font-size:.78rem">
          <i class="fa-solid fa-award" style="margin-right:4px"></i>
          <?= htmlspecialchars($cgpaData['classification']) ?>
        </span>
      </div>
    </div>

  </div><!-- /content -->
</main>
</div>

<div class="toast-container no-print"></div>
<script src="../js/main.js"></script>
<script>
// Animate GPA bars after slight delay
setTimeout(()=>{
  document.querySelectorAll('.sem-gpa-fill[data-width]').forEach(b=>b.style.width=b.dataset.width);
},500);
</script>
</body>
</html>
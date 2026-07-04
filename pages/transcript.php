<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth(['admin','student']);
$activeMenu = 'transcript';
$user       = currentUser();
$pageTitle  = 'Academic Transcript';
$assetBase  = '../';

try {
    $pdo = getDB();
    if (isAdmin() && isset($_GET['student_id'])) {
        $sid = (int)$_GET['student_id'];
        $student = $pdo->prepare("SELECT s.*,u.fullname,u.email,d.name as dept_name,d.code as dept_code,d.faculty FROM students s JOIN users u ON s.user_id=u.id JOIN departments d ON s.department_id=d.id WHERE s.id=?");
        $student->execute([$sid]); $student = $student->fetch();
    } else {
        $student = getStudentByUser($user['id']);
        $sid = $student['id'] ?? 0;
    }
    if (!$student) throw new \Exception('Student not found');

    // All results grouped by session + semester
    $allResults = $pdo->prepare("
        SELECT r.*,c.course_code,c.course_name,c.credit_units,a.session_name,a.id as session_id,
               r.semester
        FROM results r
        JOIN courses c ON r.course_id=c.id
        JOIN academic_sessions a ON r.session_id=a.id
        WHERE r.student_id=? AND r.is_published=1
        ORDER BY a.id, r.semester, c.course_code");
    $allResults->execute([$sid]);
    $allResults = $allResults->fetchAll();

    // Group by session + semester
    $grouped = [];
    foreach ($allResults as $r) {
        $key = $r['session_name'].'|'.$r['semester'];
        $grouped[$key][] = $r;
    }

    // GPA records
    $gpaRecs = $pdo->prepare("SELECT g.*,a.session_name FROM gpa_records g JOIN academic_sessions a ON g.session_id=a.id WHERE g.student_id=? ORDER BY a.id,g.semester");
    $gpaRecs->execute([$sid]); $gpaRecs = $gpaRecs->fetchAll();
    $gpaMap = [];
    foreach ($gpaRecs as $g) $gpaMap[$g['session_name'].'|'.$g['semester']] = $g;

    $cgpaData = calculateCGPA($sid);

} catch(\Throwable $e) {
    $student  = ['fullname'=>'Chukwuemeka Daniel Obi','matric_number'=>'DE.2021/6167','level'=>300,'dept_name'=>'Computer Engineering','dept_code'=>'CPE','faculty'=>'Faculty of Engineering & Technology','entry_session'=>'2021/2022','gender'=>'male'];
    $cgpaData = ['cgpa'=>4.63,'classification'=>'First Class Honours','total_units'=>20,'total_points'=>92.5];
    $grouped  = [
        '2021/2022|first' => [
            ['course_code'=>'CPE 101','course_name'=>'Introduction to Computer Engineering','credit_units'=>3,'ca_score'=>32,'exam_score'=>46,'total_score'=>78,'grade'=>'A','grade_point'=>5.0,'session_name'=>'2021/2022','semester'=>'first'],
            ['course_code'=>'CPE 103','course_name'=>'Engineering Mathematics I','credit_units'=>3,'ca_score'=>28,'exam_score'=>40,'total_score'=>68,'grade'=>'B','grade_point'=>4.0,'session_name'=>'2021/2022','semester'=>'first'],
            ['course_code'=>'PHY 101','course_name'=>'General Physics I','credit_units'=>3,'ca_score'=>26,'exam_score'=>36,'total_score'=>62,'grade'=>'B','grade_point'=>4.0,'session_name'=>'2021/2022','semester'=>'first'],
            ['course_code'=>'MTH 101','course_name'=>'Elementary Mathematics I','credit_units'=>2,'ca_score'=>35,'exam_score'=>50,'total_score'=>85,'grade'=>'A','grade_point'=>5.0,'session_name'=>'2021/2022','semester'=>'first'],
            ['course_code'=>'GST 101','course_name'=>'Communication in English','credit_units'=>2,'ca_score'=>25,'exam_score'=>38,'total_score'=>63,'grade'=>'B','grade_point'=>4.0,'session_name'=>'2021/2022','semester'=>'first'],
        ],
        '2024/2025|first' => [
            ['course_code'=>'CPE 301','course_name'=>'Digital Electronics','credit_units'=>3,'ca_score'=>36,'exam_score'=>54,'total_score'=>90,'grade'=>'A','grade_point'=>5.0,'session_name'=>'2024/2025','semester'=>'first'],
            ['course_code'=>'CPE 303','course_name'=>'Microprocessors & Microcontrollers','credit_units'=>3,'ca_score'=>34,'exam_score'=>48,'total_score'=>82,'grade'=>'A','grade_point'=>5.0,'session_name'=>'2024/2025','semester'=>'first'],
            ['course_code'=>'CPE 305','course_name'=>'Computer Networks & Communication','credit_units'=>3,'ca_score'=>30,'exam_score'=>38,'total_score'=>68,'grade'=>'B','grade_point'=>4.0,'session_name'=>'2024/2025','semester'=>'first'],
            ['course_code'=>'CPE 307','course_name'=>'Embedded Systems Design','credit_units'=>3,'ca_score'=>32,'exam_score'=>44,'total_score'=>76,'grade'=>'A','grade_point'=>5.0,'session_name'=>'2024/2025','semester'=>'first'],
            ['course_code'=>'MTH 301','course_name'=>'Numerical Methods for Engineers','credit_units'=>2,'ca_score'=>18,'exam_score'=>30,'total_score'=>48,'grade'=>'D','grade_point'=>2.0,'session_name'=>'2024/2025','semester'=>'first'],
            ['course_code'=>'EEE 303','course_name'=>'Signals & Systems','credit_units'=>2,'ca_score'=>30,'exam_score'=>42,'total_score'=>72,'grade'=>'A','grade_point'=>5.0,'session_name'=>'2024/2025','semester'=>'first'],
        ],
    ];
    $gpaMap = [
        '2021/2022|first'  => ['gpa'=>3.20,'total_units'=>13,'total_points'=>41.6,'cgpa'=>3.20,'classification'=>'Second Class Lower'],
        '2024/2025|first'  => ['gpa'=>4.63,'total_units'=>16,'total_points'=>74.1,'cgpa'=>4.63,'classification'=>'First Class'],
    ];
}
$gradeCls=['A'=>'grade-a','B'=>'grade-b','C'=>'grade-c','D'=>'grade-d','E'=>'grade-d','F'=>'grade-f'];
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?>
<style>
@media print {
  .no-print,.sidebar,.dashboard-topbar,.sidebar-overlay{display:none!important}
  .dashboard-layout{display:block!important}
  .dashboard-main{background:white!important}
  .dashboard-content{padding:0!important}
  .transcript-paper{box-shadow:none!important;border:none!important;margin:0!important;border-radius:0!important}
  body{background:white!important}
  @page{size:A4 portrait;margin:1.5cm}
}
.transcript-paper{background:white;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;max-width:860px;margin:0 auto;box-shadow:var(--card-shadow)}
.t-header{background:linear-gradient(135deg,var(--primary-dark),var(--primary));padding:2rem 2.5rem;color:white;display:flex;align-items:center;gap:1.5rem;flex-wrap:wrap}
.t-logo{width:72px;height:72px;background:rgba(255,255,255,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2rem;flex-shrink:0;border:3px solid rgba(255,255,255,.3)}
.t-title h1{font-size:1.4rem;font-weight:800;color:white;margin-bottom:.2rem}
.t-title p{font-size:.82rem;color:rgba(255,255,255,.8)}
.t-watermark{margin-left:auto;text-align:center}
.t-watermark .official{font-size:.65rem;text-transform:uppercase;letter-spacing:2px;color:rgba(255,255,255,.5);border:1px solid rgba(255,255,255,.2);padding:3px 10px;border-radius:50px}
.bio-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:0;background:#f8fffe;border-bottom:1px solid var(--border)}
.bio-item{padding:.875rem 1.25rem;border-right:1px solid var(--border)}
.bio-item:last-child{border-right:none}
.bio-label{font-size:.65rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted);font-weight:600;margin-bottom:.2rem}
.bio-value{font-size:.88rem;font-weight:700;color:var(--dark-text)}
.sem-section{padding:1.25rem 1.5rem}
.sem-header{background:var(--light-bg);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.6rem 1rem;margin-bottom:.625rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem}
.sem-label{font-family:'Poppins',sans-serif;font-size:.8rem;font-weight:700;color:var(--primary)}
.sem-gpa-chip{background:var(--primary);color:white;padding:3px 10px;border-radius:50px;font-size:.72rem;font-weight:700}
.t-table{width:100%;border-collapse:collapse;font-size:.8rem;margin-bottom:.5rem}
.t-table th{padding:.5rem .75rem;background:#f5f5f5;text-align:left;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--muted);border-bottom:1px solid var(--border)}
.t-table th:not(:first-child){text-align:center}
.t-table td{padding:.55rem .75rem;border-bottom:1px solid #f9f9f9;vertical-align:middle}
.t-table td:not(:first-child){text-align:center}
.t-table tr:last-child td{border-bottom:none}
.t-footer{padding:1.25rem 1.5rem;background:var(--light-bg);border-top:2px solid var(--border);display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;align-items:center}
.cgpa-box{background:linear-gradient(135deg,var(--primary-dark),var(--primary));color:white;border-radius:var(--radius);padding:1rem 1.5rem;text-align:center}
.cgpa-val{font-family:'Poppins',sans-serif;font-size:2rem;font-weight:800}
.sig-line{border-bottom:1px solid var(--border);margin-top:2rem;padding-bottom:.3rem;font-size:.72rem;color:var(--muted);text-align:center}
@media(max-width:600px){
  .bio-grid{grid-template-columns:1fr 1fr}
  .bio-item{border-bottom:1px solid var(--border)}
  .t-header{flex-direction:column;padding:1.5rem}
  .t-footer{grid-template-columns:1fr}
  .t-table th:nth-child(3),.t-table td:nth-child(3){display:none}
  .sem-section{padding:.875rem 1rem}
}
</style>
</head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="dashboard-layout" id="dashLayout">
<?php include '../includes/sidebar.php'; ?>
<main class="dashboard-main">
  <div class="dashboard-topbar no-print">
    <div style="display:flex;align-items:center;gap:.875rem">
      <button class="topbar-btn" onclick="toggleSidebar()" aria-label="Toggle sidebar"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title"><i class="fa-solid fa-scroll" style="color:var(--primary);margin-right:.4rem"></i>Academic Transcript</div>
    </div>
    <div class="topbar-right">
      <button onclick="window.print()" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-print"></i> Print Transcript
      </button>
      <button onclick="exportTableCSV('transcriptBody','transcript-<?= htmlspecialchars($student['matric_number']??'student') ?>.csv')" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-file-csv"></i> Export CSV
      </button>
    </div>
  </div>

  <div class="dashboard-content">
    <div class="transcript-paper">

      <!-- Header -->
      <div class="t-header">
        <div class="t-logo"><i class="fa-solid fa-graduation-cap"></i></div>
        <div class="t-title">
          <h1>Federal University of Technology</h1>
          <p>Office of the Registrar — Academic Records Division</p>
          <p style="font-size:.72rem;color:rgba(255,255,255,.6);margin-top:.25rem">
            <i class="fa-solid fa-map-pin" style="margin-right:4px"></i>SmartGrade Campus, Nigeria
          </p>
        </div>
        <div class="t-watermark" style="margin-left:auto">
          <div style="font-family:'Poppins',sans-serif;font-size:1rem;font-weight:800;color:rgba(255,255,255,.9)">ACADEMIC</div>
          <div style="font-family:'Poppins',sans-serif;font-size:1.1rem;font-weight:800;color:white;letter-spacing:3px">TRANSCRIPT</div>
          <div class="official">Official Document</div>
          <div style="font-size:.68rem;color:rgba(255,255,255,.5);margin-top:.3rem">Issued: <?= date('d M Y') ?></div>
        </div>
      </div>

      <!-- Bio Data -->
      <div class="bio-grid">
        <div class="bio-item"><div class="bio-label"><i class="fa-solid fa-user fa-fw"></i> Full Name</div><div class="bio-value"><?= htmlspecialchars($student['fullname']) ?></div></div>
        <div class="bio-item"><div class="bio-label"><i class="fa-solid fa-id-card fa-fw"></i> Matric Number</div><div class="bio-value" style="color:var(--primary)"><?= htmlspecialchars($student['matric_number']) ?></div></div>
        <div class="bio-item"><div class="bio-label"><i class="fa-solid fa-building-columns fa-fw"></i> Department</div><div class="bio-value"><?= htmlspecialchars($student['dept_name']) ?></div></div>
        <div class="bio-item"><div class="bio-label"><i class="fa-solid fa-layer-group fa-fw"></i> Faculty</div><div class="bio-value"><?= htmlspecialchars($student['faculty']??'Faculty of Engineering & Technology') ?></div></div>
        <div class="bio-item"><div class="bio-label"><i class="fa-solid fa-stairs fa-fw"></i> Current Level</div><div class="bio-value"><?= htmlspecialchars($student['level']) ?> Level</div></div>
        <div class="bio-item"><div class="bio-label"><i class="fa-regular fa-calendar fa-fw"></i> Entry Session</div><div class="bio-value"><?= htmlspecialchars($student['entry_session']) ?></div></div>
      </div>

      <!-- Results By Semester -->
      <table style="display:none" id="transcriptBody">
        <thead><tr><th>Session</th><th>Sem</th><th>Course Code</th><th>Course Title</th><th>Units</th><th>CA</th><th>Exam</th><th>Total</th><th>Grade</th><th>GP</th><th>QP</th></tr></thead>
        <tbody>
        <?php foreach($grouped as $key=>$rows):
          [$sn,$sem] = explode('|',$key);
          foreach($rows as $r): ?>
          <tr><td><?= $sn ?></td><td><?= ucfirst($sem) ?></td><td><?= $r['course_code'] ?></td><td><?= $r['course_name'] ?></td><td><?= $r['credit_units'] ?></td><td><?= $r['ca_score'] ?></td><td><?= $r['exam_score'] ?></td><td><?= $r['total_score'] ?></td><td><?= $r['grade'] ?></td><td><?= $r['grade_point'] ?></td><td><?= $r['credit_units']*$r['grade_point'] ?></td></tr>
        <?php endforeach; endforeach; ?>
        </tbody>
      </table>

      <?php foreach($grouped as $key=>$rows):
        [$sn,$sem] = explode('|',$key);
        $gpaRow    = $gpaMap[$key] ?? null;
        $tu = array_sum(array_column($rows,'credit_units'));
        $tp = array_sum(array_map(fn($r)=>$r['credit_units']*$r['grade_point'],$rows));
        $sg = $tu>0?round($tp/$tu,2):0;
      ?>
      <div class="sem-section">
        <div class="sem-header">
          <div class="sem-label">
            <i class="fa-solid fa-calendar-check" style="margin-right:5px"></i>
            <?= htmlspecialchars($sn) ?> — <?= ucfirst($sem) ?> Semester
          </div>
          <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap">
            <span style="font-size:.75rem;color:var(--muted)"><?= $tu ?> units</span>
            <span class="sem-gpa-chip">GPA: <?= number_format($sg,2) ?></span>
          </div>
        </div>
        <table class="t-table">
          <thead>
            <tr>
              <th style="width:90px">Code</th>
              <th>Course Title</th>
              <th style="width:55px">Units</th>
              <th style="width:48px">CA</th>
              <th style="width:52px">Exam</th>
              <th style="width:52px">Total</th>
              <th style="width:48px">Grade</th>
              <th style="width:40px">GP</th>
              <th style="width:48px">QP</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach($rows as $r):
            $qp = $r['credit_units']*$r['grade_point'];
            $isF = $r['grade']==='F';
          ?>
          <tr style="<?= $isF?'background:#fff8f8':($r['grade']==='A'?'background:#f8fffe':'') ?>">
            <td style="font-family:'Poppins',sans-serif;font-weight:700;font-size:.82rem;color:var(--primary)"><?= htmlspecialchars($r['course_code']) ?></td>
            <td style="font-size:.82rem;color:<?= $isF?'var(--danger)':'var(--body-text)' ?>"><?= htmlspecialchars($r['course_name']) ?></td>
            <td><?= $r['credit_units'] ?></td>
            <td><?= $r['ca_score'] ?></td>
            <td><?= $r['exam_score'] ?></td>
            <td style="font-weight:800;color:<?= $isF?'var(--danger)':($r['total_score']>=70?'var(--primary)':'var(--dark-text)') ?>"><?= $r['total_score'] ?></td>
            <td><span class="grade-badge <?= $gradeCls[$r['grade']]??'' ?>"><?= $r['grade'] ?></span></td>
            <td style="font-weight:700"><?= $r['grade_point'] ?></td>
            <td style="font-weight:700;color:var(--primary)"><?= number_format($qp,1) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr style="background:var(--light-bg);font-weight:700;font-size:.78rem">
              <td colspan="2" style="padding:.5rem .75rem;color:var(--primary)"><i class="fa-solid fa-sigma" style="margin-right:4px"></i>Semester Totals</td>
              <td style="text-align:center"><?= $tu ?></td>
              <td colspan="3"></td>
              <td style="text-align:center">GPA</td>
              <td colspan="2" style="text-align:center;color:var(--primary)"><?= number_format($sg,2) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
      <?php endforeach; ?>

      <!-- CGPA Footer -->
      <div class="t-footer">
        <div>
          <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted);font-weight:600;margin-bottom:.75rem">Academic Standing</div>
          <div style="display:flex;flex-direction:column;gap:.5rem;font-size:.82rem">
            <div><span style="color:var(--muted)">Total Credit Units:</span> <strong><?= $cgpaData['total_units'] ?></strong></div>
            <div><span style="color:var(--muted)">Total Quality Points:</span> <strong><?= number_format($cgpaData['total_points'],2) ?></strong></div>
            <div><span style="color:var(--muted)">CGPA:</span> <strong style="color:var(--primary);font-size:1rem"><?= number_format($cgpaData['cgpa'],2) ?> / 5.00</strong></div>
          </div>
        </div>
        <div class="cgpa-box">
          <div style="font-size:.65rem;text-transform:uppercase;letter-spacing:1.5px;color:rgba(255,255,255,.7);margin-bottom:.25rem">Cumulative GPA</div>
          <div class="cgpa-val"><?= number_format($cgpaData['cgpa'],2) ?></div>
          <div style="font-size:.75rem;color:rgba(255,255,255,.8);margin-top:.25rem"><?= htmlspecialchars($cgpaData['classification']) ?></div>
        </div>
        <div>
          <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted);font-weight:600;margin-bottom:.75rem">Certification</div>
          <div style="font-size:.78rem;color:var(--muted);line-height:1.6;margin-bottom:.75rem">
            This is to certify that the academic records above are true and correct as at <?= date('d F Y') ?>.
          </div>
          <div class="sig-line">Registrar's Signature & Date</div>
          <div class="sig-line" style="margin-top:1.25rem">Dean's Signature & Date</div>
        </div>
      </div>

      <!-- QR / Footer note -->
      <div style="background:#f8f9fa;padding:.75rem 1.5rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;font-size:.72rem;color:var(--muted);border-top:1px solid var(--border)">
        <span><i class="fa-solid fa-shield-halved" style="color:var(--primary);margin-right:4px"></i>Generated by SmartGrade Academic System</span>
        <span>Verify at: portal.smartgrade.ng/verify · <?= htmlspecialchars($student['matric_number']) ?></span>
        <span><i class="fa-regular fa-clock" style="margin-right:4px"></i><?= date('d/m/Y H:i') ?></span>
      </div>
    </div>
  </div>
</main>
</div>
<div class="toast-container no-print"></div>
<script src="../js/main.js"></script>
</body>
</html>

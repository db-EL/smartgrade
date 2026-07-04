<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth(['admin','lecturer']);
$activeMenu = 'scores';
$user       = currentUser();
$pageTitle  = 'Enter Scores';
$assetBase  = '../';

$flash = ''; $flashType = '';

// Handle bulk score save
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save_scores') {
    if (!verifyCsrf($_POST['csrf_token']??'')) {
        $flash = 'Invalid security token.'; $flashType = 'error';
    } else {
        $courseId  = (int)($_POST['course_id']??0);
        $sessionId = (int)($_POST['session_id']??0);
        $semester  = in_array($_POST['semester']??'',['first','second'])?$_POST['semester']:'first';
        $saved = 0; $errors = [];

        if (!$courseId || !$sessionId) {
            $flash = 'Please select a course and session.'; $flashType = 'error';
        } else {
            try {
                $pdo = getDB();
                // Verify lecturer owns course (skip for admin)
                if (isLecturer()) {
                    $chk = $pdo->prepare("SELECT id FROM courses WHERE id=? AND lecturer_id=?");
                    $chk->execute([$courseId, $user['id']]);
                    if (!$chk->fetch()) { $flash='You are not assigned to this course.'; $flashType='error'; goto done; }
                }
                $pdo->beginTransaction();
                $studentIds = $_POST['student_id'] ?? [];
                $caScores   = $_POST['ca_score']   ?? [];
                $exScores   = $_POST['exam_score']  ?? [];

                foreach ($studentIds as $idx => $sid) {
                    $sid   = (int)$sid;
                    $ca    = sanitizeFloat($caScores[$idx]??0, 0, 40);
                    $exam  = sanitizeFloat($exScores[$idx]??0, 0, 60);
                    if ($sid && ($ca > 0 || $exam > 0)) {
                        $ok = saveResult($sid,$courseId,$ca,$exam,$sessionId,$semester,$user['id']);
                        if ($ok) $saved++; else $errors[] = $sid;
                    }
                }
                $pdo->commit();
                $flash = "$saved score(s) saved successfully!"; $flashType = 'success';
                if ($errors) $flash .= ' ('.count($errors).' errors.)';
            } catch(\Throwable $e) {
                if(isset($pdo)) $pdo->rollBack();
                $flash = 'Error: '.$e->getMessage(); $flashType='error';
            }
        }
        done:;
    }
}

// Load data
try {
    $pdo       = getDB();
    $sessions  = $pdo->query("SELECT * FROM academic_sessions ORDER BY id DESC")->fetchAll();
    $curSes    = $pdo->query("SELECT id,session_name FROM academic_sessions WHERE is_current=1 LIMIT 1")->fetch();
    $sesId     = $curSes ? (int)$curSes['id'] : 3;
    $sesName   = $curSes['session_name'] ?? '2024/2025';

    if (isAdmin()) {
        $myCourses = $pdo->prepare("
            SELECT c.*,d.name as dept_name,d.code as dept_code,
                   u.fullname as lecturer_name,
                   (SELECT COUNT(*) FROM results r WHERE r.course_id=c.id) as result_count
            FROM courses c JOIN departments d ON c.department_id=d.id
            LEFT JOIN users u ON c.lecturer_id=u.id
            WHERE c.session_id=? AND c.is_active=1 ORDER BY c.level,c.course_code");
        $myCourses->execute([$sesId]);
    } else {
        $myCourses = $pdo->prepare("
            SELECT c.*,d.name as dept_name,d.code as dept_code,
                   (SELECT COUNT(*) FROM results r WHERE r.course_id=c.id) as result_count
            FROM courses c JOIN departments d ON c.department_id=d.id
            WHERE c.lecturer_id=? AND c.session_id=? AND c.is_active=1
            ORDER BY c.level, c.course_code");
        $myCourses->execute([$user['id'], $sesId]);
    }
    $myCourses = $myCourses->fetchAll();

    // Selected course
    $selectedCourseId = (int)($_GET['course_id'] ?? ($_POST['course_id'] ?? ($myCourses[0]['id'] ?? 0)));
    $selectedCourse   = null;
    $courseStudents   = [];

    if ($selectedCourseId) {
        foreach ($myCourses as $c) {
            if ($c['id'] == $selectedCourseId) { $selectedCourse = $c; break; }
        }
        if ($selectedCourse) {
            // Get students in this dept+level
            $st = $pdo->prepare("
                SELECT s.id, s.matric_number, s.level, u.fullname,
                       r.ca_score, r.exam_score, r.total_score, r.grade, r.grade_point
                FROM students s JOIN users u ON s.user_id=u.id
                LEFT JOIN results r ON r.student_id=s.id AND r.course_id=? AND r.session_id=?
                WHERE s.department_id=? AND s.level=?
                ORDER BY u.fullname");
            $st->execute([$selectedCourseId, $sesId, $selectedCourse['department_id'], $selectedCourse['level']]);
            $courseStudents = $st->fetchAll();
        }
    }
} catch(\Throwable $e) {
    $sessions=[]; $sesName='2024/2025'; $sesId=3; $myCourses=[]; $courseStudents=[]; $selectedCourse=null; $selectedCourseId=0;
}

// Demo data
if (empty($myCourses)) {
    $myCourses = [
        ['id'=>1,'course_code'=>'CPE 301','course_name'=>'Digital Electronics','credit_units'=>3,'level'=>300,'semester'=>'first','dept_name'=>'Computer Engineering','dept_code'=>'CPE','result_count'=>0,'department_id'=>1],
        ['id'=>2,'course_code'=>'CPE 303','course_name'=>'Microprocessors & Microcontrollers','credit_units'=>3,'level'=>300,'semester'=>'first','dept_name'=>'Computer Engineering','dept_code'=>'CPE','result_count'=>0,'department_id'=>1],
    ];
    $selectedCourse   = $myCourses[0];
    $selectedCourseId = 1;
}
if (empty($courseStudents)) {
    $courseStudents = [
        ['id'=>1,'matric_number'=>'DE.2021/6167','fullname'=>'Chukwuemeka Daniel Obi','level'=>300,'ca_score'=>null,'exam_score'=>null,'grade'=>null],
        ['id'=>2,'matric_number'=>'DE.2021/6168','fullname'=>'Fatima Bello Abubakar','level'=>300,'ca_score'=>null,'exam_score'=>null,'grade'=>null],
        ['id'=>3,'matric_number'=>'DE.2021/6169','fullname'=>'Taiwo Adewale Abiodun','level'=>300,'ca_score'=>null,'exam_score'=>null,'grade'=>null],
        ['id'=>4,'matric_number'=>'DE.2021/6170','fullname'=>'Amaka Chidinma Osei','level'=>300,'ca_score'=>null,'exam_score'=>null,'grade'=>null],
        ['id'=>5,'matric_number'=>'DE.2021/6171','fullname'=>'Oluwaseun Michael Adeyemi','level'=>300,'ca_score'=>null,'exam_score'=>null,'grade'=>null],
        ['id'=>6,'matric_number'=>'DE.2021/6172','fullname'=>'Nnamdi Victor Eze','level'=>300,'ca_score'=>null,'exam_score'=>null,'grade'=>null],
    ];
}
$gradeCls=['A'=>'grade-a','B'=>'grade-b','C'=>'grade-c','D'=>'grade-d','E'=>'grade-d','F'=>'grade-f'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .responsive-score-grid {
            display: grid;
            grid-template-columns: 240px 1fr;
            gap: 1.5rem;
            align-items: start;
        }
        .responsive-stats-strip {
            background: white;
            border-left: 1px solid var(--border);
            border-right: 1px solid var(--border);
            display: flex;
            flex-wrap: wrap;
            gap: 0;
        }
        .responsive-stats-item {
            flex: 1;
            min-width: 100px;
            padding: .75rem .5rem;
            text-align: center;
        }
        @media (max-width: 992px) {
            .responsive-score-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 576px) {
            .responsive-stats-item {
                flex: calc(50% - 1px);
                border-bottom: 1px solid var(--border);
            }
            .responsive-stats-item:nth-child(even) {
                border-right: none !important;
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
      <div class="topbar-title"><i class="fa-solid fa-pen-to-square" style="color:var(--primary);margin-right:.4rem"></i>Enter Scores</div>
    </div>
    <div class="topbar-right">
      <span style="font-size:.78rem;color:var(--muted)" class="topbar-hide-sm"><?= htmlspecialchars($sesName) ?></span>
      <?php if(isLecturer()): ?>
        <a href="my-courses.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-circle-plus"></i> Add Course</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="dashboard-content">
    <?php if ($flash): ?>
      <div class="flash-<?= $flashType ?>"><i class="fa-solid fa-<?= $flashType==='success'?'circle-check':'circle-xmark' ?>"></i> <?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <div class="responsive-score-grid">

      <!-- Course Selector Sidebar -->
      <div style="background:white;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden" class="reveal">
        <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);font-family:'Poppins',sans-serif;font-size:.875rem;font-weight:600;background:var(--light-bg)">
          <i class="fa-solid fa-list" style="color:var(--primary);margin-right:6px"></i>Select Course
        </div>
        <?php if(empty($myCourses)): ?>
          <div style="padding:2rem;text-align:center;color:var(--muted)">
            <i class="fa-solid fa-book-open" style="font-size:2rem;display:block;margin-bottom:.75rem"></i>
            No courses assigned.<br>
            <a href="my-courses.php" class="btn btn-primary btn-sm" style="margin-top:.75rem"><i class="fa-solid fa-plus"></i> Add Course</a>
          </div>
        <?php else: ?>
          <div style="display:flex;flex-direction:column;gap:0">
          <?php foreach($myCourses as $c):
            $active = $c['id']==$selectedCourseId;
            $done   = $c['result_count']>0;
          ?>
            <a href="enter-scores.php?course_id=<?= $c['id'] ?>"
               style="display:flex;align-items:center;gap:.75rem;padding:.875rem 1.25rem;border-bottom:1px solid #f5f5f5;text-decoration:none;background:<?= $active?'var(--light-green)':'white' ?>;border-left:<?= $active?'3px solid var(--primary)':'3px solid transparent' ?>;transition:var(--transition-fast)"
               onmouseover="if(!<?= $active?'true':'false' ?>)this.style.background='#fafffe'"
               onmouseout="if(!<?= $active?'true':'false' ?>)this.style.background='white'">
              <div style="flex:1;min-width:0">
                <div style="font-family:'Poppins',sans-serif;font-weight:700;font-size:.85rem;color:<?= $active?'var(--primary)':'var(--dark-text)' ?>"><?= htmlspecialchars($c['course_code']) ?></div>
                <div style="font-size:.72rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($c['course_name']) ?></div>
              </div>
              <?php if($done): ?>
                <i class="fa-solid fa-circle-check" style="color:var(--primary);flex-shrink:0;font-size:.85rem"></i>
              <?php else: ?>
                <i class="fa-regular fa-circle" style="color:var(--muted);flex-shrink:0;font-size:.85rem"></i>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Score Entry Panel -->
      <div style="display:flex;flex-direction:column;gap:1rem;min-width:0">
        <?php if($selectedCourse): ?>
        <form method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="action"    value="save_scores">
          <input type="hidden" name="course_id" value="<?= $selectedCourse['id'] ?>">
          <input type="hidden" name="session_id" value="<?= $sesId ?>">
          <input type="hidden" name="semester"  value="<?= htmlspecialchars($selectedCourse['semester']) ?>">

          <!-- Course header -->
          <div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary));border-radius:var(--radius-lg) var(--radius-lg) 0 0;padding:1.25rem 1.5rem;color:white;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem">
            <div>
              <div style="font-family:'Poppins',sans-serif;font-size:1rem;font-weight:700"><?= htmlspecialchars($selectedCourse['course_code']) ?> — <?= htmlspecialchars($selectedCourse['course_name']) ?></div>
              <div style="font-size:.78rem;color:rgba(255,255,255,.7);margin-top:2px">
                <?= $selectedCourse['level'] ?>L · <?= ucfirst($selectedCourse['semester']) ?> Semester · <?= $selectedCourse['credit_units'] ?> Units · <?= htmlspecialchars($selectedCourse['dept_name']) ?>
              </div>
            </div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
              <input type="text" id="searchStudent" placeholder="🔍 Search student…" oninput="filterStudents(this.value)"
                style="padding:.4rem .75rem;border:1px solid rgba(255,255,255,.3);border-radius:var(--radius-sm);background:rgba(255,255,255,.12);color:white;font-size:.82rem;outline:none;width:170px">
              <button type="button" onclick="fillDemo()" class="btn btn-sm" style="background:rgba(255,255,255,.15);color:white;border:1px solid rgba(255,255,255,.3)">
                <i class="fa-solid fa-dice"></i> Demo
              </button>
              <button type="button" onclick="clearScores()" class="btn btn-sm" style="background:rgba(255,255,255,.15);color:white;border:1px solid rgba(255,255,255,.3)">
                <i class="fa-solid fa-eraser"></i> Clear
              </button>
              <button type="submit" class="btn btn-sm" style="background:white;color:var(--primary);font-weight:700">
                <i class="fa-solid fa-floppy-disk"></i> Save All
              </button>
            </div>
          </div>

          <!-- Stats strip -->
          <div class="responsive-stats-strip">
            <?php
            $strips=[
              ['id'=>'ss-entered','label'=>'Entered','color'=>'green'],
              ['id'=>'ss-avg','label'=>'Class Avg','color'=>'blue'],
              ['id'=>'ss-highest','label'=>'Highest','color'=>'green'],
              ['id'=>'ss-lowest','label'=>'Lowest','color'=>'orange'],
              ['id'=>'ss-pass','label'=>'Pass Rate','color'=>'green'],
              ['id'=>'ss-fail','label'=>'Failing','color'=>'red'],
            ];
            $stripColors=['green'=>'var(--primary)','blue'=>'var(--info)','orange'=>'var(--warning)','red'=>'var(--danger)'];
            foreach($strips as $i=>$s): ?>
            <div class="responsive-stats-item" style="border-right:<?= $i<count($strips)-1?'1px solid var(--border)':'none' ?>">
              <div id="<?= $s['id'] ?>" style="font-family:'Poppins',sans-serif;font-size:1.2rem;font-weight:700;color:<?= $stripColors[$s['color']] ?>">—</div>
              <div style="font-size:.68rem;color:var(--muted);text-transform:uppercase;letter-spacing:.5px"><?= $s['label'] ?></div>
            </div>
            <?php endforeach; ?>
          </div>

          <!-- Score Table -->
          <div style="background:white;border:1px solid var(--border);border-top:none;border-radius:0 0 var(--radius-lg) var(--radius-lg);overflow:hidden">
            <div style="overflow-x:auto;-webkit-overflow-scrolling:touch">
              <table style="width:100%;border-collapse:collapse;min-width:720px" id="scoreMainTable">
                <thead>
                  <tr style="background:var(--light-bg)">
                    <th style="padding:.65rem 1rem;text-align:left;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);border-bottom:2px solid var(--border);width:36px">#</th>
                    <th style="padding:.65rem 1rem;text-align:left;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);border-bottom:2px solid var(--border)">Student</th>
                    <th style="padding:.65rem 1rem;text-align:left;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);border-bottom:2px solid var(--border)">Matric No.</th>
                    <th style="padding:.65rem 1rem;text-align:center;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);border-bottom:2px solid var(--border)">CA <small style="font-weight:400;text-transform:none">(max 40)</small></th>
                    <th style="padding:.65rem 1rem;text-align:center;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);border-bottom:2px solid var(--border)">Exam <small style="font-weight:400;text-transform:none">(max 60)</small></th>
                    <th style="padding:.65rem 1rem;text-align:center;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);border-bottom:2px solid var(--border)">Total</th>
                    <th style="padding:.65rem 1rem;text-align:center;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);border-bottom:2px solid var(--border)">Grade</th>
                    <th style="padding:.65rem 1rem;text-align:center;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);border-bottom:2px solid var(--border)">GP</th>
                    <th style="padding:.65rem 1rem;text-align:center;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);border-bottom:2px solid var(--border)">Remark</th>
                  </tr>
                </thead>
                <tbody id="scoreBody">
                  <?php foreach($courseStudents as $i=>$s):
                    $hasSaved = $s['ca_score'] !== null;
                  ?>
                  <tr class="score-row <?= $hasSaved?'saved-row':'' ?>" id="row-<?= $s['id'] ?>" data-name="<?= strtolower(htmlspecialchars($s['fullname'])) ?>">
                    <td style="padding:.55rem 1rem;border-bottom:1px solid #f5f5f5;color:var(--muted);font-size:.75rem"><?= $i+1 ?></td>
                    <td style="padding:.55rem 1rem;border-bottom:1px solid #f5f5f5">
                      <div style="font-weight:600;font-size:.84rem"><?= htmlspecialchars($s['fullname']) ?></div>
                      <input type="hidden" name="student_id[]" value="<?= $s['id'] ?>">
                    </td>
                    <td style="padding:.55rem 1rem;border-bottom:1px solid #f5f5f5;font-family:'Poppins',sans-serif;font-size:.78rem;font-weight:700;color:var(--primary)"><?= htmlspecialchars($s['matric_number']) ?></td>
                    <td style="padding:.55rem 1rem;border-bottom:1px solid #f5f5f5;text-align:center">
                      <input type="number" class="score-input ca-inp" name="ca_score[]" id="ca-<?= $s['id'] ?>"
                             min="0" max="40" step="0.5" placeholder="0"
                             value="<?= $hasSaved?$s['ca_score']:'' ?>"
                             oninput="onScoreInput(<?= $s['id'] ?>)"
                             onkeydown="tabNav(event,<?= $s['id'] ?>,'ca')"
                             style="width:72px;padding:.35rem .5rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;text-align:center;outline:none;transition:border-color .2s;font-family:'Inter',sans-serif">
                    </td>
                    <td style="padding:.55rem 1rem;border-bottom:1px solid #f5f5f5;text-align:center">
                      <input type="number" class="score-input ex-inp" name="exam_score[]" id="ex-<?= $s['id'] ?>"
                             min="0" max="60" step="0.5" placeholder="0"
                             value="<?= $hasSaved?$s['exam_score']:'' ?>"
                             oninput="onScoreInput(<?= $s['id'] ?>)"
                             onkeydown="tabNav(event,<?= $s['id'] ?>,'ex')"
                             style="width:72px;padding:.35rem .5rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;text-align:center;outline:none;transition:border-color .2s;font-family:'Inter',sans-serif">
                    </td>
                    <td style="padding:.55rem 1rem;border-bottom:1px solid #f5f5f5;text-align:center">
                      <span id="tot-<?= $s['id'] ?>" style="font-family:'Poppins',sans-serif;font-weight:800;font-size:.95rem;color:var(--dark-text)">
                        <?= $hasSaved?$s['total_score']:'—' ?>
                      </span>
                    </td>
                    <td style="padding:.55rem 1rem;border-bottom:1px solid #f5f5f5;text-align:center">
                      <span id="gr-<?= $s['id'] ?>" class="grade-badge <?= $hasSaved?($gradeCls[$s['grade']]??''):'' ?>">
                        <?= $hasSaved?htmlspecialchars($s['grade']):'—' ?>
                      </span>
                    </td>
                    <td style="padding:.55rem 1rem;border-bottom:1px solid #f5f5f5;text-align:center;font-weight:700;color:var(--primary)" id="gp-<?= $s['id'] ?>">
                      <?= $hasSaved?$s['grade_point']:'—' ?>
                    </td>
                    <td style="padding:.55rem 1rem;border-bottom:1px solid #f5f5f5;text-align:center;font-size:.75rem;color:var(--muted)" id="rm-<?= $s['id'] ?>">
                      <?php
                      if ($hasSaved) {
                        $rmks=['A'=>'Excellent','B'=>'Very Good','C'=>'Good','D'=>'Pass','E'=>'Cond. Pass','F'=>'Fail'];
                        echo htmlspecialchars($rmks[$s['grade']]??'—');
                      } else echo '—';
                      ?>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot>
                  <tr style="background:var(--light-bg);font-weight:700;font-size:.8rem">
                    <td colspan="3" style="padding:.75rem 1rem;color:var(--primary)"><i class="fa-solid fa-sigma" style="margin-right:4px"></i>Class Statistics</td>
                    <td style="text-align:center;padding:.75rem 1rem" id="f-ca">—</td>
                    <td style="text-align:center;padding:.75rem 1rem" id="f-ex">—</td>
                    <td style="text-align:center;padding:.75rem 1rem" id="f-tot">—</td>
                    <td colspan="3" style="padding:.75rem 1rem;text-align:center;color:var(--muted);font-weight:400">Averages (live)</td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <!-- Bottom bar -->
            <div style="padding:.875rem 1.25rem;border-top:1px solid var(--border);background:var(--light-bg);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem">
              <div style="font-size:.8rem;color:var(--muted)">
                <i class="fa-solid fa-keyboard" style="margin-right:4px"></i>
                Press <kbd style="background:white;border:1px solid var(--border);border-radius:4px;padding:1px 6px;font-size:.75rem">Enter</kbd> to move to next row
              </div>
              <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                <button type="button" onclick="exportTableCSV('scoreMainTable','scores-<?= htmlspecialchars($selectedCourse['course_code']) ?>.csv')" class="btn btn-secondary btn-sm">
                  <i class="fa-solid fa-file-csv"></i> Export
                </button>
                <button type="submit" class="btn btn-primary btn-sm">
                  <i class="fa-solid fa-floppy-disk"></i> Save & Submit All
                </button>
              </div>
            </div>
          </div>
        </form>
        <?php else: ?>
          <div style="background:white;border:1px solid var(--border);border-radius:var(--radius-lg);padding:3rem;text-align:center">
            <i class="fa-solid fa-book-open" style="font-size:2.5rem;color:var(--muted);display:block;margin-bottom:1rem"></i>
            <h3 style="margin-bottom:.5rem">Select a course</h3>
            <p style="color:var(--muted)">Choose a course from the left panel to start entering scores.</p>
          </div>
        <?php endif; ?>
      </div>

    </div><!-- /grid -->
  </div>
</main>
</div>

<div class="toast-container"></div>
<script src="../js/main.js"></script>
<script>
const STUDENTS = <?= json_encode(array_map(fn($s)=>['id'=>$s['id'],'name'=>$s['fullname']], $courseStudents)) ?>;
const gradeCls = {A:'grade-a',B:'grade-b',C:'grade-c',D:'grade-d',E:'grade-d',F:'grade-f'};

function gradeInfo(t){
  const s=parseFloat(t);
  if(isNaN(s)||s<0)return{g:'—',gp:'—',r:'—',cls:''};
  if(s>=70)return{g:'A',gp:'5.0',r:'Excellent',cls:'grade-a'};
  if(s>=60)return{g:'B',gp:'4.0',r:'Very Good',cls:'grade-b'};
  if(s>=50)return{g:'C',gp:'3.0',r:'Good',cls:'grade-c'};
  if(s>=45)return{g:'D',gp:'2.0',r:'Pass',cls:'grade-d'};
  if(s>=40)return{g:'E',gp:'1.0',r:'Cond. Pass',cls:'grade-d'};
  return{g:'F',gp:'0.0',r:'Fail',cls:'grade-f'};
}

function onScoreInput(id){
  const caEl = document.getElementById('ca-'+id);
  const exEl = document.getElementById('ex-'+id);
  let ca = parseFloat(caEl?.value)||0;
  let ex = parseFloat(exEl?.value)||0;

  // clamp & warn
  if(ca>40){ca=40;caEl.value=40;caEl.style.borderColor='var(--warning)';} else caEl.style.borderColor='';
  if(ex>60){ex=60;exEl.value=60;exEl.style.borderColor='var(--warning)';} else exEl.style.borderColor='';

  const tot = ca+ex;
  const hasVal = caEl.value!==''||exEl.value!=='';
  const info = gradeInfo(hasVal?tot:NaN);

  const totEl=document.getElementById('tot-'+id); if(totEl) totEl.textContent=hasVal?tot.toFixed(1):'—';
  const grEl=document.getElementById('gr-'+id);
  if(grEl){grEl.textContent=info.g;grEl.className='grade-badge '+(info.cls||'');}
  const gpEl=document.getElementById('gp-'+id); if(gpEl) gpEl.textContent=info.gp;
  const rmEl=document.getElementById('rm-'+id); if(rmEl) rmEl.textContent=info.r;

  // Row background
  const row=document.getElementById('row-'+id);
  if(row){
    if(!hasVal)row.style.background='';
    else if(info.g==='F')row.style.background='#fff5f5';
    else if(info.g==='A')row.style.background='#f0faf4';
    else row.style.background='';
  }
  computeStats();
}

function computeStats(){
  const rows=document.querySelectorAll('.score-row');
  let cas=[],exs=[],tots=[],ent=0,fails=0;
  rows.forEach(r=>{
    const id=r.id.split('-')[1];
    const ca=parseFloat(document.getElementById('ca-'+id)?.value)||0;
    const ex=parseFloat(document.getElementById('ex-'+id)?.value)||0;
    const caV=document.getElementById('ca-'+id)?.value;
    const exV=document.getElementById('ex-'+id)?.value;
    if(caV!==''||exV!==''){const t=ca+ex;cas.push(ca);exs.push(ex);tots.push(t);ent++;if(t<40)fails++;}
  });
  const avg=arr=>arr.length?( arr.reduce((a,b)=>a+b,0)/arr.length).toFixed(1):'—';
  const m=(id,v)=>{const el=document.getElementById(id);if(el)el.textContent=v;};
  m('ss-entered',ent); m('ss-avg',avg(tots)); m('ss-highest',tots.length?Math.max(...tots):'—');
  m('ss-lowest',tots.length?Math.min(...tots):'—');
  m('ss-pass',tots.length?(Math.round((tots.length-fails)/tots.length*100)+'%'):'0%');
  m('ss-fail',fails);
  m('f-ca',avg(cas)); m('f-ex',avg(exs)); m('f-tot',avg(tots));
}

function filterStudents(q){
  document.querySelectorAll('.score-row').forEach(r=>{
    r.style.display=r.dataset.name.includes(q.toLowerCase())?'':'none';
  });
}

function fillDemo(){
  STUDENTS.forEach(s=>{
    const ca=Math.min(Math.floor(Math.random()*16)+22,40);
    const ex=Math.min(Math.floor(Math.random()*26)+28,60);
    const caEl=document.getElementById('ca-'+s.id);
    const exEl=document.getElementById('ex-'+s.id);
    if(caEl)caEl.value=ca; if(exEl)exEl.value=ex;
    onScoreInput(s.id);
  });
  showToast('Demo scores filled — review before saving','info');
}

function clearScores(){
  STUDENTS.forEach(s=>{
    const caEl=document.getElementById('ca-'+s.id);
    const exEl=document.getElementById('ex-'+s.id);
    if(caEl)caEl.value=''; if(exEl)exEl.value='';
    onScoreInput(s.id);
  });
  showToast('All scores cleared','warning',2000);
}

function tabNav(e,id,field){
  if(e.key==='Enter'){
    e.preventDefault();
    const ids=STUDENTS.map(s=>s.id);
    const idx=ids.indexOf(id);
    if(field==='ca'){document.getElementById('ex-'+id)?.focus();}
    else if(idx<ids.length-1){document.getElementById('ca-'+ids[idx+1])?.focus();}
  }
}

// Init existing saved scores
document.addEventListener('DOMContentLoaded',()=>{
  STUDENTS.forEach(s=>{
    const caEl=document.getElementById('ca-'+s.id);
    if(caEl&&caEl.value!=='') onScoreInput(s.id);
  });
  // focus input styling
  document.querySelectorAll('.score-input').forEach(inp=>{
    inp.addEventListener('focus',()=>inp.style.borderColor='var(--primary)');
    inp.addEventListener('blur',()=>{if(parseFloat(inp.value)>parseFloat(inp.max))inp.style.borderColor='var(--warning)';else inp.style.borderColor='';});
  });
});
</script>
</body>
</html>
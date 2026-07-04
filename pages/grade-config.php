<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth('admin');
$activeMenu = 'gradeconfig';
$user = currentUser();
$pageTitle = 'Grade Configuration';
$assetBase = '../';

$flash = ''; $flashType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $flash = 'Invalid security token.'; $flashType = 'error';
    } else {
        try {
            $pdo = getDB();
            $grades = ['A','B','C','D','E','F'];
            $stmt = $pdo->prepare("UPDATE grade_config SET min_score=?,max_score=?,grade_point=?,remark=? WHERE grade=?");
            foreach ($grades as $g) {
                $min = sanitizeFloat($_POST["min_$g"] ?? 0, 0, 100);
                $max = sanitizeFloat($_POST["max_$g"] ?? 0, 0, 100);
                $gp  = sanitizeFloat($_POST["gp_$g"]  ?? 0, 0, 5);
                $rmk = sanitize($_POST["remark_$g"] ?? '');
                $stmt->execute([$min, $max, $gp, $rmk, $g]);
            }
            logAudit($user['id'], 'UPDATE grade_config', 'grade_config');
            $flash = 'Grading scale updated successfully!'; $flashType = 'success';
        } catch(\Throwable $e) {
            $flash = 'Error: '.$e->getMessage(); $flashType = 'error';
        }
    }
}

try {
    $pdo = getDB();
    $grades = $pdo->query("SELECT * FROM grade_config ORDER BY min_score DESC")->fetchAll();
} catch(\Throwable $e) {
    $grades = [
        ['grade'=>'A','min_score'=>70,'max_score'=>100,'grade_point'=>5.0,'remark'=>'Excellent'],
        ['grade'=>'B','min_score'=>60,'max_score'=>69.99,'grade_point'=>4.0,'remark'=>'Very Good'],
        ['grade'=>'C','min_score'=>50,'max_score'=>59.99,'grade_point'=>3.0,'remark'=>'Good'],
        ['grade'=>'D','min_score'=>45,'max_score'=>49.99,'grade_point'=>2.0,'remark'=>'Pass'],
        ['grade'=>'E','min_score'=>40,'max_score'=>44.99,'grade_point'=>1.0,'remark'=>'Conditional Pass'],
        ['grade'=>'F','min_score'=>0,'max_score'=>39.99,'grade_point'=>0.0,'remark'=>'Fail'],
    ];
}
$gradeColors=['A'=>'preview-a','B'=>'preview-b','C'=>'preview-c','D'=>'preview-d','E'=>'preview-e','F'=>'preview-f'];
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
      <div class="topbar-title"><i class="fa-solid fa-sliders" style="color:var(--primary);margin-right:.4rem"></i>Grade Configuration</div>
    </div>
    <div class="topbar-right">
      <button type="submit" form="gradeForm" class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
      <button type="button" onclick="resetDefault()" class="btn btn-secondary btn-sm"><i class="fa-solid fa-rotate-left"></i> Reset</button>
    </div>
  </div>

  <div class="dashboard-content">
    <?php if ($flash): ?>
      <div class="flash-<?= $flashType ?>"><i class="fa-solid fa-<?= $flashType==='success'?'circle-check':'circle-xmark' ?>"></i> <?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <div class="info-box reveal" style="background:var(--light-bg);border:1px solid var(--border);border-radius:var(--radius);padding:1rem 1.25rem;margin-bottom:1.5rem;font-size:.875rem;display:flex;align-items:center;gap:.75rem">
      <i class="fa-solid fa-circle-info" style="color:var(--primary);font-size:1.1rem;flex-shrink:0"></i>
      <span><strong>Note:</strong> Changes only affect <strong>new score submissions</strong>. Previously submitted results keep their original grades.</span>
    </div>

    <!-- FIX #5: Proper two-column layout with overflow control -->
    <div style="display:grid;grid-template-columns:1fr 300px;gap:1.25rem;align-items:start" class="grade-config-layout">

      <!-- Grade Boundaries Table -->
      <div style="background:white;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden" class="reveal">
        <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
          <span style="font-family:'Poppins',sans-serif;font-size:.95rem;font-weight:600">
            <i class="fa-solid fa-table" style="color:var(--primary);margin-right:6px"></i>Grade Boundaries
          </span>
          <span style="font-size:.75rem;color:var(--muted)">Edit inline · Changes preview live</span>
        </div>
        <form id="gradeForm" method="POST">
          <?= csrfField() ?>
          <div style="overflow-x:auto;-webkit-overflow-scrolling:touch">
            <table class="grade-config-table" style="min-width:580px">
              <thead>
                <tr>
                  <th style="width:60px">Grade</th>
                  <th style="width:100px">Min Score</th>
                  <th style="width:100px">Max Score</th>
                  <th style="width:90px">Score Range</th>
                  <th style="width:100px">Grade Point</th>
                  <th>Remark</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($grades as $g):
                  $gr = $g['grade'];
                  $rowBg = ['A'=>'#f0faf4','B'=>'#f0f7ff','C'=>'#fffbf0','D'=>'#fff8f0','E'=>'#fff5f0','F'=>'#fff5f5'];
                ?>
                <tr style="background:<?= $rowBg[$gr] ?? 'white' ?>">
                  <td>
                    <div class="grade-preview <?= $gradeColors[$gr] ?? '' ?>"><?= $gr ?></div>
                  </td>
                  <td>
                    <input class="config-input" id="min_<?= $gr ?>" name="min_<?= $gr ?>"
                           type="number" value="<?= $g['min_score'] ?>" min="0" max="100" step="0.01"
                           oninput="updateRange('<?= $gr ?>')"/>
                  </td>
                  <td>
                    <input class="config-input" id="max_<?= $gr ?>" name="max_<?= $gr ?>"
                           type="number" value="<?= $g['max_score'] ?>" min="0" max="100" step="0.01"
                           oninput="updateRange('<?= $gr ?>')"/>
                  </td>
                  <td>
                    <span id="range_<?= $gr ?>" style="font-family:'Poppins',sans-serif;font-weight:700;font-size:.85rem;color:var(--dark-text);white-space:nowrap">
                      <?= number_format($g['min_score'],0) ?>–<?= number_format($g['max_score'],0) ?>
                    </span>
                  </td>
                  <td>
                    <input class="config-input" id="gp_<?= $gr ?>" name="gp_<?= $gr ?>"
                           type="number" value="<?= $g['grade_point'] ?>" min="0" max="5" step="0.1"/>
                  </td>
                  <td>
                    <input class="config-input remark-input" id="remark_<?= $gr ?>" name="remark_<?= $gr ?>"
                           type="text" value="<?= htmlspecialchars($g['remark']) ?>" maxlength="40"/>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div style="padding:1rem 1.25rem;display:flex;justify-content:flex-end;border-top:1px solid var(--border);gap:.75rem">
            <button type="submit" class="btn btn-primary">
              <i class="fa-solid fa-floppy-disk"></i> Save Grading Scale
            </button>
          </div>
        </form>
      </div>

      <!-- Right Column -->
      <div style="display:flex;flex-direction:column;gap:1rem">

        <!-- Live Grade Tester -->
        <div style="background:white;border:1px solid var(--border);border-radius:var(--radius-lg);padding:1.25rem" class="reveal reveal-delay-1">
          <div style="font-family:'Poppins',sans-serif;font-size:.9rem;font-weight:600;margin-bottom:.875rem">
            <i class="fa-solid fa-flask" style="color:var(--primary);margin-right:6px"></i>Live Grade Tester
          </div>
          <div class="form-group">
            <label class="form-label">Enter a score (0–100)</label>
            <input type="number" class="form-control" id="testScore" placeholder="e.g. 72" min="0" max="100" oninput="testGrade(this.value)"/>
          </div>
          <div id="testResult" style="text-align:center;padding:1.25rem;background:var(--light-bg);border-radius:var(--radius);min-height:90px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.4rem">
            <i class="fa-solid fa-keyboard" style="font-size:1.5rem;color:var(--muted)"></i>
            <div style="color:var(--muted);font-size:.82rem">Enter a score above</div>
          </div>
        </div>

        <!-- Degree Classification -->
        <div style="background:white;border:1px solid var(--border);border-radius:var(--radius-lg);padding:1.25rem" class="reveal reveal-delay-2">
          <div style="font-family:'Poppins',sans-serif;font-size:.9rem;font-weight:600;margin-bottom:.875rem">
            <i class="fa-solid fa-graduation-cap" style="color:var(--primary);margin-right:6px"></i>Degree Classification
          </div>
          <div style="display:flex;flex-direction:column;gap:.5rem;font-size:.82rem">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem .75rem;background:var(--light-green);border-radius:var(--radius-sm)">
              <span>4.50 – 5.00</span><strong style="color:var(--primary)"><i class="fa-solid fa-star"></i> First Class</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem .75rem;background:#e3f2fd;border-radius:var(--radius-sm)">
              <span>3.50 – 4.49</span><strong style="color:#1565c0">2nd Upper</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem .75rem;background:#fff8e1;border-radius:var(--radius-sm)">
              <span>2.40 – 3.49</span><strong style="color:#e65100">2nd Lower</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem .75rem;background:#fce4ec;border-radius:var(--radius-sm)">
              <span>1.50 – 2.39</span><strong style="color:#880e4f">Third Class</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem .75rem;background:#f5f5f5;border-radius:var(--radius-sm)">
              <span>Below 1.50</span><strong style="color:var(--muted)">Pass</strong>
            </div>
          </div>
        </div>

        <!-- Last Updated -->
        <div style="background:var(--light-bg);border:1px solid var(--border);border-radius:var(--radius-lg);padding:1.25rem;font-size:.82rem" class="reveal reveal-delay-3">
          <div style="font-weight:600;margin-bottom:.5rem"><i class="fa-solid fa-history" style="color:var(--primary);margin-right:6px"></i>Config Info</div>
          <div style="display:flex;flex-direction:column;gap:.4rem;color:var(--muted)">
            <div>Standard: <strong style="color:var(--body-text)">NUC (Nigeria)</strong></div>
            <div>Effective: <strong style="color:var(--primary)">2024/2025 Session</strong></div>
            <div>Updated by: <strong style="color:var(--body-text)"><?= htmlspecialchars($user['fullname']) ?></strong></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
</div>
<div class="toast-container"></div>
<script src="../js/main.js"></script>
<script>
function updateRange(g) {
  const min = document.getElementById('min_'+g)?.value || '';
  const max = document.getElementById('max_'+g)?.value || '';
  const el  = document.getElementById('range_'+g);
  if (el) el.textContent = (min||'?') + '–' + (max||'?');
}
function testGrade(val) {
  const s   = parseFloat(val);
  const el  = document.getElementById('testResult');
  if (!el) return;
  if (isNaN(s) || val === '') {
    el.innerHTML = '<i class="fa-solid fa-keyboard" style="font-size:1.5rem;color:var(--muted)"></i><div style="color:var(--muted);font-size:.82rem">Enter a score above</div>';
    return;
  }
  const grades = ['A','B','C','D','E','F'];
  let result = null;
  for (const g of grades) {
    const min = parseFloat(document.getElementById('min_'+g)?.value ?? 0);
    const max = parseFloat(document.getElementById('max_'+g)?.value ?? 0);
    if (s >= min && s <= max) {
      result = { grade:g, gp: document.getElementById('gp_'+g)?.value, remark: document.getElementById('remark_'+g)?.value };
      break;
    }
  }
  const cls = {A:'preview-a',B:'preview-b',C:'preview-c',D:'preview-d',E:'preview-e',F:'preview-f'};
  if (result) {
    el.innerHTML = `<div class="grade-preview ${cls[result.grade]||''}" style="width:56px;height:56px;font-size:1.4rem;margin-bottom:.4rem">${result.grade}</div><strong style="font-size:1rem">Grade Point: ${result.gp}</strong><div style="color:var(--muted);font-size:.82rem">${result.remark}</div>`;
  } else {
    el.innerHTML = '<div style="color:var(--warning);font-size:.85rem"><i class="fa-solid fa-triangle-exclamation"></i> Score not in any grade range</div>';
  }
}
function resetDefault() {
  const d={A:{min:70,max:100,gp:5.0,rm:'Excellent'},B:{min:60,max:69.99,gp:4.0,rm:'Very Good'},C:{min:50,max:59.99,gp:3.0,rm:'Good'},D:{min:45,max:49.99,gp:2.0,rm:'Pass'},E:{min:40,max:44.99,gp:1.0,rm:'Conditional Pass'},F:{min:0,max:39.99,gp:0.0,rm:'Fail'}};
  Object.entries(d).forEach(([g,v])=>{
    ['min','max','gp'].forEach(f=>{
      const el = document.getElementById(f+'_'+g);
      if(el) el.value = v[f==='gp'?'gp':f==='min'?'min':'max'];
    });
    const rm = document.getElementById('remark_'+g); if(rm) rm.value=v.rm;
    updateRange(g);
  });
  showToast('Reset to NUC default grading scale','info');
}
</script>
</body>
</html>

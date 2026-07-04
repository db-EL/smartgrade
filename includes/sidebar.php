<?php
$user   = currentUser();
$role   = $user['role'];
$active = $activeMenu ?? '';

$adminMenu = [
  ['href'=>'dashboard-admin.php',   'icon'=>'fa-gauge-high',      'label'=>'Dashboard',    'key'=>'dashboard'],
  ['href'=>'results.php',           'icon'=>'fa-file-lines',      'label'=>'All Results',  'key'=>'results',  'badge'=>''],
  ['href'=>'manage-students.php',   'icon'=>'fa-users',           'label'=>'Students',     'key'=>'students'],
  ['href'=>'manage-courses.php',    'icon'=>'fa-book-open',       'label'=>'Courses',      'key'=>'courses'],
  ['href'=>'manage-lecturers.php',  'icon'=>'fa-chalkboard-user', 'label'=>'Lecturers',    'key'=>'lecturers'],
  ['href'=>'grade-config.php',      'icon'=>'fa-sliders',         'label'=>'Grade Config', 'key'=>'gradeconfig'],
  ['href'=>'reports.php',           'icon'=>'fa-chart-bar',       'label'=>'Reports',      'key'=>'reports'],
];

$lecturerMenu = [
  ['href'=>'dashboard-lecturer.php','icon'=>'fa-gauge-high',      'label'=>'Dashboard',   'key'=>'dashboard'],
  ['href'=>'my-courses.php',        'icon'=>'fa-book-open',       'label'=>'My Courses',  'key'=>'mycourses'],
  ['href'=>'enter-scores.php',      'icon'=>'fa-pen-to-square',   'label'=>'Enter Scores','key'=>'scores'],
  ['href'=>'results.php',           'icon'=>'fa-file-lines',      'label'=>'View Results','key'=>'results'],
];

// FIX #1 — student Dashboard href points to dashboard-student.php
$studentMenu = [
  ['href'=>'dashboard-student.php','icon'=>'fa-gauge-high',       'label'=>'Dashboard',   'key'=>'dashboard'],
  ['href'=>'results.php',          'icon'=>'fa-file-lines',       'label'=>'My Results',  'key'=>'results'],
  ['href'=>'transcript.php',       'icon'=>'fa-scroll',           'label'=>'Transcript',  'key'=>'transcript'],
  ['href'=>'gpa-chart.php',        'icon'=>'fa-chart-line',       'label'=>'GPA Chart',   'key'=>'gpachart'],
];

$menu = match($role) {
    'admin'    => $adminMenu,
    'lecturer' => $lecturerMenu,
    default    => $studentMenu,
};

// Build initials from fullname
$fn     = $user['fullname'];
$parts  = explode(' ', trim($fn));
$initials = strtoupper(
    substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : '')
);
?>
<aside class="sidebar" id="sidebar">
  <!-- Logo -->
  <div class="sidebar-logo">
    <div class="sidebar-logo-icon">
      <i class="fa-solid fa-layer-group" style="color:white;font-size:.95rem"></i>
    </div>
    <span>Smart<span class="text-accent">Grade</span></span>
    <!-- Close button (mobile only) -->
    <button class="sidebar-close-btn" onclick="closeSidebar()" title="Close menu" aria-label="Close sidebar">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>

  <!-- Role label -->
  <div class="sidebar-section">
    <div class="sidebar-section-title">
      <i class="fa-solid fa-circle-dot" style="margin-right:4px;color:var(--primary-light);font-size:.5rem"></i>
      <?= ucfirst($role) ?> Portal
    </div>
    <nav class="sidebar-nav" role="navigation" aria-label="Main navigation">
      <?php foreach ($menu as $item): ?>
        <a href="<?= htmlspecialchars($item['href']) ?>"
           class="sidebar-link <?= $active === $item['key'] ? 'active' : '' ?>"
           <?= $item['href'] === '#' ? 'onclick="return false"' : '' ?>>
          <i class="fa-solid <?= $item['icon'] ?> sidebar-link-icon"></i>
          <span class="sidebar-link-label"><?= htmlspecialchars($item['label']) ?></span>
          <?php if (!empty($item['badge'])): ?>
            <span class="sidebar-link-badge"><?= $item['badge'] ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>

  <!-- Spacer -->
  <div style="flex:1"></div>

  <!-- Logout -->
  <div class="sidebar-section" style="padding-bottom:.5rem">
    <nav class="sidebar-nav">
      <a href="../auth/logout.php" class="sidebar-link sidebar-link-logout">
        <i class="fa-solid fa-right-from-bracket sidebar-link-icon"></i>
        <span class="sidebar-link-label">Logout</span>
      </a>
    </nav>
  </div>

  <!-- User footer -->
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-avatar" title="<?= htmlspecialchars($fn) ?>">
        <?= htmlspecialchars($initials) ?>
      </div>
      <div class="sidebar-user-info">
        <div class="sidebar-user-name"><?= htmlspecialchars($fn) ?></div>
        <div class="sidebar-user-role">
          <i class="fa-solid fa-circle" style="font-size:.45rem;color:var(--primary-light);vertical-align:middle;margin-right:3px"></i>
          <?= ucfirst($role) ?>
        </div>
      </div>
    </div>
  </div>
</aside>
<style>
.text-accent{color:var(--primary-light)}
.sidebar-close-btn{display:none;background:none;border:none;color:rgba(255,255,255,.5);cursor:pointer;padding:6px;margin-left:auto;border-radius:6px;transition:var(--transition-fast);font-size:1.1rem;min-width:36px;min-height:36px;align-items:center;justify-content:center}
.sidebar-close-btn:hover{color:white;background:rgba(255,255,255,.1)}
.sidebar-link-logout{color:rgba(255,90,90,.75)!important}
.sidebar-link-logout:hover{background:rgba(231,76,60,.15)!important;color:#ff6b6b!important}
@media(max-width:768px){
  .sidebar-close-btn{display:flex}
}
</style>

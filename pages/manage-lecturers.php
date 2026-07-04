<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth(['admin','lecturer','student']);
$activeMenu = 'manage-lecturers';
$user = currentUser();
$pageTitle = 'Manage Lecturers';
$assetBase = '../';
?>
<!DOCTYPE html><html lang="en"><head><?php include '../includes/head.php'; ?></head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="dashboard-layout" id="dashLayout">
<?php include '../includes/sidebar.php'; ?>
<main class="dashboard-main">
  <div class="dashboard-topbar">
    <div style="display:flex;align-items:center;gap:.875rem">
      <button class="topbar-btn" onclick="toggleSidebar()" aria-label="Toggle sidebar"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title"><i class="fa-solid fa-hammer" style="color:var(--primary);margin-right:.4rem"></i>Manage Lecturers</div>
    </div>
  </div>
  <div class="dashboard-content">
    <div style="text-align:center;padding:4rem 2rem;background:white;border-radius:var(--radius-lg);border:1px solid var(--border);max-width:500px;margin:2rem auto">
      <i class="fa-solid fa-hammer" style="font-size:3rem;color:var(--border-strong);display:block;margin-bottom:1.25rem"></i>
      <h2 style="font-size:1.25rem;margin-bottom:.5rem">Manage Lecturers</h2>
      <p style="color:var(--muted);margin-bottom:1.5rem">This module is under active development and will be available in the next release.</p>
      <a href="javascript:history.back()" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Go Back</a>
    </div>
  </div>
</main>
</div>
<div class="toast-container"></div>
<script src="../js/main.js"></script>
</body></html>

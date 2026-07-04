<?php
session_start();
if (!empty($_SESSION['user_id'])) {
    $map = ['admin'=>'pages/dashboard-admin.php','lecturer'=>'pages/dashboard-lecturer.php','student'=>'pages/dashboard-student.php'];
    header('Location: ' . ($map[$_SESSION['role']] ?? 'pages/login.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<meta name="description" content="SmartGrade – Automated academic result grading, GPA calculation and analytics for tertiary institutions"/>
<title>SmartGrade — Intelligent Academic Result Grading System</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<link rel="stylesheet" href="css/main.css"/>
<style>
.scroll-indicator{position:absolute;bottom:2rem;left:50%;transform:translateX(-50%);display:flex;flex-direction:column;align-items:center;gap:.5rem;color:rgba(255,255,255,.5);font-size:.75rem;animation:si-bounce 2s ease-in-out infinite;pointer-events:none}
@keyframes si-bounce{0%,100%{transform:translateX(-50%) translateY(0)}50%{transform:translateX(-50%) translateY(-8px)}}
.logo-bar{background:white;padding:2.5rem 0;border-top:1px solid var(--border);border-bottom:1px solid var(--border)}
.logo-bar-title{text-align:center;font-size:.8rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:2px;margin-bottom:1.5rem}
.logo-bar-logos{display:flex;align-items:center;justify-content:center;gap:3rem;flex-wrap:wrap}
.logo-chip{display:flex;align-items:center;gap:.5rem;color:var(--muted);font-weight:600;font-size:.875rem;opacity:.6;transition:var(--transition-fast)}
.logo-chip:hover{opacity:1;color:var(--primary)}
.logo-chip-icon{width:32px;height:32px;background:var(--light-green);border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--primary)}
</style>
</head>
<body>
<div id="page-loader"><div class="loader-logo">Smart<span>Grade</span></div><div class="loader-bar"><div class="loader-bar-fill"></div></div></div>
<div class="toast-container"></div>

<!-- NAVBAR -->
<nav class="navbar">
  <a href="index.php" class="nav-logo">
    <div class="nav-logo-icon"><i class="fa-solid fa-layer-group" style="color:white;font-size:1rem"></i></div>
    Smart<span>Grade</span>
  </a>
  <div class="nav-links">
    <a href="#features"     class="nav-link">Features</a>
    <a href="#how-it-works" class="nav-link">How it Works</a>
    <a href="#roles"        class="nav-link">User Roles</a>
    <a href="#testimonials" class="nav-link">Testimonials</a>
  </div>
  <div class="nav-cta">
    <a href="pages/login.php"    class="btn-nav-login">Login</a>
    <a href="pages/register.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-bolt"></i> Get Started</a>
  </div>
  <button class="hamburger" aria-label="Toggle menu" aria-expanded="false">
    <span></span><span></span><span></span>
  </button>
</nav>
<div class="mobile-nav">
  <a href="#features"         class="nav-link">Features</a>
  <a href="#how-it-works"     class="nav-link">How it Works</a>
  <a href="#roles"            class="nav-link">User Roles</a>
  <a href="pages/login.php"   class="nav-link">Login</a>
  <a href="pages/register.php" class="btn btn-primary"><i class="fa-solid fa-rocket"></i> Get Started</a>
</div>

<!-- HERO -->
<section class="hero">
  <div class="hero-bg-shapes"><div class="hero-circle"></div><div class="hero-circle"></div><div class="hero-circle"></div></div>
  <div class="hero-grid-lines"></div>
  <div class="hero-container">
    <div class="hero-content">
      <div class="hero-badge"><span class="hero-badge-dot"></span>Academic Intelligence Platform</div>
      <h1 class="hero-title">Automate Grading,<br>Unlock <span class="highlight">Academic Insights</span></h1>
      <p class="hero-subtitle">SmartGrade transforms how institutions manage results — from automated grade assignment and real-time GPA computation to rich analytics dashboards and instant transcript generation.</p>
      <div class="hero-buttons">
        <a href="pages/dashboard-admin.php" class="btn btn-outline btn-lg">
          <i class="fa-solid fa-table-columns"></i> View Dashboard
        </a>
        <a href="pages/login.php" class="btn btn-lg" style="background:white;color:var(--primary)">
          <i class="fa-solid fa-right-to-bracket"></i> Login Now
        </a>
      </div>
      <div class="hero-stats">
        <div class="hero-stat"><div class="hero-stat-number" data-target="12500" data-suffix="+">0</div><div class="hero-stat-label">Students</div></div>
        <div class="hero-stat-divider"></div>
        <div class="hero-stat"><div class="hero-stat-number" data-target="340" data-suffix="+">0</div><div class="hero-stat-label">Courses</div></div>
        <div class="hero-stat-divider"></div>
        <div class="hero-stat"><div class="hero-stat-number" data-target="99" data-suffix="%">0</div><div class="hero-stat-label">Accuracy</div></div>
      </div>
    </div>
    <div class="hero-visual" style="position:relative">
      <div class="floating-badge" style="top:-70px;right:-30px;animation-delay:-1s"><i class="fa-solid fa-graduation-cap fb-icon" style="color:var(--primary)"></i> GPA: 4.75 / 5.0</div>
      <div class="floating-badge" style="bottom:-68px;left:-40px;animation-delay:-3s"><i class="fa-solid fa-circle-check fb-icon" style="color:var(--primary)"></i> 248 results processed</div>
      <div class="hero-dashboard-preview">
        <div class="preview-header">
          <div class="preview-dots"><div class="preview-dot"></div><div class="preview-dot"></div><div class="preview-dot"></div></div>
          <span class="preview-title"><i class="fa-solid fa-gauge-high" style="margin-right:4px"></i>Admin Dashboard</span>
        </div>
        <div class="preview-cards">
          <div class="preview-card"><div class="preview-card-label">Total Students</div><div class="preview-card-value">1,247</div><div class="preview-card-sub"><i class="fa-solid fa-arrow-trend-up"></i> 12% this semester</div></div>
          <div class="preview-card"><div class="preview-card-label">Avg GPA</div><div class="preview-card-value">3.84</div><div class="preview-card-sub"><i class="fa-solid fa-arrow-trend-up"></i> 0.2 from last</div></div>
          <div class="preview-card"><div class="preview-card-label">Pass Rate</div><div class="preview-card-value">94.2%</div><div class="preview-card-sub"><i class="fa-solid fa-arrow-trend-up"></i> 3% improvement</div></div>
          <div class="preview-card"><div class="preview-card-label">Results Ready</div><div class="preview-card-value">248</div><div class="preview-card-sub"><i class="fa-solid fa-circle-check"></i> All published</div></div>
        </div>
        <div class="preview-chart">
          <div style="font-size:.65rem;color:rgba(255,255,255,.5);margin-bottom:6px"><i class="fa-solid fa-chart-bar" style="margin-right:4px"></i>Grade distribution this semester</div>
          <div class="preview-chart-bars"><div class="preview-bar"></div><div class="preview-bar"></div><div class="preview-bar"></div><div class="preview-bar"></div><div class="preview-bar"></div><div class="preview-bar"></div></div>
        </div>
      </div>
    </div>
  </div>
  <div class="scroll-indicator"><i class="fa-solid fa-chevron-down" style="font-size:1.2rem;animation:si-bounce 1.5s ease-in-out infinite"></i><span>Scroll to explore</span></div>
</section>

<!-- TRUST BAR -->
<div class="logo-bar">
  <div class="container">
    <p class="logo-bar-title">Trusted by leading institutions</p>
    <div class="logo-bar-logos">
      <div class="logo-chip"><div class="logo-chip-icon"><i class="fa-solid fa-building-columns"></i></div>University of Lagos</div>
      <div class="logo-chip"><div class="logo-chip-icon"><i class="fa-solid fa-building-columns"></i></div>OAU Ile-Ife</div>
      <div class="logo-chip"><div class="logo-chip-icon"><i class="fa-solid fa-building-columns"></i></div>UNIABUJA</div>
      <div class="logo-chip"><div class="logo-chip-icon"><i class="fa-solid fa-building-columns"></i></div>FUTA</div>
      <div class="logo-chip"><div class="logo-chip-icon"><i class="fa-solid fa-building-columns"></i></div>BUK Kano</div>
    </div>
  </div>
</div>

<!-- FEATURES -->
<section class="section" id="features">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow reveal"><i class="fa-solid fa-star"></i> Core Capabilities</span>
      <h2 class="section-title reveal">Everything your institution needs</h2>
      <p class="section-subtitle reveal">From score entry to transcript generation, SmartGrade handles the entire academic result lifecycle with precision.</p>
    </div>
    <div class="features-grid">
      <div class="feature-card reveal reveal-delay-1">
        <div class="feature-icon"><i class="fa-solid fa-check-double" style="color:var(--primary);font-size:1.4rem"></i></div>
        <h3 class="feature-title">Automated Grade Assignment</h3>
        <p class="feature-desc">Enter CA and exam scores — grades are assigned instantly using your institution's configurable grading scale. No manual lookup, no errors.</p>
      </div>
      <div class="feature-card reveal reveal-delay-2">
        <div class="feature-icon"><i class="fa-solid fa-clock-rotate-left" style="color:var(--primary);font-size:1.4rem"></i></div>
        <h3 class="feature-title">Real-time GPA & CGPA</h3>
        <p class="feature-desc">Semester GPA and cumulative CGPA are computed instantly as results are submitted. Students see their standing the moment results are published.</p>
      </div>
      <div class="feature-card reveal reveal-delay-3">
        <div class="feature-icon"><i class="fa-solid fa-chart-pie" style="color:var(--primary);font-size:1.4rem"></i></div>
        <h3 class="feature-title">Rich Analytics Dashboards</h3>
        <p class="feature-desc">Visualise grade distributions, department-wide performance trends, pass rates, and student progress with interactive Chart.js charts.</p>
      </div>
      <div class="feature-card reveal reveal-delay-1">
        <div class="feature-icon"><i class="fa-solid fa-file-invoice" style="color:var(--primary);font-size:1.4rem"></i></div>
        <h3 class="feature-title">Instant Transcript Generation</h3>
        <p class="feature-desc">Generate and print full academic transcripts with a single click. Includes CGPA classification, course breakdown, and institutional header.</p>
      </div>
      <div class="feature-card reveal reveal-delay-2">
        <div class="feature-icon"><i class="fa-solid fa-shield-halved" style="color:var(--primary);font-size:1.4rem"></i></div>
        <h3 class="feature-title">Role-based Access Control</h3>
        <p class="feature-desc">Three-tier access: Admins manage everything, Lecturers enter scores for their courses, Students view their own results securely.</p>
      </div>
      <div class="feature-card reveal reveal-delay-3">
        <div class="feature-icon"><i class="fa-solid fa-sliders" style="color:var(--primary);font-size:1.4rem"></i></div>
        <h3 class="feature-title">Configurable Grading Scales</h3>
        <p class="feature-desc">Admins can customise the grading scale at any time — set thresholds, grade points, and remarks to match your institution's exact policy.</p>
      </div>
    </div>
  </div>
</section>

<!-- STATS -->
<section class="stats-section">
  <div class="container">
    <div class="stats-grid">
      <div class="stat-card"><span class="stat-number" data-target="12500" data-suffix="+">0</span><div class="stat-label"><i class="fa-solid fa-users" style="margin-right:5px"></i>Students Managed</div></div>
      <div class="stat-card"><span class="stat-number" data-target="340"   data-suffix="+">0</span><div class="stat-label"><i class="fa-solid fa-book-open" style="margin-right:5px"></i>Active Courses</div></div>
      <div class="stat-card"><span class="stat-number" data-target="99"    data-suffix="%">0</span><div class="stat-label"><i class="fa-solid fa-bullseye" style="margin-right:5px"></i>Grading Accuracy</div></div>
      <div class="stat-card"><span class="stat-number" data-target="3"     data-suffix="s">0</span><div class="stat-label"><i class="fa-solid fa-bolt" style="margin-right:5px"></i>Avg Result Processing</div></div>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section section-alt" id="how-it-works">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow reveal"><i class="fa-solid fa-list-ol"></i> The Process</span>
      <h2 class="section-title reveal">From scores to transcripts in 4 steps</h2>
      <p class="section-subtitle reveal">SmartGrade streamlines every step of academic result processing.</p>
    </div>
    <div class="steps-grid">
      <div class="step-card reveal reveal-delay-1">
        <div class="step-number"><i class="fa-solid fa-gear"></i></div>
        <h3 class="step-title">Set Up Courses</h3>
        <p class="step-desc">Admin creates courses, assigns lecturers, sets credit units and semester details.</p>
      </div>
      <div class="step-card reveal reveal-delay-2">
        <div class="step-number"><i class="fa-solid fa-pen-to-square"></i></div>
        <h3 class="step-title">Enter Scores</h3>
        <p class="step-desc">Lecturers input CA and exam scores per student. Live grade preview shows results instantly.</p>
      </div>
      <div class="step-card reveal reveal-delay-3">
        <div class="step-number"><i class="fa-solid fa-calculator"></i></div>
        <h3 class="step-title">Auto-Grade & GPA</h3>
        <p class="step-desc">The system assigns grades, calculates GPA and CGPA using the configured grading scale.</p>
      </div>
      <div class="step-card reveal reveal-delay-4">
        <div class="step-number"><i class="fa-solid fa-print"></i></div>
        <h3 class="step-title">View & Print</h3>
        <p class="step-desc">Students access results on their dashboard. Transcripts are generated with one click.</p>
      </div>
    </div>
  </div>
</section>

<!-- ROLES -->
<section class="section" id="roles">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow reveal"><i class="fa-solid fa-people-group"></i> User Roles</span>
      <h2 class="section-title reveal">Built for everyone in your institution</h2>
      <p class="section-subtitle reveal">Each role gets a tailored experience with exactly the right tools and access.</p>
    </div>
    <div class="roles-grid">
      <div class="role-card admin reveal reveal-delay-1">
        <span class="role-emoji"><i class="fa-solid fa-user-shield" style="color:var(--primary)"></i></span>
        <h3 class="role-title">Administrator</h3>
        <ul class="role-features">
          <li>Manage all students, courses, departments</li>
          <li>Configure grading scales and sessions</li>
          <li>View system-wide analytics dashboard</li>
          <li>Generate and publish result sheets</li>
          <li>Manage lecturer accounts and assignments</li>
          <li>Export data to CSV and print reports</li>
        </ul>
      </div>
      <div class="role-card lecturer reveal reveal-delay-2">
        <span class="role-emoji"><i class="fa-solid fa-chalkboard-user" style="color:#1565c0"></i></span>
        <h3 class="role-title">Lecturer</h3>
        <ul class="role-features">
          <li>Enter CA and exam scores for assigned courses</li>
          <li>Live grade preview as scores are typed</li>
          <li>View and edit submitted scores</li>
          <li>See course-level statistics and pass rate</li>
          <li>Bulk score import via CSV upload</li>
          <li>Download course result summary</li>
        </ul>
      </div>
      <div class="role-card student reveal reveal-delay-3">
        <span class="role-emoji"><i class="fa-solid fa-graduation-cap" style="color:#7b1fa2"></i></span>
        <h3 class="role-title">Student</h3>
        <ul class="role-features">
          <li>View semester results and grade breakdown</li>
          <li>Real-time GPA and CGPA tracking</li>
          <li>Interactive GPA trend chart by semester</li>
          <li>Download and print full academic transcript</li>
          <li>Identify failed and distinction courses</li>
          <li>Check degree classification in real time</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- TESTIMONIALS -->
<section class="section section-alt" id="testimonials">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow reveal"><i class="fa-solid fa-comments"></i> Testimonials</span>
      <h2 class="section-title reveal">What institutions are saying</h2>
    </div>
    <div class="testimonials-grid">
      <div class="testimonial-card reveal reveal-delay-1">
        <div class="star-rating"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
        <p class="testimonial-text">SmartGrade reduced our result processing time from 3 weeks to under 24 hours. The automated GPA calculation alone has saved us hundreds of man-hours each semester.</p>
        <div class="testimonial-author"><div class="testimonial-avatar">AO</div><div><div class="testimonial-name">Dr. Adewale Okonkwo</div><div class="testimonial-role">Registrar, Federal University of Technology</div></div></div>
      </div>
      <div class="testimonial-card reveal reveal-delay-2">
        <div class="star-rating"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
        <p class="testimonial-text">As a lecturer, entering scores used to take an entire day. Now I do it in 20 minutes and can see exactly how my students performed with the analytics dashboard.</p>
        <div class="testimonial-author"><div class="testimonial-avatar">NK</div><div><div class="testimonial-name">Prof. Ngozi Kalu</div><div class="testimonial-role">Dept. of Computer Science, UNILAG</div></div></div>
      </div>
      <div class="testimonial-card reveal reveal-delay-3">
        <div class="star-rating"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
        <p class="testimonial-text">I can check my results and GPA from my phone the moment they're published. No more queue at the exams office. The transcript feature is incredibly convenient.</p>
        <div class="testimonial-author"><div class="testimonial-avatar">TA</div><div><div class="testimonial-name">Tunde Abiodun</div><div class="testimonial-role">300 Level Student, Engineering</div></div></div>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <div class="container" style="position:relative;z-index:1">
    <h2 class="cta-title reveal">Ready to modernise your<br>result management?</h2>
    <p class="cta-subtitle reveal">Join thousands of students and staff already using SmartGrade.</p>
    <div class="cta-buttons reveal">
      <a href="pages/register.php"       class="btn btn-lg" style="background:white;color:var(--primary);font-weight:600"><i class="fa-solid fa-user-plus"></i> Create Free Account</a>
      <a href="pages/dashboard-admin.php" class="btn btn-outline btn-lg"><i class="fa-solid fa-arrow-right"></i> Explore Dashboard</a>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <div class="footer-logo">
          <div class="footer-logo-icon"><i class="fa-solid fa-layer-group" style="color:white;font-size:.9rem"></i></div>
          Smart<span>Grade</span>
        </div>
        <p>A smart, automated academic result grading system built for modern tertiary institutions. Accurate, fast, and secure.</p>
        <div class="social-links">
          <a href="#" class="social-link" title="Twitter/X"><i class="fa-brands fa-x-twitter"></i></a>
          <a href="#" class="social-link" title="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
          <a href="#" class="social-link" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
          <a href="#" class="social-link" title="Email"><i class="fa-solid fa-envelope"></i></a>
        </div>
      </div>
      <div>
        <h4 class="footer-col-title">Platform</h4>
        <ul class="footer-links">
          <li><a href="pages/dashboard-admin.php"><i class="fa-solid fa-gauge-high fa-fw" style="margin-right:6px;opacity:.5"></i>Admin Dashboard</a></li>
          <li><a href="pages/dashboard-lecturer.php"><i class="fa-solid fa-chalkboard-user fa-fw" style="margin-right:6px;opacity:.5"></i>Lecturer Portal</a></li>
          <li><a href="pages/dashboard-student.php"><i class="fa-solid fa-graduation-cap fa-fw" style="margin-right:6px;opacity:.5"></i>Student Portal</a></li>
          <li><a href="pages/results.php"><i class="fa-solid fa-file-lines fa-fw" style="margin-right:6px;opacity:.5"></i>Result Viewer</a></li>
          <li><a href="pages/transcript.php"><i class="fa-solid fa-scroll fa-fw" style="margin-right:6px;opacity:.5"></i>Transcripts</a></li>
        </ul>
      </div>
      <div>
        <h4 class="footer-col-title">Features</h4>
        <ul class="footer-links">
          <li><a href="#"><i class="fa-solid fa-check-double fa-fw" style="margin-right:6px;opacity:.5"></i>Auto Grading</a></li>
          <li><a href="#"><i class="fa-solid fa-calculator fa-fw" style="margin-right:6px;opacity:.5"></i>GPA Calculator</a></li>
          <li><a href="#"><i class="fa-solid fa-chart-pie fa-fw" style="margin-right:6px;opacity:.5"></i>Grade Analytics</a></li>
          <li><a href="#"><i class="fa-solid fa-file-invoice fa-fw" style="margin-right:6px;opacity:.5"></i>Result Reports</a></li>
          <li><a href="#"><i class="fa-solid fa-file-csv fa-fw" style="margin-right:6px;opacity:.5"></i>CSV Export</a></li>
        </ul>
      </div>
      <div>
        <h4 class="footer-col-title">Support</h4>
        <ul class="footer-links">
          <li><a href="README.md"><i class="fa-solid fa-book fa-fw" style="margin-right:6px;opacity:.5"></i>Documentation</a></li>
          <li><a href="#"><i class="fa-solid fa-circle-question fa-fw" style="margin-right:6px;opacity:.5"></i>User Guide</a></li>
          <li><a href="#"><i class="fa-solid fa-headset fa-fw" style="margin-right:6px;opacity:.5"></i>Contact Us</a></li>
          <li><a href="#"><i class="fa-solid fa-shield fa-fw" style="margin-right:6px;opacity:.5"></i>Privacy Policy</a></li>
          <li><a href="#"><i class="fa-solid fa-file-contract fa-fw" style="margin-right:6px;opacity:.5"></i>Terms of Use</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span><i class="fa-regular fa-copyright" style="margin-right:4px"></i><?= date('Y') ?> SmartGrade. All rights reserved.</span>
      <span>Built by EL's with <i class="fa-brands fa-php" style="color:#8892BF;margin:0 3px"></i>PHP · <i class="fa-solid fa-database" style="margin:0 3px;color:#4479a1"></i>MySQL · HTML · CSS · JS</span>
    </div>
  </div>
</footer>
<script src="js/main.js"></script>
</body>
</html>

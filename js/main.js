// ── Page Loader ──────────────────────────────────────────────
window.addEventListener('load', () => {
  setTimeout(() => {
    const l = document.getElementById('page-loader');
    if (l) l.classList.add('hidden');
  }, 1000);
});

// ── Scroll Reveal ─────────────────────────────────────────────
const revealObserver = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.classList.add('active');
    } else if (e.boundingClientRect.top > 0) {
      e.target.classList.remove('active');
    }
  });
}, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

// ── Navbar Scroll Effect ──────────────────────────────────────
const navbar = document.querySelector('.navbar');
if (navbar) {
  const onScroll = () => navbar.classList.toggle('scrolled', window.scrollY > 30);
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
}

// ── Hamburger / Mobile Nav (landing page) ────────────────────
const hamburger = document.querySelector('.hamburger');
const mobileNav = document.querySelector('.mobile-nav');
if (hamburger && mobileNav) {
  hamburger.addEventListener('click', () => {
    const open = hamburger.classList.toggle('open');
    mobileNav.classList.toggle('open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    hamburger.setAttribute('aria-expanded', String(open));
  });
  mobileNav.querySelectorAll('a, .btn').forEach(el => el.addEventListener('click', closeMobileNav));
  mobileNav.addEventListener('click', (e) => { if (e.target === mobileNav) closeMobileNav(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeMobileNav(); });
}
function closeMobileNav() {
  hamburger?.classList.remove('open');
  mobileNav?.classList.remove('open');
  document.body.style.overflow = '';
}

// ── Dashboard Sidebar Toggle (FIX #4) ────────────────────────
// Works on ALL screen sizes — desktop collapses, mobile slides
function toggleSidebar() {
  const sidebar  = document.getElementById('sidebar');
  const overlay  = document.getElementById('sidebarOverlay');
  const mainEl   = document.querySelector('.dashboard-main');
  if (!sidebar) return;

  const isOpen = sidebar.classList.toggle('open');
  overlay?.classList.toggle('show', isOpen);

  // Desktop: shrink layout
  if (window.innerWidth > 768 && mainEl) {
    mainEl.classList.toggle('sidebar-collapsed', !isOpen);
  }
  // Mobile: prevent body scroll
  if (window.innerWidth <= 768) {
    document.body.style.overflow = isOpen ? 'hidden' : '';
  }
}

function closeSidebar() {
  document.getElementById('sidebar')?.classList.remove('open');
  document.getElementById('sidebarOverlay')?.classList.remove('show');
  document.querySelector('.dashboard-main')?.classList.remove('sidebar-collapsed');
  document.body.style.overflow = '';
}

// Sidebar overlay click to close
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('sidebarOverlay')?.addEventListener('click', closeSidebar);

  // Auto-init sidebar: open on desktop, closed on mobile
  const sidebar = document.getElementById('sidebar');
  if (sidebar) {
    if (window.innerWidth > 768) {
      sidebar.classList.add('open');
    }
  }
});

window.addEventListener('resize', () => {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  if (!sidebar) return;
  if (window.innerWidth > 768) {
    sidebar.classList.add('open');
    overlay?.classList.remove('show');
    document.body.style.overflow = '';
  } else {
    sidebar.classList.remove('open');
  }
}, { passive: true });

window.toggleSidebar = toggleSidebar;
window.closeSidebar  = closeSidebar;

// Swipe to close on mobile
let touchStartX = 0;
document.addEventListener('touchstart', e => { touchStartX = e.touches[0].clientX; }, { passive: true });
document.addEventListener('touchend', e => {
  const dx = e.changedTouches[0].clientX - touchStartX;
  const sidebar = document.getElementById('sidebar');
  if (sidebar?.classList.contains('open') && dx < -60 && window.innerWidth <= 768) closeSidebar();
}, { passive: true });
document.getElementById('sidebar')?.addEventListener('touchmove', e => e.stopPropagation(), { passive: true });

// ── Animated Counters ─────────────────────────────────────────
function animateCounter(el, target, dur = 1600, suffix = '') {
  const start = performance.now();
  const update = (now) => {
    const p = Math.min((now - start) / dur, 1);
    const ease = 1 - Math.pow(1 - p, 3);
    el.textContent = Math.floor(ease * target).toLocaleString() + suffix;
    if (p < 1) requestAnimationFrame(update);
  };
  requestAnimationFrame(update);
}
const counterObserver = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting && !e.target.dataset.counted) {
      e.target.dataset.counted = '1';
      animateCounter(e.target, parseInt(e.target.dataset.target || 0), 1600, e.target.dataset.suffix || '');
    }
  });
}, { threshold: 0.5 });
document.querySelectorAll('[data-target]').forEach(el => counterObserver.observe(el));

// ── GPA Bar Animations ────────────────────────────────────────
const gpaBarObserver = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.querySelectorAll('.sem-gpa-fill[data-width]').forEach(bar => {
        bar.style.width = bar.dataset.width;
      });
    }
  });
}, { threshold: 0.2 });
document.querySelectorAll('.semester-gpa-list').forEach(el => gpaBarObserver.observe(el));

// ── GPA Ring Animation ────────────────────────────────────────
document.querySelectorAll('.gpa-ring[data-gpa]').forEach(ring => {
  const circle = ring.querySelector('.gpa-ring-progress');
  if (!circle) return;
  const r = parseFloat(circle.getAttribute('r') || 50);
  const circ = 2 * Math.PI * r;
  circle.style.strokeDasharray = circ;
  circle.style.strokeDashoffset = circ;
  const val = parseFloat(ring.dataset.gpa || 0);
  const ringObserver = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        setTimeout(() => {
          circle.style.transition = 'stroke-dashoffset 1.5s cubic-bezier(.4,0,.2,1)';
          circle.style.strokeDashoffset = circ * (1 - val / 5);
        }, 200);
        ringObserver.disconnect();
      }
    });
  }, { threshold: 0.3 });
  ringObserver.observe(ring);
});

// ── Toast Notifications ───────────────────────────────────────
let toastContainer = document.querySelector('.toast-container');
if (!toastContainer) {
  toastContainer = document.createElement('div');
  toastContainer.className = 'toast-container';
  document.body.appendChild(toastContainer);
}
function showToast(msg, type = 'success', dur = 3500) {
  const icons = {
    success: '<i class="fa-solid fa-circle-check" style="color:#2ecc71"></i>',
    error:   '<i class="fa-solid fa-circle-xmark" style="color:#e74c3c"></i>',
    warning: '<i class="fa-solid fa-triangle-exclamation" style="color:#f39c12"></i>',
    info:    '<i class="fa-solid fa-circle-info" style="color:#3498db"></i>'
  };
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.innerHTML = `<span class="toast-icon">${icons[type]||icons.info}</span><span class="toast-message">${msg}</span><button class="toast-close" aria-label="Close" onclick="this.closest('.toast').remove()">✕</button>`;
  toastContainer.appendChild(t);
  requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('show')));
  setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 400); }, dur);
}
window.showToast = showToast;

// ── Live Grade Calculator ─────────────────────────────────────
function calculateGrade(score) {
  const s = parseFloat(score);
  if (isNaN(s)) return { grade: '—', gp: '—', remark: '—', cls: '' };
  if (s >= 70) return { grade: 'A', gp: '5.0', remark: 'Excellent',  cls: 'grade-a' };
  if (s >= 60) return { grade: 'B', gp: '4.0', remark: 'Very Good',  cls: 'grade-b' };
  if (s >= 50) return { grade: 'C', gp: '3.0', remark: 'Good',       cls: 'grade-c' };
  if (s >= 45) return { grade: 'D', gp: '2.0', remark: 'Pass',       cls: 'grade-d' };
  if (s >= 40) return { grade: 'E', gp: '1.0', remark: 'Cond. Pass', cls: 'grade-d' };
  return         { grade: 'F', gp: '0.0', remark: 'Fail',       cls: 'grade-f' };
}
document.querySelectorAll('.score-row').forEach(row => {
  row.querySelectorAll('.ca-score,.exam-score').forEach(inp => {
    inp.addEventListener('input', () => {
      const ca   = parseFloat(row.querySelector('.ca-score')?.value  || 0);
      const exam = parseFloat(row.querySelector('.exam-score')?.value || 0);
      const total = ca + exam;
      const totalEl = row.querySelector('.total-display');
      const gradeEl = row.querySelector('.live-grade');
      if (totalEl) totalEl.textContent = total.toFixed(1);
      if (gradeEl) {
        const r = calculateGrade(total);
        gradeEl.textContent = r.grade;
        gradeEl.className = `live-grade grade-badge ${r.cls}`;
      }
    });
  });
});

// ── Auth Tabs ─────────────────────────────────────────────────
document.querySelectorAll('.auth-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    const role = tab.dataset.role;
    document.querySelectorAll('.role-fields').forEach(el => el.style.display = 'none');
    document.getElementById(`fields-${role}`)?.style.setProperty('display', 'block');
  });
});

// ── Smooth Scroll ─────────────────────────────────────────────
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const id = a.getAttribute('href');
    if (id === '#') return;
    const target = document.querySelector(id);
    if (target) {
      e.preventDefault();
      const offset = 72;
      window.scrollTo({ top: target.getBoundingClientRect().top + window.scrollY - offset, behavior: 'smooth' });
    }
  });
});

// ── Chart.js (lazy) ───────────────────────────────────────────
function initCharts() {
  if (!window.Chart) return;
  Chart.defaults.font.family = 'Inter';
  Chart.defaults.color = '#6b7c70';

  const gradeCtx = document.getElementById('gradeDistChart');
  if (gradeCtx) {
    new Chart(gradeCtx, {
      type: 'doughnut',
      data: { labels: ['A','B','C','D','F'], datasets: [{ data: [32,28,20,12,8], backgroundColor: ['#1a7a4a','#2ecc71','#27ae60','#f39c12','#e74c3c'], borderWidth:0, hoverOffset:8 }] },
      options: { responsive:true, maintainAspectRatio:false, cutout:'65%', plugins:{ legend:{ position:'bottom', labels:{ padding:12, font:{ size:11 } } } }, animation:{ duration:1200 } }
    });
  }
  const gpaCtx = document.getElementById('gpaTrendChart');
  if (gpaCtx) {
    new Chart(gpaCtx, {
      type: 'line',
      data: { labels:['100L S1','100L S2','200L S1','200L S2','300L S1'], datasets:[{ label:'GPA', data:[3.2,3.5,3.8,4.1,4.5], borderColor:'#1a7a4a', backgroundColor:'rgba(26,122,74,.1)', pointBackgroundColor:'#1a7a4a', pointRadius:5, tension:0.4, fill:true, borderWidth:2.5 }] },
      options: { responsive:true, maintainAspectRatio:false, scales:{ y:{ min:0, max:5, grid:{ color:'rgba(0,0,0,.05)' } }, x:{ grid:{ display:false } } }, plugins:{ legend:{ display:false } }, animation:{ duration:1500 } }
    });
  }
  const deptCtx = document.getElementById('deptPerfChart');
  if (deptCtx) {
    new Chart(deptCtx, {
      type: 'bar',
      data: { labels:['CPE','EEE','MEE','CVE','CHE','MCE'], datasets:[{ label:'Avg GPA', data:[3.8,3.5,3.2,3.6,3.9,3.4], backgroundColor:'rgba(26,122,74,.75)', hoverBackgroundColor:'#1a7a4a', borderRadius:6, borderSkipped:false }] },
      options: { responsive:true, maintainAspectRatio:false, scales:{ y:{ min:0, max:5, grid:{ color:'rgba(0,0,0,.05)' } }, x:{ grid:{ display:false } } }, plugins:{ legend:{ display:false } }, animation:{ delay:(ctx)=>ctx.dataIndex*100, duration:1000 } }
    });
  }
}
if (document.querySelector('canvas')) {
  if (!window.Chart) {
    const s = document.createElement('script');
    s.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js';
    s.onload = initCharts;
    document.head.appendChild(s);
  } else initCharts();
}

// ── Form Validation ───────────────────────────────────────────
document.querySelectorAll('form[data-validate]').forEach(form => {
  form.addEventListener('submit', e => {
    let valid = true;
    form.querySelectorAll('[required]').forEach(inp => {
      inp.classList.toggle('error', !inp.value.trim());
      if (!inp.value.trim()) valid = false;
    });
    if (!valid) { e.preventDefault(); showToast('Please fill all required fields.', 'warning'); }
  });
});

// ── CSV Export ────────────────────────────────────────────────
function exportTableCSV(tableId, filename) {
  const table = document.getElementById(tableId);
  if (!table) return;
  const rows = [...table.querySelectorAll('tr')];
  const csv  = rows.map(r => [...r.querySelectorAll('th,td')].map(c => `"${c.textContent.trim().replace(/"/g,'""')}"`).join(',')).join('\n');
  const a = document.createElement('a');
  a.href = 'data:text/csv;charset=utf-8,\uFEFF' + encodeURIComponent(csv);
  a.download = filename || 'export.csv';
  a.click();
  showToast('Exported to CSV successfully!', 'success', 2500);
}
window.exportTableCSV = exportTableCSV;

// ── Confirm Delete ────────────────────────────────────────────
function confirmDelete(msg, cb) {
  if (confirm(msg || 'Delete this record? This cannot be undone.')) cb();
}
window.confirmDelete = confirmDelete;

// ── Print ─────────────────────────────────────────────────────
window.printResult = () => window.print();

// ── Active sidebar link auto-detection ───────────────────────
const cur = location.pathname.split('/').pop();
document.querySelectorAll('.sidebar-link').forEach(l => {
  if (l.getAttribute('href') === cur) l.classList.add('active');
});

// ── Modal helpers ─────────────────────────────────────────────
function openModal(id) {
  const m = document.getElementById(id || 'mainModal');
  if (m) { m.classList.add('open'); document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
  const m = document.getElementById(id || 'mainModal');
  if (m) { m.classList.remove('open'); document.body.style.overflow = ''; }
}
window.openModal  = openModal;
window.closeModal = closeModal;

// Close modal on overlay click
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) closeModal(e.target.id);
});
// Close modal on Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
});

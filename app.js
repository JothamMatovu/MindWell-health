/* MindWell — Main JavaScript */

(function () {
  const saved = localStorage.getItem('mw_theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
})();

document.addEventListener('DOMContentLoaded', function () {
  // Sidebar Toggle
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  const menuBtn = document.getElementById('menuToggle');
  if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', () => { sidebar.classList.toggle('open'); overlay.classList.toggle('open'); });
  }
  if (overlay) {
    overlay.addEventListener('click', () => { sidebar.classList.remove('open'); overlay.classList.remove('open'); });
  }

  // Dark Mode Toggle
  const darkBtn = document.getElementById('darkToggle');
  if (darkBtn) {
    darkBtn.addEventListener('click', () => {
      const cur = document.documentElement.getAttribute('data-theme');
      const next = cur === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('mw_theme', next);
      fetch(APP_URL + '/api/toggle-theme.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({theme: next}) }).catch(() => {});
    });
  }

  // Notification Panel
  const notifBtn = document.getElementById('notifBtn');
  const notifPanel = document.getElementById('notifPanel');
  if (notifBtn && notifPanel) {
    notifBtn.addEventListener('click', (e) => { e.stopPropagation(); notifPanel.classList.toggle('open'); });
    document.addEventListener('click', (e) => { if (!notifPanel.contains(e.target) && e.target !== notifBtn) notifPanel.classList.remove('open'); });
  }

  // Modal System
  document.querySelectorAll('[data-modal]').forEach(btn => {
    btn.addEventListener('click', () => openModal(btn.getAttribute('data-modal')));
  });
  document.querySelectorAll('.modal-close').forEach(btn => {
    btn.addEventListener('click', () => btn.closest('.modal-backdrop').classList.remove('open'));
  });
  document.querySelectorAll('.modal-backdrop').forEach(el => {
    el.addEventListener('click', (e) => { if (e.target === el) el.classList.remove('open'); });
  });

  // Flash auto-dismiss
  const flash = document.getElementById('flash');
  if (flash) {
    setTimeout(() => { flash.style.opacity = '0'; flash.style.transform = 'translateY(-10px)'; flash.style.transition = 'all .5s'; }, 4000);
    setTimeout(() => { if (flash.parentNode) flash.parentNode.removeChild(flash); }, 4600);
  }

  // Confirm delete
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', (e) => { if (!confirm(el.getAttribute('data-confirm') || 'Are you sure?')) e.preventDefault(); });
  });

  // Auto-resize textareas
  document.querySelectorAll('textarea.auto-resize').forEach(ta => {
    ta.addEventListener('input', function () { this.style.height = 'auto'; this.style.height = this.scrollHeight + 'px'; });
  });

  // Animate stat values
  document.querySelectorAll('.stat-value[data-value]').forEach(el => {
    const target = parseInt(el.getAttribute('data-value'));
    let cur = 0; const step = Math.max(1, Math.ceil(target / 40));
    const timer = setInterval(() => { cur = Math.min(cur + step, target); el.textContent = cur.toLocaleString(); if (cur >= target) clearInterval(timer); }, 30);
  });
});

function openModal(id) { const el = document.getElementById(id); if (el) el.classList.add('open'); }
function closeModal(id) { const el = document.getElementById(id); if (el) el.classList.remove('open'); }

// Breathing Exercise
let breathingActive = false, breathingTimer = null;
function startBreathing() {
  if (breathingActive) { stopBreathing(); return; }
  breathingActive = true;
  const circle = document.getElementById('breathingCircle');
  const text = document.getElementById('breathingText');
  const btn = document.getElementById('breathingBtn');
  if (!circle || !text) return;
  if (btn) btn.textContent = 'Stop';
  const phases = [
    {name:'Inhale', cls:'inhale', dur:4000},
    {name:'Hold',   cls:'hold',   dur:4000},
    {name:'Exhale', cls:'exhale', dur:4000},
    {name:'Hold',   cls:'hold',   dur:4000},
  ];
  let i = 0;
  function runPhase() {
    if (!breathingActive) return;
    const p = phases[i % phases.length];
    circle.className = 'breathing-circle ' + p.cls;
    let cd = p.dur / 1000;
    text.textContent = p.name + ' (' + cd + ')';
    const ct = setInterval(() => { if (!breathingActive) { clearInterval(ct); return; } cd--; text.textContent = p.name + ' (' + Math.max(0, cd) + ')'; }, 1000);
    breathingTimer = setTimeout(() => { clearInterval(ct); i++; runPhase(); }, p.dur);
  }
  runPhase();
}
function stopBreathing() {
  breathingActive = false; clearTimeout(breathingTimer);
  const circle = document.getElementById('breathingCircle');
  const text = document.getElementById('breathingText');
  const btn = document.getElementById('breathingBtn');
  if (circle) circle.className = 'breathing-circle';
  if (text) text.textContent = 'Click Start';
  if (btn) btn.textContent = '▶ Start';
}

function triggerEmergency() { openModal('emergencyModal'); }

function previewImage(input, previewId) {
  const preview = document.getElementById(previewId);
  if (!preview || !input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = (e) => { preview.src = e.target.result; preview.style.display = 'block'; };
  reader.readAsDataURL(input.files[0]);
}

function showToast(msg, type = 'success') {
  const t = document.createElement('div');
  t.className = 'alert alert-' + type;
  t.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:9999;max-width:340px;box-shadow:var(--shadow-lg)';
  t.innerHTML = '<span>' + (type==='success'?'✅':type==='danger'?'❌':'ℹ️') + '</span> ' + msg;
  document.body.appendChild(t);
  setTimeout(() => { t.style.opacity='0'; t.style.transform='translateY(10px)'; t.style.transition='all .5s'; }, 3000);
  setTimeout(() => { if(t.parentNode) t.parentNode.removeChild(t); }, 3600);
}

var APP_URL = window.APP_URL || '';

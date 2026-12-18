/**
 * app.js — Shared UI utilities: escaping, toast notifications, confirm dialog, sidebar events.
 */
function escHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

function escAttr(str) {
  return escHtml(str)
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

const toast = (() => {
  let container;
  function _c() {
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    return container;
  }
  const ICONS = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };

  function show(msg, type = 'info', dur = 3500) {
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.innerHTML = `<span class="toast-icon">${ICONS[type] || 'ℹ️'}</span><span class="toast-msg">${escHtml(msg)}</span>`;
    _c().appendChild(el);
    el.onclick = () => _dismiss(el);
    setTimeout(() => _dismiss(el), dur);
  }

  function _dismiss(el) {
    if (el.classList.contains('hiding')) return;
    el.classList.add('hiding');
    el.addEventListener('animationend', () => el.remove(), { once: true });
  }

  return {
    show,
    success: m => show(m, 'success'),
    error:   m => show(m, 'error'),
    info:    m => show(m, 'info'),
    warning: m => show(m, 'warning'),
  };
})();

function confirmDialog(msg) {
  return new Promise(resolve => {
    const ov = document.createElement('div');
    ov.className = 'modal-overlay';
    ov.innerHTML = `<div class="modal">
      <div class="modal-title">⚠️ Confirm Action</div>
      <p style="color:var(--text-secondary);font-size:.9rem;">${escHtml(msg)}</p>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="cNo">Cancel</button>
        <button type="button" class="btn btn-primary" id="cYes">Confirm</button>
      </div></div>`;
    document.body.appendChild(ov);
    ov.querySelector('#cNo').onclick  = () => { ov.remove(); resolve(false); };
    ov.querySelector('#cYes').onclick = () => { ov.remove(); resolve(true); };
  });
}

function formatTime(t) {
  if (!t) return '';
  const [h, m] = t.split(':');
  const hr = parseInt(h, 10);
  return `${hr % 12 || 12}:${m} ${hr >= 12 ? 'PM' : 'AM'}`;
}

function animateCount(el, target, dur = 500) {
  if (!el) return;
  const start = parseInt(el.textContent, 10) || 0;
  if (start === target) {
    el.textContent = target;
    return;
  }
  const diff = target - start;
  const steps = Math.max(1, Math.floor(dur / 16));
  let curStep = 0;
  const tmr = setInterval(() => {
    curStep++;
    if (curStep >= steps) {
      el.textContent = target;
      el.classList.add('count-up');
      clearInterval(tmr);
    } else {
      el.textContent = Math.round(start + (diff * curStep) / steps);
    }
  }, 16);
}

function updateUnreadBadge(count) {
  const badge = document.getElementById('unread-msg-badge');
  if (!badge) return;
  const n = parseInt(count, 10) || 0;
  badge.textContent = n;
  badge.classList.toggle('hidden', n <= 0);
}

async function populateCoursesByFaculty(facultyId, courseSelectEl, selectedCourseId = '') {
  if (!courseSelectEl) return;
  if (!facultyId) {
    courseSelectEl.innerHTML = '<option value="">— Select a Faculty first —</option>';
    courseSelectEl.disabled = true;
    return;
  }
  courseSelectEl.disabled = true;
  courseSelectEl.innerHTML = '<option value="">Loading courses…</option>';
  const res = await api.get(`/api/courses?facultyId=${encodeURIComponent(facultyId)}`);
  const items = res.ok ? (res.items || []) : [];
  if (!items.length) {
    courseSelectEl.innerHTML = '<option value="">— No courses in this faculty —</option>';
    courseSelectEl.disabled = true;
    return;
  }
  courseSelectEl.innerHTML = '<option value="">— Select Course —</option>' +
    items.map(c => `<option value="${escAttr(c.id)}">${escHtml(c.code)} — ${escHtml(c.name)}</option>`).join('');
  courseSelectEl.disabled = false;
  if (selectedCourseId) {
    courseSelectEl.value = selectedCourseId;
  }
}

async function populateRoomsByBuilding(buildingId, roomSelectEl, selectedRoomId = '') {
  if (!roomSelectEl) return;
  if (!buildingId) {
    roomSelectEl.innerHTML = '<option value="">— Select a Building first —</option>';
    roomSelectEl.disabled = true;
    return;
  }
  roomSelectEl.disabled = true;
  roomSelectEl.innerHTML = '<option value="">Loading rooms…</option>';
  const res = await api.get(`/api/rooms?buildingId=${encodeURIComponent(buildingId)}`);
  const items = res.ok ? (res.items || []) : [];
  if (!items.length) {
    roomSelectEl.innerHTML = '<option value="">— No rooms in this building —</option>';
    roomSelectEl.disabled = true;
    return;
  }
  roomSelectEl.innerHTML = '<option value="">— Select Room —</option>' +
    items.map(r => `<option value="${escAttr(r.id)}">${escHtml(r.number)}</option>`).join('');
  roomSelectEl.disabled = false;
  if (selectedRoomId) {
    roomSelectEl.value = selectedRoomId;
  }
}

function showScheduleAlert(boxEl, res) {
  if (!boxEl) return;
  const list = Array.isArray(res?.conflicts) && res.conflicts.length
    ? res.conflicts
    : [res?.msg || 'Unable to save schedule.'];
  boxEl.innerHTML = `<strong>⚠️ Scheduling Error</strong><ul>${list.map(m => `<li>${escHtml(m)}</li>`).join('')}</ul>`;
  boxEl.classList.remove('hidden');
  boxEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function hideScheduleAlert(boxEl) {
  if (!boxEl) return;
  boxEl.classList.add('hidden');
  boxEl.innerHTML = '';
}

document.addEventListener('DOMContentLoaded', () => {
  const mBtn = document.getElementById('mobileMenuBtn');
  const ov   = document.getElementById('sidebarOverlay');
  const sb   = document.getElementById('sidebar');
  mBtn?.addEventListener('click', () => {
    sb?.classList.toggle('open');
    ov?.classList.toggle('show');
  });
  ov?.addEventListener('click', () => {
    sb?.classList.remove('open');
    ov?.classList.remove('show');
  });

  document.getElementById('btn-logout')?.addEventListener('click', () => {
    auth.logout();
  });
});

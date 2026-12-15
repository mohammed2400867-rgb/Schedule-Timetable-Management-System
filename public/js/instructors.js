/**
 * instructors.js — Instructors directory page backed by /api/instructors.
 */
let activeFaculty = null;
let cachedInstructors = [];
const GRAD_CLASSES = ['av-0', 'av-1', 'av-2', 'av-3', 'av-4', 'av-5', 'av-6', 'av-7'];

function buildFacultyDeptGrid() {
  const grid = document.getElementById('fac-dept-grid');
  if (!grid) return;
  grid.innerHTML = Object.entries(PROGRAMS).map(([name, prog]) => {
    const isActive = activeFaculty === name;
    return `
      <div class="fac-dept-card${isActive ? ' active' : ''}"
           data-faculty="${escAttr(name)}"
           role="button" tabindex="0"
           title="${escAttr(name)} — ${prog.courses.length} courses">
        <span class="fdc-icon">${prog.icon}</span>
        <span class="fdc-name">${escHtml(name)}</span>
        <span class="fdc-count">${prog.courses.length} courses</span>
      </div>`;
  }).join('');
}

function showCoursesPanel(facultyName) {
  const prog = PROGRAMS[facultyName];
  if (!prog) return;

  document.getElementById('courses-panel-icon').textContent  = prog.icon;
  document.getElementById('courses-panel-title').textContent = `${facultyName} — ${prog.courses.length} Courses`;
  document.getElementById('courses-list').innerHTML = prog.courses.map(c =>
    `<div class="course-tag">${escHtml(c)}</div>`
  ).join('');

  const panel = document.getElementById('courses-panel');
  panel.classList.remove('hidden');
  panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function getInitials(name) {
  return String(name || '').trim().split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map(w => w[0].toUpperCase())
    .join('');
}

function renderInstructors(filter = '') {
  const lf = filter.trim().toLowerCase();
  const items = lf
    ? cachedInstructors.filter(d =>
        d.name.toLowerCase().includes(lf) ||
        (d.designation || '').toLowerCase().includes(lf) ||
        (d.department || '').toLowerCase().includes(lf))
    : cachedInstructors;

  document.getElementById('dr-count').textContent =
    `${cachedInstructors.length} Instructor${cachedInstructors.length !== 1 ? 's' : ''}`;

  const grid  = document.getElementById('dr-grid');
  const empty = document.getElementById('dr-empty');

  if (!items.length) {
    grid.innerHTML = '';
    empty.classList.remove('hidden');
    return;
  }
  empty.classList.add('hidden');

  grid.innerHTML = items.map((dr, idx) => {
    const gradClass = GRAD_CLASSES[idx % GRAD_CLASSES.length];
    const initials  = getInitials(dr.name);
    const deptBadge = dr.department
      ? `<span class="dr-dept">${escHtml(dr.department)}</span>` : '';
    return `
      <div class="dr-card">
        <button type="button" class="dr-delete-btn"
                data-id="${escAttr(dr.id)}"
                title="Remove instructor"
                aria-label="Delete ${escAttr(dr.name)}">✕</button>
        <div class="dr-avatar ${gradClass}">${escHtml(initials || dr.icon || '👤')}</div>
        <div class="dr-name">${escHtml(dr.name)}</div>
        <div class="dr-designation">${escHtml(dr.designation || '')}</div>
        ${deptBadge}
        ${dr.email ? `<div style="font-size:.65rem;color:var(--text-muted);margin-top:.1rem;">${escHtml(dr.email)}</div>` : ''}
      </div>`;
  }).join('');
}

async function loadInstructors() {
  const res = await api.get('/api/instructors');
  if (!res.ok) {
    toast.error(res.msg || 'Failed to load instructors.');
    return;
  }
  cachedInstructors = res.items || [];
  renderInstructors(document.getElementById('dr-search')?.value || '');
}

document.addEventListener('DOMContentLoaded', () => {
  buildFacultyDeptGrid();
  loadInstructors();

  const deptGrid = document.getElementById('fac-dept-grid');
  deptGrid?.addEventListener('click', e => {
    const card = e.target.closest('.fac-dept-card');
    if (!card) return;
    const name = card.dataset.faculty;

    if (activeFaculty === name) {
      activeFaculty = null;
      document.getElementById('courses-panel').classList.add('hidden');
    } else {
      activeFaculty = name;
      showCoursesPanel(name);
    }
    buildFacultyDeptGrid();
  });

  deptGrid?.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      e.target.closest('.fac-dept-card')?.click();
    }
  });

  document.getElementById('dr-grid')?.addEventListener('click', async e => {
    const btn = e.target.closest('.dr-delete-btn');
    if (!btn) return;
    const id = btn.dataset.id;
    if (!id) return;
    const confirmed = await confirmDialog('Remove this instructor from the system?');
    if (!confirmed) return;

    const res = await api.del(`/api/instructors/${encodeURIComponent(id)}`);
    if (!res.ok) {
      toast.error(res.msg || 'Failed to remove instructor.');
      return;
    }
    toast.success('Instructor removed.');
    await loadInstructors();
  });

  document.getElementById('dr-form')?.addEventListener('submit', async e => {
    e.preventDefault();
    const name  = document.getElementById('dr-name').value.trim();
    const desg  = document.getElementById('dr-designation').value;
    const dept  = document.getElementById('dr-dept').value;
    const email = document.getElementById('dr-email').value.trim();

    if (!name) { toast.error("Please enter the instructor's full name."); return; }
    if (!desg) { toast.error('Please select a designation.'); return; }
    if (!dept) { toast.error('Please select a department.'); return; }

    const res = await api.post('/api/instructors', {
      name,
      designation: desg,
      department: dept,
      email,
      icon: PROGRAMS[dept]?.icon || '',
    });

    if (!res.ok) {
      toast.error(res.msg || 'Failed to add instructor.');
      return;
    }

    toast.success(`${name} added successfully! 🎉`);
    document.getElementById('dr-form').reset();
    await loadInstructors();
  });

  document.getElementById('dr-search')?.addEventListener('input', e => {
    renderInstructors(e.target.value);
  });
});

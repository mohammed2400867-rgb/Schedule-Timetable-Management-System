/**
 * student-home.js — Student Dashboard page logic backed by /api/auth/profile.
 */
function initials(name) {
  return String(name || '').trim().split(/\s+/).filter(Boolean)
    .slice(0, 2).map(w => w[0].toUpperCase()).join('') || '?';
}

const AVG = ['ag0', 'ag1', 'ag2', 'ag3', 'ag4', 'ag5', 'ag6', 'ag7'];
let pickedFaculty = '';

function render() {
  const u = auth.current() || {};
  const savedFac = (u.faculty || '').trim();
  const enrolled = new Set(u.courses || []);
  const myInstId = u.instructorId || '';

  document.getElementById('ws-name').textContent =
    `Welcome back, ${u.name || u.username || 'Student'}! 👋`;
  document.getElementById('ws-sub').textContent = savedFac
    ? `${PROGRAMS[savedFac]?.icon || '🎓'} ${savedFac} · ${enrolled.size} course${enrolled.size !== 1 ? 's' : ''} enrolled`
    : '🎓 Student — pick your faculty below to get started';

  const container = document.getElementById('cols');

  if (savedFac) {
    container.className = 'student-cols cols-2';
    container.innerHTML =
      buildCoursesCol(savedFac, enrolled, true) +
      buildDrsCol(myInstId, savedFac);
  } else {
    container.className = 'student-cols cols-3';
    container.innerHTML =
      buildFacultyCol() +
      buildCoursesCol(pickedFaculty, enrolled, false) +
      buildDrsCol(myInstId, pickedFaculty);

    wirePickerEvents();
  }
}

function buildFacultyCol() {
  const cards = Object.entries(PROGRAMS).map(([name, prog]) => `
    <div class="fac-card${pickedFaculty === name ? ' active' : ''}"
         data-fac="${escAttr(name)}" role="button" tabindex="0"
         title="${escAttr(name)}">
      <span class="fc-check">✔</span>
      <span class="fc-icon">${prog.icon}</span>
      <span class="fc-name">${escHtml(name)}</span>
      <span class="fc-cnt">${prog.courses.length} courses</span>
    </div>`).join('');

  const enrollBtn = pickedFaculty
    ? `<button type="button" class="btn btn-primary enroll-btn" id="btn-enroll">
         ✅ Enroll in ${escHtml(pickedFaculty)}
       </button>`
    : '';

  return `
    <div class="col-card" id="col-fac">
      <div class="col-hd">
        <span class="col-hd-icon">🎓</span>
        <span class="col-hd-title">Faculties</span>
        <span class="col-hd-badge" style="background:rgba(0,212,255,.12);color:var(--accent-1);">
          ${Object.keys(PROGRAMS).length}
        </span>
      </div>
      <div class="col-sub">Choose your academic faculty to get started.</div>
      <div class="fac-grid" id="fac-grid">${cards}</div>
      ${enrollBtn}
    </div>`;
}

function buildCoursesCol(facultyName, enrolledSet, showEnrolled) {
  const prog = PROGRAMS[facultyName];

  if (!facultyName || !prog) {
    return `
      <div class="col-card" id="col-courses">
        <div class="col-hd">
          <span class="col-hd-icon">📚</span>
          <span class="col-hd-title">Courses</span>
        </div>
        <div class="no-courses">
          <div class="nc-icon">📚</div>
          ${facultyName
            ? 'No courses found for this faculty.'
            : 'Select a faculty<br>to preview its courses.'}
        </div>
      </div>`;
  }

  const items = prog.courses.map(c => {
    const taken = enrolledSet.has(c);
    return `
      <div class="course-item${taken ? ' taken' : ''}">
        <span class="course-dot"></span>
        <span>${escHtml(c)}</span>
        ${taken && showEnrolled ? '<span class="taken-tag">enrolled</span>' : ''}
      </div>`;
  }).join('');

  return `
    <div class="col-card" id="col-courses">
      <div class="col-hd">
        <span class="col-hd-icon">${prog.icon}</span>
        <span class="col-hd-title">Courses</span>
        <span class="col-hd-badge" style="background:rgba(0,212,255,.12);color:var(--accent-1);">
          ${prog.courses.length}
        </span>
      </div>
      <div class="col-sub">
        <strong>${escHtml(facultyName)}</strong>
        ${showEnrolled && enrolledSet.size
          ? ` &mdash; <span style="color:var(--accent-1)">${enrolledSet.size} enrolled</span>`
          : ''}
      </div>
      <div class="course-list">${items}</div>
    </div>`;
}

function buildDrsCol(myInstId, myFaculty) {
  const all = window.__FACULTY_LIST__ || [];

  const sorted = [...all].sort((a, b) => {
    if (a.id === myInstId)          return -1;
    if (b.id === myInstId)          return  1;
    if (a.department === myFaculty) return -1;
    if (b.department === myFaculty) return  1;
    return 0;
  });

  const cards = sorted.length
    ? sorted.map((dr, i) => {
        const isMy   = dr.id === myInstId;
        const ini    = initials(dr.name);
        const gClass = AVG[i % AVG.length];
        return `
          <div class="dr-card${isMy ? ' my-dr' : ''}">
            <div class="dr-av ${gClass}">${escHtml(ini)}</div>
            <div class="dr-info">
              <div class="di-nm">${escHtml(dr.name)}</div>
              <div class="di-dg">${escHtml(dr.designation || '')}</div>
              ${dr.department
                ? `<span class="di-dp">${escHtml(dr.department)}</span>` : ''}
            </div>
            ${isMy ? '<span class="my-dr-tag">My Instructor</span>' : ''}
          </div>`;
      }).join('')
    : '<div class="no-drs">No instructors in the system yet.</div>';

  return `
    <div class="col-card" id="col-drs">
      <div class="col-hd">
        <span class="col-hd-icon">👨‍⚕️</span>
        <span class="col-hd-title">Doctors &amp; Instructors</span>
        <span class="col-hd-badge" style="background:rgba(124,58,237,.12);color:#a78bfa;">
          ${all.length}
        </span>
      </div>
      <div class="col-sub">
        All teaching staff.
        ${myInstId ? 'Your assigned instructor is highlighted.' : ''}
      </div>
      <div class="dr-list">${cards}</div>
    </div>`;
}

function wirePickerEvents() {
  const grid = document.getElementById('fac-grid');
  if (!grid) return;

  grid.addEventListener('click', e => {
    const card = e.target.closest('.fac-card');
    if (!card) return;
    pickedFaculty = card.dataset.fac;
    render();
  });

  grid.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      const card = e.target.closest('.fac-card');
      if (card) {
        pickedFaculty = card.dataset.fac;
        render();
      }
    }
  });

  document.getElementById('btn-enroll')?.addEventListener('click', async () => {
    if (!pickedFaculty) return;
    const res = await auth.updateProfile({ faculty: pickedFaculty });
    if (!res.ok) {
      toast.error(res.msg || 'Failed to enroll in faculty.');
      return;
    }
    toast.success(`You're now enrolled in ${pickedFaculty}! 🎉`);
    render();
  });
}

document.addEventListener('DOMContentLoaded', render);

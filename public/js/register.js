/**
 * register.js — Multi-step registration wizard backed by /api/auth/register & /api/faculty.
 */
let selectedRole       = 'admin';
let selectedFaculty    = '';
let selectedCourses    = new Set();
let selectedInstructor = '';
let cachedInstructors  = null;

const AVATAR_GRADIENTS = [
  'linear-gradient(135deg,#00d4ff,#7c3aed)',
  'linear-gradient(135deg,#7c3aed,#a78bfa)',
  'linear-gradient(135deg,#10b981,#34d399)',
  'linear-gradient(135deg,#f59e0b,#ef4444)',
  'linear-gradient(135deg,#3b82f6,#00d4ff)',
  'linear-gradient(135deg,#ef4444,#f59e0b)',
];

function goStep(n) {
  document.querySelectorAll('.step-panel').forEach(p => p.classList.remove('active'));

  document.querySelectorAll('.step-dot').forEach((d, i) => {
    d.classList.toggle('active', i + 1 === n);
    d.classList.toggle('done',   i + 1 < n);
  });
  document.querySelectorAll('.step-line').forEach((l, i) => {
    l.classList.toggle('done', i + 1 < n);
  });

  if (n === 3) {
    if (selectedRole === 'admin') {
      document.getElementById('step-3-admin').classList.add('active');
    } else if (selectedRole === 'instructor') {
      document.getElementById('step-3-instructor').classList.add('active');
    } else {
      showSubstep('faculty');
      document.getElementById('step-3-student').classList.add('active');
      buildFacultyGrid();
    }
  } else {
    document.getElementById('step-' + n).classList.add('active');
  }
}

function pickRole(r) {
  selectedRole = r;
  document.querySelectorAll('.role-card-reg').forEach(c => c.classList.remove('selected'));
  document.getElementById('rcr-' + r).classList.add('selected');
}

function showSubstep(name) {
  ['substep-faculty', 'substep-courses', 'substep-instructor']
    .forEach(id => document.getElementById(id).classList.add('hidden'));
  document.getElementById('substep-' + name).classList.remove('hidden');
}

function clearError(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('hidden');
}

function goSubstep(sub) {
  if (sub === 'faculty') {
    selectedInstructor = '';
    showSubstep('faculty');
  } else if (sub === 'courses') {
    if (!selectedFaculty) {
      showSubstepError('s3-fac-err', 'Please select a faculty first.');
      return;
    }
    selectedInstructor = '';
    clearError('s3-fac-err');
    buildCoursesGrid();
    showSubstep('courses');
  } else if (sub === 'instructor') {
    if (selectedCourses.size === 0) {
      showSubstepError('s3-crs-err', 'Please select at least one course.');
      return;
    }
    clearError('s3-crs-err');
    showSubstep('instructor');
    buildInstructorGrid();
  }
}

function showSubstepError(id, msg) {
  const el = document.getElementById(id);
  if (!el) return;
  el.textContent = '⚠️ ' + msg;
  el.classList.remove('hidden');
}

function buildFacultyGrid() {
  const grid = document.getElementById('faculty-grid');
  grid.innerHTML = Object.entries(PROGRAMS).map(([name, prog]) =>
    `<div class="fac-card${selectedFaculty === name ? ' selected' : ''}"
          data-faculty="${escAttr(name)}"
          role="button" tabindex="0" aria-pressed="${selectedFaculty === name}">
       <span class="fac-check">✔</span>
       <span class="fac-icon">${prog.icon}</span>
       <span class="fac-name">${escHtml(name)}</span>
     </div>`
  ).join('');
}

function _onFacultyGridClick(e) {
  const card = e.target.closest('.fac-card');
  if (!card) return;
  const name = card.dataset.faculty;
  if (name) selectFaculty(name);
}

function selectFaculty(name) {
  selectedFaculty = name;
  selectedCourses.clear();
  selectedInstructor = '';
  clearError('s3-fac-err');
  buildFacultyGrid();
}

function buildCoursesGrid() {
  const prog = PROGRAMS[selectedFaculty];
  if (!prog) return;

  document.getElementById('courses-subtitle').textContent =
    `${prog.icon} ${selectedFaculty} — select your enrolled courses`;

  const countEl = document.getElementById('course-count');
  if (countEl) {
    countEl.textContent = selectedCourses.size > 0 ? `${selectedCourses.size} selected` : '';
  }

  const grid = document.getElementById('courses-grid');
  grid.innerHTML = prog.courses.map(c =>
    `<div class="course-chip${selectedCourses.has(c) ? ' selected' : ''}"
          data-course="${escAttr(c)}"
          role="checkbox" aria-checked="${selectedCourses.has(c)}" tabindex="0">
       <span class="chip-icon"></span>
       <span>${escHtml(c)}</span>
     </div>`
  ).join('');
}

function _onCoursesGridClick(e) {
  const chip = e.target.closest('.course-chip');
  if (!chip) return;
  const name = chip.dataset.course;
  if (!name) return;
  selectedCourses.has(name) ? selectedCourses.delete(name) : selectedCourses.add(name);
  clearError('s3-crs-err');
  buildCoursesGrid();
}

async function buildInstructorGrid() {
  const grid = document.getElementById('instructor-grid');
  if (!cachedInstructors) {
    grid.innerHTML = `<div class="inst-empty"><span class="spinner"></span> Loading instructors…</div>`;
    const res = await api.get('/api/instructors');
    cachedInstructors = res.ok ? (res.items || []) : [];
  }

  if (!cachedInstructors.length) {
    grid.innerHTML = `
      <div class="inst-empty">
        No instructors in the system yet.<br>
        <small>You can update this from your profile after login.</small>
      </div>`;
    return;
  }

  grid.innerHTML = cachedInstructors.map((inst, idx) =>
    `<div class="inst-card${selectedInstructor === inst.id ? ' selected' : ''}"
          data-instid="${escAttr(inst.id)}"
          role="button" tabindex="0" aria-pressed="${selectedInstructor === inst.id}">
       <span class="inst-check">✔</span>
       <div class="inst-avatar" style="background:${AVATAR_GRADIENTS[idx % AVATAR_GRADIENTS.length]}">
         ${escHtml(inst.icon || inst.name.charAt(0))}
       </div>
       <div class="inst-name">${escHtml(inst.name)}</div>
       <div class="inst-desg">${escHtml(inst.designation)}</div>
     </div>`
  ).join('');
}

function _onInstructorGridClick(e) {
  const card = e.target.closest('.inst-card');
  if (!card) return;
  const id = card.dataset.instid;
  if (!id) return;
  selectedInstructor = selectedInstructor === id ? '' : id;
  clearError('s3-inst2-err');
  buildInstructorGrid();
}

function validateStep2() {
  const fname    = document.getElementById('inp-fname').value.trim();
  const lname    = document.getElementById('inp-lname').value.trim();
  const email    = document.getElementById('inp-email').value.trim();
  const username = document.getElementById('inp-username').value.trim();
  const pass     = document.getElementById('inp-pass').value;
  const confirm  = document.getElementById('inp-confirm').value;
  const errEl    = document.getElementById('s2-err');

  const fail = msg => {
    errEl.textContent = '❌ ' + msg;
    errEl.classList.remove('hidden');
  };

  errEl.classList.add('hidden');

  if (!fname || !lname)   { fail('Please enter your full name.'); return; }
  if (!email)             { fail('Please enter your email address.'); return; }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    fail('Please enter a valid email address (e.g. user@domain.com).');
    return;
  }
  if (!username)           { fail('Please choose a username.'); return; }
  if (username.length < 3) { fail('Username must be at least 3 characters.'); return; }
  if (!/^[a-zA-Z0-9_]+$/.test(username)) {
    fail('Username can only contain letters, numbers and underscores.');
    return;
  }
  if (!pass)               { fail('Please create a password.'); return; }
  if (pass.length < 6)     { fail('Password must be at least 6 characters.'); return; }
  if (/\s/.test(pass))     { fail('Password must not contain spaces.'); return; }
  if (pass !== confirm)    { fail('Passwords do not match.'); return; }

  goStep(3);
}

let isSubmitting = false;

async function submitRegister() {
  if (isSubmitting) return;

  const fname    = document.getElementById('inp-fname').value.trim();
  const lname    = document.getElementById('inp-lname').value.trim();
  const email    = document.getElementById('inp-email').value.trim();
  const username = document.getElementById('inp-username').value.trim();
  const pass     = document.getElementById('inp-pass').value;
  const roleMap  = { admin: 'Admin', instructor: 'Instructor', student: 'Student' };
  const role     = roleMap[selectedRole];

  if (selectedRole === 'instructor') {
    const desg = document.getElementById('inp-designation').value;
    const dept = document.getElementById('inp-department').value;
    if (!desg || !dept) {
      showStepError('s3-inst-err', 'Please select both your designation and department.');
      return;
    }
  }

  if (selectedRole === 'student') {
    if (!selectedFaculty) {
      showSubstep('faculty');
      showSubstepError('s3-fac-err', 'Please select your faculty.');
      return;
    }
    if (selectedCourses.size === 0) {
      buildCoursesGrid();
      showSubstep('courses');
      showSubstepError('s3-crs-err', 'Please select at least one course.');
      return;
    }
  }

  const data = {
    name:         `${fname} ${lname}`,
    email,
    username,
    password:     pass,
    role,
    designation:  selectedRole === 'instructor' ? document.getElementById('inp-designation').value : '',
    department:   selectedRole === 'instructor' ? document.getElementById('inp-department').value  : '',
    faculty:      selectedRole === 'student' ? selectedFaculty      : '',
    courses:      selectedRole === 'student' ? [...selectedCourses] : [],
    instructorId: selectedRole === 'student' ? selectedInstructor   : '',
  };

  isSubmitting = true;
  const result = await auth.register(data);
  isSubmitting = false;

  if (result.ok) {
    const emoji = { Admin: '🛡️', Instructor: '🧑‍🏫', Student: '🎓' }[role];

    let extraInfo = '';
    if (selectedRole === 'student') {
      const prog = PROGRAMS[selectedFaculty];
      extraInfo = `<div style="margin-top:.65rem;font-size:.8rem;color:var(--text-muted);">
        ${prog ? prog.icon : ''} <strong>${escHtml(selectedFaculty)}</strong> &bull;
        ${selectedCourses.size} course${selectedCourses.size !== 1 ? 's' : ''}
        ${selectedInstructor ? '&bull; Instructor assigned' : ''}
      </div>`;
    }

    document.getElementById('success-msg').innerHTML =
      `${emoji} <strong>${escHtml(data.name)}</strong> registered as <strong>${escHtml(role)}</strong>.<br>
       Sign in with your email and password.${extraInfo}`;

    const bar = document.querySelector('.steps-bar');
    if (bar) bar.style.display = 'none';
    document.querySelectorAll('.step-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('step-success').classList.add('active');
  } else {
    const errMap = { admin: 's3-admin-err', instructor: 's3-inst-err', student: 's3-inst2-err' };
    showStepError(errMap[selectedRole], result.msg || 'Registration failed.');
  }
}

function showStepError(id, msg) {
  const el = document.getElementById(id);
  if (el) {
    el.textContent = '❌ ' + msg;
    el.classList.remove('hidden');
  } else {
    toast.error(msg);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const facultyGrid = document.getElementById('faculty-grid');
  if (facultyGrid) {
    facultyGrid.addEventListener('click', _onFacultyGridClick);
    facultyGrid.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        const card = e.target.closest('.fac-card');
        if (card) selectFaculty(card.dataset.faculty);
      }
    });
  }

  const coursesGrid = document.getElementById('courses-grid');
  if (coursesGrid) {
    coursesGrid.addEventListener('click', _onCoursesGridClick);
    coursesGrid.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        const chip = e.target.closest('.course-chip');
        if (chip && chip.dataset.course) {
          const name = chip.dataset.course;
          selectedCourses.has(name) ? selectedCourses.delete(name) : selectedCourses.add(name);
          clearError('s3-crs-err');
          buildCoursesGrid();
        }
      }
    });
  }

  const instructorGrid = document.getElementById('instructor-grid');
  if (instructorGrid) {
    instructorGrid.addEventListener('click', _onInstructorGridClick);
    instructorGrid.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        const card = e.target.closest('.inst-card');
        if (card) {
          selectedInstructor = selectedInstructor === card.dataset.instid ? '' : card.dataset.instid;
          clearError('s3-inst2-err');
          buildInstructorGrid();
        }
      }
    });
  }
});

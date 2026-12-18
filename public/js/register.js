/**
 * register.js — Multi-step registration wizard for Instructors (pending approval) and Students.
 */
let selectedRole = 'instructor';
let isSubmitting = false;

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
    if (selectedRole === 'instructor') {
      document.getElementById('step-3-instructor')?.classList.add('active');
    } else {
      document.getElementById('step-3-student')?.classList.add('active');
    }
  } else {
    document.getElementById('step-' + n)?.classList.add('active');
  }
}

function pickRole(r) {
  if (r !== 'instructor' && r !== 'student') return;
  selectedRole = r;
  document.querySelectorAll('.role-card-reg').forEach(c => c.classList.remove('selected'));
  document.getElementById('rcr-' + r)?.classList.add('selected');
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

function clearStepError(id) {
  document.getElementById(id)?.classList.add('hidden');
}

function validateStep2() {
  const fullName = document.getElementById('inp-fullname').value.trim();
  const username = document.getElementById('inp-username').value.trim();
  const email    = document.getElementById('inp-email').value.trim();
  const pass     = document.getElementById('inp-pass').value;
  const confirm  = document.getElementById('inp-confirm').value;

  clearStepError('s2-err');

  if (!fullName) { showStepError('s2-err', 'Please enter your full name.'); return; }
  if (!username) { showStepError('s2-err', 'Please choose a username.'); return; }
  if (username.length < 3 || !/^[a-zA-Z0-9_]+$/.test(username)) {
    showStepError('s2-err', 'Username must be at least 3 characters and contain only letters, numbers, and underscores.');
    return;
  }
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    showStepError('s2-err', 'Please enter a valid email address.');
    return;
  }
  if (!pass || pass.length < 6) {
    showStepError('s2-err', 'Password must be at least 6 characters.');
    return;
  }
  if (/\s/.test(pass)) {
    showStepError('s2-err', 'Password must not contain spaces.');
    return;
  }
  if (pass !== confirm) {
    showStepError('s2-err', 'Passwords do not match.');
    return;
  }

  goStep(3);
}

async function loadFacultyCoursesForRegister(facultyId) {
  const selectEl = document.getElementById('inp-inst-courses');
  const countEl  = document.getElementById('inst-course-count');
  if (!selectEl) return;

  if (countEl) countEl.textContent = '';
  if (!facultyId) {
    selectEl.disabled = true;
    selectEl.innerHTML = '<option value="" disabled>— Select a Faculty first —</option>';
    return;
  }

  selectEl.disabled = true;
  selectEl.innerHTML = '<option value="" disabled>Loading courses…</option>';
  const res = await api.get(`/api/courses?facultyId=${encodeURIComponent(facultyId)}`);
  const items = res.ok ? (res.items || []) : [];
  if (!items.length) {
    selectEl.innerHTML = '<option value="" disabled>— No courses available for this faculty —</option>';
    selectEl.disabled = true;
    return;
  }

  selectEl.innerHTML = items
    .map(c => `<option value="${escAttr(c.id)}">${escHtml(c.code)} — ${escHtml(c.name)}</option>`)
    .join('');
  selectEl.disabled = false;
}

async function submitRegister() {
  if (isSubmitting) return;

  const name            = document.getElementById('inp-fullname').value.trim();
  const username        = document.getElementById('inp-username').value.trim();
  const email           = document.getElementById('inp-email').value.trim();
  const password        = document.getElementById('inp-pass').value;
  const confirmPassword = document.getElementById('inp-confirm').value;

  const payload = {
    name,
    username,
    email,
    password,
    confirmPassword,
    role: selectedRole === 'instructor' ? 'Instructor' : 'Student',
  };

  if (selectedRole === 'instructor') {
    clearStepError('s3-inst-err');
    const designation = document.getElementById('inp-designation').value;
    const facultyId   = document.getElementById('inp-inst-faculty').value;
    const coursesEl   = document.getElementById('inp-inst-courses');
    const courseIds   = Array.from(coursesEl?.selectedOptions || []).map(o => o.value).filter(Boolean);

    if (!designation) { showStepError('s3-inst-err', 'Please select your academic title.'); return; }
    if (!facultyId)   { showStepError('s3-inst-err', 'Please select your faculty.'); return; }
    if (!courseIds.length) { showStepError('s3-inst-err', 'Please select at least one course you teach.'); return; }

    payload.designation = designation;
    payload.facultyId   = facultyId;
    payload.courseIds   = courseIds;
  } else {
    clearStepError('s3-stu-err');
    const facultyId = document.getElementById('inp-stu-faculty').value;
    if (!facultyId) { showStepError('s3-stu-err', 'Please select your faculty (major).'); return; }
    payload.facultyId = facultyId;
  }

  isSubmitting = true;
  const result = await auth.register(payload);
  isSubmitting = false;

  if (result.ok) {
    const iconEl  = document.getElementById('success-icon');
    const titleEl = document.getElementById('success-title');
    const msgEl   = document.getElementById('success-msg');

    if (result.pending) {
      if (iconEl)  iconEl.textContent = '⏳';
      if (titleEl) titleEl.textContent = 'Registration Submitted!';
      if (msgEl) {
        msgEl.innerHTML =
          `🧑‍🏫 <strong>${escHtml(name)}</strong>, your instructor account has been created and is <strong>pending administrator approval</strong>.<br>You will be able to sign in once an admin approves your account.`;
      }
    } else {
      const sid = result.user?.studentId || '';
      if (iconEl)  iconEl.textContent = '🎉';
      if (titleEl) titleEl.textContent = 'Account Created!';
      if (msgEl) {
        msgEl.innerHTML =
          `🎓 <strong>${escHtml(name)}</strong> registered as <strong>Student</strong>.` +
          (sid
            ? `<div style="margin:1rem auto;padding:.85rem 1.25rem;border-radius:12px;background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.35);display:inline-block;">
                 <div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.08em;color:var(--text-secondary);">Your Student ID</div>
                 <div style="font-size:1.45rem;font-weight:800;color:var(--success);letter-spacing:.04em;margin-top:.15rem;">${escHtml(sid)}</div>
               </div><br>`
            : '<br>') +
          `You can sign in right now with your <strong>Student ID</strong>, email, or username.`;
      }
    }

    const bar = document.querySelector('.steps-bar');
    if (bar) bar.style.display = 'none';
    document.querySelectorAll('.step-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('step-success')?.classList.add('active');
  } else {
    const errId = selectedRole === 'instructor' ? 's3-inst-err' : 's3-stu-err';
    showStepError(errId, result.msg || 'Registration failed.');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.role-card-reg').forEach(card => {
    card.addEventListener('click', () => pickRole(card.dataset.role));
    card.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        pickRole(card.dataset.role);
      }
    });
  });

  document.getElementById('btn-step1-next')?.addEventListener('click', () => goStep(2));
  document.getElementById('btn-step2-back')?.addEventListener('click', () => goStep(1));
  document.getElementById('btn-step2-next')?.addEventListener('click', validateStep2);
  document.getElementById('btn-inst-back')?.addEventListener('click', () => goStep(2));
  document.getElementById('btn-stu-back')?.addEventListener('click', () => goStep(2));
  document.getElementById('btn-inst-submit')?.addEventListener('click', submitRegister);
  document.getElementById('btn-stu-submit')?.addEventListener('click', submitRegister);

  const instFacultyEl = document.getElementById('inp-inst-faculty');
  instFacultyEl?.addEventListener('change', () => {
    clearStepError('s3-inst-err');
    loadFacultyCoursesForRegister(instFacultyEl.value);
  });

  const instCoursesEl = document.getElementById('inp-inst-courses');
  instCoursesEl?.addEventListener('change', () => {
    const countEl = document.getElementById('inst-course-count');
    const n = instCoursesEl.selectedOptions.length;
    if (countEl) countEl.textContent = n > 0 ? `${n} selected` : '';
  });
});

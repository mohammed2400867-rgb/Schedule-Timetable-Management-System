/**
 * login.js — Login page logic backed by /api/auth/login.
 */
const ROLE_LABELS = { admin: 'Admin', instructor: 'Instructor', student: 'Student' };
let selectedRole = 'admin';

function pickRole(r) {
  selectedRole = r;
  document.querySelectorAll('.role-card').forEach(c => c.classList.remove('selected'));
  document.getElementById('rc-' + r)?.classList.add('selected');

  const btn = document.getElementById('btn-login');
  if (btn) {
    btn.className = `btn btn-primary btn-block btn-lg r-${r}`;
    btn.textContent = `🔐 Sign In as ${ROLE_LABELS[r]}`;
  }
  document.getElementById('login-err')?.classList.add('hidden');
}

function showLoginError(msg) {
  const err = document.getElementById('login-err');
  if (!err) return;
  err.textContent = '❌ ' + msg;
  err.classList.remove('hidden');
}

async function handleLogin(e) {
  e.preventDefault();

  const identifier = document.getElementById('identifier').value.trim();
  const pwd        = document.getElementById('password').value;
  const btn        = document.getElementById('btn-login');

  document.getElementById('login-err')?.classList.add('hidden');

  if (!identifier || !pwd) {
    showLoginError('Please fill in all fields.');
    return;
  }

  btn.innerHTML = '<span class="spinner"></span> Signing in…';
  btn.disabled  = true;

  const result = await auth.login(identifier, pwd, selectedRole);

  if (result.ok) {
    const dest = result.role === ROLES.STUDENT
      ? '/student-home'
      : (result.role === ROLES.INSTRUCTOR ? '/my-schedule' : '/home');
    window.location.href = appUrl(dest);
  } else {
    showLoginError(result.msg || 'Unable to sign in.');
    btn.innerHTML = `🔐 Sign In as ${ROLE_LABELS[selectedRole]}`;
    btn.disabled  = false;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.role-card').forEach(card => {
    card.addEventListener('click', () => pickRole(card.dataset.role));
    card.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        pickRole(card.dataset.role);
      }
    });
  });

  document.getElementById('login-form')?.addEventListener('submit', handleLogin);
});

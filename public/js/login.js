/**
 * login.js — Login page logic backed by /api/auth/login.
 */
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
    showLoginError('Please enter your email/username and password.');
    return;
  }

  btn.innerHTML = '<span class="spinner"></span> Signing in…';
  btn.disabled  = true;

  const result = await auth.login(identifier, pwd);

  if (result.ok) {
    const dest = result.redirect || (
      result.role === ROLES.STUDENT
        ? '/student-home'
        : (result.role === ROLES.INSTRUCTOR ? '/my-schedule' : '/home')
    );
    window.location.href = appUrl(dest);
  } else {
    showLoginError(result.msg || 'Invalid email/username or password.');
    btn.innerHTML = '🔐 Sign In';
    btn.disabled  = false;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('login-form')?.addEventListener('submit', handleLogin);
});

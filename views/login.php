<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <style>
    .divider { display:flex; align-items:center; gap:.75rem; margin:1.25rem 0; }
    .divider::before, .divider::after { content:''; flex:1; height:1px; background:var(--border); }
    .divider span { font-size:.75rem; color:var(--text-muted); }
    .login-err {
      display:none; background:rgba(239,68,68,.1); border:1px solid rgba(239,68,68,.3);
      border-radius:8px; padding:.65rem 1rem; font-size:.85rem; color:var(--danger); margin-bottom:1rem;
    }
    .login-err:not(.hidden) { display:block; }
  </style>
</head>
<body>

<div class="auth-page">
  <div class="auth-card">

    <div class="auth-logo">
      <div class="auth-logo-icon">📅</div>
      <h1>SchedMS</h1>
      <p>Schedule Timetable Management System</p>
    </div>

    <form id="login-form" novalidate>
      <div class="form-group">
        <label class="form-label" for="identifier">Email, Username, or Student ID</label>
        <input id="identifier" type="text" class="form-control"
               placeholder="Enter email, username, or Student ID (e.g. 2026/00001)"
               autocomplete="username" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input id="password" type="password" class="form-control"
               placeholder="Enter your password"
               autocomplete="current-password" required />
      </div>

      <div id="login-err" class="login-err hidden"></div>

      <button type="submit" id="btn-login" class="btn btn-primary btn-block btn-lg">
        🔐 Sign In
      </button>
    </form>

    <div class="divider"><span>OR</span></div>

    <a href="<?= e(url('/register')) ?>" class="btn btn-secondary btn-block" style="justify-content:center;">
      ✨ Create a New Account
    </a>

  </div>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/login.js')) ?>"></script>

</body>
</html>

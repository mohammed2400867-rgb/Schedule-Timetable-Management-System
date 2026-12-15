<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <style>
    .role-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:.65rem; margin-bottom:1.5rem; }
    .role-card {
      display:flex; flex-direction:column; align-items:center; gap:.35rem;
      padding:.9rem .5rem; border:2px solid var(--border); border-radius:var(--radius-md);
      background:rgba(255,255,255,.03); cursor:pointer; user-select:none; position:relative;
      transition:all .2s cubic-bezier(.4,0,.2,1);
    }
    .role-card:hover { transform:translateY(-2px); border-color:rgba(255,255,255,.2); }
    .role-card .rc-check { position:absolute; top:5px; right:7px; font-size:.65rem; opacity:0; transition:opacity .2s; }
    .role-card.selected .rc-check { opacity:1; }
    .role-card .rc-emoji { font-size:1.5rem; transition:transform .25s cubic-bezier(.34,1.56,.64,1); }
    .role-card:hover .rc-emoji, .role-card.selected .rc-emoji { transform:scale(1.2); }
    .role-card .rc-name { font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.07em; color:var(--text-muted); transition:color .2s; }
    .role-card.selected.r-admin      { border-color:var(--accent-1); box-shadow:0 0 18px rgba(0,212,255,.2); }
    .role-card.selected.r-instructor { border-color:#a78bfa;         box-shadow:0 0 18px rgba(124,58,237,.2); }
    .role-card.selected.r-student    { border-color:var(--success);  box-shadow:0 0 18px rgba(16,185,129,.2); }
    .role-card.selected.r-admin      .rc-name { color:var(--accent-1); }
    .role-card.selected.r-instructor .rc-name { color:#a78bfa; }
    .role-card.selected.r-student    .rc-name { color:var(--success); }
    .section-label { font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.1em; color:var(--text-muted); margin-bottom:.55rem; }
    #btn-login.r-admin      { background:linear-gradient(135deg,#00d4ff,#0ea5e9); box-shadow:0 4px 15px rgba(0,212,255,.3); }
    #btn-login.r-instructor { background:linear-gradient(135deg,#7c3aed,#a78bfa); box-shadow:0 4px 15px rgba(124,58,237,.3); }
    #btn-login.r-student    { background:linear-gradient(135deg,#10b981,#34d399); box-shadow:0 4px 15px rgba(16,185,129,.3); }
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

    <div class="section-label">Sign in as</div>
    <div class="role-grid">
      <div class="role-card r-admin selected" id="rc-admin" data-role="admin" role="button" tabindex="0">
        <span class="rc-check">✔️</span>
        <span class="rc-emoji">🛡️</span>
        <span class="rc-name">Admin</span>
      </div>
      <div class="role-card r-instructor" id="rc-instructor" data-role="instructor" role="button" tabindex="0">
        <span class="rc-check">✔️</span>
        <span class="rc-emoji">🧑‍🏫</span>
        <span class="rc-name">Instructor</span>
      </div>
      <div class="role-card r-student" id="rc-student" data-role="student" role="button" tabindex="0">
        <span class="rc-check">✔️</span>
        <span class="rc-emoji">🎓</span>
        <span class="rc-name">Student</span>
      </div>
    </div>

    <form id="login-form" novalidate>
      <div class="form-group">
        <label class="form-label" for="identifier">Email or Username</label>
        <input id="identifier" type="text" class="form-control"
               placeholder="Enter your email or username"
               autocomplete="username" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input id="password" type="password" class="form-control"
               placeholder="Enter your password"
               autocomplete="current-password" required />
      </div>

      <div id="login-err" class="login-err hidden"></div>

      <button type="submit" id="btn-login" class="btn btn-primary btn-block btn-lg r-admin">
        🔐 Sign In as Admin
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
<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <style>
    .wizard-card {
      width: 100%; max-width: 560px;
      background: rgba(13,21,38,.92);
      border: 1px solid var(--border);
      border-radius: var(--radius-xl);
      padding: 2.25rem;
      box-shadow: var(--shadow-lg), 0 0 60px rgba(0,212,255,.1);
      backdrop-filter: blur(24px);
      animation: scaleIn .4s cubic-bezier(.34,1.56,.64,1);
    }
    .steps-bar { display: flex; align-items: center; justify-content: center; gap: 0; margin-bottom: 2rem; }
    .step-dot { display: flex; flex-direction: column; align-items: center; gap: .3rem; }
    .step-dot .dot {
      width: 34px; height: 34px; border-radius: 50%;
      border: 2px solid var(--border); background: var(--bg-card);
      display: flex; align-items: center; justify-content: center;
      font-size: .8rem; font-weight: 700; color: var(--text-muted);
      transition: all .3s ease;
    }
    .step-dot.active .dot { border-color: var(--accent-1); background: rgba(0,212,255,.12); color: var(--accent-1); }
    .step-dot.done .dot   { border-color: var(--success);  background: rgba(16,185,129,.15); color: var(--success); }
    .step-dot .dot-label  { font-size: .65rem; color: var(--text-muted); white-space: nowrap; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; }
    .step-dot.active .dot-label { color: var(--accent-1); }
    .step-dot.done .dot-label   { color: var(--success); }
    .step-line { height: 2px; width: 60px; background: var(--border); margin: 0 .25rem; margin-bottom: 1.35rem; transition: background .4s; }
    .step-line.done { background: var(--success); }
    .step-panel { display: none; animation: fadeInDown .3s ease; }
    .step-panel.active { display: block; }
    @keyframes fadeInDown { from{opacity:0;transform:translateY(-10px)} to{opacity:1;transform:translateY(0)} }
    .role-grid-reg { display: grid; grid-template-columns: repeat(3,1fr); gap: .65rem; margin-bottom: 1.25rem; }
    .role-card-reg {
      display: flex; flex-direction: column; align-items: center; gap: .4rem;
      padding: 1.1rem .5rem; border: 2px solid var(--border); border-radius: var(--radius-md);
      background: rgba(255,255,255,.03); cursor: pointer; user-select: none; position: relative;
      transition: all .2s cubic-bezier(.4,0,.2,1);
    }
    .role-card-reg:hover { transform: translateY(-2px); border-color: rgba(255,255,255,.2); }
    .role-card-reg .rc-emoji { font-size: 1.75rem; transition: transform .25s cubic-bezier(.34,1.56,.64,1); }
    .role-card-reg:hover .rc-emoji, .role-card-reg.selected .rc-emoji { transform: scale(1.15); }
    .role-card-reg .rc-name { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; color: var(--text-muted); }
    .role-card-reg .rc-desc { font-size: .65rem; color: var(--text-muted); text-align: center; line-height: 1.3; }
    .role-card-reg .rc-check { position: absolute; top: 7px; right: 9px; font-size: .7rem; opacity: 0; transition: opacity .2s; }
    .role-card-reg.selected .rc-check { opacity: 1; }
    .role-card-reg.selected.r-admin      { border-color: var(--accent-1); box-shadow: 0 0 20px rgba(0,212,255,.2); }
    .role-card-reg.selected.r-instructor { border-color: #a78bfa;         box-shadow: 0 0 20px rgba(124,58,237,.2); }
    .role-card-reg.selected.r-student    { border-color: var(--success);  box-shadow: 0 0 20px rgba(16,185,129,.2); }
    .role-card-reg.selected.r-admin      .rc-name { color: var(--accent-1); }
    .role-card-reg.selected.r-instructor .rc-name { color: #a78bfa; }
    .role-card-reg.selected.r-student    .rc-name { color: var(--success); }
    .faculty-grid { display: grid; grid-template-columns: repeat(2,1fr); gap: .6rem; margin-bottom: 1rem; }
    @media(min-width: 420px) { .faculty-grid { grid-template-columns: repeat(4,1fr); } }
    .fac-card {
      display: flex; flex-direction: column; align-items: center; gap: .3rem;
      padding: .85rem .4rem; border: 2px solid var(--border); border-radius: var(--radius-md);
      background: rgba(255,255,255,.03); cursor: pointer; user-select: none; position: relative;
      transition: all .2s cubic-bezier(.4,0,.2,1);
    }
    .fac-card:hover { transform: translateY(-2px); border-color: rgba(255,255,255,.2); background: rgba(255,255,255,.05); }
    .fac-card:focus-visible { outline: 2px solid var(--accent-1); outline-offset: 2px; }
    .fac-card .fac-icon  { font-size: 1.5rem; transition: transform .25s cubic-bezier(.34,1.56,.64,1); }
    .fac-card:hover .fac-icon, .fac-card.selected .fac-icon { transform: scale(1.2); }
    .fac-card .fac-name  { font-size: .62rem; font-weight: 700; color: var(--text-muted); text-align: center; line-height: 1.25; }
    .fac-card .fac-check { position: absolute; top: 5px; right: 6px; font-size: .6rem; color: var(--accent-1); opacity: 0; transition: opacity .2s; }
    .fac-card.selected { border-color: var(--accent-1); background: rgba(0,212,255,.08); box-shadow: 0 0 16px rgba(0,212,255,.12); }
    .fac-card.selected .fac-name  { color: var(--accent-1); }
    .fac-card.selected .fac-check { opacity: 1; }
    .courses-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: .5rem; }
    .courses-header .course-count-badge {
      font-size: .7rem; font-weight: 700; padding: 2px 8px; border-radius: 99px;
      background: rgba(0,212,255,.12); color: var(--accent-1); min-width: 20px; text-align: center;
    }
    .courses-grid {
      display: grid; grid-template-columns: 1fr 1fr; gap: .4rem; max-height: 240px; overflow-y: auto;
      padding-right: .25rem; margin-bottom: 1rem; scrollbar-width: thin; scrollbar-color: rgba(0,212,255,.3) transparent;
    }
    .course-chip {
      display: flex; align-items: center; gap: .45rem;
      padding: .45rem .65rem; border: 1px solid var(--border); border-radius: var(--radius-sm);
      cursor: pointer; user-select: none; font-size: .77rem; color: var(--text-secondary);
      background: rgba(255,255,255,.02); transition: all .15s;
    }
    .course-chip:hover { border-color: rgba(0,212,255,.35); color: var(--text-primary); background: rgba(0,212,255,.04); }
    .course-chip:focus-visible { outline: 2px solid var(--accent-1); outline-offset: 1px; }
    .course-chip.selected { border-color: var(--accent-1); background: rgba(0,212,255,.1); color: var(--accent-1); font-weight: 600; }
    .course-chip .chip-icon { font-size: .8rem; flex-shrink: 0; }
    .course-chip.selected     .chip-icon::before { content: '✅'; }
    .course-chip:not(.selected) .chip-icon::before { content: '☐'; }
    .instructor-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .65rem; margin-bottom: .75rem; }
    .inst-card {
      display: flex; flex-direction: column; align-items: center; gap: .45rem;
      padding: 1rem .75rem; border: 2px solid var(--border); border-radius: var(--radius-md);
      background: rgba(255,255,255,.03); cursor: pointer; user-select: none; position: relative;
      transition: all .2s cubic-bezier(.4,0,.2,1);
    }
    .inst-card:hover { transform: translateY(-2px); border-color: rgba(255,255,255,.2); }
    .inst-card:focus-visible { outline: 2px solid #a78bfa; outline-offset: 2px; }
    .inst-card .inst-avatar {
      width: 48px; height: 48px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center; font-size: 1.4rem;
      transition: transform .25s cubic-bezier(.34,1.56,.64,1);
    }
    .inst-card:hover .inst-avatar, .inst-card.selected .inst-avatar { transform: scale(1.1); }
    .inst-card .inst-name  { font-size: .78rem; font-weight: 700; color: var(--text-primary); text-align: center; }
    .inst-card .inst-desg  { font-size: .65rem; color: var(--text-muted); text-align: center; }
    .inst-card .inst-check { position: absolute; top: 7px; right: 9px; font-size: .7rem; color: #a78bfa; opacity: 0; transition: opacity .2s; }
    .inst-card.selected { border-color: #a78bfa; background: rgba(124,58,237,.08); box-shadow: 0 0 16px rgba(124,58,237,.18); }
    .inst-card.selected .inst-check { opacity: 1; }
    .inst-empty {
      grid-column: span 2; text-align: center; padding: 1.25rem;
      color: var(--text-muted); font-size: .85rem; line-height: 1.6;
      border: 1px dashed var(--border); border-radius: var(--radius-md);
    }
    .skip-link {
      display: block; text-align: center; font-size: .78rem; color: var(--text-muted);
      margin-bottom: .5rem; cursor: pointer; text-decoration: underline; transition: color .15s;
    }
    .skip-link:hover { color: var(--text-secondary); }
    .wizard-nav { display: flex; gap: .75rem; margin-top: 1.25rem; }
    .wizard-nav .btn { flex: 1; justify-content: center; }
    .success-screen { text-align: center; padding: 1.5rem 0; animation: scaleIn .4s cubic-bezier(.34,1.56,.64,1); }
    .success-icon  { font-size: 3.5rem; margin-bottom: 1rem; display: block; }
    .success-title { font-size: 1.5rem; font-weight: 800; margin-bottom: .5rem; background: var(--accent-grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .success-sub   { color: var(--text-secondary); font-size: .9rem; line-height: 1.7; }
    .step-title { font-size: 1rem; font-weight: 700; color: var(--text-primary); margin-bottom: .2rem; }
    .step-sub   { font-size: .8rem; color: var(--text-secondary); margin-bottom: 1.2rem; }
    .err-msg    { border-radius: 8px; padding: .6rem 1rem; font-size: .82rem; margin-bottom: 1rem; background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.3); color: var(--danger); }
    select.form-control option { background: #0d1526; }
  </style>
</head>
<body>

<div class="auth-page" style="align-items:flex-start;padding-top:2rem;padding-bottom:2rem;">
  <div class="wizard-card">

    <div class="auth-logo" style="margin-bottom:1.5rem;">
      <div class="auth-logo-icon">✨</div>
      <h1>Create Account</h1>
      <p>Join the SchedMS community</p>
    </div>

    <div class="steps-bar">
      <div class="step-dot active" id="sd-1"><div class="dot">1</div><div class="dot-label">Role</div></div>
      <div class="step-line" id="sl-1"></div>
      <div class="step-dot" id="sd-2"><div class="dot">2</div><div class="dot-label">Account</div></div>
      <div class="step-line" id="sl-2"></div>
      <div class="step-dot" id="sd-3"><div class="dot">3</div><div class="dot-label">Profile</div></div>
    </div>

    <!-- STEP 1 -->
    <div class="step-panel active" id="step-1">
      <div class="step-title">Who are you?</div>
      <div class="step-sub">Select your role to get started.</div>

      <div class="role-grid-reg">
        <div class="role-card-reg r-admin selected" id="rcr-admin" onclick="pickRole('admin')">
          <span class="rc-check">✔</span>
          <span class="rc-emoji">🛡️</span>
          <span class="rc-name">Admin</span>
          <span class="rc-desc">Full system access</span>
        </div>
        <div class="role-card-reg r-instructor" id="rcr-instructor" onclick="pickRole('instructor')">
          <span class="rc-check">✔</span>
          <span class="rc-emoji">🧑‍🏫</span>
          <span class="rc-name">Instructor</span>
          <span class="rc-desc">Teach &amp; set schedules</span>
        </div>
        <div class="role-card-reg r-student" id="rcr-student" onclick="pickRole('student')">
          <span class="rc-check">✔</span>
          <span class="rc-emoji">🎓</span>
          <span class="rc-name">Student</span>
          <span class="rc-desc">View your timetable</span>
        </div>
      </div>

      <div class="wizard-nav">
        <button type="button" class="btn btn-primary" onclick="goStep(2)">Continue →</button>
      </div>
    </div>

    <!-- STEP 2 -->
    <div class="step-panel" id="step-2">
      <div class="step-title">Account Details</div>
      <div class="step-sub">Fill in your name and create your login credentials.</div>

      <div id="s2-err" class="err-msg hidden"></div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="inp-fname">First Name</label>
          <input id="inp-fname" type="text" class="form-control" placeholder="e.g. John" autocomplete="given-name" />
        </div>
        <div class="form-group">
          <label class="form-label" for="inp-lname">Last Name</label>
          <input id="inp-lname" type="text" class="form-control" placeholder="e.g. Smith" autocomplete="family-name" />
        </div>
      </div>
      <div class="form-group">
        <label class="form-label" for="inp-email">Email Address</label>
        <input id="inp-email" type="email" class="form-control" placeholder="e.g. john@university.edu" autocomplete="email" />
      </div>
      <div class="form-group">
        <label class="form-label" for="inp-username">Username</label>
        <input id="inp-username" type="text" class="form-control" placeholder="Letters, numbers, underscores" autocomplete="username" />
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="inp-pass">Password</label>
          <input id="inp-pass" type="password" class="form-control" placeholder="Min 6 characters" autocomplete="new-password" />
        </div>
        <div class="form-group">
          <label class="form-label" for="inp-confirm">Confirm Password</label>
          <input id="inp-confirm" type="password" class="form-control" placeholder="Repeat password" autocomplete="new-password" />
        </div>
      </div>

      <div class="wizard-nav">
        <button type="button" class="btn btn-secondary" onclick="goStep(1)">← Back</button>
        <button type="button" class="btn btn-primary"   onclick="validateStep2()">Continue →</button>
      </div>
    </div>

    <!-- STEP 3 — ADMIN -->
    <div class="step-panel" id="step-3-admin">
      <div class="step-title">🛡️ Administrator Profile</div>
      <div class="step-sub">Admins have full system access — no extra setup needed.</div>

      <div style="background:rgba(0,212,255,.06);border:1px solid rgba(0,212,255,.18);border-radius:12px;padding:1rem 1.2rem;margin-bottom:1.25rem;">
        <div style="font-size:.82rem;color:var(--text-secondary);line-height:1.9;">
          As an <strong style="color:var(--accent-1);">Administrator</strong> you can:<br>
          ✅ Manage subjects, faculty, courses, rooms &amp; buildings<br>
          ✅ Create and edit any schedule<br>
          ✅ View the full timetable and all schedule lists
        </div>
      </div>

      <div id="s3-admin-err" class="err-msg hidden"></div>
      <div class="wizard-nav">
        <button type="button" class="btn btn-secondary" onclick="goStep(2)">← Back</button>
        <button type="button" class="btn btn-primary"
                style="background:linear-gradient(135deg,#00d4ff,#7c3aed);"
                onclick="submitRegister()">🛡️ Create Admin Account</button>
      </div>
    </div>

    <!-- STEP 3 — INSTRUCTOR -->
    <div class="step-panel" id="step-3-instructor">
      <div class="step-title">🧑‍🏫 Instructor Profile</div>
      <div class="step-sub">Tell us a bit about your academic role.</div>

      <div id="s3-inst-err" class="err-msg hidden"></div>

      <div class="form-group">
        <label class="form-label" for="inp-designation">Designation</label>
        <select id="inp-designation" class="form-control">
          <option value="">— Select Designation —</option>
          <?php foreach (DESIGNATIONS as $d): ?>
            <option value="<?= e($d) ?>"><?= e($d) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" for="inp-department">Department / Faculty</label>
        <select id="inp-department" class="form-control">
          <option value="">— Select Department —</option>
          <?php foreach (INSTRUCTOR_DEPARTMENTS as $dept): ?>
            <option value="<?= e($dept) ?>"><?= e($dept) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="wizard-nav">
        <button type="button" class="btn btn-secondary" onclick="goStep(2)">← Back</button>
        <button type="button" class="btn btn-primary"
                style="background:linear-gradient(135deg,#7c3aed,#a78bfa);"
                onclick="submitRegister()">🧑‍🏫 Create Instructor Account</button>
      </div>
    </div>

    <!-- STEP 3 — STUDENT -->
    <div class="step-panel" id="step-3-student">
      <div id="substep-faculty">
        <div class="step-title">🎓 Choose Your Faculty</div>
        <div class="step-sub">Select your academic faculty or department.</div>
        <div class="faculty-grid" id="faculty-grid"></div>
        <div id="s3-fac-err" class="err-msg hidden"></div>
        <div class="wizard-nav">
          <button type="button" class="btn btn-secondary" onclick="goStep(2)">← Back</button>
          <button type="button" class="btn btn-primary"   onclick="goSubstep('courses')">Next: Courses →</button>
        </div>
      </div>

      <div id="substep-courses" class="hidden">
        <div class="step-title">📚 Select Your Courses</div>
        <div class="courses-header">
          <div class="step-sub" id="courses-subtitle" style="margin:0;">Choose the courses you are enrolled in.</div>
          <span class="course-count-badge" id="course-count"></span>
        </div>
        <div class="courses-grid" id="courses-grid"></div>
        <div id="s3-crs-err" class="err-msg hidden"></div>
        <div class="wizard-nav">
          <button type="button" class="btn btn-secondary" onclick="goSubstep('faculty')">← Change Faculty</button>
          <button type="button" class="btn btn-primary"   onclick="goSubstep('instructor')">Next: Instructor →</button>
        </div>
      </div>

      <div id="substep-instructor" class="hidden">
        <div class="step-title">👤 Choose Your Instructor</div>
        <div class="step-sub">Select your assigned instructor. <em style="opacity:.7;">(Optional)</em></div>
        <div class="instructor-grid" id="instructor-grid"></div>
        <p class="skip-link" onclick="submitRegister()">
          Skip — I'll choose an instructor after login →
        </p>
        <div id="s3-inst2-err" class="err-msg hidden"></div>
        <div class="wizard-nav">
          <button type="button" class="btn btn-secondary" onclick="goSubstep('courses')">← Back to Courses</button>
          <button type="button" class="btn btn-primary"
                  style="background:linear-gradient(135deg,#10b981,#34d399);"
                  onclick="submitRegister()">🎓 Create Student Account</button>
        </div>
      </div>
    </div>

    <!-- SUCCESS SCREEN -->
    <div class="step-panel" id="step-success">
      <div class="success-screen">
        <span class="success-icon">🎉</span>
        <div class="success-title">Account Created!</div>
        <p class="success-sub" id="success-msg">Your account has been created successfully.</p>
        <div style="margin-top:1.5rem;">
          <a href="<?= e(url('/')) ?>" class="btn btn-primary btn-block" style="justify-content:center;">
            🔐 Sign In Now
          </a>
        </div>
      </div>
    </div>

    <div class="auth-divider" style="margin-top:1.5rem;">
      Already have an account? <a href="<?= e(url('/')) ?>">Sign in</a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/register.js')) ?>"></script>

</body>
</html>

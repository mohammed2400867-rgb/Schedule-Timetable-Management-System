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
    .role-grid-reg { display: grid; grid-template-columns: repeat(2,1fr); gap: .85rem; margin-bottom: 1.25rem; }
    .role-card-reg {
      display: flex; flex-direction: column; align-items: center; gap: .45rem;
      padding: 1.25rem .75rem; border: 2px solid var(--border); border-radius: var(--radius-md);
      background: rgba(255,255,255,.03); cursor: pointer; user-select: none; position: relative;
      transition: all .2s cubic-bezier(.4,0,.2,1);
    }
    .role-card-reg:hover { transform: translateY(-2px); border-color: rgba(255,255,255,.2); }
    .role-card-reg .rc-emoji { font-size: 1.9rem; transition: transform .25s cubic-bezier(.34,1.56,.64,1); }
    .role-card-reg:hover .rc-emoji, .role-card-reg.selected .rc-emoji { transform: scale(1.15); }
    .role-card-reg .rc-name { font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; color: var(--text-muted); }
    .role-card-reg .rc-desc { font-size: .68rem; color: var(--text-muted); text-align: center; line-height: 1.35; }
    .role-card-reg .rc-check { position: absolute; top: 8px; right: 10px; font-size: .75rem; opacity: 0; transition: opacity .2s; }
    .role-card-reg.selected .rc-check { opacity: 1; }
    .role-card-reg.selected.r-instructor { border-color: #a78bfa;        box-shadow: 0 0 20px rgba(124,58,237,.22); }
    .role-card-reg.selected.r-student    { border-color: var(--success); box-shadow: 0 0 20px rgba(16,185,129,.22); }
    .role-card-reg.selected.r-instructor .rc-name { color: #a78bfa; }
    .role-card-reg.selected.r-student    .rc-name { color: var(--success); }
    .courses-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: .5rem; }
    .courses-header .course-count-badge {
      font-size: .7rem; font-weight: 700; padding: 2px 8px; border-radius: 99px;
      background: rgba(0,212,255,.12); color: var(--accent-1); min-width: 20px; text-align: center;
    }
    .courses-multi { min-height: 145px; padding: .45rem; }
    .courses-multi:disabled { opacity: .55; cursor: not-allowed; }
    .courses-multi option { padding: .4rem .6rem; border-radius: 4px; margin-bottom: 2px; }
    .wizard-nav { display: flex; gap: .75rem; margin-top: 1.25rem; }
    .wizard-nav .btn { flex: 1; justify-content: center; }
    .success-screen { text-align: center; padding: 1.5rem 0; animation: scaleIn .4s cubic-bezier(.34,1.56,.64,1); }
    .success-icon  { font-size: 3.5rem; margin-bottom: 1rem; display: block; }
    .success-title { font-size: 1.5rem; font-weight: 800; margin-bottom: .5rem; background: var(--accent-grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .success-sub   { color: var(--text-secondary); font-size: .9rem; line-height: 1.7; }
    .step-title { font-size: 1rem; font-weight: 700; color: var(--text-primary); margin-bottom: .2rem; }
    .step-sub   { font-size: .8rem; color: var(--text-secondary); margin-bottom: 1.2rem; }
    .err-msg    { border-radius: 8px; padding: .6rem 1rem; font-size: .82rem; margin-bottom: 1rem; background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.3); color: var(--danger); }
    select.form-control option { background: #0d1526; color: var(--text-primary); }
    .pending-note {
      background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.35);
      border-radius: 8px; padding: .7rem .95rem; font-size: .8rem; color: #fcd34d; margin-bottom: 1rem;
    }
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

    <!-- STEP 1: Instructor or Student only -->
    <div class="step-panel active" id="step-1">
      <div class="step-title">I am a:</div>
      <div class="step-sub">Select your role to get started.</div>

      <div class="role-grid-reg">
        <div class="role-card-reg r-instructor selected" id="rcr-instructor" data-role="instructor" role="button" tabindex="0">
          <span class="rc-check">✔</span>
          <span class="rc-emoji">🧑‍🏫</span>
          <span class="rc-name">Instructor</span>
          <span class="rc-desc">Teach courses &amp; view your schedule</span>
        </div>
        <div class="role-card-reg r-student" id="rcr-student" data-role="student" role="button" tabindex="0">
          <span class="rc-check">✔</span>
          <span class="rc-emoji">🎓</span>
          <span class="rc-name">Student</span>
          <span class="rc-desc">View your faculty timetable</span>
        </div>
      </div>

      <div class="wizard-nav">
        <button type="button" class="btn btn-primary" id="btn-step1-next">Continue →</button>
      </div>
    </div>

    <!-- STEP 2: Common Account Fields -->
    <div class="step-panel" id="step-2">
      <div class="step-title">Account Details</div>
      <div class="step-sub">Enter your full name and create your login credentials.</div>

      <div id="s2-err" class="err-msg hidden"></div>

      <div class="form-group">
        <label class="form-label" for="inp-fullname">Full Name</label>
        <input id="inp-fullname" type="text" class="form-control" placeholder="e.g. Dr. John Smith" autocomplete="name" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="inp-username">Username</label>
        <input id="inp-username" type="text" class="form-control" placeholder="Letters, numbers, underscores" autocomplete="username" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="inp-email">Email Address</label>
        <input id="inp-email" type="email" class="form-control" placeholder="e.g. john@university.edu" autocomplete="email" required />
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="inp-pass">Password</label>
          <input id="inp-pass" type="password" class="form-control" placeholder="Min 6 characters" autocomplete="new-password" required />
        </div>
        <div class="form-group">
          <label class="form-label" for="inp-confirm">Confirm Password</label>
          <input id="inp-confirm" type="password" class="form-control" placeholder="Repeat password" autocomplete="new-password" required />
        </div>
      </div>

      <div class="wizard-nav">
        <button type="button" class="btn btn-secondary" id="btn-step2-back">← Back</button>
        <button type="button" class="btn btn-primary" id="btn-step2-next">Continue →</button>
      </div>
    </div>

    <!-- STEP 3 — INSTRUCTOR -->
    <div class="step-panel" id="step-3-instructor">
      <div class="step-title">🧑‍🏫 Instructor Academic Profile</div>
      <div class="step-sub">Select your academic title, faculty, and the courses you teach.</div>

      <div class="pending-note">
        ⏳ New instructor accounts require administrator approval before you can sign in.
      </div>

      <div id="s3-inst-err" class="err-msg hidden"></div>

      <div class="form-group">
        <label class="form-label" for="inp-designation">Academic Title</label>
        <select id="inp-designation" class="form-control" required>
          <option value="">— Select Academic Title —</option>
          <?php
            $titles = [
              'Professor', 'Associate Professor', 'Assistant Professor',
              'Senior Lecturer', 'Lecturer', 'Clinical Instructor', 'Teaching Assistant',
            ];
            foreach ($titles as $t):
          ?>
            <option value="<?= e($t) ?>"><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="inp-inst-faculty">Faculty</label>
        <select id="inp-inst-faculty" class="form-control" required>
          <option value="">— Select Faculty —</option>
          <?php foreach (($faculties ?? []) as $fac): ?>
            <option value="<?= e($fac['id']) ?>"><?= e($fac['code']) ?> — <?= e($fac['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <div class="courses-header">
          <label class="form-label" for="inp-inst-courses" style="margin:0;">Courses You Teach</label>
          <span class="course-count-badge" id="inst-course-count"></span>
        </div>
        <select id="inp-inst-courses" class="form-control courses-multi" multiple disabled required>
          <option value="" disabled>— Select a Faculty first —</option>
        </select>
        <small style="color:var(--text-muted);font-size:.72rem;display:block;margin-top:.35rem;">
          Hold Ctrl (or Cmd) to select multiple courses. At least one course is required.
        </small>
      </div>

      <div class="wizard-nav">
        <button type="button" class="btn btn-secondary" id="btn-inst-back">← Back</button>
        <button type="button" class="btn btn-primary" id="btn-inst-submit"
                style="background:linear-gradient(135deg,#7c3aed,#a78bfa);">🧑‍🏫 Create Instructor Account</button>
      </div>
    </div>

    <!-- STEP 3 — STUDENT -->
    <div class="step-panel" id="step-3-student">
      <div class="step-title">🎓 Student Academic Profile</div>
      <div class="step-sub">Select your faculty (major). No extra details required.</div>

      <div id="s3-stu-err" class="err-msg hidden"></div>

      <div class="form-group">
        <label class="form-label" for="inp-stu-faculty">Faculty (Major)</label>
        <select id="inp-stu-faculty" class="form-control" required>
          <option value="">— Select Your Faculty —</option>
          <?php foreach (($faculties ?? []) as $fac): ?>
            <option value="<?= e($fac['id']) ?>"><?= e($fac['code']) ?> — <?= e($fac['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="wizard-nav">
        <button type="button" class="btn btn-secondary" id="btn-stu-back">← Back</button>
        <button type="button" class="btn btn-primary" id="btn-stu-submit"
                style="background:linear-gradient(135deg,#10b981,#34d399);">🎓 Create Student Account</button>
      </div>
    </div>

    <!-- SUCCESS SCREEN -->
    <div class="step-panel" id="step-success">
      <div class="success-screen">
        <span class="success-icon" id="success-icon">🎉</span>
        <div class="success-title" id="success-title">Account Created!</div>
        <p class="success-sub" id="success-msg">Your account has been created successfully.</p>
        <div style="margin-top:1.5rem;">
          <a href="<?= e(url('/')) ?>" class="btn btn-primary btn-block" style="justify-content:center;">
            🔐 Back to Sign In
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

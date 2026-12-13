<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <style>
    .section-heading { display: flex; align-items: center; gap: .6rem; font-size: 1.05rem; font-weight: 800; color: var(--text-primary); margin-bottom: .3rem; }
    .section-heading .sh-badge { font-size: .68rem; font-weight: 700; padding: 2px 9px; border-radius: 99px; background: rgba(0,212,255,.12); color: var(--accent-1); white-space: nowrap; }
    .section-desc { font-size: .8rem; color: var(--text-muted); margin-bottom: 1.25rem; }
    .fac-dept-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: .75rem; margin-bottom: .5rem; }
    .fac-dept-card {
      display: flex; flex-direction: column; align-items: center; gap: .4rem;
      padding: 1rem .5rem; border: 2px solid var(--border); border-radius: var(--radius-md);
      background: rgba(255,255,255,.03); cursor: pointer; user-select: none;
      transition: all .2s cubic-bezier(.4,0,.2,1); position: relative; text-align: center;
    }
    .fac-dept-card:hover { transform: translateY(-3px); border-color: rgba(0,212,255,.35); background: rgba(0,212,255,.05); box-shadow: 0 6px 20px rgba(0,212,255,.1); }
    .fac-dept-card.active { border-color: var(--accent-1); background: rgba(0,212,255,.09); box-shadow: 0 0 20px rgba(0,212,255,.18); }
    .fac-dept-card .fdc-icon { font-size: 2rem; }
    .fac-dept-card .fdc-name { font-size: .72rem; font-weight: 700; color: var(--text-muted); line-height: 1.25; }
    .fac-dept-card.active .fdc-name { color: var(--accent-1); }
    .fac-dept-card .fdc-count { font-size: .65rem; color: var(--text-muted); background: rgba(255,255,255,.06); border-radius: 99px; padding: 1px 7px; }
    .fac-dept-card.active .fdc-count { background: rgba(0,212,255,.15); color: var(--accent-1); }
    .courses-panel { border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1rem 1.25rem; background: rgba(0,212,255,.04); animation: fadeInDown .25s ease; }
    .courses-panel-title { display: flex; align-items: center; gap: .5rem; font-size: .9rem; font-weight: 700; color: var(--accent-1); margin-bottom: .85rem; }
    .courses-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px,1fr)); gap: .45rem; }
    .course-tag { display: flex; align-items: center; gap: .5rem; padding: .45rem .75rem; border-radius: var(--radius-sm); border: 1px solid rgba(0,212,255,.2); background: rgba(0,212,255,.06); font-size: .8rem; color: var(--text-secondary); }
    .course-tag::before { content: '📘'; font-size: .75rem; }
    @keyframes fadeInDown { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:translateY(0)} }
    .dr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: .85rem; margin-top: .5rem; }
    .dr-card { display: flex; flex-direction: column; align-items: center; gap: .5rem; padding: 1.25rem .75rem; border: 1px solid var(--border); border-radius: var(--radius-md); background: rgba(255,255,255,.03); text-align: center; transition: all .2s ease; position: relative; }
    .dr-card:hover { border-color: rgba(124,58,237,.4); background: rgba(124,58,237,.06); transform: translateY(-2px); }
    .dr-avatar { width: 52px; height: 52px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0; }
    .dr-name        { font-size: .82rem; font-weight: 700; color: var(--text-primary); }
    .dr-designation { font-size: .7rem; color: var(--text-muted); }
    .dr-dept        { font-size: .68rem; padding: 2px 8px; border-radius: 99px; background: rgba(124,58,237,.12); color: #a78bfa; margin-top: .1rem; }
    .dr-delete-btn { position: absolute; top: 6px; right: 8px; background: none; border: none; cursor: pointer; font-size: .75rem; color: var(--text-muted); opacity: 0; transition: opacity .15s, color .15s; padding: 2px 5px; border-radius: 4px; }
    .dr-card:hover .dr-delete-btn { opacity: 1; }
    .dr-delete-btn:hover { color: var(--danger); background: rgba(239,68,68,.1); }
    .add-dr-form { display: grid; grid-template-columns: 1fr 1fr; gap: .65rem; align-items: end; }
    @media(max-width: 600px) { .add-dr-form { grid-template-columns: 1fr; } }
    .add-dr-form .form-group { margin-bottom: 0; }
    .av-0 { background: linear-gradient(135deg,#00d4ff,#7c3aed); }
    .av-1 { background: linear-gradient(135deg,#7c3aed,#a78bfa); }
    .av-2 { background: linear-gradient(135deg,#10b981,#34d399); }
    .av-3 { background: linear-gradient(135deg,#f59e0b,#ef4444); }
    .av-4 { background: linear-gradient(135deg,#3b82f6,#00d4ff); }
    .av-5 { background: linear-gradient(135deg,#ef4444,#f59e0b); }
    .av-6 { background: linear-gradient(135deg,#a78bfa,#10b981); }
    .av-7 { background: linear-gradient(135deg,#00d4ff,#10b981); }
    .empty-drs { text-align: center; padding: 2rem; color: var(--text-muted); font-size: .88rem; border: 1px dashed var(--border); border-radius: var(--radius-md); }
    .empty-drs .empty-icon { font-size: 2.5rem; margin-bottom: .5rem; }
    select.form-control option { background: #0d1526; }
    .search-wrap { display: flex; align-items: center; gap: .5rem; background: rgba(255,255,255,.04); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: .35rem .75rem; margin-bottom: 1rem; }
    .search-wrap input { background: none; border: none; outline: none; color: var(--text-primary); font-size: .85rem; width: 100%; }
    .search-wrap input::placeholder { color: var(--text-muted); }
  </style>
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">🏫 Faculties &amp; Instructors</h1>
        <p class="page-subtitle">Manage academic faculties, their courses, and doctor/instructor profiles.</p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/home')) ?>" class="btn btn-secondary">← Dashboard</a>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.5rem;">
      <div class="section-heading">
        🎓 Academic Faculties
        <span class="sh-badge" id="fac-count"><?= count(PROGRAMS) ?> Faculties</span>
      </div>
      <div class="section-desc">
        Click a faculty to see its courses. These are the departments students enroll in.
      </div>

      <div class="fac-dept-grid" id="fac-dept-grid"></div>

      <div id="courses-panel" class="courses-panel hidden" style="margin-top:1rem;">
        <div class="courses-panel-title">
          <span id="courses-panel-icon"></span>
          <span id="courses-panel-title">Courses</span>
        </div>
        <div class="courses-list" id="courses-list"></div>
      </div>
    </div>

    <div class="card">
      <div class="section-heading">
        👨‍⚕️ Doctors &amp; Instructors
        <span class="sh-badge" id="dr-count">0 Instructors</span>
      </div>
      <div class="section-desc">
        Add and manage the teaching staff who deliver classes.
      </div>

      <div class="card" style="margin-bottom:1.5rem;background:rgba(255,255,255,.02);">
        <div style="font-size:.85rem;font-weight:700;color:var(--text-primary);margin-bottom:1rem;">➕ Add New Instructor</div>
        <form id="dr-form" novalidate>
          <div class="add-dr-form">
            <div class="form-group">
              <label class="form-label" for="dr-name">Full Name</label>
              <input id="dr-name" type="text" class="form-control" placeholder="e.g. Dr. Sarah Mitchell" required />
            </div>
            <div class="form-group">
              <label class="form-label" for="dr-designation">Designation</label>
              <select id="dr-designation" class="form-control" required>
                <option value="">— Select —</option>
                <?php foreach (DESIGNATIONS as $d): ?>
                  <option value="<?= e($d) ?>"><?= e($d) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="dr-dept">Department / Faculty</label>
              <select id="dr-dept" class="form-control" required>
                <option value="">— Select Department —</option>
                <?php foreach (INSTRUCTOR_DEPARTMENTS as $dept): ?>
                  <option value="<?= e($dept) ?>"><?= e($dept) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="dr-email">Email <span style="opacity:.5;font-weight:400;">(optional)</span></label>
              <input id="dr-email" type="email" class="form-control" placeholder="e.g. sarah@university.edu" />
            </div>
          </div>
          <button type="submit" class="btn btn-primary" style="margin-top:1rem;">
            ➕ Add Instructor
          </button>
        </form>
      </div>

      <div class="search-wrap">
        <span>🔍</span>
        <input type="text" id="dr-search" placeholder="Search instructors by name, designation or department…" />
      </div>

      <div id="dr-grid" class="dr-grid"></div>

      <div id="dr-empty" class="empty-drs hidden">
        <div class="empty-icon">👨‍⚕️</div>
        <p>No instructors added yet.<br>Use the form above to add your first instructor.</p>
      </div>
    </div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(url('/public/js/faculty.js')) ?>"></script>
</body>
</html>

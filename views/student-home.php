<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <style>
    .student-cols        { display:grid; gap:1.1rem; align-items:start; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media(max-width:900px){ .student-cols { grid-template-columns: minmax(0, 1fr); } }
    .col-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.25rem; min-width: 0; }
    .col-hd { display: flex; align-items: center; gap: .5rem; margin-bottom: .25rem; }
    .col-hd-icon  { font-size: 1.15rem; }
    .col-hd-title { font-size: .92rem; font-weight: 800; color: var(--text-primary); flex:1; }
    .col-hd-badge { font-size: .62rem; font-weight: 700; padding: 2px 8px; border-radius: 99px; white-space: nowrap; }
    .col-sub { font-size: .74rem; color: var(--text-muted); margin-bottom: 1rem; line-height:1.5; }
    .course-list { display: flex; flex-direction: column; gap: .38rem; max-height: 420px; overflow-y: auto; }
    .course-item {
      display: flex; align-items: center; gap: .55rem;
      padding: .55rem .8rem; border-radius: var(--radius-sm);
      border: 1px solid rgba(0,212,255,.25); background: rgba(0,212,255,.05);
      font-size: .82rem; color: var(--text-primary);
    }
    .course-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink:0; background: var(--accent-1); }
    .no-courses { text-align: center; padding: 2rem 1rem; color: var(--text-muted); font-size: .82rem; border: 1px dashed var(--border); border-radius: var(--radius-md); }
    .dr-list { display: flex; flex-direction: column; gap: .55rem; max-height: 420px; overflow-y: auto; }
    .dr-card {
      display: flex; align-items: center; gap: .8rem;
      padding: .65rem .9rem; border-radius: var(--radius-md);
      border: 1px solid var(--border); background: rgba(255,255,255,.02); transition: all .2s;
    }
    .dr-card:hover      { border-color: rgba(124,58,237,.35); background: rgba(124,58,237,.04); }
    .dr-av { width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .95rem; font-weight: 800; color: #fff; }
    .dr-info         { flex: 1; min-width: 0; }
    .dr-info .di-nm  { font-size: .82rem; font-weight: 700; color: var(--text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .dr-info .di-dg  { font-size: .68rem; color: var(--text-muted); }
    .dr-info .di-dp  { display: inline-block; margin-top: .15rem; font-size: .6rem; padding: 1px 6px; border-radius: 99px; background: rgba(124,58,237,.1); color: #a78bfa; }
    .no-drs { text-align: center; padding: 1.5rem; color: var(--text-muted); font-size: .8rem; border: 1px dashed var(--border); border-radius: var(--radius-md); }
    .welcome-strip {
      display: flex; align-items: center; gap: 1rem; padding: 1rem 1.35rem;
      background: var(--bg-card); border: 1px solid var(--border);
      border-radius: var(--radius-lg); margin-bottom: 1.35rem; flex-wrap: wrap;
    }
    .ws-av { width: 48px; height: 48px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; background: linear-gradient(135deg,#10b981,#34d399); }
    .ws-name { font-size: .97rem; font-weight: 800; color: var(--text-primary); }
    .ws-sub  { font-size: .76rem; color: var(--text-muted); margin-top: .1rem; }
    .ws-links { margin-left: auto; display: flex; gap: .5rem; flex-wrap: wrap; }
    .ag0{background:linear-gradient(135deg,#00d4ff,#7c3aed)}
    .ag1{background:linear-gradient(135deg,#7c3aed,#a78bfa)}
    .ag2{background:linear-gradient(135deg,#10b981,#34d399)}
    .ag3{background:linear-gradient(135deg,#f59e0b,#ef4444)}
    .ag4{background:linear-gradient(135deg,#3b82f6,#00d4ff)}
    .ag5{background:linear-gradient(135deg,#ef4444,#f59e0b)}
    .ag6{background:linear-gradient(135deg,#a78bfa,#10b981)}
    .ag7{background:linear-gradient(135deg,#00d4ff,#10b981)}
    @media print {
      .sidebar, .mobile-menu-btn, .sidebar-overlay, .no-print, .ws-links, .student-cols { display: none !important; }
      body { background: #fff !important; color: #111 !important; }
      body::before { display: none !important; }
      .main-content { margin-left: 0 !important; width: 100% !important; max-width: 100% !important; padding: 0.5rem !important; }
      .card, .welcome-strip { background: #fff !important; border: 1px solid #cbd5e1 !important; box-shadow: none !important; color: #111 !important; }
      .ws-name, .card-title, .sched-cell .sched-subject { color: #0f172a !important; }
      .ws-sub, .card-subtitle, .sched-cell .sched-faculty, .sched-cell .sched-room { color: #334155 !important; }
      .timetable { min-width: 0 !important; width: 100% !important; font-size: 9pt !important; }
      .timetable th { background: #e2e8f0 !important; color: #0f172a !important; border: 1px solid #94a3b8 !important; }
      .timetable td, .timetable .time-col { background: #fff !important; color: #0f172a !important; border: 1px solid #cbd5e1 !important; }
      .sched-cell { background: #f8fafc !important; border: 1px solid #94a3b8 !important; }
      table th, table td { color: #0f172a !important; border-color: #cbd5e1 !important; }
    }
  </style>
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="welcome-strip">
      <div class="ws-av">🎓</div>
      <div>
        <div class="ws-name">
          Welcome back, <?= e($user['name'] ?? $user['username'] ?? 'Student') ?>! 👋
          <?php if (!empty($user['studentId'])): ?>
            <span class="badge badge-green" style="margin-left:.4rem;font-size:.76rem;vertical-align:middle;">🆔 <?= e($user['studentId']) ?></span>
          <?php endif; ?>
        </div>
        <div class="ws-sub">
          <?php if (!empty($myFaculty)): ?>
            🏛️ <strong><?= e($myFaculty['code']) ?> — <?= e($myFaculty['name']) ?></strong>
          <?php else: ?>
            No faculty assigned yet. Contact an administrator.
          <?php endif; ?>
          <?php if (!empty($activeSemester)): ?>
            &bull; 🗓️ <strong><?= e($activeSemester['name']) ?></strong>
          <?php endif; ?>
          <?php if (!empty($studentChoice)): ?>
            &bull; 📦 <strong><?= e($studentChoice['plan']['name']) ?></strong> 🔒
          <?php endif; ?>
        </div>
      </div>
      <div class="ws-links no-print">
        <?php if (!empty($studentChoice)): ?>
          <button type="button" class="btn btn-secondary btn-sm" id="btn-print-plan">🖨️ Print</button>
          <a href="<?= e(url('/api/plans/my/pdf')) ?>" class="btn btn-primary btn-sm">📄 Download PDF</a>
        <?php else: ?>
          <a href="<?= e(url('/choose-plan')) ?>" class="btn btn-primary btn-sm">📦 Choose Schedule Plan</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($studentChoice)): ?>
      <div class="card" style="margin-bottom:1.35rem;">
        <div class="table-toolbar">
          <div>
            <div class="card-title" style="margin:0;">📅 My Schedule — <?= e($studentChoice['plan']['name']) ?></div>
            <div class="card-subtitle" style="margin:0;">
              Locked for <strong><?= e($activeSemester['name'] ?? '') ?></strong>
              <?php if (!empty($studentChoice['plan']['description'])): ?>
                &bull; <?= e($studentChoice['plan']['description']) ?>
              <?php endif; ?>
            </div>
          </div>
          <span class="badge badge-green">🔒 Confirmed</span>
        </div>
        <div id="student-plan-grid">
          <div class="empty-state"><p>Loading weekly grid…</p></div>
        </div>
      </div>

      <div class="card" style="margin-bottom:1.35rem;">
        <div class="card-title">📋 My Lectures List</div>
        <div class="card-subtitle">All lectures included in your selected schedule plan.</div>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Day</th>
                <th>Time</th>
                <th>Course</th>
                <th>Instructor</th>
                <th>Location</th>
              </tr>
            </thead>
            <tbody id="student-plan-list"></tbody>
          </table>
        </div>
      </div>
    <?php else: ?>
      <div class="card no-print" style="margin-bottom:1.35rem;border-color:rgba(245,158,11,.35);background:rgba(245,158,11,.06);">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
          <div>
            <div class="card-title" style="color:#fcd34d;">📦 Choose Your Schedule Plan</div>
            <div class="card-subtitle" style="margin:0;">
              You haven't selected a schedule plan for <strong><?= e($activeSemester['name'] ?? 'this semester') ?></strong> yet.
            </div>
          </div>
          <a href="<?= e(url('/choose-plan')) ?>" class="btn btn-primary">Choose Plan →</a>
        </div>
      </div>
    <?php endif; ?>

    <div class="student-cols no-print">
      <div class="col-card">
        <div class="col-hd">
          <span class="col-hd-icon">📚</span>
          <span class="col-hd-title">Faculty Courses</span>
          <span class="col-hd-badge" style="background:rgba(0,212,255,.12);color:var(--accent-1);">
            <?= count($myCourses ?? []) ?>
          </span>
        </div>
        <div class="col-sub">
          <?= !empty($myFaculty) ? 'Courses offered in <strong>' . e($myFaculty['name']) . '</strong>' : 'No faculty assigned' ?>
        </div>
        <?php if (!empty($myCourses)): ?>
          <div class="course-list">
            <?php foreach ($myCourses as $c): ?>
              <div class="course-item">
                <span class="course-dot"></span>
                <span class="badge badge-teal"><?= e($c['code']) ?></span>
                <span><?= e($c['name']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="no-courses">No courses found for your faculty.</div>
        <?php endif; ?>
      </div>

      <div class="col-card">
        <div class="col-hd">
          <span class="col-hd-icon">👨‍⚕️</span>
          <span class="col-hd-title">Faculty Instructors</span>
          <span class="col-hd-badge" style="background:rgba(124,58,237,.12);color:#a78bfa;">
            <?= count($facultyList ?? []) ?>
          </span>
        </div>
        <div class="col-sub">
          Instructors teaching in <?= !empty($myFaculty) ? e($myFaculty['name']) : 'your faculty' ?>.
        </div>
        <?php if (!empty($facultyList)): ?>
          <div class="dr-list">
            <?php foreach ($facultyList as $i => $dr): ?>
              <?php
                $parts = preg_split('/\s+/', trim((string) $dr['name']));
                $ini = '';
                foreach (array_slice(array_filter($parts), 0, 2) as $p) {
                    $ini .= strtoupper(substr($p, 0, 1));
                }
              ?>
              <div class="dr-card">
                <div class="dr-av ag<?= $i % 8 ?>"><?= e($ini ?: '?') ?></div>
                <div class="dr-info">
                  <div class="di-nm"><?= e($dr['name']) ?></div>
                  <div class="di-dg"><?= e($dr['designation'] ?? '') ?></div>
                  <span class="di-dp"><?= e($dr['facultyName'] ?? ($myFaculty['name'] ?? '')) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="no-drs">No instructors assigned to your faculty yet.</div>
        <?php endif; ?>
      </div>
    </div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/my-plan.js')) ?>"></script>
</body>
</html>

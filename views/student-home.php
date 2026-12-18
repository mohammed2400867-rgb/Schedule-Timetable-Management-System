<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <style>
    .student-cols        { display:grid; gap:1.1rem; align-items:start; grid-template-columns: 1fr 1fr; }
    @media(max-width:640px){ .student-cols { grid-template-columns: 1fr; } }
    .col-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.25rem; }
    .col-hd { display: flex; align-items: center; gap: .5rem; margin-bottom: .25rem; }
    .col-hd-icon  { font-size: 1.15rem; }
    .col-hd-title { font-size: .92rem; font-weight: 800; color: var(--text-primary); flex:1; }
    .col-hd-badge { font-size: .62rem; font-weight: 700; padding: 2px 8px; border-radius: 99px; white-space: nowrap; }
    .col-sub { font-size: .74rem; color: var(--text-muted); margin-bottom: 1rem; line-height:1.5; }
    .course-list { display: flex; flex-direction: column; gap: .38rem; max-height: 520px; overflow-y: auto; }
    .course-item {
      display: flex; align-items: center; gap: .55rem;
      padding: .55rem .8rem; border-radius: var(--radius-sm);
      border: 1px solid rgba(0,212,255,.25); background: rgba(0,212,255,.05);
      font-size: .82rem; color: var(--text-primary);
    }
    .course-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink:0; background: var(--accent-1); }
    .no-courses { text-align: center; padding: 2.5rem 1rem; color: var(--text-muted); font-size: .82rem; line-height: 1.8; border: 1px dashed var(--border); border-radius: var(--radius-md); }
    .dr-list { display: flex; flex-direction: column; gap: .55rem; max-height: 520px; overflow-y: auto; }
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
    .ws-links { margin-left: auto; display: flex; gap: .5rem; flex-shrink: 0; }
    .ag0{background:linear-gradient(135deg,#00d4ff,#7c3aed)}
    .ag1{background:linear-gradient(135deg,#7c3aed,#a78bfa)}
    .ag2{background:linear-gradient(135deg,#10b981,#34d399)}
    .ag3{background:linear-gradient(135deg,#f59e0b,#ef4444)}
    .ag4{background:linear-gradient(135deg,#3b82f6,#00d4ff)}
    .ag5{background:linear-gradient(135deg,#ef4444,#f59e0b)}
    .ag6{background:linear-gradient(135deg,#a78bfa,#10b981)}
    .ag7{background:linear-gradient(135deg,#00d4ff,#10b981)}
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
            🏛️ <strong><?= e($myFaculty['code']) ?> — <?= e($myFaculty['name']) ?></strong> &bull;
            <?= count($myCourses ?? []) ?> course<?= count($myCourses ?? []) !== 1 ? 's' : '' ?>
          <?php else: ?>
            No faculty assigned yet. Contact an administrator.
          <?php endif; ?>
        </div>
      </div>
      <div class="ws-links">
        <a href="<?= e(url('/schedule-list')) ?>" class="btn btn-secondary btn-sm">📋 Faculty Schedules</a>
        <a href="<?= e(url('/timetable')) ?>"     class="btn btn-primary btn-sm">📅 Faculty Timetable</a>
      </div>
    </div>

    <div class="student-cols">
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
</body>
</html>

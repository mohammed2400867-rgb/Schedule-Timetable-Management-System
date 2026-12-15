<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <style>
    .student-cols        { display:grid; gap:1.1rem; align-items:start; }
    .student-cols.cols-3 { grid-template-columns: 240px 1fr 1fr; }
    .student-cols.cols-2 { grid-template-columns: 1fr 1fr; }
    @media(max-width:960px){ .student-cols.cols-3 { grid-template-columns: 1fr 1fr; } }
    @media(max-width:640px){ .student-cols.cols-3, .student-cols.cols-2 { grid-template-columns: 1fr; } }
    .col-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.25rem; }
    .col-hd { display: flex; align-items: center; gap: .5rem; margin-bottom: .25rem; }
    .col-hd-icon  { font-size: 1.15rem; }
    .col-hd-title { font-size: .92rem; font-weight: 800; color: var(--text-primary); flex:1; }
    .col-hd-badge { font-size: .62rem; font-weight: 700; padding: 2px 8px; border-radius: 99px; white-space: nowrap; }
    .col-sub { font-size: .74rem; color: var(--text-muted); margin-bottom: 1rem; line-height:1.5; }
    .fac-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
    .fac-card {
      display: flex; flex-direction: column; align-items: center; gap: .3rem;
      padding: .75rem .35rem; border: 2px solid var(--border);
      border-radius: var(--radius-md); cursor: pointer; user-select: none;
      background: rgba(255,255,255,.02); text-align: center;
      transition: all .2s cubic-bezier(.4,0,.2,1); position: relative;
    }
    .fac-card:hover { border-color: rgba(0,212,255,.4); background: rgba(0,212,255,.05); transform: translateY(-2px); }
    .fac-card:focus-visible { outline: 2px solid var(--accent-1); outline-offset:2px; }
    .fac-card.active { border-color: var(--accent-1); background: rgba(0,212,255,.09); box-shadow: 0 0 16px rgba(0,212,255,.15); }
    .fac-card .fc-icon  { font-size: 1.4rem; transition: transform .2s cubic-bezier(.34,1.56,.64,1); }
    .fac-card:hover .fc-icon, .fac-card.active .fc-icon { transform: scale(1.18); }
    .fac-card .fc-name  { font-size: .6rem; font-weight: 700; color: var(--text-muted); line-height: 1.25; }
    .fac-card.active .fc-name { color: var(--accent-1); }
    .fac-card .fc-cnt   { font-size: .58rem; padding: 1px 6px; border-radius: 99px; background: rgba(255,255,255,.06); color: var(--text-muted); }
    .fac-card.active .fc-cnt { background: rgba(0,212,255,.15); color: var(--accent-1); }
    .fac-card .fc-check { position: absolute; top: 4px; right: 5px; font-size: .58rem; color: var(--accent-1); opacity: 0; }
    .fac-card.active .fc-check { opacity: 1; }
    .enroll-btn { width: 100%; margin-top: .85rem; background: linear-gradient(135deg, #00d4ff, #7c3aed); }
    .course-list { display: flex; flex-direction: column; gap: .38rem; max-height: 520px; overflow-y: auto; }
    .course-item {
      display: flex; align-items: center; gap: .55rem;
      padding: .5rem .75rem; border-radius: var(--radius-sm);
      border: 1px solid var(--border); background: rgba(255,255,255,.02);
      font-size: .8rem; color: var(--text-secondary); transition: all .15s;
    }
    .course-item:hover  { background: rgba(0,212,255,.05); border-color: rgba(0,212,255,.25); }
    .course-item.taken  { border-color: rgba(0,212,255,.35); background: rgba(0,212,255,.07); color: var(--accent-1); font-weight: 600; }
    .course-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink:0; background: var(--border); }
    .course-item.taken .course-dot { background: var(--accent-1); }
    .taken-tag { margin-left: auto; font-size: .6rem; padding: 1px 7px; border-radius: 99px; background: rgba(0,212,255,.15); color: var(--accent-1); white-space: nowrap; }
    .no-courses { text-align: center; padding: 2.5rem 1rem; color: var(--text-muted); font-size: .82rem; line-height: 1.8; border: 1px dashed var(--border); border-radius: var(--radius-md); }
    .no-courses .nc-icon { font-size: 2rem; margin-bottom: .5rem; }
    .dr-list { display: flex; flex-direction: column; gap: .55rem; max-height: 520px; overflow-y: auto; }
    .dr-card {
      display: flex; align-items: center; gap: .8rem;
      padding: .65rem .9rem; border-radius: var(--radius-md);
      border: 1px solid var(--border); background: rgba(255,255,255,.02); transition: all .2s;
    }
    .dr-card:hover      { border-color: rgba(124,58,237,.35); background: rgba(124,58,237,.04); }
    .dr-card.my-dr      { border-color: rgba(124,58,237,.5);  background: rgba(124,58,237,.07); box-shadow: 0 0 14px rgba(124,58,237,.14); }
    .dr-av { width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .95rem; font-weight: 800; color: #fff; }
    .dr-info         { flex: 1; min-width: 0; }
    .dr-info .di-nm  { font-size: .82rem; font-weight: 700; color: var(--text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .dr-info .di-dg  { font-size: .68rem; color: var(--text-muted); }
    .dr-info .di-dp  { display: inline-block; margin-top: .15rem; font-size: .6rem; padding: 1px 6px; border-radius: 99px; background: rgba(124,58,237,.1); color: #a78bfa; }
    .my-dr-tag { font-size: .6rem; padding: 2px 7px; border-radius: 99px; background: rgba(124,58,237,.2); color: #a78bfa; white-space: nowrap; }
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
        <div class="ws-name" id="ws-name">Welcome!</div>
        <div class="ws-sub"  id="ws-sub">Student Dashboard</div>
      </div>
      <div class="ws-links">
        <a href="<?= e(url('/schedule-list')) ?>" class="btn btn-secondary btn-sm">📋 Schedules</a>
        <a href="<?= e(url('/timetable')) ?>"     class="btn btn-secondary btn-sm">📅 Timetable</a>
      </div>
    </div>

    <div class="student-cols" id="cols"></div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script>
  window.__FACULTY_LIST__ = <?= json_encode($facultyList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= e(assetUrl('/public/js/student-home.js')) ?>"></script>

</body>
</html>

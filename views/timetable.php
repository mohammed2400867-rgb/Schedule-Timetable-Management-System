<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Visual weekly timetable grid showing all class schedules by day and time." />
  <style>
    @media print {
      .sidebar, .mobile-menu-btn, .sidebar-overlay,
      .page-header-actions, .timetable-filters { display: none !important; }
      .main-content { margin-left: 0 !important; padding: 1rem !important; }
      body { background: #fff !important; color: #000 !important; }
      .timetable th, .timetable td { border: 1px solid #ccc !important; }
    }
  </style>
</head>
<body>
<?php $canEdit = $user && $user['role'] !== 'Student'; ?>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">📅 Weekly Timetable</h1>
        <p class="page-subtitle">Visual schedule grid — <strong id="sched-count">0</strong> class sessions shown.</p>
      </div>
      <div class="page-header-actions">
        <button type="button" class="btn btn-secondary" id="btn-print">🖨 Print</button>
        <a href="<?= e(url('/schedule-list')) ?>" class="btn btn-secondary">📋 List View</a>
        <?php if ($canEdit): ?>
          <a href="<?= e(url('/home')) ?>" class="btn btn-primary">➕ Add Schedule</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($user && $user['role'] === 'Student'): ?>
      <div style="display:flex;align-items:center;gap:0.75rem;background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.3);border-radius:10px;padding:0.75rem 1rem;margin-bottom:1.25rem;font-size:0.85rem;color:var(--success);">
        <span style="font-size:1.2rem;">🎓</span>
        <span>Welcome, <strong><?= e($user['username']) ?></strong>! You are viewing the class timetable in <strong>read-only</strong> mode.</span>
      </div>
    <?php endif; ?>

    <div class="card timetable-filters" style="margin-bottom:1.25rem;padding:1.25rem;">
      <div class="flex flex-center gap-2" style="flex-wrap:wrap;">
        <div class="form-group" style="margin:0;flex:1;min-width:200px;">
          <label class="form-label" for="filter-faculty">Filter by Faculty</label>
          <select id="filter-faculty" class="form-control">
            <option value="">All Faculty</option>
          </select>
        </div>
        <div class="form-group" style="margin:0;flex:1;min-width:200px;">
          <label class="form-label" for="filter-course">Filter by Course</label>
          <select id="filter-course" class="form-control">
            <option value="">All Courses</option>
          </select>
        </div>
      </div>
    </div>

    <div class="card" style="padding:1.25rem;">
      <div id="timetable-grid">
        <div class="empty-state">
          <div class="empty-icon">📅</div>
          <p>Loading timetable…</p>
        </div>
      </div>
    </div>

    <div style="margin-top:1rem;display:flex;gap:1rem;flex-wrap:wrap;align-items:center;">
      <span style="font-size:0.75rem;color:var(--text-muted);">Legend:</span>
      <span class="badge badge-teal">Subject Code</span>
      <span style="font-size:0.75rem;color:var(--text-secondary);">👤 Faculty</span>
      <span style="font-size:0.75rem;color:#a78bfa;">📍 Room · Building</span>
      <span style="font-size:0.75rem;color:var(--text-muted);">📖 Course</span>
    </div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(url('/public/js/timetable.js')) ?>"></script>
</body>
</html>

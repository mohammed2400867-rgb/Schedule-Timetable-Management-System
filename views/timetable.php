<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Visual weekly timetable grid showing all class schedules by working day and hour." />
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
<?php
  $isAdmin      = $user && $user['role'] === ROLES['ADMIN'];
  $isInstructor = $user && $user['role'] === ROLES['INSTRUCTOR'];
  $isStudent    = $user && $user['role'] === ROLES['STUDENT'];
?>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">📅 Weekly Timetable</h1>
        <p class="page-subtitle">
          Sunday – Thursday (7:00 AM – 6:00 PM) &bull; <strong id="sched-count">0</strong> lecture<?= 's' ?> shown.
        </p>
      </div>
      <div class="page-header-actions">
        <button type="button" class="btn btn-secondary" id="btn-print">🖨 Print</button>
        <a href="<?= e(url($isInstructor ? '/my-schedule' : '/schedule-list')) ?>" class="btn btn-secondary">
          <?= $isInstructor ? '📋 My Schedule' : '📋 List View' ?>
        </a>
        <?php if ($isAdmin): ?>
          <a href="<?= e(url('/home')) ?>" class="btn btn-primary">➕ Add Schedule</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($isStudent): ?>
      <div style="display:flex;align-items:center;gap:0.75rem;background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.3);border-radius:10px;padding:0.75rem 1rem;margin-bottom:1.25rem;font-size:0.85rem;color:var(--success);flex-wrap:wrap;">
        <span style="font-size:1.2rem;">🎓</span>
        <span>
          Welcome, <strong><?= e($user['username']) ?></strong>!
          <?php if (!empty($myFaculty)): ?>
            Faculty: <strong><?= e($myFaculty['code'] . ' — ' . $myFaculty['name']) ?></strong> &bull;
          <?php endif; ?>
          Viewing your faculty timetable in <strong>read-only</strong> mode.
        </span>
      </div>
    <?php elseif ($isInstructor): ?>
      <div style="display:flex;align-items:center;gap:0.75rem;background:rgba(124,58,237,0.1);border:1px solid rgba(124,58,237,0.3);border-radius:10px;padding:0.75rem 1rem;margin-bottom:1.25rem;font-size:0.85rem;color:#a78bfa;flex-wrap:wrap;">
        <span style="font-size:1.2rem;">🧑‍🏫</span>
        <span>
          Showing <strong>your personal weekly timetable</strong>
          <?php if (!empty($myFaculty)): ?>
            (🏛️ <strong><?= e($myFaculty['name']) ?></strong>)
          <?php endif; ?>.
        </span>
      </div>
    <?php endif; ?>

    <div class="card timetable-filters" style="margin-bottom:1.25rem;padding:1.25rem;">
      <div class="flex flex-center gap-2" style="flex-wrap:wrap;">
        <?php if ($isAdmin): ?>
        <div class="form-group" style="margin:0;flex:1;min-width:180px;">
          <label class="form-label" for="filter-faculty">Filter by Faculty</label>
          <select id="filter-faculty" class="form-control">
            <option value="">All Faculties</option>
          </select>
        </div>
        <?php endif; ?>
        <?php if (!$isInstructor): ?>
        <div class="form-group" style="margin:0;flex:1;min-width:180px;">
          <label class="form-label" for="filter-instructor">Filter by Instructor</label>
          <select id="filter-instructor" class="form-control">
            <option value="">All Instructors</option>
          </select>
        </div>
        <?php endif; ?>
        <div class="form-group" style="margin:0;flex:1;min-width:180px;">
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
      <span class="badge badge-teal">Course</span>
      <span style="font-size:0.75rem;color:var(--text-secondary);">👤 Instructor</span>
      <span style="font-size:0.75rem;color:#a78bfa;">📍 Room · Building</span>
      <span style="font-size:0.75rem;color:var(--text-muted);">🏛️ Faculty</span>
    </div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/timetable.js')) ?>"></script>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="View and manage all class schedules in the timetable system." />
</head>
<body>
<?php $canEdit = $user && $user['role'] !== 'Student'; ?>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">📋 Schedule List</h1>
        <p class="page-subtitle">All assigned schedules. Total: <strong id="record-count">0</strong> records.</p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/timetable')) ?>" class="btn btn-secondary">📅 Timetable View</a>
        <?php if ($canEdit): ?>
          <a href="<?= e(url('/home')) ?>" class="btn btn-primary">➕ Add Schedule</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="table-toolbar">
        <div class="card-title" style="margin:0">📋 All Schedules</div>
        <div class="flex gap-1 flex-center" style="flex-wrap:wrap;">
          <div class="search-input-wrap">
            <span class="search-icon">🔍</span>
            <input type="text" id="search-input" class="search-input" placeholder="Search schedules…" />
          </div>
          <select id="filter-day" class="form-control" style="max-width:150px;padding:0.55rem 2rem 0.55rem 0.75rem;">
            <option value="">All Days</option>
            <?php foreach (DAYS as $d): ?>
              <option value="<?= e($d) ?>"><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Faculty</th>
              <th>Course</th>
              <th>Subject</th>
              <th>Day</th>
              <th>Start Time</th>
              <th>End Time</th>
              <th>Room</th>
              <th>Building</th>
              <?php if ($canEdit): ?><th>Actions</th><?php endif; ?>
            </tr>
          </thead>
          <tbody id="table-body"></tbody>
        </table>
      </div>

      <div id="empty-state" class="empty-state hidden">
        <div class="empty-icon">📋</div>
        <p>No schedules yet.<?php if ($canEdit): ?> <a href="<?= e(url('/home')) ?>">Set your first schedule</a>.<?php endif; ?></p>
      </div>
    </div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(url('/public/js/schedule-list.js')) ?>"></script>
</body>
</html>

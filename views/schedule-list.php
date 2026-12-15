<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="View class schedules in the timetable system." />
  <style>
    .modal-lg { max-width: 640px; width: 95%; }
    .conflict-alert {
      background: rgba(239,68,68,.12);
      border: 1px solid rgba(239,68,68,.4);
      border-radius: var(--radius-sm);
      padding: .75rem 1rem;
      margin-bottom: 1rem;
      color: #fca5a5;
      font-size: .84rem;
      line-height: 1.5;
    }
    .conflict-alert strong { color: var(--danger); display: block; margin-bottom: .25rem; }
    .conflict-alert ul { margin: .25rem 0 0; padding-left: 1.2rem; }
    .lecture-preview {
      background: rgba(0,212,255,.06);
      border: 1px solid rgba(0,212,255,.22);
      border-radius: var(--radius-sm);
      padding: .75rem 1rem;
      margin-bottom: 1rem;
      font-size: .82rem;
      color: var(--text-secondary);
      line-height: 1.6;
    }
    .form-control:disabled { opacity: .55; cursor: not-allowed; }
    .pill-row { display:flex; flex-wrap:wrap; gap:.45rem; margin-top:.45rem; }
  </style>
</head>
<body>
<?php
  $isAdmin      = $user && $user['role'] === ROLES['ADMIN'];
  $isInstructor = $user && $user['role'] === ROLES['INSTRUCTOR'];
  $isMyView     = !empty($isMyView) || $isInstructor;
?>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title"><?= $isMyView ? '📋 My Schedule' : '📋 Schedule List' ?></h1>
        <p class="page-subtitle">
          <?= $isMyView ? 'Your assigned lectures only (read-only).' : ($isAdmin ? 'All assigned schedules.' : 'Your faculty schedule (read-only).') ?>
          Total: <strong id="record-count">0</strong> records.
        </p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/timetable')) ?>" class="btn btn-secondary">📅 Timetable View</a>
        <?php if ($isAdmin): ?>
          <button type="button" class="btn btn-secondary" id="btn-open-general-msg">✉️ Message Instructor</button>
          <a href="<?= e(url('/home')) ?>" class="btn btn-primary">➕ Add Schedule</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($isInstructor): ?>
      <div class="grid-2" style="margin-bottom:1.5rem;">
        <div class="card">
          <div class="card-title">🏛️ My Faculty &amp; Courses</div>
          <div class="card-subtitle">
            Faculty: <strong><?= !empty($myFaculty) ? e($myFaculty['code'] . ' — ' . $myFaculty['name']) : 'Not assigned' ?></strong>
          </div>
          <div style="font-size:.75rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.06em;">Courses You Teach</div>
          <div class="pill-row">
            <?php if (!empty($myTeachingCourses)): ?>
              <?php foreach ($myTeachingCourses as $mc): ?>
                <span class="badge badge-teal"><?= e($mc['code']) ?> — <?= e($mc['name']) ?></span>
              <?php endforeach; ?>
            <?php else: ?>
              <span style="font-size:.82rem;color:var(--text-muted);">No courses assigned yet.</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="card">
          <div class="card-title">👥 Instructors in <?= !empty($myFaculty) ? e($myFaculty['name']) : 'My Faculty' ?></div>
          <div class="card-subtitle">Fellow teaching staff in your faculty.</div>
          <div class="pill-row">
            <?php if (!empty($facultyColleagues)): ?>
              <?php foreach ($facultyColleagues as $col): ?>
                <span class="badge badge-purple">👤 <?= e($col['name']) ?> (<?= e($col['designation']) ?>)</span>
              <?php endforeach; ?>
            <?php else: ?>
              <span style="font-size:.82rem;color:var(--text-muted);">No other instructors in this faculty yet.</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="card">
      <div class="table-toolbar">
        <div class="card-title" style="margin:0"><?= $isMyView ? '📋 My Lectures' : '📋 Schedules' ?></div>
        <div class="flex gap-1 flex-center" style="flex-wrap:wrap;">
          <div class="search-input-wrap">
            <span class="search-icon">🔍</span>
            <input type="text" id="search-input" class="search-input" placeholder="Search schedules…" />
          </div>
          <?php if ($isAdmin): ?>
            <select id="filter-faculty" class="form-control" style="max-width:170px;padding:0.55rem 2rem 0.55rem 0.75rem;">
              <option value="">All Faculties</option>
              <?php foreach (($faculties ?? []) as $f): ?>
                <option value="<?= e($f['id']) ?>"><?= e($f['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <select id="filter-instructor" class="form-control" style="max-width:180px;padding:0.55rem 2rem 0.55rem 0.75rem;">
              <option value="">All Instructors</option>
              <?php foreach (($instructors ?? []) as $inst): ?>
                <option value="<?= e($inst['id']) ?>"><?= e($inst['name']) ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
          <select id="filter-day" class="form-control" style="max-width:150px;padding:0.55rem 2rem 0.55rem 0.75rem;">
            <option value="">All Working Days</option>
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
              <?php if (!$isMyView): ?><th>Instructor</th><?php endif; ?>
              <th>Faculty</th>
              <th>Course</th>
              <th>Day</th>
              <th>Start Time</th>
              <th>End Time</th>
              <th>Room</th>
              <th>Building</th>
              <?php if ($isAdmin): ?><th>Actions</th><?php endif; ?>
            </tr>
          </thead>
          <tbody id="table-body"></tbody>
        </table>
      </div>

      <div id="empty-state" class="empty-state hidden">
        <div class="empty-icon">📋</div>
        <p>
          <?= $isMyView ? 'No lectures are currently assigned to you.' : 'No schedules found.' ?>
          <?php if ($isAdmin): ?> <a href="<?= e(url('/home')) ?>">Set your first schedule</a>.<?php endif; ?>
        </p>
      </div>
    </div>

  </main>
</div>

<?php if ($isAdmin): ?>
<!-- Edit Schedule Modal (Admin only) -->
<div id="edit-sched-modal" class="modal-overlay hidden">
  <div class="modal modal-lg">
    <div class="modal-title">✏️ Edit Schedule</div>
    <div id="edit-conflict-box" class="conflict-alert hidden" role="alert"></div>
    <form id="edit-sched-form" novalidate>
      <input type="hidden" id="edit-id" />
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="edit-faculty">Faculty</label>
          <select id="edit-faculty" class="form-control" required>
            <option value="">— Select Faculty —</option>
            <?php foreach (($faculties ?? []) as $f): ?>
              <option value="<?= e($f['id']) ?>"><?= e($f['code']) ?> — <?= e($f['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="edit-course">Course</label>
          <select id="edit-course" class="form-control" disabled required>
            <option value="">— Select a Faculty first —</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="edit-instructor">Instructor</label>
          <select id="edit-instructor" class="form-control" required>
            <option value="">— Select Instructor —</option>
            <?php foreach (($instructors ?? []) as $inst): ?>
              <option value="<?= e($inst['id']) ?>"><?= e($inst['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="edit-day">Day of Week</label>
          <select id="edit-day" class="form-control" required>
            <?php foreach (DAYS as $d): ?>
              <option value="<?= e($d) ?>"><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="edit-start">Start Time</label>
          <input id="edit-start" type="time" class="form-control" min="<?= e(UNI_START_TIME) ?>" max="<?= e(UNI_END_TIME) ?>" required />
        </div>
        <div class="form-group">
          <label class="form-label" for="edit-end">End Time</label>
          <input id="edit-end" type="time" class="form-control" min="<?= e(UNI_START_TIME) ?>" max="<?= e(UNI_END_TIME) ?>" required />
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="edit-building">Building</label>
          <select id="edit-building" class="form-control" required>
            <option value="">— Select Building —</option>
            <?php foreach (($buildings ?? []) as $b): ?>
              <option value="<?= e($b['id']) ?>"><?= e($b['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="edit-room">Room</label>
          <select id="edit-room" class="form-control" disabled required>
            <option value="">— Select a Building first —</option>
          </select>
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="btn-cancel-edit">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-save-edit">💾 Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- Send Message Modal -->
<div id="send-msg-modal" class="modal-overlay hidden">
  <div class="modal modal-lg">
    <div class="modal-title">✉️ Send Message to Instructor</div>
    <div id="msg-lecture-preview" class="lecture-preview hidden"></div>
    <form id="send-msg-form" novalidate>
      <input type="hidden" id="msg-schedule-id" />
      <div class="form-group">
        <label class="form-label" for="msg-instructor">Instructor</label>
        <select id="msg-instructor" class="form-control" required>
          <option value="">— Select Instructor —</option>
          <?php foreach (($instructors ?? []) as $inst): ?>
            <option value="<?= e($inst['id']) ?>"><?= e($inst['name']) ?> (<?= e($inst['designation']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" for="msg-subject">Subject</label>
        <input id="msg-subject" type="text" class="form-control" placeholder="e.g. Request to adjust lecture time or room" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="msg-body">Message</label>
        <textarea id="msg-body" class="form-control" rows="4" placeholder="Write your message to the instructor…" required></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="btn-cancel-msg">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-submit-msg">📤 Send Message</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script>
  window.__IS_MY_SCHEDULE__ = <?= $isMyView ? 'true' : 'false' ?>;
</script>
<script src="<?= e(assetUrl('/public/js/schedule-list.js')) ?>"></script>
</body>
</html>

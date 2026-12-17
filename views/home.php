<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Admin dashboard to set and manage class schedules." />
  <style>
    .conflict-alert {
      background: rgba(239,68,68,.12);
      border: 1px solid rgba(239,68,68,.4);
      border-radius: var(--radius-sm);
      padding: .85rem 1rem;
      margin-bottom: 1rem;
      color: #fca5a5;
      font-size: .86rem;
      line-height: 1.55;
    }
  
    .conflict-alert strong { color: var(--danger); display: block; margin-bottom: .25rem; }
    .conflict-alert ul { margin: 0; padding-left: 1.25rem; }
    .form-control:disabled { opacity: .55; cursor: not-allowed; }
  </style>
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">📅 Set Schedule</h1>
        <p class="page-subtitle">Create and manage class schedules for faculties, courses, and instructors.</p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/schedule-list')) ?>" class="btn btn-secondary">📋 View All Schedules</a>
        <a href="<?= e(url('/timetable')) ?>"     class="btn btn-primary">📅 Timetable View</a>
      </div>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon green">🏛️</div>
        <div class="stat-value" id="stat-faculties"><?= (int) $stats['faculties'] ?></div>
        <div class="stat-label">Faculties</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon teal">📚</div>
        <div class="stat-value" id="stat-courses"><?= (int) $stats['courses'] ?></div>
        <div class="stat-label">Courses</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon purple">👤</div>
        <div class="stat-value" id="stat-instructors"><?= (int) $stats['instructors'] ?></div>
        <div class="stat-label">Instructors</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon amber">🚪</div>
        <div class="stat-value" id="stat-rooms"><?= (int) $stats['rooms'] ?></div>
        <div class="stat-label">Rooms</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon blue">🏢</div>
        <div class="stat-value" id="stat-buildings"><?= (int) $stats['buildings'] ?></div>
        <div class="stat-label">Buildings</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red">📋</div>
        <div class="stat-value" id="stat-schedules"><?= (int) $stats['schedules'] ?></div>
        <div class="stat-label">Schedules Set</div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">🗓 Add New Schedule</div>
      <div class="card-subtitle">
        Pick Faculty then Course, choose an Instructor and Working Day (Sunday–Thursday), set any time within 7:00 AM – 6:00 PM, and pick Building then Room.
      </div>

      <div id="schedule-conflict-box" class="conflict-alert hidden" role="alert"></div>

      <form id="schedule-form" novalidate>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="faculty">Faculty</label>
            <select id="faculty" name="faculty" class="form-control" required>
              <option value="">— Select Faculty —</option>
              <?php foreach ($options['faculties'] as $f): ?>
                <option value="<?= e($f['id']) ?>"><?= e($f['code']) ?> — <?= e($f['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="course">Course</label>
            <select id="course" name="course" class="form-control" disabled required>
              <option value="">— Select a Faculty first —</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="instructor">Instructor</label>
            <select id="instructor" name="instructor" class="form-control" required>
              <option value="">— Select Instructor —</option>
              <?php foreach ($options['instructors'] as $inst): ?>
                <option value="<?= e($inst['id']) ?>"><?= e($inst['name']) ?> — <?= e($inst['designation']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="day">Day of Week</label>
            <select id="day" name="day" class="form-control" required>
              <option value="">— Select Working Day —</option>
              <?php foreach (DAYS as $d): ?>
                <option value="<?= e($d) ?>"><?= e($d) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="start_time">Start Time <span style="opacity:.6;font-weight:400;">(7:00 AM – 6:00 PM)</span></label>
            <input id="start_time" name="start_time" type="time" class="form-control" min="<?= e(UNI_START_TIME) ?>" max="<?= e(UNI_END_TIME) ?>" required />
          </div>
          <div class="form-group">
            <label class="form-label" for="end_time">End Time <span style="opacity:.6;font-weight:400;">(7:00 AM – 6:00 PM)</span></label>
            <input id="end_time" name="end_time" type="time" class="form-control" min="<?= e(UNI_START_TIME) ?>" max="<?= e(UNI_END_TIME) ?>" required />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="building">Building</label>
            <select id="building" name="building" class="form-control" required>
              <option value="">— Select Building —</option>
              <?php foreach ($options['buildings'] as $b): ?>
                <option value="<?= e($b['id']) ?>"><?= e($b['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="room">Room</label>
            <select id="room" name="room" class="form-control" disabled required>
              <option value="">— Select a Building first —</option>
            </select>
          </div>
        </div>

        <div style="display:flex;gap:0.75rem;justify-content:flex-end;margin-top:0.5rem;">
          <button type="reset" class="btn btn-secondary" id="btn-reset-schedule">↩️ Reset</button>
          <button type="submit" class="btn btn-primary" id="btn-set">✅ Set Schedule</button>
        </div>
      </form>
    </div>

    <div style="margin-top:1.5rem;">
      <h2 class="page-subtitle" style="font-size:0.8rem;text-transform:uppercase;letter-spacing:0.08em;color:var(--text-muted);margin-bottom:0.75rem;">QUICK LINKS — Manage Data</h2>
      <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
        <a href="<?= e(url('/users')) ?>"       class="btn btn-secondary">👥 Users</a>
        <a href="<?= e(url('/faculties')) ?>"   class="btn btn-secondary">🏛️ Faculties</a>
        <a href="<?= e(url('/courses')) ?>"     class="btn btn-secondary">📚 Courses</a>
        <a href="<?= e(url('/instructors')) ?>" class="btn btn-secondary">👤 Instructors</a>
        <a href="<?= e(url('/buildings')) ?>"   class="btn btn-secondary">🏢 Buildings</a>
        <a href="<?= e(url('/rooms')) ?>"       class="btn btn-secondary">🚪 Rooms</a>
        <a href="<?= e(url('/messages')) ?>"    class="btn btn-secondary">✉️ Messages</a>
        <a href="<?= e(url('/audit-log')) ?>"   class="btn btn-secondary">📜 Audit Log</a>
      </div>
    </div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/dashboard.js')) ?>"></script>
</body>
</html>

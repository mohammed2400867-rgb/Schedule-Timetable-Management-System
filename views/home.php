<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Admin dashboard to set and manage class schedules." />
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">📅 Set Schedule</h1>
        <p class="page-subtitle">Create and manage class schedules for faculty and courses.</p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/schedule-list')) ?>" class="btn btn-secondary">📋 View All Schedules</a>
        <a href="<?= e(url('/timetable')) ?>"     class="btn btn-primary">📅 Timetable View</a>
      </div>
    </div>

    <?php if ($user && $user['role'] === 'Instructor'): ?>
      <div style="display:flex;align-items:center;gap:0.75rem;background:rgba(124,58,237,0.1);border:1px solid rgba(124,58,237,0.3);border-radius:10px;padding:0.75rem 1rem;margin-bottom:1.25rem;font-size:0.85rem;color:#a78bfa;">
        <span style="font-size:1.2rem;">🧑‍🏫</span>
        <span>You are logged in as an <strong>Instructor</strong>. You can set schedules but cannot manage subjects, faculty, or other master data.</span>
      </div>
    <?php endif; ?>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon teal">📚</div>
        <div class="stat-value" id="stat-subjects"><?= (int) $stats['subjects'] ?></div>
        <div class="stat-label">Subjects</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon purple">👤</div>
        <div class="stat-value" id="stat-faculty"><?= (int) $stats['faculty'] ?></div>
        <div class="stat-label">Faculty</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">📖</div>
        <div class="stat-value" id="stat-courses"><?= (int) $stats['courses'] ?></div>
        <div class="stat-label">Courses</div>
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
      <div class="card-subtitle">Fill in all fields to assign a class schedule. Room and instructor conflicts are detected automatically.</div>

      <form id="schedule-form" novalidate>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="faculty">Faculty Member</label>
            <select id="faculty" name="faculty" class="form-control" required>
              <option value="">— Select Faculty —</option>
              <?php foreach ($options['faculty'] as $f): ?>
                <option value="<?= e($f['id']) ?>"><?= e($f['name']) ?> — <?= e($f['designation']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="course">Course</label>
            <select id="course" name="course" class="form-control" required>
              <option value="">— Select Course —</option>
              <?php foreach ($options['courses'] as $c): ?>
                <option value="<?= e($c['id']) ?>"><?= e($c['code']) ?> — <?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="subject">Subject</label>
            <select id="subject" name="subject" class="form-control" required>
              <option value="">— Select Subject —</option>
              <?php foreach ($options['subjects'] as $s): ?>
                <option value="<?= e($s['id']) ?>"><?= e($s['code']) ?> — <?= e($s['description']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="day">Day of Week</label>
            <select id="day" name="day" class="form-control" required>
              <option value="">— Select Day —</option>
              <?php foreach (DAYS as $d): ?>
                <option value="<?= e($d) ?>"><?= e($d) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="start_time">Start Time Slot</label>
            <select id="start_time" name="start_time" class="form-control" required>
              <option value="">— Select Start Time —</option>
              <?php foreach ($options['times'] as $t): ?>
                <option value="<?= e($t['id']) ?>" data-start="<?= e($t['startTime']) ?>"><?= e($t['startTime']) ?> – <?= e($t['endTime']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="end_time">End Time Slot</label>
            <select id="end_time" name="end_time" class="form-control" required>
              <option value="">— Select End Time —</option>
              <?php foreach ($options['times'] as $t): ?>
                <option value="<?= e($t['id']) ?>" data-end="<?= e($t['endTime']) ?>"><?= e($t['startTime']) ?> – <?= e($t['endTime']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="room">Room</label>
            <select id="room" name="room" class="form-control" required>
              <option value="">— Select Room —</option>
              <?php foreach ($options['rooms'] as $r): ?>
                <option value="<?= e($r['id']) ?>"><?= e($r['number']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="building">Building</label>
            <select id="building" name="building" class="form-control" required>
              <option value="">— Select Building —</option>
              <?php foreach ($options['buildings'] as $b): ?>
                <option value="<?= e($b['id']) ?>"><?= e($b['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div style="display:flex;gap:0.75rem;justify-content:flex-end;margin-top:0.5rem;">
          <button type="reset" class="btn btn-secondary">↩️ Reset</button>
          <button type="submit" class="btn btn-primary" id="btn-set">✅ Set Schedule</button>
        </div>
      </form>
    </div>

    <?php if ($user && $user['role'] === 'Admin'): ?>
    <div style="margin-top:1.5rem;">
      <h2 class="page-subtitle" style="font-size:0.8rem;text-transform:uppercase;letter-spacing:0.08em;color:var(--text-muted);margin-bottom:0.75rem;">QUICK LINKS — Manage Data</h2>
      <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
        <a href="<?= e(url('/subjects')) ?>"  class="btn btn-secondary">📚 Subjects</a>
        <a href="<?= e(url('/faculty')) ?>"   class="btn btn-secondary">👤 Faculty</a>
        <a href="<?= e(url('/courses')) ?>"   class="btn btn-secondary">📖 Courses</a>
        <a href="<?= e(url('/rooms')) ?>"     class="btn btn-secondary">🚪 Rooms</a>
        <a href="<?= e(url('/buildings')) ?>" class="btn btn-secondary">🏢 Buildings</a>
        <a href="<?= e(url('/times')) ?>"     class="btn btn-secondary">⏰ Time Slots</a>
      </div>
    </div>
    <?php endif; ?>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(url('/public/js/dashboard.js')) ?>"></script>
</body>
</html>

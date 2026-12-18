<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Request a schedule plan change or single course swap from administration." />
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">🔁 Change Requests</h1>
        <p class="page-subtitle">
          Request to switch your schedule plan or replace one lecture with another from your faculty.
          <?php if (!empty($studentChoice)): ?>
            Current plan: <strong><?= e($studentChoice['plan']['name']) ?></strong>.
          <?php endif; ?>
        </p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/student-home')) ?>" class="btn btn-secondary">← My Schedule</a>
      </div>
    </div>

    <?php if (empty($studentChoice)): ?>
      <div class="card empty-state">
        <div class="empty-icon">📦</div>
        <p>Please choose an initial schedule plan first before submitting a change request.</p>
        <div style="margin-top:1rem;">
          <a href="<?= e(url('/choose-plan')) ?>" class="btn btn-primary">Choose Schedule Plan →</a>
        </div>
      </div>
    <?php else: ?>
      <div class="grid-2">
        <div class="card">
          <div class="card-title">➕ Submit Change Request</div>
          <div class="card-subtitle">An administrator will review your request and send you a decision notification.</div>

          <form id="stu-req-form" novalidate>
            <div class="form-group">
              <label class="form-label" for="sr-type">Request Type</label>
              <select id="sr-type" class="form-control" required>
                <option value="change_plan">📦 Switch to Another Plan</option>
                <option value="change_course">📚 Replace One Course / Lecture</option>
              </select>
            </div>

            <div id="sr-plan-fields">
              <div class="form-group">
                <label class="form-label" for="sr-req-plan">Requested Plan (Your Faculty Only)</label>
                <select id="sr-req-plan" class="form-control">
                  <option value="">— Select another published plan —</option>
                  <?php foreach (($otherPlans ?? []) as $op): ?>
                    <option value="<?= e($op['id']) ?>"><?= e($op['name']) ?> (<?= count($op['items'] ?? []) ?> lectures)</option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div id="sr-course-fields" class="hidden">
              <div class="form-group">
                <label class="form-label" for="sr-cur-sched">Current Lecture to Replace</label>
                <select id="sr-cur-sched" class="form-control">
                  <option value="">— Select lecture from your schedule —</option>
                  <?php foreach (($myLectures ?? []) as $lec): ?>
                    <option value="<?= e($lec['id']) ?>"><?= e($lec['course']) ?> — <?= e($lec['day']) ?> <?= e($lec['startTime']) ?>–<?= e($lec['endTime']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label" for="sr-req-sched">Replacement Lecture (Your Faculty Only)</label>
                <select id="sr-req-sched" class="form-control">
                  <option value="">— Select replacement lecture —</option>
                  <?php foreach (($facultyLectures ?? []) as $fl): ?>
                    <option value="<?= e($fl['id']) ?>"><?= e($fl['course']) ?> — <?= e($fl['day']) ?> <?= e($fl['startTime']) ?>–<?= e($fl['endTime']) ?> (<?= e($fl['instructor']) ?>, <?= e($fl['room']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="sr-reason">Reason (Required)</label>
              <textarea id="sr-reason" class="form-control" rows="3" placeholder="Explain why you need this change…" required></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="btn-submit-stu-req">📤 Submit Change Request</button>
          </form>
        </div>

        <div class="card">
          <div class="table-toolbar">
            <div class="card-title" style="margin:0;">📋 My Change Requests (<span id="stu-req-count">0</span>)</div>
          </div>
          <div class="table-wrapper">
            <table>
              <thead>
                <tr>
                  <th>Type</th>
                  <th>Requested Change</th>
                  <th>Status</th>
                  <th>Admin Note</th>
                </tr>
              </thead>
              <tbody id="stu-req-tbody"></tbody>
            </table>
          </div>
          <div id="stu-req-empty" class="empty-state hidden">
            <div class="empty-icon">🔁</div>
            <p>You have not submitted any change requests yet.</p>
          </div>
        </div>
      </div>
    <?php endif; ?>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/student-requests.js')) ?>"></script>
</body>
</html>

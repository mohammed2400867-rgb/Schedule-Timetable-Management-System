<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Submit schedule create, edit, or delete requests for administrator approval." />
  <style>
    .warn-box {
      background: rgba(245,158,11,.12); border: 1px solid rgba(245,158,11,.4);
      border-radius: var(--radius-sm); padding: .75rem 1rem; margin-bottom: 1rem;
      color: #fcd34d; font-size: .83rem; line-height: 1.5;
    }
    .warn-box ul { margin: .25rem 0 0; padding-left: 1.2rem; }
  </style>
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">📝 Schedule Requests</h1>
        <p class="page-subtitle">
          Submit requests to add, edit, or cancel lectures for courses you teach. Administrators review and approve each request.
        </p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/my-schedule')) ?>" class="btn btn-secondary">← My Schedule</a>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-title">➕ New Schedule Request</div>
        <div class="card-subtitle">
          Faculty: <strong><?= !empty($myFaculty) ? e($myFaculty['name']) : 'Not assigned' ?></strong> &bull;
          Courses limited to the ones you teach.
        </div>

        <div id="req-conflict-warn" class="warn-box hidden"></div>

        <form id="inst-req-form" novalidate>
          <div class="form-group">
            <label class="form-label" for="ir-type">Request Type</label>
            <select id="ir-type" class="form-control" required>
              <option value="create">➕ Create New Lecture</option>
              <option value="edit">✏️ Edit Existing Lecture</option>
              <option value="delete">🗑 Delete / Cancel Existing Lecture</option>
            </select>
          </div>

          <div class="form-group hidden" id="ir-existing-group">
            <label class="form-label" for="ir-schedule">Select Your Lecture</label>
            <select id="ir-schedule" class="form-control">
              <option value="">— Select one of your lectures —</option>
            </select>
          </div>

          <div id="ir-proposed-fields">
            <div class="form-group">
              <label class="form-label" for="ir-course">Course (Your Teaching Courses Only)</label>
              <select id="ir-course" class="form-control" required>
                <option value="">— Select Course —</option>
                <?php foreach (($myTeachingCourses ?? []) as $mc): ?>
                  <option value="<?= e($mc['id']) ?>"><?= e($mc['code']) ?> — <?= e($mc['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="ir-day">Working Day</label>
                <select id="ir-day" class="form-control" required>
                  <?php foreach (DAYS as $d): ?>
                    <option value="<?= e($d) ?>"><?= e($d) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label" for="ir-building">Building</label>
                <select id="ir-building" class="form-control" required>
                  <option value="">— Select Building —</option>
                  <?php foreach (($buildings ?? []) as $b): ?>
                    <option value="<?= e($b['id']) ?>"><?= e($b['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="ir-room">Room</label>
                <select id="ir-room" class="form-control" disabled required>
                  <option value="">— Select Building first —</option>
                </select>
              </div>
              <div class="form-row" style="gap:.5rem;">
                <div class="form-group">
                  <label class="form-label" for="ir-start">Start Time</label>
                  <input id="ir-start" type="time" class="form-control" min="<?= e(UNI_START_TIME) ?>" max="<?= e(UNI_END_TIME) ?>" value="09:00" required />
                </div>
                <div class="form-group">
                  <label class="form-label" for="ir-end">End Time</label>
                  <input id="ir-end" type="time" class="form-control" min="<?= e(UNI_START_TIME) ?>" max="<?= e(UNI_END_TIME) ?>" value="10:30" required />
                </div>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="ir-reason">Reason</label>
            <textarea id="ir-reason" class="form-control" rows="3" placeholder="Explain why you need this schedule change…" required></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-block" id="btn-submit-inst-req">📤 Submit Request</button>
        </form>
      </div>

      <div class="card">
        <div class="table-toolbar">
          <div class="card-title" style="margin:0;">📋 My Requests (<span id="my-req-count">0</span>)</div>
        </div>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>Type</th>
                <th>Details</th>
                <th>Status</th>
                <th>Admin Note</th>
              </tr>
            </thead>
            <tbody id="my-req-tbody"></tbody>
          </table>
        </div>
        <div id="my-req-empty" class="empty-state hidden">
          <div class="empty-icon">📝</div>
          <p>You haven't submitted any schedule requests yet.</p>
        </div>
      </div>
    </div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/instructor-requests.js')) ?>"></script>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Administrator action audit log." />
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">📜 Audit Log</h1>
        <p class="page-subtitle">Track administrator actions across users, faculties, courses, rooms, schedules, and messages.</p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/users')) ?>" class="btn btn-secondary">👥 Users</a>
        <a href="<?= e(url('/home')) ?>"  class="btn btn-primary">← Dashboard</a>
      </div>
    </div>

    <div class="card">
      <div class="table-toolbar">
        <div class="card-title" style="margin:0">📜 Recent Admin Actions (<?= count($logs ?? []) ?>)</div>
      </div>

      <?php if (!empty($logs)): ?>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>When</th>
                <th>Who</th>
                <th>Action</th>
                <th>Target</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($logs as $log): ?>
                <tr>
                  <td style="white-space:nowrap;font-size:.8rem;color:var(--text-muted);"><?= e($log['createdAt']) ?></td>
                  <td><strong><?= e($log['adminName']) ?></strong></td>
                  <td><span class="badge badge-teal"><?= e($log['action']) ?></span></td>
                  <td><span class="badge badge-purple"><?= e($log['targetType']) ?><?= $log['targetId'] !== '' ? ' #' . e($log['targetId']) : '' ?></span></td>
                  <td style="font-size:.82rem;color:var(--text-secondary);"><?= e($log['details']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <div class="empty-icon">📜</div>
          <p>No admin actions logged yet.</p>
        </div>
      <?php endif; ?>
    </div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>

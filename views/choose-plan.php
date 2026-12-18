<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Choose your weekly schedule plan for the active semester." />
  <style>
    .choose-plan-card {
      background: var(--bg-card);
      border: 2px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 1.5rem;
      margin-bottom: 1.5rem;
      transition: all var(--transition);
    }
    .choose-plan-card:hover { border-color: var(--border-accent); }
    .choose-head {
      display: flex; align-items: flex-start; justify-content: space-between;
      gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem;
    }
    .lock-notice {
      display: flex; align-items: center; gap: .75rem;
      background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.35);
      border-radius: var(--radius-md); padding: .85rem 1.15rem; margin-bottom: 1.5rem;
      color: #fcd34d; font-size: .85rem; line-height: 1.5;
    }
  </style>
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">📦 Choose Your Schedule</h1>
        <p class="page-subtitle">
          <?php if (!empty($myFaculty)): ?>
            Faculty: <strong><?= e($myFaculty['code'] . ' — ' . $myFaculty['name']) ?></strong>
          <?php endif; ?>
          <?php if (!empty($activeSemester)): ?>
            &bull; Active Semester: <strong><?= e($activeSemester['name']) ?></strong>
          <?php endif; ?>
        </p>
      </div>
      <div class="page-header-actions">
        <?php if (!empty($user['studentId'])): ?>
          <span class="badge badge-green" style="font-size:.82rem;padding:.4rem .85rem;">🆔 <?= e($user['studentId']) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <div class="lock-notice">
      <span style="font-size:1.35rem;">🔒</span>
      <div>
        <strong>Important:</strong> Review the weekly timetable preview for each plan below and select <strong>one</strong> plan for
        <strong><?= !empty($activeSemester) ? e($activeSemester['name']) : 'this semester' ?></strong>.
        Once confirmed, your choice is <strong>locked for the semester</strong> (changes require an Admin approval request).
      </div>
    </div>

    <div id="choose-plans-list">
      <div class="card empty-state">
        <div class="empty-icon">📦</div>
        <p>Loading available schedule plans for your faculty…</p>
      </div>
    </div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/choose-plan.js')) ?>"></script>
</body>
</html>

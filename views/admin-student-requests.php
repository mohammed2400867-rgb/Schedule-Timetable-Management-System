<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Review, approve, or decline student plan and course change requests." />
  <style>
    .sreq-card {
      background: var(--bg-card); border: 1px solid var(--border);
      border-radius: var(--radius-lg); padding: 1.35rem; margin-bottom: 1.15rem;
    }
    .sreq-card.pending { border-color: rgba(245,158,11,.35); }
    .compare-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin: .9rem 0; }
    @media(max-width:768px) { .compare-grid { grid-template-columns: minmax(0, 1fr); } }
    .compare-box {
      padding: .85rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--border);
      background: rgba(255,255,255,.025); font-size: .83rem; line-height: 1.6;
    }
    .compare-box.proposed { border-color: rgba(16,185,129,.32); background: rgba(16,185,129,.05); }
    .compare-label { font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--text-muted); margin-bottom: .35rem; }
  </style>
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">🎓 Student Requests</h1>
        <p class="page-subtitle">Approve or decline student requests to switch plans or swap one course. Overlap checks run automatically before applying.</p>
      </div>
      <div class="page-header-actions">
        <select id="sreq-status-filter" class="form-control" style="width:auto;min-width:150px;">
          <option value="pending" selected>Pending Only</option>
          <option value="">All Statuses</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
        </select>
      </div>
    </div>

    <div id="admin-sreqs-container"></div>
    <div id="admin-sreqs-empty" class="card empty-state hidden">
      <div class="empty-icon">🎓</div>
      <p>No student change requests matching this filter.</p>
    </div>

  </main>
</div>

<!-- Decide Modal -->
<div id="decide-sreq-modal" class="modal-overlay hidden">
  <div class="modal">
    <div class="modal-title" id="dsrm-title">Decide Student Request</div>
    <div id="dsrm-error" style="display:none;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.4);border-radius:8px;padding:.75rem 1rem;color:#fca5a5;font-size:.83rem;margin-bottom:1rem;"></div>
    <form id="decide-sreq-form" novalidate>
      <input type="hidden" id="dsrm-id" />
      <input type="hidden" id="dsrm-decision" />
      <div class="form-group">
        <label class="form-label" for="dsrm-note" id="dsrm-note-label">Admin Note</label>
        <textarea id="dsrm-note" class="form-control" rows="3" placeholder="Add a note for the student…"></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="btn-cancel-sdecide">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-confirm-sdecide">Confirm</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/admin-student-requests.js')) ?>"></script>
</body>
</html>

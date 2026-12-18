<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Review, approve, or reject instructor schedule change requests." />
  <style>
    .req-card {
      background: var(--bg-card); border: 1px solid var(--border);
      border-radius: var(--radius-lg); padding: 1.35rem; margin-bottom: 1.15rem;
    }
    .req-card.pending { border-color: rgba(245,158,11,.35); }
    .compare-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin: .9rem 0; }
    @media(max-width:768px) { .compare-grid { grid-template-columns: minmax(0, 1fr); } }
    .compare-box {
      padding: .85rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--border);
      background: rgba(255,255,255,.025); font-size: .83rem; line-height: 1.6;
    }
    .compare-box.proposed { border-color: rgba(0,212,255,.3); background: rgba(0,212,255,.05); }
    .compare-label { font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--text-muted); margin-bottom: .35rem; }
  </style>
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">📝 Instructor Schedule Requests</h1>
        <p class="page-subtitle">Compare current vs. proposed schedule changes side by side. Conflicts are re-checked automatically on approval.</p>
      </div>
      <div class="page-header-actions">
        <select id="req-status-filter" class="form-control" style="width:auto;min-width:150px;">
          <option value="pending" selected>Pending Only</option>
          <option value="">All Statuses</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
        </select>
      </div>
    </div>

    <div id="admin-reqs-container"></div>
    <div id="admin-reqs-empty" class="card empty-state hidden">
      <div class="empty-icon">📝</div>
      <p>No instructor schedule requests matching this filter.</p>
    </div>

  </main>
</div>

<!-- Decide Modal -->
<div id="decide-req-modal" class="modal-overlay hidden">
  <div class="modal">
    <div class="modal-title" id="drm-title">Decide Request</div>
    <div id="drm-error" style="display:none;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.4);border-radius:8px;padding:.75rem 1rem;color:#fca5a5;font-size:.83rem;margin-bottom:1rem;"></div>
    <form id="decide-req-form" novalidate>
      <input type="hidden" id="drm-id" />
      <input type="hidden" id="drm-decision" />
      <div class="form-group">
        <label class="form-label" for="drm-note" id="drm-note-label">Admin Note</label>
        <textarea id="drm-note" class="form-control" rows="3" placeholder="Add a note for the instructor…"></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="btn-cancel-decide">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-confirm-decide">Confirm</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/admin-requests.js')) ?>"></script>
</body>
</html>

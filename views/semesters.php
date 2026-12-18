<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Manage academic semesters and set the active term." />
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">🗓️ Manage Semesters</h1>
        <p class="page-subtitle">Add, edit, and activate academic semesters. Only one semester can be active at a time.</p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/home')) ?>" class="btn btn-secondary">← Back to Dashboard</a>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-title">➕ Add New Semester</div>
        <div class="card-subtitle">Define a term name and start/end dates (e.g. Fall 2026, Spring 2027).</div>
        <form id="sem-form" novalidate>
          <div class="form-group">
            <label class="form-label" for="sem-name">Semester Name</label>
            <input id="sem-name" type="text" class="form-control" placeholder="e.g. Spring 2027" required />
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="sem-start">Start Date</label>
              <input id="sem-start" type="date" class="form-control" required />
            </div>
            <div class="form-group">
              <label class="form-label" for="sem-end">End Date</label>
              <input id="sem-end" type="date" class="form-control" required />
            </div>
          </div>
          <div class="form-group" style="display:flex;align-items:center;gap:.55rem;">
            <input id="sem-active" type="checkbox" style="width:16px;height:16px;accent-color:var(--accent-1);" />
            <label for="sem-active" style="font-size:.85rem;color:var(--text-secondary);cursor:pointer;">
              Set as active semester immediately
            </label>
          </div>
          <button type="submit" class="btn btn-primary btn-block" id="btn-add-sem">✅ Add Semester</button>
        </form>
      </div>

      <div class="card">
        <div class="table-toolbar">
          <div class="card-title" style="margin:0">📋 Semesters (<span id="sem-count">0</span>)</div>
        </div>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Period</th>
                <th>Status</th>
                <th class="col-actions">Actions</th>
              </tr>
            </thead>
            <tbody id="sem-tbody"></tbody>
          </table>
        </div>
        <div id="sem-empty" class="empty-state hidden">
          <div class="empty-icon">🗓️</div>
          <p>No semesters yet. Add your first semester using the form.</p>
        </div>
      </div>
    </div>

  </main>
</div>

<!-- Edit Semester Modal -->
<div id="edit-sem-modal" class="modal-overlay hidden">
  <div class="modal">
    <div class="modal-title">✏️ Edit Semester</div>
    <form id="edit-sem-form" novalidate>
      <input type="hidden" id="edit-sem-id" />
      <div class="form-group">
        <label class="form-label" for="edit-sem-name">Semester Name</label>
        <input id="edit-sem-name" type="text" class="form-control" required />
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="edit-sem-start">Start Date</label>
          <input id="edit-sem-start" type="date" class="form-control" required />
        </div>
        <div class="form-group">
          <label class="form-label" for="edit-sem-end">End Date</label>
          <input id="edit-sem-end" type="date" class="form-control" required />
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="btn-cancel-sem-edit">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-save-sem-edit">💾 Save Changes</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/semesters.js')) ?>"></script>
</body>
</html>

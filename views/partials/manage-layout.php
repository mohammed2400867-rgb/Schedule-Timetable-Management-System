<div class="app-layout">
<?php require __DIR__ . '/sidebar.php'; ?>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h1 class="page-title"><?= $pageIcon ?> Manage <?= e($pluralLabel) ?></h1>
        <p class="page-subtitle"><?= e($subtitle) ?> Total: <strong id="record-count">0</strong> <?= e($countLabel) ?>.</p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/home')) ?>" class="btn btn-secondary">← Back to Dashboard</a>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-title">➕ Add New <?= e($singularLabel) ?></div>
        <div class="card-subtitle"><?= e($formSubtitle) ?></div>
        <form id="manage-form" novalidate>
          <div id="form-fields"></div>
          <button type="submit" class="btn btn-primary btn-block">✅ Add <?= e($singularLabel) ?></button>
        </form>
      </div>

      <div id="records-section">
        <div class="card">
          <div class="table-toolbar">
            <div class="card-title" style="margin:0">📋 <?= e($pluralLabel) ?> List</div>
            <div class="search-input-wrap">
              <span class="search-icon">🔍</span>
              <input type="text" id="search-input" class="search-input" placeholder="Search <?= e($countLabel) ?>…" />
            </div>
          </div>
          <div class="table-wrapper">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?>
                  <th class="col-actions">Actions</th>
                </tr>
              </thead>
              <tbody id="table-body"></tbody>
            </table>
          </div>
          <div id="empty-state" class="empty-state hidden">
            <div class="empty-icon"><?= $pageIcon ?></div>
            <p>No <?= e($countLabel) ?> yet. Add your first <?= e(strtolower($singularLabel)) ?> using the form.</p>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Edit Modal -->
<div id="edit-manage-modal" class="modal-overlay hidden">
  <div class="modal">
    <div class="modal-title">✏️ Edit <?= e($singularLabel) ?></div>
    <form id="edit-manage-form" novalidate>
      <input type="hidden" id="edit-manage-id" />
      <div id="edit-form-fields"></div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="btn-cancel-manage-edit">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-save-manage-edit">💾 Save Changes</button>
      </div>
    </form>
  </div>
</div>

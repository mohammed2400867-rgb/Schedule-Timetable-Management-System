<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Build, edit, duplicate, and publish ready-made schedule plans per faculty and semester." />
  <style>
    .plan-card {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 1.35rem;
      margin-bottom: 1.25rem;
      transition: border-color var(--transition);
    }
    .plan-card:hover { border-color: var(--border-accent); }
    .plan-head {
      display: flex; align-items: flex-start; justify-content: space-between;
      gap: 1rem; flex-wrap: wrap; margin-bottom: .9rem;
    }
    .plan-title { font-size: 1.08rem; font-weight: 700; color: var(--text-primary); }
    .plan-meta  { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .35rem; align-items: center; }
    .plan-desc  { font-size: .82rem; color: var(--text-secondary); margin-bottom: .9rem; }
    .modal-lg   { max-width: 680px; width: 95%; }
    .conflict-alert {
      background: rgba(239,68,68,.12); border: 1px solid rgba(239,68,68,.4);
      border-radius: var(--radius-sm); padding: .75rem 1rem; margin-bottom: 1rem;
      color: #fca5a5; font-size: .84rem; line-height: 1.5;
    }
    .tab-row { display: flex; gap: .5rem; margin-bottom: 1rem; flex-wrap: wrap; }
    .tab-btn {
      padding: .45rem .95rem; border-radius: var(--radius-sm); border: 1px solid var(--border);
      background: rgba(255,255,255,.04); color: var(--text-secondary); font-size: .8rem; font-weight: 600; cursor: pointer;
    }
    .tab-btn.active { background: var(--accent-grad-soft); border-color: var(--border-accent); color: var(--accent-1); }
  </style>
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">📦 Schedule Plans</h1>
        <p class="page-subtitle">
          Build ready-made timetables per faculty and semester. Students choose one published plan for their faculty.
        </p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/semesters')) ?>" class="btn btn-secondary">🗓️ Semesters</a>
        <button type="button" class="btn btn-primary" id="btn-open-new-plan">➕ Create Plan</button>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.25rem;padding:1.15rem;">
      <div class="table-toolbar" style="margin-bottom:0;">
        <div class="card-title" style="margin:0;">Filter Plans (<span id="plans-count">0</span>)</div>
        <div class="table-filters">
          <select id="plan-filter-semester" class="form-control">
            <?php foreach (($semesters ?? []) as $sem): ?>
              <option value="<?= e($sem['id']) ?>" <?= $sem['isActive'] ? 'selected' : '' ?>>
                <?= e($sem['name']) ?><?= $sem['isActive'] ? ' (Active)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <select id="plan-filter-faculty" class="form-control">
            <option value="">All Faculties</option>
            <?php foreach (($faculties ?? []) as $fac): ?>
              <option value="<?= e($fac['id']) ?>"><?= e($fac['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>

    <div id="plans-container"></div>
    <div id="plans-empty" class="card empty-state hidden">
      <div class="empty-icon">📦</div>
      <p>No schedule plans found for this filter. Click <strong>Create Plan</strong> to build one.</p>
    </div>

  </main>
</div>

<!-- Create / Edit Plan Modal -->
<div id="plan-modal" class="modal-overlay hidden">
  <div class="modal">
    <div class="modal-title" id="plan-modal-title">➕ Create Schedule Plan</div>
    <form id="plan-form" novalidate>
      <input type="hidden" id="pm-id" />
      <div class="form-group" id="pm-fac-group">
        <label class="form-label" for="pm-faculty">Faculty</label>
        <select id="pm-faculty" class="form-control" required>
          <option value="">— Select Faculty —</option>
          <?php foreach (($faculties ?? []) as $fac): ?>
            <option value="<?= e($fac['id']) ?>"><?= e($fac['code']) ?> — <?= e($fac['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" id="pm-sem-group">
        <label class="form-label" for="pm-semester">Semester</label>
        <select id="pm-semester" class="form-control" required>
          <?php foreach (($semesters ?? []) as $sem): ?>
            <option value="<?= e($sem['id']) ?>" <?= $sem['isActive'] ? 'selected' : '' ?>>
              <?= e($sem['name']) ?><?= $sem['isActive'] ? ' (Active)' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" for="pm-name">Plan Name</label>
        <input id="pm-name" type="text" class="form-control" placeholder="e.g. CS - Plan A (Morning)" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="pm-desc">Description</label>
        <textarea id="pm-desc" class="form-control" rows="3" placeholder="e.g. Morning lectures (8:00 AM – 1:00 PM)"></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="btn-cancel-plan">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-save-plan">💾 Save Plan</button>
      </div>
    </form>
  </div>
</div>

<!-- Add Lecture to Plan Modal -->
<div id="add-lecture-modal" class="modal-overlay hidden">
  <div class="modal modal-lg">
    <div class="modal-title" id="alm-title">➕ Add Lecture to Plan</div>
    <div id="alm-conflict" class="conflict-alert hidden" role="alert"></div>

    <div class="tab-row">
      <button type="button" class="tab-btn active" data-tab="new" id="tab-new-lec">✨ Create New Lecture</button>
      <button type="button" class="tab-btn" data-tab="existing" id="tab-existing-lec">🔗 Attach Existing Lecture</button>
    </div>

    <form id="alm-new-form" novalidate>
      <input type="hidden" id="alm-plan-id" />
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="alm-course">Course</label>
          <select id="alm-course" class="form-control" required></select>
        </div>
        <div class="form-group">
          <label class="form-label" for="alm-instructor">Instructor</label>
          <select id="alm-instructor" class="form-control" required></select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="alm-day">Day</label>
          <select id="alm-day" class="form-control" required>
            <?php foreach (DAYS as $d): ?>
              <option value="<?= e($d) ?>"><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="alm-building">Building</label>
          <select id="alm-building" class="form-control" required>
            <option value="">— Select Building —</option>
            <?php foreach (($buildings ?? []) as $b): ?>
              <option value="<?= e($b['id']) ?>"><?= e($b['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="alm-room">Room</label>
          <select id="alm-room" class="form-control" disabled required>
            <option value="">— Select Building first —</option>
          </select>
        </div>
        <div class="form-row" style="gap:.5rem;">
          <div class="form-group">
            <label class="form-label" for="alm-start">Start</label>
            <input id="alm-start" type="time" class="form-control" min="<?= e(UNI_START_TIME) ?>" max="<?= e(UNI_END_TIME) ?>" value="08:00" required />
          </div>
          <div class="form-group">
            <label class="form-label" for="alm-end">End</label>
            <input id="alm-end" type="time" class="form-control" min="<?= e(UNI_START_TIME) ?>" max="<?= e(UNI_END_TIME) ?>" value="09:30" required />
          </div>
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary btn-close-alm">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-alm-create">✅ Create &amp; Add Lecture</button>
      </div>
    </form>

    <form id="alm-existing-form" class="hidden" novalidate>
      <div class="form-group">
        <label class="form-label" for="alm-existing-select">Existing Faculty Lectures</label>
        <select id="alm-existing-select" class="form-control" required></select>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary btn-close-alm">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-alm-attach">🔗 Attach Lecture</button>
      </div>
    </form>
  </div>
</div>

<!-- Weekly Preview Modal -->
<div id="preview-plan-modal" class="modal-overlay hidden">
  <div class="modal" style="max-width:960px;width:96%;max-height:90vh;overflow-y:auto;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1rem;">
      <div class="modal-title" id="preview-plan-title" style="margin:0;">📅 Plan Weekly Preview</div>
      <button type="button" class="btn btn-secondary btn-sm" id="btn-close-preview">✖ Close</button>
    </div>
    <div id="preview-plan-grid"></div>
  </div>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/plans.js')) ?>"></script>
</body>
</html>

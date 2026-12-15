<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Admin user management, instructor approvals, and role control." />
  <style>
    .modal-lg { max-width: 560px; width: 95%; }
    .courses-multi { min-height: 135px; padding: .45rem; }
    .courses-multi:disabled { opacity: .55; cursor: not-allowed; }
    .courses-multi option { padding: .35rem .55rem; border-radius: 4px; margin-bottom: 2px; }
  </style>
</head>
<body>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">👥 User Management</h1>
        <p class="page-subtitle">Approve pending instructors, manage user status, faculty/courses, passwords, and admins.</p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url('/audit-log')) ?>" class="btn btn-secondary">📜 Audit Log</a>
        <button type="button" class="btn btn-primary" id="btn-open-new-admin">🛡️ Create Admin</button>
      </div>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon teal">👥</div>
        <div class="stat-value" id="stat-total-users">0</div>
        <div class="stat-label">Total Users</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon amber">⏳</div>
        <div class="stat-value" id="stat-pending-users">0</div>
        <div class="stat-label">Pending Approval</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">✅</div>
        <div class="stat-value" id="stat-active-users">0</div>
        <div class="stat-label">Active Accounts</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon purple">🛡️</div>
        <div class="stat-value" id="stat-admin-users">0</div>
        <div class="stat-label">Admins</div>
      </div>
    </div>

    <div class="card">
      <div class="table-toolbar">
        <div class="card-title" style="margin:0">👥 All Accounts (<span id="user-count">0</span>)</div>
        <div class="flex gap-1 flex-center" style="flex-wrap:wrap;">
          <div class="search-input-wrap">
            <span class="search-icon">🔍</span>
            <input type="text" id="user-search" class="search-input" placeholder="Search name, username, email…" />
          </div>
          <select id="filter-role" class="form-control" style="max-width:150px;padding:0.55rem 2rem 0.55rem 0.75rem;">
            <option value="">All Roles</option>
            <option value="Admin">Admin</option>
            <option value="Instructor">Instructor</option>
            <option value="Student">Student</option>
          </select>
          <select id="filter-status" class="form-control" style="max-width:155px;padding:0.55rem 2rem 0.55rem 0.75rem;">
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="rejected">Rejected</option>
          </select>
        </div>
      </div>

      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>User</th>
              <th>Role</th>
              <th>Faculty / Courses</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="users-tbody"></tbody>
        </table>
      </div>

      <div id="users-empty" class="empty-state hidden">
        <div class="empty-icon">👥</div>
        <p>No matching user accounts found.</p>
      </div>
    </div>

  </main>
</div>

<!-- Create Admin Modal -->
<div id="create-admin-modal" class="modal-overlay hidden">
  <div class="modal modal-lg">
    <div class="modal-title">🛡️ Create New Administrator</div>
    <form id="create-admin-form" novalidate>
      <div class="form-group">
        <label class="form-label" for="adm-name">Full Name</label>
        <input id="adm-name" type="text" class="form-control" placeholder="e.g. Jane Admin" required />
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="adm-username">Username</label>
          <input id="adm-username" type="text" class="form-control" placeholder="e.g. jane_admin" required />
        </div>
        <div class="form-group">
          <label class="form-label" for="adm-email">Email</label>
          <input id="adm-email" type="email" class="form-control" placeholder="e.g. jane@schedms.edu" required />
        </div>
      </div>
      <div class="form-group">
        <label class="form-label" for="adm-pass">Password</label>
        <input id="adm-pass" type="password" class="form-control" placeholder="Min 6 characters" required />
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="btn-cancel-admin">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-save-admin">🛡️ Create Admin</button>
      </div>
    </form>
  </div>
</div>

<!-- Reset Password Modal -->
<div id="reset-pw-modal" class="modal-overlay hidden">
  <div class="modal">
    <div class="modal-title">🔑 Reset Password</div>
    <p id="reset-pw-target" style="color:var(--text-secondary);font-size:.86rem;margin-bottom:1rem;"></p>
    <form id="reset-pw-form" novalidate>
      <input type="hidden" id="reset-pw-uid" />
      <div class="form-group">
        <label class="form-label" for="reset-pw-input">New Password</label>
        <input id="reset-pw-input" type="password" class="form-control" placeholder="Min 6 characters" required />
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="btn-cancel-pw">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-save-pw">💾 Update Password</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Faculty / Courses Modal -->
<div id="edit-acad-modal" class="modal-overlay hidden">
  <div class="modal modal-lg">
    <div class="modal-title">🏛️ Update Faculty &amp; Courses</div>
    <p id="acad-target-label" style="color:var(--text-secondary);font-size:.86rem;margin-bottom:1rem;"></p>
    <form id="edit-acad-form" novalidate>
      <input type="hidden" id="acad-uid" />
      <input type="hidden" id="acad-role" />
      <div class="form-group">
        <label class="form-label" for="acad-faculty">Faculty</label>
        <select id="acad-faculty" class="form-control" required>
          <option value="">— Select Faculty —</option>
          <?php foreach (($faculties ?? []) as $fac): ?>
            <option value="<?= e($fac['id']) ?>"><?= e($fac['code']) ?> — <?= e($fac['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group hidden" id="acad-courses-wrap">
        <label class="form-label" for="acad-courses">Courses Taught</label>
        <select id="acad-courses" class="form-control courses-multi" multiple></select>
        <small style="color:var(--text-muted);font-size:.72rem;display:block;margin-top:.35rem;">Hold Ctrl/Cmd to select multiple courses.</small>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" id="btn-cancel-acad">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btn-save-acad">💾 Save Assignment</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/users.js')) ?>"></script>
</body>
</html>

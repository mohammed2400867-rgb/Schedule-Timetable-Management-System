/**
 * users.js — Admin User Management page backed by /api/users*.
 */
let cachedUsers = [];

document.addEventListener('DOMContentLoaded', () => {
  loadUsers();

  document.getElementById('user-search')?.addEventListener('input', renderUsers);
  document.getElementById('filter-role')?.addEventListener('change', renderUsers);
  document.getElementById('filter-status')?.addEventListener('change', renderUsers);

  setupUserModals();
});

async function loadUsers() {
  const res = await api.get('/api/users');
  if (!res.ok) {
    toast.error(res.msg || 'Failed to load users.');
    return;
  }
  cachedUsers = res.items || [];
  updateUserStats();
  renderUsers();
}

function updateUserStats() {
  const total   = cachedUsers.length;
  const pending = cachedUsers.filter(u => u.status === 'pending').length;
  const active  = cachedUsers.filter(u => u.status === 'active').length;
  const admins  = cachedUsers.filter(u => u.role === 'Admin' && u.status === 'active').length;

  animateCount(document.getElementById('stat-total-users'), total);
  animateCount(document.getElementById('stat-pending-users'), pending);
  animateCount(document.getElementById('stat-active-users'), active);
  animateCount(document.getElementById('stat-admin-users'), admins);
}

function renderUsers() {
  const q      = (document.getElementById('user-search')?.value || '').trim().toLowerCase();
  const role   = document.getElementById('filter-role')?.value || '';
  const status = document.getElementById('filter-status')?.value || '';
  const tbody  = document.getElementById('users-tbody');
  const empty  = document.getElementById('users-empty');
  const count  = document.getElementById('user-count');
  const meId   = auth.current()?.id;

  let items = cachedUsers;
  if (role)   items = items.filter(u => u.role === role);
  if (status) items = items.filter(u => u.status === status);
  if (q) {
    items = items.filter(u =>
      [u.name, u.username, u.email, u.studentId, u.faculty, u.role, u.status]
        .join(' ')
        .toLowerCase()
        .includes(q)
    );
  }

  if (count) count.textContent = items.length;
  if (!items.length) {
    if (tbody) tbody.innerHTML = '';
    empty?.classList.remove('hidden');
    return;
  }
  empty?.classList.add('hidden');

  const roleBadge = { Admin: 'badge-teal', Instructor: 'badge-purple', Student: 'badge-green' };
  const statusBadge = {
    active:   'badge-green',
    pending:  'badge-amber',
    inactive: 'badge-red',
    rejected: 'badge-red',
  };

  tbody.innerHTML = items.map((u, idx) => {
    const isSelf = u.id === meId;
    const facInfo = u.faculty
      ? `<span class="badge badge-blue">${escHtml(u.faculty)}</span>`
      : '<span style="color:var(--text-muted);font-size:.78rem;">—</span>';
    const courseTags = (u.courseLabels || []).length
      ? `<div style="margin-top:4px;display:flex;flex-wrap:wrap;gap:3px;">${u.courseLabels.map(c => `<span class="badge badge-teal" style="font-size:.66rem;">${escHtml(c)}</span>`).join('')}</div>`
      : '';

    let statusBtns = '';
    if (u.status === 'pending') {
      statusBtns = `
        <button type="button" class="btn btn-success btn-sm btn-status" data-id="${escAttr(u.id)}" data-status="active">✅ Approve</button>
        <button type="button" class="btn btn-danger btn-sm btn-status" data-id="${escAttr(u.id)}" data-status="rejected">✖ Reject</button>`;
    } else if (!isSelf && u.status === 'active') {
      statusBtns = `<button type="button" class="btn btn-secondary btn-sm btn-status" data-id="${escAttr(u.id)}" data-status="inactive">⏸ Deactivate</button>`;
    } else if (!isSelf) {
      statusBtns = `<button type="button" class="btn btn-success btn-sm btn-status" data-id="${escAttr(u.id)}" data-status="active">▶ Activate</button>`;
    }

    const acadBtn = u.role !== 'Admin'
      ? `<button type="button" class="btn btn-secondary btn-sm btn-acad" data-id="${escAttr(u.id)}">🏛️ Faculty</button>`
      : '';

    const delBtn = !isSelf
      ? `<button type="button" class="btn btn-danger btn-sm btn-del-user" data-id="${escAttr(u.id)}">🗑 Delete</button>`
      : '<span style="font-size:.7rem;color:var(--text-muted);">(You)</span>';

    return `
      <tr>
        <td><span class="badge badge-teal">#${idx + 1}</span></td>
        <td>
          <strong>${escHtml(u.name)}</strong>
          ${u.studentId ? `<span class="badge badge-green" style="margin-left:4px;font-size:.66rem;">🆔 ${escHtml(u.studentId)}</span>` : ''}
          <div style="font-size:.74rem;color:var(--text-muted);">@${escHtml(u.username)} &bull; ${escHtml(u.email)}</div>
        </td>
        <td>
          <span class="badge ${roleBadge[u.role] || 'badge-teal'}">${escHtml(u.role)}</span>
          ${u.designation ? `<div style="font-size:.7rem;color:var(--text-muted);margin-top:2px;">${escHtml(u.designation)}</div>` : ''}
        </td>
        <td>${facInfo}${courseTags}</td>
        <td><span class="badge ${statusBadge[u.status] || 'badge-teal'}">${escHtml(u.status)}</span></td>
        <td class="col-actions">
          <div class="action-btns" style="flex-wrap:wrap;">
            ${statusBtns}
            ${acadBtn}
            <button type="button" class="btn btn-secondary btn-sm btn-pw" data-id="${escAttr(u.id)}" title="Reset password">🔑 Password</button>
            ${delBtn}
          </div>
        </td>
      </tr>`;
  }).join('');
}

async function loadCoursesForAcadModal(facultyId, selectedIds = []) {
  const sel = document.getElementById('acad-courses');
  if (!sel) return;
  if (!facultyId) {
    sel.innerHTML = '';
    sel.disabled = true;
    return;
  }
  sel.disabled = true;
  sel.innerHTML = '<option disabled>Loading…</option>';
  const res = await api.get(`/api/courses?facultyId=${encodeURIComponent(facultyId)}`);
  const items = res.ok ? (res.items || []) : [];
  const chosen = new Set(selectedIds.map(String));
  sel.innerHTML = items.map(c =>
    `<option value="${escAttr(c.id)}" ${chosen.has(String(c.id)) ? 'selected' : ''}>${escHtml(c.code)} — ${escHtml(c.name)}</option>`
  ).join('');
  sel.disabled = false;
}

function setupUserModals() {
  const adminModal = document.getElementById('create-admin-modal');
  const adminForm  = document.getElementById('create-admin-form');
  const pwModal    = document.getElementById('reset-pw-modal');
  const pwForm     = document.getElementById('reset-pw-form');
  const acadModal  = document.getElementById('edit-acad-modal');
  const acadForm   = document.getElementById('edit-acad-form');
  const acadFacEl  = document.getElementById('acad-faculty');

  document.getElementById('btn-open-new-admin')?.addEventListener('click', () => {
    adminForm?.reset();
    adminModal?.classList.remove('hidden');
  });
  document.getElementById('btn-cancel-admin')?.addEventListener('click', () => adminModal?.classList.add('hidden'));
  document.getElementById('btn-cancel-pw')?.addEventListener('click', () => pwModal?.classList.add('hidden'));
  document.getElementById('btn-cancel-acad')?.addEventListener('click', () => acadModal?.classList.add('hidden'));

  acadFacEl?.addEventListener('change', () => {
    if (document.getElementById('acad-role').value === 'Instructor') {
      loadCoursesForAcadModal(acadFacEl.value, []);
    }
  });

  document.getElementById('users-tbody')?.addEventListener('click', async e => {
    const statusBtn = e.target.closest('.btn-status');
    const pwBtn     = e.target.closest('.btn-pw');
    const acadBtn   = e.target.closest('.btn-acad');
    const delBtn    = e.target.closest('.btn-del-user');

    if (statusBtn) {
      const id = statusBtn.dataset.id;
      const status = statusBtn.dataset.status;
      const res = await api.patch(`/api/users/${encodeURIComponent(id)}/status`, { status });
      if (!res.ok) { toast.error(res.msg || 'Failed to update status.'); return; }
      toast.success(res.msg || 'Status updated.');
      await loadUsers();
      return;
    }

    if (pwBtn) {
      const u = cachedUsers.find(x => x.id === pwBtn.dataset.id);
      if (!u) return;
      pwForm?.reset();
      document.getElementById('reset-pw-uid').value = u.id;
      document.getElementById('reset-pw-target').textContent = `Reset password for ${u.name} (@${u.username})`;
      pwModal?.classList.remove('hidden');
      return;
    }

    if (acadBtn) {
      const u = cachedUsers.find(x => x.id === acadBtn.dataset.id);
      if (!u) return;
      document.getElementById('acad-uid').value = u.id;
      document.getElementById('acad-role').value = u.role;
      document.getElementById('acad-target-label').textContent = `${u.name} (${u.role})`;
      acadFacEl.value = u.facultyId || '';
      const wrap = document.getElementById('acad-courses-wrap');
      if (u.role === 'Instructor') {
        wrap?.classList.remove('hidden');
        await loadCoursesForAcadModal(u.facultyId, u.courseIds || []);
      } else {
        wrap?.classList.add('hidden');
      }
      acadModal?.classList.remove('hidden');
      return;
    }

    if (delBtn) {
      const u = cachedUsers.find(x => x.id === delBtn.dataset.id);
      if (!u) return;
      const ok = await confirmDialog(`Delete user "${u.name}" (@${u.username})?`);
      if (!ok) return;
      const res = await api.del(`/api/users/${encodeURIComponent(u.id)}`);
      if (!res.ok) { toast.error(res.msg || 'Failed to delete user.'); return; }
      toast.success(res.msg || 'User deleted.');
      await loadUsers();
    }
  });

  adminForm?.addEventListener('submit', async e => {
    e.preventDefault();
    const res = await api.post('/api/users/admin', {
      name:     document.getElementById('adm-name').value.trim(),
      username: document.getElementById('adm-username').value.trim(),
      email:    document.getElementById('adm-email').value.trim(),
      password: document.getElementById('adm-pass').value,
    });
    if (!res.ok) { toast.error(res.msg || 'Failed to create admin.'); return; }
    toast.success(res.msg || 'Admin created!');
    adminModal?.classList.add('hidden');
    await loadUsers();
  });

  pwForm?.addEventListener('submit', async e => {
    e.preventDefault();
    const uid = document.getElementById('reset-pw-uid').value;
    const newPassword = document.getElementById('reset-pw-input').value;
    const res = await api.post(`/api/users/${encodeURIComponent(uid)}/reset-password`, { newPassword });
    if (!res.ok) { toast.error(res.msg || 'Failed to reset password.'); return; }
    toast.success(res.msg || 'Password reset!');
    pwModal?.classList.add('hidden');
  });

  acadForm?.addEventListener('submit', async e => {
    e.preventDefault();
    const uid       = document.getElementById('acad-uid').value;
    const role      = document.getElementById('acad-role').value;
    const facultyId = acadFacEl.value;
    const courseIds = role === 'Instructor'
      ? Array.from(document.getElementById('acad-courses')?.selectedOptions || []).map(o => o.value)
      : [];

    const res = await api.patch(`/api/users/${encodeURIComponent(uid)}/academic`, { facultyId, courseIds });
    if (!res.ok) { toast.error(res.msg || 'Failed to update assignment.'); return; }
    toast.success(res.msg || 'Assignment updated!');
    acadModal?.classList.add('hidden');
    await loadUsers();
  });
}

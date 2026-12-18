/**
 * semesters.js — Admin Semesters management backed by /api/semesters.
 */
let cachedSemesters = [];

document.addEventListener('DOMContentLoaded', () => {
  loadSemesters();

  document.getElementById('sem-form')?.addEventListener('submit', handleAddSemester);
  document.getElementById('edit-sem-form')?.addEventListener('submit', handleEditSemester);
  document.getElementById('btn-cancel-sem-edit')?.addEventListener('click', () => {
    document.getElementById('edit-sem-modal')?.classList.add('hidden');
  });

  document.getElementById('sem-tbody')?.addEventListener('click', handleTableClick);
});

async function loadSemesters() {
  const res = await api.get('/api/semesters');
  if (!res.ok) {
    toast.error(res.msg || 'Failed to load semesters.');
    return;
  }
  cachedSemesters = res.items || [];
  renderSemesters();
}

function renderSemesters() {
  const tbody = document.getElementById('sem-tbody');
  const empty = document.getElementById('sem-empty');
  const count = document.getElementById('sem-count');

  if (count) count.textContent = cachedSemesters.length;

  if (!cachedSemesters.length) {
    if (tbody) tbody.innerHTML = '';
    empty?.classList.remove('hidden');
    return;
  }
  empty?.classList.add('hidden');

  tbody.innerHTML = cachedSemesters.map((s, idx) => `
    <tr>
      <td><span class="badge badge-teal">#${idx + 1}</span></td>
      <td><strong>${escHtml(s.name)}</strong></td>
      <td style="white-space:nowrap;font-size:.82rem;color:var(--text-secondary);">
        ${escHtml(s.startDate)} → ${escHtml(s.endDate)}
      </td>
      <td>
        ${s.isActive
          ? '<span class="badge badge-green">● Active</span>'
          : '<span class="badge badge-purple">Inactive</span>'}
      </td>
      <td class="col-actions">
        <div class="action-btns">
          ${!s.isActive
            ? `<button type="button" class="btn btn-success btn-sm btn-activate-sem" data-id="${escAttr(s.id)}" title="Activate semester">▶ Activate</button>`
            : ''}
          <button type="button" class="btn btn-secondary btn-icon btn-edit-sem" data-id="${escAttr(s.id)}" title="Edit semester" aria-label="Edit semester">✏️</button>
          ${!s.isActive
            ? `<button type="button" class="btn btn-danger btn-icon btn-del-sem" data-id="${escAttr(s.id)}" title="Delete semester" aria-label="Delete semester">🗑</button>`
            : ''}
        </div>
      </td>
    </tr>
  `).join('');
}

async function handleAddSemester(e) {
  e.preventDefault();
  const name      = document.getElementById('sem-name').value.trim();
  const startDate = document.getElementById('sem-start').value;
  const endDate   = document.getElementById('sem-end').value;
  const isActive  = document.getElementById('sem-active').checked;

  if (!name || !startDate || !endDate) {
    toast.error('Please fill in name, start date, and end date.');
    return;
  }

  const res = await api.post('/api/semesters', { name, startDate, endDate, isActive });
  if (!res.ok) {
    toast.error(res.msg || 'Failed to add semester.');
    return;
  }

  toast.success(res.msg || 'Semester added!');
  e.target.reset();
  await loadSemesters();
  if (isActive) window.location.reload();
}

async function handleTableClick(e) {
  const actBtn  = e.target.closest('.btn-activate-sem');
  const editBtn = e.target.closest('.btn-edit-sem');
  const delBtn  = e.target.closest('.btn-del-sem');

  if (actBtn) {
    const id = actBtn.dataset.id;
    const res = await api.post(`/api/semesters/${encodeURIComponent(id)}/activate`, {});
    if (!res.ok) {
      toast.error(res.msg || 'Failed to activate semester.');
      return;
    }
    toast.success(res.msg || 'Semester activated!');
    window.location.reload();
    return;
  }

  if (editBtn) {
    const sem = cachedSemesters.find(x => x.id === editBtn.dataset.id);
    if (!sem) return;
    document.getElementById('edit-sem-id').value    = sem.id;
    document.getElementById('edit-sem-name').value  = sem.name;
    document.getElementById('edit-sem-start').value = sem.startDate;
    document.getElementById('edit-sem-end').value   = sem.endDate;
    document.getElementById('edit-sem-modal')?.classList.remove('hidden');
    return;
  }

  if (delBtn) {
    const ok = await confirmDialog('Delete this semester? This cannot be undone.');
    if (!ok) return;
    const res = await api.del(`/api/semesters/${encodeURIComponent(delBtn.dataset.id)}`);
    if (!res.ok) {
      toast.error(res.msg || 'Failed to delete semester.');
      return;
    }
    toast.success(res.msg || 'Semester deleted.');
    await loadSemesters();
  }
}

async function handleEditSemester(e) {
  e.preventDefault();
  const id        = document.getElementById('edit-sem-id').value;
  const name      = document.getElementById('edit-sem-name').value.trim();
  const startDate = document.getElementById('edit-sem-start').value;
  const endDate   = document.getElementById('edit-sem-end').value;

  const res = await api.put(`/api/semesters/${encodeURIComponent(id)}`, { name, startDate, endDate });
  if (!res.ok) {
    toast.error(res.msg || 'Failed to update semester.');
    return;
  }
  toast.success(res.msg || 'Semester updated!');
  document.getElementById('edit-sem-modal')?.classList.add('hidden');
  await loadSemesters();
}

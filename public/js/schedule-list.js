/**
 * schedule-list.js — Schedule list page backed by /api/schedules.
 */
let cachedSchedules = [];

document.addEventListener('DOMContentLoaded', () => {
  loadSchedules();

  document.getElementById('search-input')?.addEventListener('input', renderSchedules);
  document.getElementById('filter-day')?.addEventListener('change', renderSchedules);

  document.getElementById('table-body')?.addEventListener('click', async e => {
    const btn = e.target.closest('.btn-delete-sched');
    if (!btn) return;
    const id = btn.dataset.id;
    if (!id) return;
    const confirmed = await confirmDialog('Delete this schedule? This cannot be undone.');
    if (!confirmed) return;

    const res = await api.del(`/api/schedules/${encodeURIComponent(id)}`);
    if (!res.ok) {
      toast.error(res.msg || 'Failed to delete schedule.');
      return;
    }
    toast.success('Schedule deleted.');
    await loadSchedules();
  });
});

async function loadSchedules() {
  const res = await api.get('/api/schedules');
  if (!res.ok) {
    toast.error(res.msg || 'Failed to load schedules.');
    return;
  }
  cachedSchedules = res.items || [];
  renderSchedules();
}

function renderSchedules() {
  const search    = (document.getElementById('search-input')?.value || '').trim().toLowerCase();
  const filterDay = document.getElementById('filter-day')?.value || '';
  const countEl   = document.getElementById('record-count');
  const tbody     = document.getElementById('table-body');
  const emptyEl   = document.getElementById('empty-state');
  const canEdit   = !auth.isStudent();

  let items = cachedSchedules;
  if (filterDay) items = items.filter(s => s.day === filterDay);
  if (search) {
    items = items.filter(s =>
      [s.faculty, s.course, s.subject, s.day, s.startTime, s.endTime, s.room, s.building]
        .join(' ')
        .toLowerCase()
        .includes(search)
    );
  }

  if (countEl) countEl.textContent = cachedSchedules.length;

  if (!items.length) {
    if (tbody) tbody.innerHTML = '';
    emptyEl?.classList.remove('hidden');
    return;
  }
  emptyEl?.classList.add('hidden');

  const dayBadge = {
    Monday: 'badge-teal',
    Tuesday: 'badge-purple',
    Wednesday: 'badge-green',
    Thursday: 'badge-amber',
    Friday: 'badge-red',
  };

  tbody.innerHTML = items.map((s, i) => `
    <tr>
      <td><span class="badge badge-teal">#${i + 1}</span></td>
      <td><strong>${escHtml(s.faculty || '—')}</strong></td>
      <td>${escHtml(s.course || '—')}</td>
      <td><span class="badge badge-teal">${escHtml(s.subject || '—')}</span></td>
      <td><span class="badge ${dayBadge[s.day] || 'badge-teal'}">${escHtml(s.day || '—')}</span></td>
      <td>${escHtml(s.startTime || '—')}</td>
      <td>${escHtml(s.endTime   || '—')}</td>
      <td><span class="badge badge-amber">🚪 ${escHtml(s.room || '—')}</span></td>
      <td><span class="badge badge-blue">🏢 ${escHtml(s.building || '—')}</span></td>
      ${canEdit ? `<td><button type="button" class="btn btn-danger btn-sm btn-delete-sched" data-id="${escAttr(s.id)}">🗑 Delete</button></td>` : ''}
    </tr>
  `).join('');
}

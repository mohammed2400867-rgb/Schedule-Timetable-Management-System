/**
 * admin-requests.js — Admin side-by-side review & approve/reject for instructor schedule requests.
 */
let cachedAdminReqs = [];

document.addEventListener('DOMContentLoaded', () => {
  loadAdminRequests();

  document.getElementById('req-status-filter')?.addEventListener('change', loadAdminRequests);
  document.getElementById('btn-cancel-decide')?.addEventListener('click', () => {
    document.getElementById('decide-req-modal')?.classList.add('hidden');
  });
  document.getElementById('decide-req-form')?.addEventListener('submit', handleDecideSubmit);
  document.getElementById('admin-reqs-container')?.addEventListener('click', handleCardClick);
});

async function loadAdminRequests() {
  const status = document.getElementById('req-status-filter')?.value || '';
  const qs = status ? `?status=${encodeURIComponent(status)}` : '';
  const res = await api.get(`/api/schedule-requests${qs}`);
  if (!res.ok) {
    toast.error(res.msg || 'Failed to load requests.');
    return;
  }
  cachedAdminReqs = res.items || [];
  renderAdminRequests();
}

function renderAdminRequests() {
  const container = document.getElementById('admin-reqs-container');
  const empty     = document.getElementById('admin-reqs-empty');
  if (!cachedAdminReqs.length) {
    if (container) container.innerHTML = '';
    empty?.classList.remove('hidden');
    return;
  }
  empty?.classList.add('hidden');

  const statusBadge = { pending: 'badge-amber', approved: 'badge-green', rejected: 'badge-red' };
  const typeBadge   = { create: 'badge-teal', edit: 'badge-purple', delete: 'badge-red' };

  container.innerHTML = cachedAdminReqs.map(r => {
    const curHtml = r.current
      ? `<div><strong>${escHtml(r.current.course)}</strong></div>
         <div>📅 ${escHtml(r.current.day)}, ${escHtml(r.current.startTime)} – ${escHtml(r.current.endTime)}</div>
         <div>📍 ${escHtml(r.current.room)} (${escHtml(r.current.building)})</div>`
      : '<div class="text-muted">New lecture (no existing schedule)</div>';

    const propHtml = r.type === 'delete'
      ? '<div style="color:var(--danger);font-weight:600;">🗑 Delete / cancel this lecture</div>'
      : (r.proposed
          ? `<div><strong>${escHtml(r.proposed.course)}</strong></div>
             <div>📅 ${escHtml(r.proposed.day)}, ${escHtml(r.proposed.startTime)} – ${escHtml(r.proposed.endTime)}</div>
             <div>📍 ${escHtml(r.proposed.room)} (${escHtml(r.proposed.building)})</div>`
          : '<div class="text-muted">—</div>');

    return `
      <div class="req-card ${r.status === 'pending' ? 'pending' : ''}">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
          <div>
            <div style="display:flex;gap:.45rem;align-items:center;flex-wrap:wrap;">
              <span class="badge ${typeBadge[r.type] || 'badge-teal'}">${escHtml(r.type.toUpperCase())}</span>
              <span class="badge ${statusBadge[r.status] || 'badge-teal'}">${escHtml(r.status)}</span>
              <strong>👤 ${escHtml(r.instructorName)}</strong>
              ${r.facultyName ? `<span class="badge badge-blue">🏛️ ${escHtml(r.facultyName)}</span>` : ''}
            </div>
            <div style="font-size:.75rem;color:var(--text-muted);margin-top:.25rem;">
              Request #${escHtml(r.id)} &bull; Submitted ${escHtml(r.createdAt)}
            </div>
          </div>
          ${r.status === 'pending' ? `
            <div class="action-btns">
              <button type="button" class="btn btn-success btn-sm btn-approve-req" data-id="${escAttr(r.id)}">✅ Approve</button>
              <button type="button" class="btn btn-danger btn-sm btn-reject-req" data-id="${escAttr(r.id)}">✖ Reject</button>
            </div>` : ''}
        </div>

        <div class="compare-grid">
          <div class="compare-box">
            <div class="compare-label">Current Schedule</div>
            ${curHtml}
          </div>
          <div class="compare-box proposed">
            <div class="compare-label">Proposed Change</div>
            ${propHtml}
          </div>
        </div>

        <div style="font-size:.82rem;color:var(--text-secondary);">
          <strong>Reason:</strong> ${escHtml(r.reason)}
        </div>
        ${r.adminNote ? `
          <div style="font-size:.8rem;color:var(--accent-1);margin-top:.35rem;">
            <strong>Admin Note (${escHtml(r.adminName || 'Admin')}):</strong> ${escHtml(r.adminNote)}
          </div>` : ''}
      </div>`;
  }).join('');
}

function handleCardClick(e) {
  const appBtn = e.target.closest('.btn-approve-req');
  const rejBtn = e.target.closest('.btn-reject-req');
  if (!appBtn && !rejBtn) return;

  const isApprove = !!appBtn;
  const id = (appBtn || rejBtn).dataset.id;

  document.getElementById('drm-id').value = id;
  document.getElementById('drm-decision').value = isApprove ? 'approved' : 'rejected';
  document.getElementById('drm-title').textContent = isApprove
    ? `✅ Approve Request #${id}`
    : `✖ Reject Request #${id}`;
  document.getElementById('drm-note-label').textContent = isApprove
    ? 'Admin Note (Optional)'
    : 'Rejection Reason (Required)';
  document.getElementById('drm-note').value = '';
  document.getElementById('drm-note').required = !isApprove;

  const errEl = document.getElementById('drm-error');
  errEl.style.display = 'none';
  errEl.textContent = '';

  const btn = document.getElementById('btn-confirm-decide');
  btn.className = isApprove ? 'btn btn-success' : 'btn btn-danger';
  btn.textContent = isApprove ? '✅ Approve & Apply' : '✖ Reject Request';

  document.getElementById('decide-req-modal')?.classList.remove('hidden');
}

async function handleDecideSubmit(e) {
  e.preventDefault();
  const id        = document.getElementById('drm-id').value;
  const decision  = document.getElementById('drm-decision').value;
  const adminNote = document.getElementById('drm-note').value.trim();
  const errEl     = document.getElementById('drm-error');

  if (decision === 'rejected' && !adminNote) {
    errEl.textContent = '❌ Please provide a note explaining why this request is rejected.';
    errEl.style.display = 'block';
    return;
  }

  errEl.style.display = 'none';
  const btn = document.getElementById('btn-confirm-decide');
  btn.disabled = true;
  const res = await api.post(`/api/schedule-requests/${encodeURIComponent(id)}/decide`, { decision, adminNote });
  btn.disabled = false;

  if (!res.ok) {
    errEl.textContent = '⚠️ ' + (res.msg || 'Action blocked.');
    errEl.style.display = 'block';
    toast.error(res.msg || 'Decision failed.');
    return;
  }

  toast.success(res.msg || 'Decision saved!');
  document.getElementById('decide-req-modal')?.classList.add('hidden');
  await loadAdminRequests();
}

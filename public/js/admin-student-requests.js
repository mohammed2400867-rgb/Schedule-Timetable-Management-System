/**
 * admin-student-requests.js — Admin review & decision UI for student change requests.
 */
let cachedStuReqs = [];

document.addEventListener('DOMContentLoaded', () => {
  loadAdminStuReqs();

  document.getElementById('sreq-status-filter')?.addEventListener('change', loadAdminStuReqs);
  document.getElementById('btn-cancel-sdecide')?.addEventListener('click', () => {
    document.getElementById('decide-sreq-modal')?.classList.add('hidden');
  });
  document.getElementById('decide-sreq-form')?.addEventListener('submit', handleDecideStuReq);
  document.getElementById('admin-sreqs-container')?.addEventListener('click', handleStuReqClick);
});

async function loadAdminStuReqs() {
  const status = document.getElementById('sreq-status-filter')?.value || '';
  const qs = status ? `?status=${encodeURIComponent(status)}` : '';
  const res = await api.get(`/api/student-requests${qs}`);
  if (!res.ok) {
    toast.error(res.msg || 'Failed to load student requests.');
    return;
  }
  cachedStuReqs = res.items || [];
  renderAdminStuReqs();
}

function renderAdminStuReqs() {
  const container = document.getElementById('admin-sreqs-container');
  const empty     = document.getElementById('admin-sreqs-empty');
  if (!cachedStuReqs.length) {
    if (container) container.innerHTML = '';
    empty?.classList.remove('hidden');
    return;
  }
  empty?.classList.add('hidden');

  const statusBadge = { pending: 'badge-amber', approved: 'badge-green', rejected: 'badge-red' };

  container.innerHTML = cachedStuReqs.map(r => {
    const curHtml = r.type === 'change_plan'
      ? `<strong>📦 ${escHtml(r.currentPlanName || '—')}</strong>`
      : `<div>${escHtml(r.currentLecture || '—')}</div>`;
    const reqHtml = r.type === 'change_plan'
      ? `<strong>📦 ${escHtml(r.requestedPlanName || '—')}</strong>`
      : `<div>${escHtml(r.requestedLecture || '—')}</div>`;

    return `
      <div class="sreq-card ${r.status === 'pending' ? 'pending' : ''}">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
          <div>
            <div style="display:flex;gap:.45rem;align-items:center;flex-wrap:wrap;">
              <span class="badge ${r.type === 'change_plan' ? 'badge-purple' : 'badge-teal'}">
                ${r.type === 'change_plan' ? 'SWITCH PLAN' : 'SWAP COURSE'}
              </span>
              <span class="badge ${statusBadge[r.status] || 'badge-teal'}">${escHtml(r.status)}</span>
              <strong>🎓 ${escHtml(r.studentName)}</strong>
              ${r.studentCode ? `<span class="badge badge-green">🆔 ${escHtml(r.studentCode)}</span>` : ''}
              ${r.facultyName ? `<span class="badge badge-blue">🏛️ ${escHtml(r.facultyName)}</span>` : ''}
            </div>
            <div style="font-size:.75rem;color:var(--text-muted);margin-top:.25rem;">
              Request #${escHtml(r.id)} &bull; ${escHtml(r.semesterName)} &bull; Submitted ${escHtml(r.createdAt)}
            </div>
          </div>
          ${r.status === 'pending' ? `
            <div class="action-btns">
              <button type="button" class="btn btn-success btn-sm btn-sreq-approve" data-id="${escAttr(r.id)}">✅ Approve</button>
              <button type="button" class="btn btn-danger btn-sm btn-sreq-reject" data-id="${escAttr(r.id)}">✖ Decline</button>
            </div>` : ''}
        </div>

        <div class="compare-grid">
          <div class="compare-box">
            <div class="compare-label">Current</div>
            ${curHtml}
          </div>
          <div class="compare-box proposed">
            <div class="compare-label">Requested</div>
            ${reqHtml}
          </div>
        </div>

        <div style="font-size:.82rem;color:var(--text-secondary);">
          <strong>Student Reason:</strong> ${escHtml(r.reason)}
        </div>
        ${r.adminNote ? `
          <div style="font-size:.8rem;color:var(--accent-1);margin-top:.35rem;">
            <strong>Admin Note (${escHtml(r.adminName || 'Admin')}):</strong> ${escHtml(r.adminNote)}
          </div>` : ''}
      </div>`;
  }).join('');
}

function handleStuReqClick(e) {
  const appBtn = e.target.closest('.btn-sreq-approve');
  const rejBtn = e.target.closest('.btn-sreq-reject');
  if (!appBtn && !rejBtn) return;

  const isApprove = !!appBtn;
  const id = (appBtn || rejBtn).dataset.id;

  document.getElementById('dsrm-id').value = id;
  document.getElementById('dsrm-decision').value = isApprove ? 'approved' : 'rejected';
  document.getElementById('dsrm-title').textContent = isApprove
    ? `✅ Approve Student Request #${id}`
    : `✖ Decline Student Request #${id}`;
  document.getElementById('dsrm-note-label').textContent = isApprove
    ? 'Admin Note (Optional)'
    : 'Decline Reason (Required)';
  document.getElementById('dsrm-note').value = '';
  document.getElementById('dsrm-note').required = !isApprove;

  const errEl = document.getElementById('dsrm-error');
  errEl.style.display = 'none';
  errEl.textContent = '';

  const btn = document.getElementById('btn-confirm-sdecide');
  btn.className = isApprove ? 'btn btn-success' : 'btn btn-danger';
  btn.textContent = isApprove ? '✅ Approve & Apply' : '✖ Decline Request';

  document.getElementById('decide-sreq-modal')?.classList.remove('hidden');
}

async function handleDecideStuReq(e) {
  e.preventDefault();
  const id        = document.getElementById('dsrm-id').value;
  const decision  = document.getElementById('dsrm-decision').value;
  const adminNote = document.getElementById('dsrm-note').value.trim();
  const errEl     = document.getElementById('dsrm-error');

  if (decision === 'rejected' && !adminNote) {
    errEl.textContent = '❌ Please provide a note explaining why this request is declined.';
    errEl.style.display = 'block';
    return;
  }

  errEl.style.display = 'none';
  const btn = document.getElementById('btn-confirm-sdecide');
  btn.disabled = true;
  const res = await api.post(`/api/student-requests/${encodeURIComponent(id)}/decide`, { decision, adminNote });
  btn.disabled = false;

  if (!res.ok) {
    errEl.textContent = '⚠️ ' + (res.msg || 'Action blocked.');
    errEl.style.display = 'block';
    toast.error(res.msg || 'Decision failed.');
    return;
  }

  toast.success(res.msg || 'Decision saved!');
  document.getElementById('decide-sreq-modal')?.classList.add('hidden');
  await loadAdminStuReqs();
}

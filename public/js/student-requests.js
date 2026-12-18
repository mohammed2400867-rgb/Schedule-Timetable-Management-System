/**
 * student-requests.js — Student change plan / swap course request page logic.
 */
document.addEventListener('DOMContentLoaded', () => {
  loadStudentRequests();

  const typeEl = document.getElementById('sr-type');
  typeEl?.addEventListener('change', toggleSrType);
  document.getElementById('stu-req-form')?.addEventListener('submit', handleSubmitStuReq);
  toggleSrType();
});

function toggleSrType() {
  const type = document.getElementById('sr-type')?.value || 'change_plan';
  document.getElementById('sr-plan-fields')?.classList.toggle('hidden', type !== 'change_plan');
  document.getElementById('sr-course-fields')?.classList.toggle('hidden', type !== 'change_course');
}

async function handleSubmitStuReq(e) {
  e.preventDefault();
  const type   = document.getElementById('sr-type').value;
  const reason = document.getElementById('sr-reason').value.trim();

  const payload = { type, reason };
  if (type === 'change_plan') {
    payload.requestedPlanId = document.getElementById('sr-req-plan').value;
  } else {
    payload.currentScheduleId   = document.getElementById('sr-cur-sched').value;
    payload.requestedScheduleId = document.getElementById('sr-req-sched').value;
  }

  const btn = document.getElementById('btn-submit-stu-req');
  btn.disabled = true;
  const res = await api.post('/api/student-requests', payload);
  btn.disabled = false;

  if (!res.ok) {
    toast.error(res.msg || 'Failed to submit request.');
    return;
  }
  toast.success(res.msg || 'Change request submitted!');
  e.target.reset();
  toggleSrType();
  await loadStudentRequests();
}

async function loadStudentRequests() {
  const tbody = document.getElementById('stu-req-tbody');
  if (!tbody) return;
  const res = await api.get('/api/student-requests');
  const items = res.ok ? (res.items || []) : [];

  const cnt   = document.getElementById('stu-req-count');
  const empty = document.getElementById('stu-req-empty');
  if (cnt) cnt.textContent = items.length;

  if (!items.length) {
    tbody.innerHTML = '';
    empty?.classList.remove('hidden');
    return;
  }
  empty?.classList.add('hidden');

  const statusBadge = { pending: 'badge-amber', approved: 'badge-green', rejected: 'badge-red' };
  tbody.innerHTML = items.map(r => {
    const desc = r.type === 'change_plan'
      ? `<div><strong>${escHtml(r.currentPlanName)}</strong> → <strong style="color:var(--accent-1);">${escHtml(r.requestedPlanName)}</strong></div>`
      : `<div><span style="color:var(--text-muted);">Remove:</span> ${escHtml(r.currentLecture)}</div>
         <div><span style="color:var(--accent-1);">Add:</span> ${escHtml(r.requestedLecture)}</div>`;
    return `
      <tr>
        <td><span class="badge ${r.type === 'change_plan' ? 'badge-purple' : 'badge-teal'}">${r.type === 'change_plan' ? 'Switch Plan' : 'Swap Course'}</span></td>
        <td style="font-size:.8rem;">
          ${desc}
          <div style="font-size:.73rem;color:var(--text-muted);margin-top:3px;">Reason: ${escHtml(r.reason)}</div>
        </td>
        <td><span class="badge ${statusBadge[r.status] || 'badge-teal'}">${escHtml(r.status)}</span></td>
        <td style="font-size:.78rem;color:var(--text-secondary);">${r.adminNote ? escHtml(r.adminNote) : '<span class="text-muted">—</span>'}</td>
      </tr>`;
  }).join('');
}

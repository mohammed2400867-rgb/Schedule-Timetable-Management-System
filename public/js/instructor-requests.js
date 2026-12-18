/**
 * instructor-requests.js — Instructor "New Request" (with live conflict warning) & "My Requests".
 */
let myLectures = [];

document.addEventListener('DOMContentLoaded', async () => {
  await Promise.all([loadMyLectures(), loadMyRequests()]);

  const typeEl = document.getElementById('ir-type');
  const schedEl = document.getElementById('ir-schedule');
  const bldEl = document.getElementById('ir-building');
  const roomEl = document.getElementById('ir-room');

  typeEl?.addEventListener('change', toggleTypeFields);
  schedEl?.addEventListener('change', prefillFromLecture);
  bldEl?.addEventListener('change', async () => {
    await populateRoomsByBuilding(bldEl.value, roomEl);
    runLiveConflictCheck();
  });

  ['ir-day', 'ir-room', 'ir-start', 'ir-end'].forEach(id => {
    document.getElementById(id)?.addEventListener('change', runLiveConflictCheck);
  });

  document.getElementById('inst-req-form')?.addEventListener('submit', handleSubmitRequest);
  toggleTypeFields();
});

async function loadMyLectures() {
  const res = await api.get('/api/schedules');
  myLectures = res.ok ? (res.items || []) : [];
  const sel = document.getElementById('ir-schedule');
  if (!sel) return;
  sel.innerHTML = '<option value="">— Select one of your lectures —</option>' +
    myLectures.map(s =>
      `<option value="${escAttr(s.id)}">${escHtml(s.course)} | ${escHtml(s.day)} ${escHtml(s.startTime)}–${escHtml(s.endTime)} (${escHtml(s.room)})</option>`
    ).join('');
}

function toggleTypeFields() {
  const type = document.getElementById('ir-type')?.value || 'create';
  const existingGroup = document.getElementById('ir-existing-group');
  const proposedFields = document.getElementById('ir-proposed-fields');
  const warnBox = document.getElementById('req-conflict-warn');

  existingGroup?.classList.toggle('hidden', type === 'create');
  proposedFields?.classList.toggle('hidden', type === 'delete');
  warnBox?.classList.add('hidden');
}

async function prefillFromLecture() {
  const type = document.getElementById('ir-type')?.value || 'create';
  if (type !== 'edit') return;
  const sid = document.getElementById('ir-schedule')?.value || '';
  const lec = myLectures.find(x => x.id === sid);
  if (!lec) return;

  document.getElementById('ir-course').value   = lec.courseId;
  document.getElementById('ir-day').value      = lec.day;
  document.getElementById('ir-start').value    = lec.startTime24;
  document.getElementById('ir-end').value      = lec.endTime24;
  document.getElementById('ir-building').value = lec.buildingId;
  await populateRoomsByBuilding(lec.buildingId, document.getElementById('ir-room'), lec.roomId);
  runLiveConflictCheck();
}

async function runLiveConflictCheck() {
  const type = document.getElementById('ir-type')?.value || 'create';
  const warnBox = document.getElementById('req-conflict-warn');
  if (!warnBox || type === 'delete') {
    warnBox?.classList.add('hidden');
    return;
  }

  const payload = {
    day:        document.getElementById('ir-day')?.value || '',
    startTime:  document.getElementById('ir-start')?.value || '',
    endTime:    document.getElementById('ir-end')?.value || '',
    buildingId: document.getElementById('ir-building')?.value || '',
    roomId:     document.getElementById('ir-room')?.value || '',
    scheduleId: type === 'edit' ? (document.getElementById('ir-schedule')?.value || '') : '',
  };

  if (!payload.day || !payload.startTime || !payload.endTime || !payload.buildingId || !payload.roomId) {
    warnBox.classList.add('hidden');
    return;
  }

  const res = await api.post('/api/schedule-requests/check-conflicts', payload);
  const conflicts = res.ok ? (res.conflicts || []) : [];
  if (conflicts.length) {
    warnBox.innerHTML =
      `<strong>⚠️ Potential Conflict Warning (Admin approval will be blocked if still conflicting):</strong>` +
      `<ul>${conflicts.map(c => `<li>${escHtml(c)}</li>`).join('')}</ul>`;
    warnBox.classList.remove('hidden');
  } else {
    warnBox.classList.add('hidden');
  }
}

async function handleSubmitRequest(e) {
  e.preventDefault();
  const type = document.getElementById('ir-type').value;
  const payload = {
    type,
    scheduleId: type !== 'create' ? document.getElementById('ir-schedule').value : null,
    reason:     document.getElementById('ir-reason').value.trim(),
  };

  if (type !== 'delete') {
    payload.courseId   = document.getElementById('ir-course').value;
    payload.day        = document.getElementById('ir-day').value;
    payload.buildingId = document.getElementById('ir-building').value;
    payload.roomId     = document.getElementById('ir-room').value;
    payload.startTime  = document.getElementById('ir-start').value;
    payload.endTime    = document.getElementById('ir-end').value;
  }

  const btn = document.getElementById('btn-submit-inst-req');
  btn.disabled = true;
  const res = await api.post('/api/schedule-requests', payload);
  btn.disabled = false;

  if (!res.ok) {
    toast.error(res.msg || 'Failed to submit request.');
    return;
  }
  toast.success(res.msg || 'Request submitted!');
  e.target.reset();
  toggleTypeFields();
  await loadMyRequests();
}

async function loadMyRequests() {
  const res = await api.get('/api/schedule-requests');
  const items = res.ok ? (res.items || []) : [];
  const tbody = document.getElementById('my-req-tbody');
  const empty = document.getElementById('my-req-empty');
  const cnt   = document.getElementById('my-req-count');

  if (cnt) cnt.textContent = items.length;
  if (!items.length) {
    if (tbody) tbody.innerHTML = '';
    empty?.classList.remove('hidden');
    return;
  }
  empty?.classList.add('hidden');

  const statusBadge = { pending: 'badge-amber', approved: 'badge-green', rejected: 'badge-red' };
  const typeBadge   = { create: 'badge-teal', edit: 'badge-purple', delete: 'badge-red' };

  tbody.innerHTML = items.map(r => {
    let details = '';
    if (r.proposed) {
      details += `<div><strong>${escHtml(r.proposed.course)}</strong></div>
                  <div style="font-size:.76rem;color:var(--text-secondary);">
                    ${escHtml(r.proposed.day)} ${escHtml(r.proposed.startTime)}–${escHtml(r.proposed.endTime)} &bull; ${escHtml(r.proposed.room)} (${escHtml(r.proposed.building)})
                  </div>`;
    } else if (r.current) {
      details += `<div><strong>Cancel: ${escHtml(r.current.course)}</strong></div>
                  <div style="font-size:.76rem;color:var(--text-secondary);">${escHtml(r.current.day)} ${escHtml(r.current.startTime)}–${escHtml(r.current.endTime)}</div>`;
    }
    details += `<div style="font-size:.73rem;color:var(--text-muted);margin-top:3px;">Reason: ${escHtml(r.reason)}</div>`;

    return `
      <tr>
        <td><span class="badge ${typeBadge[r.type] || 'badge-teal'}">${escHtml(r.type.toUpperCase())}</span></td>
        <td>${details}</td>
        <td><span class="badge ${statusBadge[r.status] || 'badge-teal'}">${escHtml(r.status)}</span></td>
        <td style="font-size:.78rem;color:var(--text-secondary);">${r.adminNote ? escHtml(r.adminNote) : '<span class="text-muted">—</span>'}</td>
      </tr>`;
  }).join('');
}

/**
 * plans.js — Admin Schedule Plans builder (create, edit, duplicate, publish, delete, add/remove lectures).
 */
let cachedPlans = [];

document.addEventListener('DOMContentLoaded', () => {
  loadPlans();

  document.getElementById('plan-filter-semester')?.addEventListener('change', loadPlans);
  document.getElementById('plan-filter-faculty')?.addEventListener('change', loadPlans);

  document.getElementById('btn-open-new-plan')?.addEventListener('click', openCreatePlanModal);
  document.getElementById('btn-cancel-plan')?.addEventListener('click', () => {
    document.getElementById('plan-modal')?.classList.add('hidden');
  });
  document.getElementById('plan-form')?.addEventListener('submit', handleSavePlan);

  document.querySelectorAll('.btn-close-alm').forEach(b =>
    b.addEventListener('click', () => document.getElementById('add-lecture-modal')?.classList.add('hidden'))
  );
  document.getElementById('btn-close-preview')?.addEventListener('click', () => {
    document.getElementById('preview-plan-modal')?.classList.add('hidden');
  });

  document.getElementById('tab-new-lec')?.addEventListener('click', () => switchLectureTab('new'));
  document.getElementById('tab-existing-lec')?.addEventListener('click', () => switchLectureTab('existing'));

  document.getElementById('alm-building')?.addEventListener('change', e => {
    populateRoomsByBuilding(e.target.value, document.getElementById('alm-room'));
  });
  document.getElementById('alm-new-form')?.addEventListener('submit', handleCreateLectureInPlan);
  document.getElementById('alm-existing-form')?.addEventListener('submit', handleAttachLectureInPlan);

  document.getElementById('plans-container')?.addEventListener('click', handlePlansClick);
});

async function loadPlans() {
  const semId = document.getElementById('plan-filter-semester')?.value || '';
  const facId = document.getElementById('plan-filter-faculty')?.value || '';
  const qs = new URLSearchParams();
  if (semId) qs.set('semesterId', semId);
  if (facId) qs.set('facultyId', facId);

  const res = await api.get(`/api/plans?${qs.toString()}`);
  if (!res.ok) {
    toast.error(res.msg || 'Failed to load plans.');
    return;
  }
  cachedPlans = res.items || [];
  renderPlans();
}

function renderPlans() {
  const container = document.getElementById('plans-container');
  const emptyEl   = document.getElementById('plans-empty');
  const countEl   = document.getElementById('plans-count');

  if (countEl) countEl.textContent = cachedPlans.length;

  if (!cachedPlans.length) {
    if (container) container.innerHTML = '';
    emptyEl?.classList.remove('hidden');
    return;
  }
  emptyEl?.classList.add('hidden');

  container.innerHTML = cachedPlans.map(p => {
    const items = p.items || [];
    const rowsHtml = items.length
      ? items.map((s, i) => `
          <tr>
            <td><span class="badge badge-teal">#${i + 1}</span></td>
            <td><span class="badge badge-blue">${escHtml(s.day)}</span></td>
            <td style="white-space:nowrap;">${escHtml(s.startTime)} – ${escHtml(s.endTime)}</td>
            <td><strong>${escHtml(s.course)}</strong></td>
            <td>${escHtml(s.instructor)}</td>
            <td><span class="badge badge-amber">🚪 ${escHtml(s.room)} (${escHtml(s.building)})</span></td>
            <td class="col-actions">
              <button type="button" class="btn btn-danger btn-icon btn-rm-item"
                      data-plan="${escAttr(p.id)}" data-sched="${escAttr(s.id)}"
                      title="Remove from plan" aria-label="Remove from plan">✖</button>
            </td>
          </tr>`).join('')
      : `<tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:1.2rem;">No lectures added yet. Click <strong>Add Lecture</strong> to populate this plan.</td></tr>`;

    return `
      <div class="plan-card" data-plan-id="${escAttr(p.id)}">
        <div class="plan-head">
          <div>
            <div class="plan-title">📦 ${escHtml(p.name)}</div>
            <div class="plan-meta">
              <span class="badge badge-blue">🏛️ ${escHtml(p.facultyName)}</span>
              <span class="badge badge-purple">🗓️ ${escHtml(p.semesterName)}</span>
              ${p.isPublished
                ? '<span class="badge badge-green">● Published</span>'
                : '<span class="badge badge-amber">Draft</span>'}
              <span class="badge badge-teal">📚 ${items.length} lecture${items.length !== 1 ? 's' : ''}</span>
              <span class="badge badge-green">🎓 ${p.chosenCount} student${p.chosenCount !== 1 ? 's' : ''} chosen</span>
            </div>
          </div>
          <div class="page-header-actions">
            <button type="button" class="btn btn-secondary btn-sm btn-preview-plan" data-id="${escAttr(p.id)}">📅 Grid</button>
            <button type="button" class="btn btn-primary btn-sm btn-add-lec" data-id="${escAttr(p.id)}">➕ Add Lecture</button>
            <button type="button" class="btn ${p.isPublished ? 'btn-secondary' : 'btn-success'} btn-sm btn-pub-plan" data-id="${escAttr(p.id)}">
              ${p.isPublished ? '📥 Unpublish' : '🚀 Publish'}
            </button>
            <button type="button" class="btn btn-secondary btn-icon btn-dup-plan" data-id="${escAttr(p.id)}" title="Duplicate plan">📋</button>
            <button type="button" class="btn btn-secondary btn-icon btn-edit-plan" data-id="${escAttr(p.id)}" title="Edit plan">✏️</button>
            <button type="button" class="btn btn-danger btn-icon btn-del-plan" data-id="${escAttr(p.id)}" title="Delete plan">🗑</button>
          </div>
        </div>
        ${p.description ? `<div class="plan-desc">${escHtml(p.description)}</div>` : ''}
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Day</th>
                <th>Time</th>
                <th>Course</th>
                <th>Instructor</th>
                <th>Room</th>
                <th class="col-actions">Remove</th>
              </tr>
            </thead>
            <tbody>${rowsHtml}</tbody>
          </table>
        </div>
      </div>`;
  }).join('');
}

function openCreatePlanModal() {
  document.getElementById('plan-modal-title').textContent = '➕ Create Schedule Plan';
  document.getElementById('pm-id').value = '';
  document.getElementById('pm-fac-group').classList.remove('hidden');
  document.getElementById('pm-sem-group').classList.remove('hidden');
  document.getElementById('pm-name').value = '';
  document.getElementById('pm-desc').value = '';
  const facFilter = document.getElementById('plan-filter-faculty')?.value || '';
  if (facFilter) document.getElementById('pm-faculty').value = facFilter;
  const semFilter = document.getElementById('plan-filter-semester')?.value || '';
  if (semFilter) document.getElementById('pm-semester').value = semFilter;
  document.getElementById('plan-modal')?.classList.remove('hidden');
}

async function handleSavePlan(e) {
  e.preventDefault();
  const id          = document.getElementById('pm-id').value;
  const facultyId   = document.getElementById('pm-faculty').value;
  const semesterId  = document.getElementById('pm-semester').value;
  const name        = document.getElementById('pm-name').value.trim();
  const description = document.getElementById('pm-desc').value.trim();

  if (!name) {
    toast.error('Plan name is required.');
    return;
  }

  let res;
  if (id) {
    res = await api.put(`/api/plans/${encodeURIComponent(id)}`, { name, description });
  } else {
    if (!facultyId || !semesterId) {
      toast.error('Please select faculty and semester.');
      return;
    }
    res = await api.post('/api/plans', { facultyId, semesterId, name, description });
  }

  if (!res.ok) {
    toast.error(res.msg || 'Failed to save plan.');
    return;
  }
  toast.success(res.msg || 'Plan saved!');
  document.getElementById('plan-modal')?.classList.add('hidden');
  await loadPlans();
}

function switchLectureTab(tab) {
  document.getElementById('tab-new-lec')?.classList.toggle('active', tab === 'new');
  document.getElementById('tab-existing-lec')?.classList.toggle('active', tab === 'existing');
  document.getElementById('alm-new-form')?.classList.toggle('hidden', tab !== 'new');
  document.getElementById('alm-existing-form')?.classList.toggle('hidden', tab !== 'existing');
  document.getElementById('alm-conflict')?.classList.add('hidden');
}

async function openAddLectureModal(plan) {
  document.getElementById('alm-title').textContent = `➕ Add Lecture to ${plan.name}`;
  document.getElementById('alm-plan-id').value = plan.id;
  document.getElementById('alm-conflict').classList.add('hidden');
  switchLectureTab('new');

  const [crsRes, instRes, schedRes] = await Promise.all([
    api.get(`/api/courses?facultyId=${encodeURIComponent(plan.facultyId)}`),
    api.get(`/api/instructors?facultyId=${encodeURIComponent(plan.facultyId)}`),
    api.get(`/api/schedules?facultyId=${encodeURIComponent(plan.facultyId)}`),
  ]);

  const crsEl = document.getElementById('alm-course');
  crsEl.innerHTML = '<option value="">— Select Course —</option>' +
    (crsRes.ok ? (crsRes.items || []) : []).map(c =>
      `<option value="${escAttr(c.id)}">${escHtml(c.code)} — ${escHtml(c.name)}</option>`
    ).join('');

  const instEl = document.getElementById('alm-instructor');
  instEl.innerHTML = '<option value="">— Select Instructor —</option>' +
    (instRes.ok ? (instRes.items || []) : []).map(i =>
      `<option value="${escAttr(i.id)}">${escHtml(i.name)} (${escHtml(i.designation)})</option>`
    ).join('');

  const existingIds = new Set((plan.items || []).map(x => x.id));
  const availScheds = (schedRes.ok ? (schedRes.items || []) : []).filter(s => !existingIds.has(s.id));
  const exEl = document.getElementById('alm-existing-select');
  exEl.innerHTML = availScheds.length
    ? '<option value="">— Choose a lecture —</option>' + availScheds.map(s =>
        `<option value="${escAttr(s.id)}">${escHtml(s.day)} ${escHtml(s.startTime)}–${escHtml(s.endTime)} | ${escHtml(s.course)} (${escHtml(s.instructor)}, ${escHtml(s.room)})</option>`
      ).join('')
    : '<option value="">No unattached lectures in this faculty</option>';

  document.getElementById('add-lecture-modal')?.classList.remove('hidden');
}

async function handleCreateLectureInPlan(e) {
  e.preventDefault();
  const planId = document.getElementById('alm-plan-id').value;
  const alertEl = document.getElementById('alm-conflict');
  alertEl?.classList.add('hidden');

  const payload = {
    courseId:     document.getElementById('alm-course').value,
    instructorId: document.getElementById('alm-instructor').value,
    day:          document.getElementById('alm-day').value,
    buildingId:   document.getElementById('alm-building').value,
    roomId:       document.getElementById('alm-room').value,
    startTime:    document.getElementById('alm-start').value,
    endTime:      document.getElementById('alm-end').value,
  };

  const res = await api.post(`/api/plans/${encodeURIComponent(planId)}/items`, payload);
  if (!res.ok) {
    if (alertEl) {
      alertEl.textContent = '⚠️ ' + (res.msg || 'Conflict detected.');
      alertEl.classList.remove('hidden');
    }
    toast.error(res.msg || 'Failed to add lecture.');
    return;
  }

  toast.success(res.msg || 'Lecture added!');
  document.getElementById('add-lecture-modal')?.classList.add('hidden');
  await loadPlans();
}

async function handleAttachLectureInPlan(e) {
  e.preventDefault();
  const planId     = document.getElementById('alm-plan-id').value;
  const scheduleId = document.getElementById('alm-existing-select').value;
  const alertEl    = document.getElementById('alm-conflict');
  alertEl?.classList.add('hidden');

  if (!scheduleId) {
    toast.error('Please choose a lecture.');
    return;
  }
  const res = await api.post(`/api/plans/${encodeURIComponent(planId)}/items`, { scheduleId });
  if (!res.ok) {
    if (alertEl) {
      alertEl.textContent = '⚠️ ' + (res.msg || 'Overlap detected.');
      alertEl.classList.remove('hidden');
    }
    toast.error(res.msg || 'Failed to attach lecture.');
    return;
  }
  toast.success('Lecture attached to plan!');
  document.getElementById('add-lecture-modal')?.classList.add('hidden');
  await loadPlans();
}

function buildPlanWeeklyGridHtml(items) {
  const slots = [];
  for (let m = 420; m < 1080; m += 60) {
    const sh = String(Math.floor(m / 60)).padStart(2, '0');
    const eh = String(Math.floor((m + 60) / 60)).padStart(2, '0');
    slots.push({ startStr: `${sh}:00`, endStr: `${eh}:00`, startMin: m, endMin: m + 60 });
  }
  return `
    <div class="timetable-wrapper">
      <table class="timetable">
        <thead>
          <tr>
            <th style="min-width:105px;">⏰ Time</th>
            ${DAYS.map(d => `<th>${escHtml(d)}</th>`).join('')}
          </tr>
        </thead>
        <tbody>
          ${slots.map(slot => `
            <tr>
              <td class="time-col">${escHtml(formatTime(slot.startStr))}<br><small style="opacity:.6">to</small><br>${escHtml(formatTime(slot.endStr))}</td>
              ${DAYS.map(day => {
                const matches = (items || []).filter(s => s.day === day && s.startMinutes < slot.endMin && s.endMinutes > slot.startMin);
                if (!matches.length) return '<td><div class="timetable-empty">—</div></td>';
                return '<td>' + matches.map(s => `
                  <div class="sched-cell">
                    <div class="sched-subject">${escHtml(s.course)}</div>
                    <div style="font-size:.68rem;color:var(--accent-1);">⏰ ${escHtml(s.startTime)} – ${escHtml(s.endTime)}</div>
                    <div class="sched-faculty">👤 ${escHtml(s.instructor)}</div>
                    <div class="sched-room">📍 ${escHtml(s.room)} · ${escHtml(s.building)}</div>
                  </div>`).join('') + '</td>';
              }).join('')}
            </tr>`).join('')}
        </tbody>
      </table>
    </div>`;
}

async function handlePlansClick(e) {
  const addBtn  = e.target.closest('.btn-add-lec');
  const pubBtn  = e.target.closest('.btn-pub-plan');
  const dupBtn  = e.target.closest('.btn-dup-plan');
  const editBtn = e.target.closest('.btn-edit-plan');
  const delBtn  = e.target.closest('.btn-del-plan');
  const prevBtn = e.target.closest('.btn-preview-plan');
  const rmBtn   = e.target.closest('.btn-rm-item');

  if (addBtn) {
    const plan = cachedPlans.find(x => x.id === addBtn.dataset.id);
    if (plan) openAddLectureModal(plan);
    return;
  }

  if (prevBtn) {
    const plan = cachedPlans.find(x => x.id === prevBtn.dataset.id);
    if (!plan) return;
    document.getElementById('preview-plan-title').textContent = `📅 ${plan.name} — Weekly Grid`;
    document.getElementById('preview-plan-grid').innerHTML = buildPlanWeeklyGridHtml(plan.items || []);
    document.getElementById('preview-plan-modal')?.classList.remove('hidden');
    return;
  }

  if (pubBtn) {
    const res = await api.post(`/api/plans/${encodeURIComponent(pubBtn.dataset.id)}/publish`, {});
    if (!res.ok) { toast.error(res.msg || 'Failed.'); return; }
    toast.success(res.msg || 'Updated publish status.');
    await loadPlans();
    return;
  }

  if (dupBtn) {
    const res = await api.post(`/api/plans/${encodeURIComponent(dupBtn.dataset.id)}/duplicate`, {});
    if (!res.ok) { toast.error(res.msg || 'Duplicate failed.'); return; }
    toast.success(res.msg || 'Plan duplicated!');
    await loadPlans();
    return;
  }

  if (editBtn) {
    const plan = cachedPlans.find(x => x.id === editBtn.dataset.id);
    if (!plan) return;
    document.getElementById('plan-modal-title').textContent = '✏️ Edit Schedule Plan';
    document.getElementById('pm-id').value = plan.id;
    document.getElementById('pm-fac-group').classList.add('hidden');
    document.getElementById('pm-sem-group').classList.add('hidden');
    document.getElementById('pm-name').value = plan.name;
    document.getElementById('pm-desc').value = plan.description || '';
    document.getElementById('plan-modal')?.classList.remove('hidden');
    return;
  }

  if (delBtn) {
    const ok = await confirmDialog('Delete this schedule plan? This cannot be undone.');
    if (!ok) return;
    const res = await api.del(`/api/plans/${encodeURIComponent(delBtn.dataset.id)}`);
    if (!res.ok) { toast.error(res.msg || 'Delete failed.'); return; }
    toast.success(res.msg || 'Plan deleted.');
    await loadPlans();
    return;
  }

  if (rmBtn) {
    const res = await api.del(`/api/plans/${encodeURIComponent(rmBtn.dataset.plan)}/items/${encodeURIComponent(rmBtn.dataset.sched)}`);
    if (!res.ok) { toast.error(res.msg || 'Failed to remove lecture.'); return; }
    toast.success('Lecture removed from plan.');
    await loadPlans();
  }
}

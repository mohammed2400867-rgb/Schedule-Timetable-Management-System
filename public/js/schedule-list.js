/**
 * schedule-list.js — Schedule list & Instructor "My Schedule" page logic.
 */
let cachedSchedules = [];

document.addEventListener('DOMContentLoaded', () => {
  loadSchedules();

  document.getElementById('search-input')?.addEventListener('input', renderSchedules);
  document.getElementById('filter-day')?.addEventListener('change', renderSchedules);
  document.getElementById('filter-faculty')?.addEventListener('change', renderSchedules);
  document.getElementById('filter-instructor')?.addEventListener('change', renderSchedules);

  if (auth.isInstructor()) {
    setupMyScheduleForm();
  }
  if (auth.isAdmin() || auth.isInstructor()) {
    setupScheduleRowActions();
  }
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
  const search      = (document.getElementById('search-input')?.value || '').trim().toLowerCase();
  const filterDay   = document.getElementById('filter-day')?.value || '';
  const filterFac   = document.getElementById('filter-faculty')?.value || '';
  const filterInst  = document.getElementById('filter-instructor')?.value || '';
  const countEl     = document.getElementById('record-count');
  const tbody       = document.getElementById('table-body');
  const emptyEl     = document.getElementById('empty-state');
  const isAdmin     = auth.isAdmin();
  const canManage   = isAdmin || auth.isInstructor();
  const isMyView    = !!window.__IS_MY_SCHEDULE__;

  let items = cachedSchedules;
  if (filterDay)  items = items.filter(s => s.day === filterDay);
  if (filterFac)  items = items.filter(s => s.facultyId === filterFac);
  if (filterInst) items = items.filter(s => s.instructorId === filterInst);
  if (search) {
    items = items.filter(s =>
      [s.instructor, s.faculty, s.course, s.day, s.startTime, s.endTime, s.room, s.building]
        .join(' ')
        .toLowerCase()
        .includes(search)
    );
  }

  if (countEl) countEl.textContent = items.length;

  if (!items.length) {
    if (tbody) tbody.innerHTML = '';
    emptyEl?.classList.remove('hidden');
    return;
  }
  emptyEl?.classList.add('hidden');

  const dayBadge = {
    Sunday:    'badge-blue',
    Monday:    'badge-teal',
    Tuesday:   'badge-purple',
    Wednesday: 'badge-green',
    Thursday:  'badge-amber',
  };

  tbody.innerHTML = items.map((s, i) => `
    <tr>
      <td><span class="badge badge-teal">#${i + 1}</span></td>
      ${!isMyView ? `<td><strong>${escHtml(s.instructor || '—')}</strong></td>` : ''}
      <td>${escHtml(s.faculty || '—')}</td>
      <td><span class="badge badge-teal">${escHtml(s.course || '—')}</span></td>
      <td><span class="badge ${dayBadge[s.day] || 'badge-teal'}">${escHtml(s.day || '—')}</span></td>
      <td>${escHtml(s.startTime || '—')}</td>
      <td>${escHtml(s.endTime || '—')}</td>
      <td><span class="badge badge-amber">🚪 ${escHtml(s.room || '—')}</span></td>
      <td><span class="badge badge-blue">🏢 ${escHtml(s.building || '—')}</span></td>
      ${canManage ? `
        <td>
          <div class="flex gap-1" style="flex-wrap:nowrap;">
            <button type="button" class="btn btn-secondary btn-sm btn-edit-sched" data-id="${escAttr(s.id)}" title="Edit schedule">✏️ Edit</button>
            ${isAdmin ? `<button type="button" class="btn btn-secondary btn-sm btn-msg-sched" data-id="${escAttr(s.id)}" title="Send message to instructor">✉️ Send message</button>` : ''}
            <button type="button" class="btn btn-danger btn-sm btn-delete-sched" data-id="${escAttr(s.id)}" title="Delete schedule">🗑 Delete</button>
          </div>
        </td>` : ''}
    </tr>
  `).join('');
}

function setupMyScheduleForm() {
  const form        = document.getElementById('my-schedule-form');
  const facEl       = document.getElementById('my-faculty');
  const crsEl       = document.getElementById('my-course');
  const bldEl       = document.getElementById('my-building');
  const roomEl      = document.getElementById('my-room');
  const conflictBox = document.getElementById('my-conflict-box');
  const submitBtn   = document.getElementById('btn-my-set');

  facEl?.addEventListener('change', () => populateCoursesByFaculty(facEl.value, crsEl));
  bldEl?.addEventListener('change', () => populateRoomsByBuilding(bldEl.value, roomEl));

  if (facEl?.value) populateCoursesByFaculty(facEl.value, crsEl);
  if (bldEl?.value) populateRoomsByBuilding(bldEl.value, roomEl);

  form?.addEventListener('reset', () => {
    hideScheduleAlert(conflictBox);
    setTimeout(() => {
      populateCoursesByFaculty('', crsEl);
      populateRoomsByBuilding('', roomEl);
    }, 0);
  });

  form?.addEventListener('submit', async e => {
    e.preventDefault();
    hideScheduleAlert(conflictBox);

    const facultyId  = facEl.value;
    const courseId   = crsEl.value;
    const day        = document.getElementById('my-day').value;
    const startTime  = document.getElementById('my-start').value;
    const endTime    = document.getElementById('my-end').value;
    const buildingId = bldEl.value;
    const roomId     = roomEl.value;

    if (!facultyId || !courseId || !day || !startTime || !endTime || !buildingId || !roomId) {
      toast.error('Please fill in all required fields.');
      return;
    }

    if (!DAYS.includes(day)) {
      showScheduleAlert(conflictBox, { msg: 'Friday and Saturday are holidays. Please select Sunday through Thursday.' });
      return;
    }

    const uniStart = window.__UNI_HOURS__?.start || '07:00';
    const uniEnd   = window.__UNI_HOURS__?.end   || '18:00';

    if (endTime <= startTime) {
      showScheduleAlert(conflictBox, { msg: 'End time must be after start time.' });
      return;
    }
    if (startTime < uniStart || endTime > uniEnd) {
      showScheduleAlert(conflictBox, {
        msg: `Lecture times must be within university hours (${formatTime(uniStart)} to ${formatTime(uniEnd)}).`,
      });
      return;
    }

    const origTxt = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner"></span> Saving…';

    const res = await api.post('/api/schedules', {
      facultyId, courseId, day, startTime, endTime, buildingId, roomId,
    });

    submitBtn.disabled = false;
    submitBtn.innerHTML = origTxt;

    if (!res.ok) {
      showScheduleAlert(conflictBox, res);
      if (res.status === 409) {
        toast.warning('Scheduling conflict detected. See details above the form.');
      } else {
        toast.error(res.msg || 'Failed to save schedule.');
      }
      return;
    }

    toast.success('✅ Lecture added to your schedule!');
    form.reset();
    await loadSchedules();
  });
}

function setupScheduleRowActions() {
  const editModal   = document.getElementById('edit-sched-modal');
  const editForm    = document.getElementById('edit-sched-form');
  const editAlert   = document.getElementById('edit-conflict-box');
  const editFacEl   = document.getElementById('edit-faculty');
  const editCrsEl   = document.getElementById('edit-course');
  const editBldEl   = document.getElementById('edit-building');
  const editRoomEl  = document.getElementById('edit-room');

  const msgModal    = document.getElementById('send-msg-modal');
  const msgForm     = document.getElementById('send-msg-form');
  const msgPreview  = document.getElementById('msg-lecture-preview');
  const msgInstEl   = document.getElementById('msg-instructor');
  const msgSchedId  = document.getElementById('msg-schedule-id');
  const msgSubject  = document.getElementById('msg-subject');
  const msgBody     = document.getElementById('msg-body');

  editFacEl?.addEventListener('change', () => populateCoursesByFaculty(editFacEl.value, editCrsEl));
  editBldEl?.addEventListener('change', () => populateRoomsByBuilding(editBldEl.value, editRoomEl));

  document.getElementById('btn-cancel-edit')?.addEventListener('click', () => editModal?.classList.add('hidden'));
  document.getElementById('btn-cancel-msg')?.addEventListener('click', () => msgModal?.classList.add('hidden'));

  document.getElementById('btn-open-general-msg')?.addEventListener('click', () => {
    msgForm?.reset();
    msgSchedId.value = '';
    msgInstEl.disabled = false;
    msgPreview.classList.add('hidden');
    msgPreview.innerHTML = '';
    msgModal?.classList.remove('hidden');
  });

  document.getElementById('table-body')?.addEventListener('click', async e => {
    const delBtn  = e.target.closest('.btn-delete-sched');
    const editBtn = e.target.closest('.btn-edit-sched');
    const msgBtn  = e.target.closest('.btn-msg-sched');

    if (delBtn) {
      const id = delBtn.dataset.id;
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
      return;
    }

    if (editBtn) {
      const s = cachedSchedules.find(x => x.id === editBtn.dataset.id);
      if (!s) return;
      hideScheduleAlert(editAlert);
      document.getElementById('edit-id').value = s.id;
      editFacEl.value = s.facultyId;
      const editInstEl = document.getElementById('edit-instructor');
      if (editInstEl) editInstEl.value = s.instructorId;
      document.getElementById('edit-day').value = s.day;
      document.getElementById('edit-start').value = s.startTime24;
      document.getElementById('edit-end').value = s.endTime24;
      editBldEl.value = s.buildingId;

      editModal?.classList.remove('hidden');
      await Promise.all([
        populateCoursesByFaculty(s.facultyId, editCrsEl, s.courseId),
        populateRoomsByBuilding(s.buildingId, editRoomEl, s.roomId),
      ]);
      return;
    }

    if (msgBtn && msgModal) {
      const s = cachedSchedules.find(x => x.id === msgBtn.dataset.id);
      if (!s) return;
      msgForm?.reset();
      msgSchedId.value = s.id;
      msgInstEl.value = s.instructorId;
      msgInstEl.disabled = false;
      msgSubject.value = `Schedule Change Request: ${s.course} (${s.day} ${s.startTime} – ${s.endTime})`;
      msgPreview.innerHTML = `
        <strong>📅 Linked Lecture Details</strong><br>
        Course: ${escHtml(s.course)} (${escHtml(s.faculty)})<br>
        Instructor: ${escHtml(s.instructor)}<br>
        Time: ${escHtml(s.day)}, ${escHtml(s.startTime)} – ${escHtml(s.endTime)}<br>
        Location: ${escHtml(s.room)} (${escHtml(s.building)})`;
      msgPreview.classList.remove('hidden');
      msgModal?.classList.remove('hidden');
    }
  });

  editForm?.addEventListener('submit', async e => {
    e.preventDefault();
    hideScheduleAlert(editAlert);

    const id           = document.getElementById('edit-id').value;
    const facultyId    = editFacEl.value;
    const courseId     = editCrsEl.value;
    const editInstEl   = document.getElementById('edit-instructor');
    const instructorId = editInstEl ? editInstEl.value : undefined;
    const day          = document.getElementById('edit-day').value;
    const startTime    = document.getElementById('edit-start').value;
    const endTime      = document.getElementById('edit-end').value;
    const buildingId   = editBldEl.value;
    const roomId       = editRoomEl.value;

    if (!facultyId || !courseId || (editInstEl && !instructorId) || !day || !startTime || !endTime || !buildingId || !roomId) {
      showScheduleAlert(editAlert, { msg: 'Please fill in all required fields.' });
      return;
    }

    const saveBtn = document.getElementById('btn-save-edit');
    const origTxt = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span class="spinner"></span> Saving…';

    const payload = { facultyId, courseId, day, startTime, endTime, buildingId, roomId };
    if (instructorId !== undefined) payload.instructorId = instructorId;

    const res = await api.put(`/api/schedules/${encodeURIComponent(id)}`, payload);

    saveBtn.disabled = false;
    saveBtn.innerHTML = origTxt;

    if (!res.ok) {
      showScheduleAlert(editAlert, res);
      toast.error(res.msg || 'Unable to update schedule.');
      return;
    }

    toast.success('Schedule updated successfully! ✅');
    editModal?.classList.add('hidden');
    await loadSchedules();
  });

  msgForm?.addEventListener('submit', async e => {
    e.preventDefault();
    const instructorId = msgInstEl.value;
    const scheduleId   = msgSchedId.value;
    const subject      = msgSubject.value.trim();
    const body         = msgBody.value.trim();

    if (!instructorId || !subject || !body) {
      toast.error('Please select an instructor and fill in subject and message.');
      return;
    }

    const sendBtn = document.getElementById('btn-submit-msg');
    const origTxt = sendBtn.innerHTML;
    sendBtn.disabled = true;
    sendBtn.innerHTML = '<span class="spinner"></span> Sending…';

    const res = await api.post('/api/messages', {
      instructorId,
      scheduleId: scheduleId || null,
      subject,
      body,
    });

    sendBtn.disabled = false;
    sendBtn.innerHTML = origTxt;

    if (!res.ok) {
      toast.error(res.msg || 'Failed to send message.');
      return;
    }

    toast.success(res.msg || 'Message sent!');
    msgModal?.classList.add('hidden');
  });
}

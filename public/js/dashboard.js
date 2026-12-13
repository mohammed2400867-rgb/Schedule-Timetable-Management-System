/**
 * dashboard.js — Home / Set Schedule page logic backed by /api/schedules.
 */
document.addEventListener('DOMContentLoaded', () => {
  formatTimeSlotLabels();
  setupScheduleForm();
});

function formatTimeSlotLabels() {
  ['start_time', 'end_time'].forEach(selectId => {
    const el = document.getElementById(selectId);
    if (!el) return;
    Array.from(el.options).forEach(opt => {
      if (!opt.value) return;
      const parts = opt.textContent.split('–').map(s => s.trim());
      if (parts.length === 2) {
        opt.textContent = `${formatTime(parts[0])} – ${formatTime(parts[1])}`;
      }
    });
  });
}

async function refreshStats() {
  const res = await api.get('/api/schedules/stats');
  if (!res.ok || !res.stats) return;
  Object.entries(res.stats).forEach(([key, count]) => {
    const el = document.getElementById(`stat-${key}`);
    if (el) animateCount(el, count);
  });
}

function setupScheduleForm() {
  const form = document.getElementById('schedule-form');
  const submitBtn = document.getElementById('btn-set');

  form?.addEventListener('submit', async e => {
    e.preventDefault();

    const fields = ['faculty', 'course', 'subject', 'room', 'building', 'start_time', 'end_time', 'day'];
    const data   = {};
    let valid = true;

    fields.forEach(f => {
      const el = document.getElementById(f);
      if (!el) return;
      const val = el.value.trim();
      if (!val) {
        valid = false;
        el.style.borderColor = 'var(--danger)';
      } else {
        el.style.borderColor = '';
      }
      data[f] = val;
    });

    if (!valid) {
      toast.error('Please fill in all required fields.');
      return;
    }

    const startOpt = document.getElementById('start_time')?.selectedOptions[0];
    const endOpt   = document.getElementById('end_time')?.selectedOptions[0];
    const startStr = startOpt?.dataset.start || '';
    const endStr   = endOpt?.dataset.end || '';
    if (startStr && endStr && endStr <= startStr) {
      toast.error('End time must be after start time.');
      return;
    }

    const origText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<span class="spinner"></span> Saving…';
    submitBtn.disabled = true;

    const res = await api.post('/api/schedules', {
      facultyId:   data.faculty,
      courseId:    data.course,
      subjectId:   data.subject,
      roomId:      data.room,
      buildingId:  data.building,
      startTimeId: data.start_time,
      endTimeId:   data.end_time,
      day:         data.day,
    });

    submitBtn.innerHTML = origText;
    submitBtn.disabled = false;

    if (!res.ok) {
      if (res.status === 409) {
        toast.warning(res.msg || 'Scheduling conflict detected.');
      } else {
        toast.error(res.msg || 'Failed to save schedule.');
      }
      return;
    }

    toast.success('✅ Schedule set successfully!');
    form.reset();
    await refreshStats();
  });
}

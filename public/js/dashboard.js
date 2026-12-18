/**
 * dashboard.js — Admin Set Schedule page logic backed by /api/schedules, /api/courses, /api/rooms.
 */
document.addEventListener('DOMContentLoaded', () => {
  setupCascadingSelects();
  setupScheduleForm();
});

function setupCascadingSelects() {
  const facultyEl  = document.getElementById('faculty');
  const courseEl   = document.getElementById('course');
  const buildingEl = document.getElementById('building');
  const roomEl     = document.getElementById('room');

  facultyEl?.addEventListener('change', () => {
    populateCoursesByFaculty(facultyEl.value, courseEl);
  });

  buildingEl?.addEventListener('change', () => {
    populateRoomsByBuilding(buildingEl.value, roomEl);
  });

  if (facultyEl?.value) {
    populateCoursesByFaculty(facultyEl.value, courseEl);
  }
  if (buildingEl?.value) {
    populateRoomsByBuilding(buildingEl.value, roomEl);
  }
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
  const form        = document.getElementById('schedule-form');
  const submitBtn   = document.getElementById('btn-set');
  const conflictBox = document.getElementById('schedule-conflict-box');
  const courseEl    = document.getElementById('course');
  const roomEl      = document.getElementById('room');

  form?.addEventListener('reset', () => {
    hideScheduleAlert(conflictBox);
    setTimeout(() => {
      populateCoursesByFaculty('', courseEl);
      populateRoomsByBuilding('', roomEl);
      ['faculty', 'course', 'instructor', 'day', 'start_time', 'end_time', 'building', 'room']
        .forEach(id => {
          const el = document.getElementById(id);
          if (el) el.style.borderColor = '';
        });
    }, 0);
  });

  form?.addEventListener('submit', async e => {
    e.preventDefault();
    hideScheduleAlert(conflictBox);

    const fields = ['faculty', 'course', 'instructor', 'day', 'start_time', 'end_time', 'building', 'room'];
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

    if (!DAYS.includes(data.day)) {
      toast.error('Friday and Saturday are holidays. Please select Sunday through Thursday.');
      return;
    }

    const uniStart = window.__UNI_HOURS__?.start || '07:00';
    const uniEnd   = window.__UNI_HOURS__?.end   || '18:00';

    if (data.end_time <= data.start_time) {
      showScheduleAlert(conflictBox, { msg: 'End time must be after start time.' });
      toast.error('End time must be after start time.');
      return;
    }

    if (data.start_time < uniStart || data.end_time > uniEnd) {
      const msg = `Lecture times must be within university hours (${formatTime(uniStart)} to ${formatTime(uniEnd)}).`;
      showScheduleAlert(conflictBox, { msg });
      toast.error(msg);
      return;
    }

    const origText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<span class="spinner"></span> Saving…';
    submitBtn.disabled = true;

    const res = await api.post('/api/schedules', {
      facultyId:    data.faculty,
      courseId:     data.course,
      instructorId: data.instructor,
      day:          data.day,
      startTime:    data.start_time,
      endTime:      data.end_time,
      buildingId:   data.building,
      roomId:       data.room,
    });

    submitBtn.innerHTML = origText;
    submitBtn.disabled = false;

    if (!res.ok) {
      // Preserve all form selections so user can adjust time/room/instructor easily
      showScheduleAlert(conflictBox, res);
      if (res.status === 409) {
        toast.warning('Scheduling conflict detected. See details above the form.');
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

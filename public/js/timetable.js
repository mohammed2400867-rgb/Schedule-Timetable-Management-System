/**
 * timetable.js — Weekly timetable grid (Sunday–Thursday, 7:00 AM–6:00 PM)
 * displaying multi-hour lectures across all hours they cover.
 */
let ttSchedules = [];

function toMinutes(hhmm) {
  const [h, m] = String(hhmm).split(':').map(Number);
  return h * 60 + m;
}

function buildHourlySlots() {
  const uniStart = window.__UNI_HOURS__?.start || '07:00';
  const uniEnd   = window.__UNI_HOURS__?.end   || '18:00';
  const startMin = toMinutes(uniStart);
  const endMin   = toMinutes(uniEnd);
  const slots    = [];

  for (let m = startMin; m < endMin; m += 60) {
    const slotEnd = Math.min(m + 60, endMin);
    const sh = String(Math.floor(m / 60)).padStart(2, '0');
    const sm = String(m % 60).padStart(2, '0');
    const eh = String(Math.floor(slotEnd / 60)).padStart(2, '0');
    const em = String(slotEnd % 60).padStart(2, '0');
    slots.push({
      startStr: `${sh}:${sm}`,
      endStr:   `${eh}:${em}`,
      startMin: m,
      endMin:   slotEnd,
    });
  }
  return slots;
}

document.addEventListener('DOMContentLoaded', async () => {
  await loadTimetableData();
  buildTimetable();
  setupPrintAndFilters();
});

async function loadTimetableData() {
  const facultyEl = document.getElementById('filter-faculty');
  const instEl    = document.getElementById('filter-instructor');
  const courseEl  = document.getElementById('filter-course');

  const [schedRes, facRes, instRes, courseRes] = await Promise.all([
    api.get('/api/schedules'),
    facultyEl ? api.get('/api/faculties')   : Promise.resolve({ ok: false }),
    instEl    ? api.get('/api/instructors') : Promise.resolve({ ok: false }),
    courseEl  ? api.get('/api/courses')     : Promise.resolve({ ok: false }),
  ]);

  ttSchedules = schedRes.ok ? (schedRes.items || []) : [];

  if (facultyEl && facRes.ok) {
    facultyEl.innerHTML = '<option value="">All Faculties</option>' +
      (facRes.items || []).map(f => `<option value="${escAttr(f.id)}">${escHtml(f.name)}</option>`).join('');
  }

  if (instEl && instRes.ok) {
    instEl.innerHTML = '<option value="">All Instructors</option>' +
      (instRes.items || []).map(i => `<option value="${escAttr(i.id)}">${escHtml(i.name)}</option>`).join('');
  }

  if (courseEl && courseRes.ok) {
    courseEl.innerHTML = '<option value="">All Courses</option>' +
      (courseRes.items || []).map(c => `<option value="${escAttr(c.id)}">${escHtml(c.code)} — ${escHtml(c.name)}</option>`).join('');
  }
}

function buildTimetable(filterFaculty = '', filterInstructor = '', filterCourse = '') {
  const gridEl  = document.getElementById('timetable-grid');
  const countEl = document.getElementById('sched-count');
  const slots   = buildHourlySlots();

  let filtered = ttSchedules;
  if (filterFaculty)    filtered = filtered.filter(s => s.facultyId === filterFaculty);
  if (filterInstructor) filtered = filtered.filter(s => s.instructorId === filterInstructor);
  if (filterCourse)     filtered = filtered.filter(s => s.courseId === filterCourse);

  if (countEl) countEl.textContent = filtered.length;
  if (!gridEl) return;

  let html = `
    <div class="timetable-wrapper">
      <table class="timetable" id="tt-table">
        <thead>
          <tr>
            <th style="min-width:115px;">⏰ Time</th>
            ${DAYS.map(d => `<th>${escHtml(d)}</th>`).join('')}
          </tr>
        </thead>
        <tbody>
  `;

  slots.forEach(slot => {
    html += `<tr>
      <td class="time-col">${escHtml(formatTime(slot.startStr))}<br><small style="opacity:.6">to</small><br>${escHtml(formatTime(slot.endStr))}</td>`;

    DAYS.forEach(day => {
      const matches = filtered.filter(s =>
        s.day === day && s.startMinutes < slot.endMin && s.endMinutes > slot.startMin
      );

      if (matches.length) {
        html += '<td>';
        matches.forEach(s => {
          html += `
            <div class="sched-cell">
              <div class="sched-subject">${escHtml(s.course || '—')}</div>
              <div style="font-size:0.68rem;color:var(--accent-1);margin-bottom:2px;">⏰ ${escHtml(s.startTime)} – ${escHtml(s.endTime)}</div>
              <div class="sched-faculty">👤 ${escHtml(s.instructor || '—')}</div>
              <div class="sched-room">📍 ${escHtml(s.room || '—')} · ${escHtml(s.building || '—')}</div>
              <div style="font-size:0.68rem;color:var(--text-muted);margin-top:2px;">🏛️ ${escHtml(s.faculty || '—')}</div>
            </div>`;
        });
        html += '</td>';
      } else {
        html += `<td><div class="timetable-empty">—</div></td>`;
      }
    });

    html += '</tr>';
  });

  html += '</tbody></table></div>';
  gridEl.innerHTML = html;
}

function setupPrintAndFilters() {
  const facultyEl = document.getElementById('filter-faculty');
  const instEl    = document.getElementById('filter-instructor');
  const courseEl  = document.getElementById('filter-course');
  const onChange  = () => buildTimetable(
    facultyEl?.value || '',
    instEl?.value || '',
    courseEl?.value || ''
  );

  facultyEl?.addEventListener('change', onChange);
  instEl?.addEventListener('change', onChange);
  courseEl?.addEventListener('change', onChange);
  document.getElementById('btn-print')?.addEventListener('click', () => window.print());
}

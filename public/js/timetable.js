/**
 * timetable.js — Weekly timetable grid builder backed by /api/times, /api/schedules, /api/faculty, /api/courses.
 */
let ttTimes = [];
let ttSchedules = [];

function toMinutes(hhmm) {
    const [h, m] = String(hhmm).split(':').map(Number);
    return h * 60 + m;
}

document.addEventListener('DOMContentLoaded', async () => {
    await loadTimetableData();
    buildTimetable();
    setupPrintAndFilters();
});

async function loadTimetableData() {
    const [timesRes, schedRes, facRes, courseRes] = await Promise.all([
        api.get('/api/times'),
        api.get('/api/schedules'),
        api.get('/api/faculty'),
        api.get('/api/courses'),
    ]);

    ttTimes = timesRes.ok ? (timesRes.items || []) : [];
    ttSchedules = schedRes.ok ? (schedRes.items || []) : [];

    const facultyEl = document.getElementById('filter-faculty');
    if (facultyEl && facRes.ok) {
        facultyEl.innerHTML = '<option value="">All Faculty</option>' +
            (facRes.items || []).map(f => `<option value="${escAttr(f.id)}">${escHtml(f.name)}</option>`).join('');
    }

    const courseEl = document.getElementById('filter-course');
    if (courseEl && courseRes.ok) {
        courseEl.innerHTML = '<option value="">All Courses</option>' +
            (courseRes.items || []).map(c => `<option value="${escAttr(c.id)}">${escHtml(c.code)} — ${escHtml(c.name)}</option>`).join('');
    }
}

function buildTimetable(filterFaculty = '', filterCourse = '') {
    const gridEl = document.getElementById('timetable-grid');
    const countEl = document.getElementById('sched-count');

    let filtered = ttSchedules;
    if (filterFaculty) filtered = filtered.filter(s => s.facultyId === filterFaculty);
    if (filterCourse) filtered = filtered.filter(s => s.courseId === filterCourse);

    if (countEl) countEl.textContent = filtered.length;
    if (!gridEl) return;

    if (!ttTimes.length) {
        gridEl.innerHTML = `<div class="empty-state"><div class="empty-icon">⏰</div><p>No time slots defined. Add time slots first.</p></div>`;
        return;
    }

    let html = `
    <div class="timetable-wrapper">
      <table class="timetable" id="tt-table">
        <thead>
          <tr>
            <th style="min-width:110px;">⏰ Time Slot</th>
            ${DAYS.map(d => `<th>${escHtml(d)}</th>`).join('')}
          </tr>
        </thead>
        <tbody>
  `;

    ttTimes.forEach(slot => {
        const slotStart = toMinutes(slot.startTime);
        const slotEnd = toMinutes(slot.endTime);

        html += `<tr>
      <td class="time-col">${escHtml(formatTime(slot.startTime))}<br><small style="opacity:.6">to</small><br>${escHtml(formatTime(slot.endTime))}</td>`;

        DAYS.forEach(day => {
            const matches = filtered.filter(s => {
                if (s.day !== day) return false;
                if (typeof s.startMinutes === 'number' && typeof s.endMinutes === 'number') {
                    return s.startMinutes < slotEnd && s.endMinutes > slotStart;
                }
                return s.startTimeId === slot.id;
            });

            if (matches.length) {
                html += '<td>';
                matches.forEach(s => {
                    html += `
            <div class="sched-cell">
              <div class="sched-subject">${escHtml(s.subject || '—')}</div>
              <div class="sched-faculty">👤 ${escHtml(s.faculty || '—')}</div>
              <div class="sched-room">📍 ${escHtml(s.room || '—')} · ${escHtml(s.building || '—')}</div>
              <div style="font-size:0.68rem;color:var(--text-muted);margin-top:2px;">📖 ${escHtml(s.course || '—')}</div>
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
    const courseEl = document.getElementById('filter-course');
    const onChange = () => buildTimetable(facultyEl?.value || '', courseEl?.value || '');

    facultyEl?.addEventListener('change', onChange);
    courseEl?.addEventListener('change', onChange);
    document.getElementById('btn-print')?.addEventListener('click', () => window.print());
}
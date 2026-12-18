/**
 * my-plan.js — Renders the student's locked weekly timetable grid & list with Print and Download PDF.
 */
document.addEventListener('DOMContentLoaded', async () => {
  const gridEl = document.getElementById('student-plan-grid');
  const listEl = document.getElementById('student-plan-list');
  if (!gridEl && !listEl) return;

  document.getElementById('btn-print-plan')?.addEventListener('click', () => window.print());

  const res = await api.get('/api/plans/my');
  if (!res.ok || !res.choice) return;

  const items = res.schedules || [];
  renderStudentGrid(gridEl, items);
  renderStudentList(listEl, items);
});

function renderStudentGrid(el, items) {
  if (!el) return;
  const slots = [];
  for (let m = 420; m < 1080; m += 60) {
    const sh = String(Math.floor(m / 60)).padStart(2, '0');
    const eh = String(Math.floor((m + 60) / 60)).padStart(2, '0');
    slots.push({ startStr: `${sh}:00`, endStr: `${eh}:00`, startMin: m, endMin: m + 60 });
  }

  el.innerHTML = `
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
                const matches = items.filter(s => s.day === day && s.startMinutes < slot.endMin && s.endMinutes > slot.startMin);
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

function renderStudentList(tbody, items) {
  if (!tbody) return;
  if (!items.length) {
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:1.25rem;">No lectures in your plan.</td></tr>';
    return;
  }
  const dayBadge = { Sunday: 'badge-blue', Monday: 'badge-teal', Tuesday: 'badge-purple', Wednesday: 'badge-green', Thursday: 'badge-amber' };
  tbody.innerHTML = items.map((s, i) => `
    <tr>
      <td><span class="badge badge-teal">#${i + 1}</span></td>
      <td><span class="badge ${dayBadge[s.day] || 'badge-teal'}">${escHtml(s.day)}</span></td>
      <td style="white-space:nowrap;">${escHtml(s.startTime)} – ${escHtml(s.endTime)}</td>
      <td><strong>${escHtml(s.course)}</strong>${s.isOverride ? ' <span class="badge badge-purple" style="font-size:.62rem;">Override</span>' : ''}</td>
      <td>${escHtml(s.instructor)}</td>
      <td><span class="badge badge-amber">🚪 ${escHtml(s.room)} (${escHtml(s.building)})</span></td>
    </tr>`).join('');
}

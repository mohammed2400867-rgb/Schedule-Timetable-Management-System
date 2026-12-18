/**
 * choose-plan.js — Student one-time semester plan selection with weekly grid preview.
 */
let availablePlans = [];

document.addEventListener('DOMContentLoaded', async () => {
  const res = await api.get('/api/plans/my');
  if (!res.ok) {
    toast.error(res.msg || 'Failed to load plans.');
    return;
  }

  if (res.choice) {
    window.location.href = appUrl('/student-home');
    return;
  }

  availablePlans = res.availablePlans || [];
  renderAvailablePlans();
});

function buildPreviewGrid(items) {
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
          ${slots.map(slot => {
            // Only render hours that have at least one lecture across all days to keep preview compact
            const anyInSlot = (items || []).some(s => s.startMinutes < slot.endMin && s.endMinutes > slot.startMin);
            if (!anyInSlot) return '';
            return `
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
              </tr>`;
          }).join('')}
        </tbody>
      </table>
    </div>`;
}

function renderAvailablePlans() {
  const container = document.getElementById('choose-plans-list');
  if (!container) return;

  if (!availablePlans.length) {
    container.innerHTML = `
      <div class="card empty-state">
        <div class="empty-icon">📦</div>
        <p>No published schedule plans are available for your faculty yet. Please check back later or contact administration.</p>
      </div>`;
    return;
  }

  container.innerHTML = availablePlans.map(p => `
    <div class="choose-plan-card">
      <div class="choose-head">
        <div>
          <h2 style="font-size:1.15rem;color:var(--text-primary);margin-bottom:.25rem;">📦 ${escHtml(p.name)}</h2>
          <div style="font-size:.84rem;color:var(--text-secondary);">${escHtml(p.description || 'Complete weekly schedule plan.')}</div>
          <div style="margin-top:.45rem;display:flex;gap:.4rem;flex-wrap:wrap;">
            <span class="badge badge-teal">📚 ${(p.items || []).length} lectures</span>
            <span class="badge badge-blue">🏛️ ${escHtml(p.facultyName)}</span>
          </div>
        </div>
        <button type="button" class="btn btn-primary btn-choose-plan" data-id="${escAttr(p.id)}" data-name="${escAttr(p.name)}">
          ✅ Select &amp; Lock This Plan
        </button>
      </div>
      ${buildPreviewGrid(p.items || [])}
    </div>
  `).join('');

  container.querySelectorAll('.btn-choose-plan').forEach(btn => {
    btn.addEventListener('click', async () => {
      const planId   = btn.dataset.id;
      const planName = btn.dataset.name;
      const ok = await confirmDialog(
        `Confirm selection of "${planName}"?\n\nOnce confirmed, your schedule is locked for the active semester and cannot be changed directly.`
      );
      if (!ok) return;

      btn.disabled = true;
      const res = await api.post('/api/plans/choose', { planId });
      if (!res.ok) {
        toast.error(res.msg || 'Unable to select plan.');
        btn.disabled = false;
        return;
      }
      toast.success(res.msg || 'Schedule plan confirmed!');
      window.location.href = appUrl('/student-home');
    });
  });
}

/**
 * messages.js — Admin & Instructor messaging page logic backed by /api/messages.
 */
let cachedMessages = [];
const expandedIds = new Set();

document.addEventListener('DOMContentLoaded', () => {
  loadMessages();

  const adminForm = document.getElementById('admin-msg-form');
  adminForm?.addEventListener('submit', async e => {
    e.preventDefault();
    const instructorId = document.getElementById('admin-msg-instructor').value;
    const subject      = document.getElementById('admin-msg-subject').value.trim();
    const body         = document.getElementById('admin-msg-body').value.trim();

    if (!instructorId || !subject || !body) {
      toast.error('Please select an instructor and fill in subject and message.');
      return;
    }

    const btn = document.getElementById('btn-admin-send');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Sending…';

    const res = await api.post('/api/messages', { instructorId, subject, body });

    btn.disabled = false;
    btn.innerHTML = orig;

    if (!res.ok) {
      toast.error(res.msg || 'Failed to send message.');
      return;
    }

    toast.success(res.msg || 'Message sent!');
    adminForm.reset();
    await loadMessages();
  });

  document.getElementById('messages-list')?.addEventListener('click', async e => {
    const readBtn = e.target.closest('.btn-mark-read');
    const head    = e.target.closest('.msg-head');
    const card    = e.target.closest('.msg-card');
    if (!card) return;
    const id = card.dataset.id;
    const msg = cachedMessages.find(m => m.id === id);
    if (!msg) return;

    if (readBtn) {
      await markMessageRead(msg.id);
      return;
    }

    if (head) {
      if (expandedIds.has(id)) {
        expandedIds.delete(id);
      } else {
        expandedIds.add(id);
        if (auth.isInstructor() && !msg.isRead) {
          await markMessageRead(msg.id);
          return;
        }
      }
      renderMessages();
    }
  });
});

async function loadMessages() {
  const res = await api.get('/api/messages');
  if (!res.ok) {
    toast.error(res.msg || 'Failed to load messages.');
    return;
  }
  cachedMessages = res.items || [];
  if (typeof res.unreadCount === 'number') {
    updateUnreadBadge(res.unreadCount);
    const cntEl = document.getElementById('msg-unread-count');
    if (cntEl) cntEl.textContent = res.unreadCount;
  }
  renderMessages();
}

async function markMessageRead(id) {
  const res = await api.patch(`/api/messages/${encodeURIComponent(id)}/read`);
  if (!res.ok) {
    toast.error(res.msg || 'Failed to mark message as read.');
    return;
  }
  const msg = cachedMessages.find(m => m.id === id);
  if (msg) msg.isRead = true;
  if (typeof res.unreadCount === 'number') {
    updateUnreadBadge(res.unreadCount);
    const cntEl = document.getElementById('msg-unread-count');
    if (cntEl) cntEl.textContent = res.unreadCount;
  }
  expandedIds.add(id);
  renderMessages();
}

function renderMessages() {
  const listEl  = document.getElementById('messages-list');
  const emptyEl = document.getElementById('messages-empty');
  const totalEl = document.getElementById('msg-total-count');
  const isAdmin = auth.isAdmin();

  if (totalEl) totalEl.textContent = cachedMessages.length;

  if (!cachedMessages.length) {
    if (listEl) listEl.innerHTML = '';
    emptyEl?.classList.remove('hidden');
    return;
  }
  emptyEl?.classList.add('hidden');

  listEl.innerHTML = cachedMessages.map(m => {
    const isUnread = !isAdmin && !m.isRead;
    const isOpen   = expandedIds.has(m.id) || isUnread || isAdmin;
    const statusBadge = isAdmin
      ? `<span class="badge ${m.isRead ? 'badge-green' : 'badge-amber'}">${m.isRead ? 'Read' : 'Unread'}</span>`
      : `<span class="badge ${m.isRead ? 'badge-green' : 'badge-teal'}">${m.isRead ? 'Read' : 'New'}</span>`;

    const lectureHtml = m.schedule ? `
      <div class="msg-lecture-box">
        <strong>📅 Linked Lecture Details</strong><br>
        Course: ${escHtml(m.schedule.course)} (${escHtml(m.schedule.faculty)})<br>
        Day &amp; Time: ${escHtml(m.schedule.day)}, ${escHtml(m.schedule.startTime)} – ${escHtml(m.schedule.endTime)}<br>
        Location: ${escHtml(m.schedule.room)} (${escHtml(m.schedule.building)})
      </div>` : '';

    return `
      <div class="msg-card ${isUnread ? 'unread' : ''}" data-id="${escAttr(m.id)}">
        <div class="msg-head">
          <div>
            <div class="msg-subject">${escHtml(m.subject)}</div>
            <div class="msg-meta">
              ${isAdmin ? `To: <strong>${escHtml(m.receiverName || 'Instructor')}</strong>` : `From: <strong>${escHtml(m.senderName || 'Administrator')}</strong>`}
              &bull; ${escHtml(m.createdAt || '')}
            </div>
          </div>
          <div class="flex gap-1 flex-center">
            ${statusBadge}
            ${isUnread ? `<button type="button" class="btn btn-primary btn-sm btn-mark-read">✓ Mark as Read</button>` : ''}
          </div>
        </div>
        ${isOpen ? `
          <div class="msg-body">${escHtml(m.body)}</div>
          ${lectureHtml}
        ` : ''}
      </div>`;
  }).join('');
}

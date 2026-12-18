/**
 * messages.js — Threaded messaging UI for Admin, Instructor, and Student backed by /api/messages.
 */
let cachedThreads = [];
const expandedThreads = new Set();

document.addEventListener('DOMContentLoaded', () => {
  loadMessages();

  const bodyEl = document.getElementById('msg-compose-body');
  const cntEl  = document.getElementById('msg-char-count');
  bodyEl?.addEventListener('input', () => {
    if (cntEl) cntEl.textContent = bodyEl.value.length;
  });

  document.getElementById('compose-msg-form')?.addEventListener('submit', handleComposeSubmit);
  document.getElementById('messages-list')?.addEventListener('click', handleThreadsClick);
  document.getElementById('messages-list')?.addEventListener('submit', handleReplySubmit);
});

async function loadMessages() {
  const res = await api.get('/api/messages');
  if (!res.ok) {
    toast.error(res.msg || 'Failed to load messages.');
    return;
  }

  cachedThreads = res.items || [];
  populateRecipients(res.recipients || []);

  if (typeof res.unreadCount === 'number') {
    updateUnreadBadge(res.unreadCount);
    const uc = document.getElementById('msg-unread-count');
    if (uc) uc.textContent = res.unreadCount;
  }
  renderThreads();
}

function populateRecipients(list) {
  const sel = document.getElementById('msg-recipient');
  if (!sel) return;
  const prev = sel.value;
  if (!list.length) {
    sel.innerHTML = '<option value="">— No permitted recipients available —</option>';
    return;
  }
  sel.innerHTML = '<option value="">— Select Recipient —</option>' +
    list.map(r => {
      const extra = [r.role, r.facultyName, r.studentId].filter(Boolean).join(' · ');
      return `<option value="${escAttr(r.id)}">${escHtml(r.name)} (${escHtml(extra)})</option>`;
    }).join('');
  if (prev) sel.value = prev;
}

async function handleComposeSubmit(e) {
  e.preventDefault();
  const receiverId = document.getElementById('msg-recipient').value;
  const subject    = document.getElementById('msg-compose-subject').value.trim();
  const body       = document.getElementById('msg-compose-body').value.trim();

  if (!receiverId || !subject || !body) {
    toast.error('Please choose a recipient and fill in subject and message.');
    return;
  }

  const btn = document.getElementById('btn-compose-send');
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Sending…';

  const res = await api.post('/api/messages', { receiverId, subject, body });
  btn.disabled = false;
  btn.innerHTML = orig;

  if (!res.ok) {
    toast.error(res.msg || 'Failed to send message.');
    return;
  }

  toast.success(res.msg || 'Message sent!');
  e.target.reset();
  const cntEl = document.getElementById('msg-char-count');
  if (cntEl) cntEl.textContent = '0';
  if (res.item?.id) expandedThreads.add(res.item.id);
  await loadMessages();
}

async function handleThreadsClick(e) {
  const readBtn = e.target.closest('.btn-mark-read');
  const head    = e.target.closest('.msg-head');
  const card    = e.target.closest('.msg-card');
  if (!card) return;

  const id = card.dataset.id;
  const thread = cachedThreads.find(t => t.id === id);
  if (!thread) return;

  if (readBtn) {
    await markThreadRead(thread.id);
    return;
  }

  if (head) {
    if (expandedThreads.has(id)) {
      expandedThreads.delete(id);
    } else {
      expandedThreads.add(id);
      if (thread.threadUnread > 0) {
        await markThreadRead(thread.id);
        return;
      }
    }
    renderThreads();
  }
}

async function handleReplySubmit(e) {
  const form = e.target.closest('.reply-form');
  if (!form) return;
  e.preventDefault();

  const parentId = form.dataset.parentId;
  const ta       = form.querySelector('textarea');
  const body     = (ta?.value || '').trim();
  if (!body) {
    toast.error('Please write a reply.');
    return;
  }

  const btn = form.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;
  const res = await api.post('/api/messages', { parentId, body });
  if (btn) btn.disabled = false;

  if (!res.ok) {
    toast.error(res.msg || 'Failed to send reply.');
    return;
  }

  toast.success(res.msg || 'Reply sent!');
  expandedThreads.add(parentId);
  await loadMessages();
}

async function markThreadRead(id) {
  const res = await api.patch(`/api/messages/${encodeURIComponent(id)}/read`);
  if (!res.ok) return;
  const t = cachedThreads.find(x => x.id === id);
  if (t) t.threadUnread = 0;
  if (typeof res.unreadCount === 'number') {
    updateUnreadBadge(res.unreadCount);
    const uc = document.getElementById('msg-unread-count');
    if (uc) uc.textContent = res.unreadCount;
  }
  expandedThreads.add(id);
  renderThreads();
}

function renderThreads() {
  const listEl  = document.getElementById('messages-list');
  const emptyEl = document.getElementById('messages-empty');
  const totalEl = document.getElementById('msg-total-count');
  const myId    = auth.current()?.id || '';

  if (totalEl) totalEl.textContent = cachedThreads.length;

  if (!cachedThreads.length) {
    if (listEl) listEl.innerHTML = '';
    emptyEl?.classList.remove('hidden');
    return;
  }
  emptyEl?.classList.add('hidden');

  listEl.innerHTML = cachedThreads.map(t => {
    const isUnread = (t.threadUnread || 0) > 0;
    const isOpen   = expandedThreads.has(t.id) || isUnread;
    const isSentByMe = t.senderId === myId;
    const otherName = isSentByMe ? t.receiverName : t.senderName;
    const otherRole = isSentByMe ? t.receiverRole : t.senderRole;
    const allMsgs = [t, ...(t.replies || [])];

    const lectureHtml = t.schedule ? `
      <div class="msg-lecture-box">
        <strong>📅 Linked Lecture:</strong>
        ${escHtml(t.schedule.course)} &bull; ${escHtml(t.schedule.day)} ${escHtml(t.schedule.startTime)}–${escHtml(t.schedule.endTime)} &bull; ${escHtml(t.schedule.room)} (${escHtml(t.schedule.building)})
      </div>` : '';

    const bubblesHtml = allMsgs.map(m => {
      const mine = m.senderId === myId;
      return `
        <div class="bubble ${mine ? 'mine' : ''}">
          <div class="bubble-meta">
            <strong>${mine ? 'You' : escHtml(m.senderName)} ${m.senderRole ? `(${escHtml(m.senderRole)})` : ''}</strong>
            <span>${escHtml(m.createdAt || '')}</span>
          </div>
          <div>${escHtml(m.body)}</div>
        </div>`;
    }).join('');

    const replyHtml = t.canReply
      ? `<form class="reply-form" data-parent-id="${escAttr(t.id)}">
           <textarea class="form-control" rows="2" maxlength="2000" placeholder="Write a reply in this conversation…" required></textarea>
           <button type="submit" class="btn btn-primary btn-sm">↩️ Reply</button>
         </form>`
      : `<div style="margin-top:.65rem;font-size:.74rem;color:var(--text-muted);">
           ℹ️ Read-only notification. Use Change Requests for administrative requests.
         </div>`;

    return `
      <div class="msg-card ${isUnread ? 'unread' : ''}" data-id="${escAttr(t.id)}">
        <div class="msg-head">
          <div>
            <div class="msg-subject">${escHtml(t.subject)}</div>
            <div class="msg-meta">
              With <strong>${escHtml(otherName || 'User')}</strong>
              ${otherRole ? `<span class="badge badge-purple" style="font-size:.62rem;padding:1px 6px;">${escHtml(otherRole)}</span>` : ''}
              &bull; ${allMsgs.length} message${allMsgs.length !== 1 ? 's' : ''}
              &bull; ${escHtml(t.lastActivity || t.createdAt || '')}
            </div>
          </div>
          <div class="flex gap-1 flex-center">
            ${isUnread
              ? `<span class="badge badge-teal">${t.threadUnread} Unread</span>
                 <button type="button" class="btn btn-primary btn-sm btn-mark-read">✓ Mark Read</button>`
              : '<span class="badge badge-green">Read</span>'}
          </div>
        </div>
        ${isOpen ? `
          ${lectureHtml}
          <div class="thread-messages">${bubblesHtml}</div>
          ${replyHtml}
        ` : ''}
      </div>`;
  }).join('');
}

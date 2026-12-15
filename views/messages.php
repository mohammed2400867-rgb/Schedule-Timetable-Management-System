<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Messages between Administrators and Instructors." />
  <style>
    .msg-list { display: flex; flex-direction: column; gap: .9rem; }
    .msg-card {
      background: rgba(255,255,255,.03);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 1.15rem 1.25rem;
      transition: all var(--transition);
    }
    .msg-card.unread {
      border-color: var(--accent-1);
      background: rgba(0,212,255,.06);
      box-shadow: 0 0 20px rgba(0,212,255,.08);
    }
    .msg-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 1rem;
      flex-wrap: wrap;
      cursor: pointer;
    }
    .msg-subject { font-size: .98rem; font-weight: 700; color: var(--text-primary); }
    .msg-meta { font-size: .76rem; color: var(--text-muted); margin-top: .2rem; }
    .msg-body {
      margin-top: .9rem;
      padding-top: .9rem;
      border-top: 1px solid var(--border);
      font-size: .88rem;
      color: var(--text-secondary);
      white-space: pre-wrap;
      line-height: 1.65;
    }
    .msg-lecture-box {
      margin-top: .85rem;
      padding: .75rem 1rem;
      border-radius: var(--radius-sm);
      background: rgba(124,58,237,.08);
      border: 1px solid rgba(124,58,237,.28);
      font-size: .8rem;
      color: var(--text-secondary);
      line-height: 1.65;
    }
    .msg-lecture-box strong { color: #c4b5fd; }
  </style>
</head>
<body>
<?php $isAdmin = $user && $user['role'] === ROLES['ADMIN']; ?>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">✉️ Messages</h1>
        <p class="page-subtitle">
          <?php if ($isAdmin): ?>
            Send schedule change requests and notices to instructors.
          <?php else: ?>
            Messages from Administration. Unread: <strong id="msg-unread-count"><?= (int) ($unreadMessageCount ?? 0) ?></strong>.
          <?php endif; ?>
        </p>
      </div>
      <div class="page-header-actions">
        <a href="<?= e(url($isAdmin ? '/schedule-list' : '/my-schedule')) ?>" class="btn btn-secondary">
          ← <?= $isAdmin ? 'Schedule List' : 'My Schedule' ?>
        </a>
      </div>
    </div>

    <?php if ($isAdmin): ?>
      <div class="grid-2">
        <div class="card">
          <div class="card-title">📤 Send Message to Instructor</div>
          <div class="card-subtitle">Ask an instructor to adjust a lecture time, day, or room.</div>
          <form id="admin-msg-form" novalidate>
            <div class="form-group">
              <label class="form-label" for="admin-msg-instructor">Instructor</label>
              <select id="admin-msg-instructor" class="form-control" required>
                <option value="">— Select Instructor —</option>
                <?php foreach (($instructors ?? []) as $inst): ?>
                  <option value="<?= e($inst['id']) ?>"><?= e($inst['name']) ?> (<?= e($inst['designation']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="admin-msg-subject">Subject</label>
              <input id="admin-msg-subject" type="text" class="form-control" placeholder="e.g. Schedule Adjustment Request" required />
            </div>
            <div class="form-group">
              <label class="form-label" for="admin-msg-body">Message</label>
              <textarea id="admin-msg-body" class="form-control" rows="4" placeholder="Write your message…" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block" id="btn-admin-send">📤 Send Message</button>
          </form>
        </div>

        <div class="card">
          <div class="card-title">📬 Sent Messages (<span id="msg-total-count">0</span>)</div>
          <div class="card-subtitle">Messages you have sent to instructors.</div>
          <div id="messages-list" class="msg-list"></div>
          <div id="messages-empty" class="empty-state hidden">
            <div class="empty-icon">✉️</div>
            <p>No messages sent yet.</p>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="card">
        <div class="card-title">📥 Inbox (<span id="msg-total-count">0</span>)</div>
        <div class="card-subtitle">Click a message to open it and mark it as read.</div>
        <div id="messages-list" class="msg-list"></div>
        <div id="messages-empty" class="empty-state hidden">
          <div class="empty-icon">✉️</div>
          <p>No messages in your inbox yet.</p>
        </div>
      </div>
    <?php endif; ?>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/messages.js')) ?>"></script>
</body>
</html>

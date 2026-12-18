<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Role-scoped threaded messaging inside SchedMS." />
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
      display: flex; align-items: flex-start; justify-content: space-between;
      gap: 1rem; flex-wrap: wrap; cursor: pointer;
    }
    .msg-subject { font-size: .98rem; font-weight: 700; color: var(--text-primary); }
    .msg-meta { font-size: .76rem; color: var(--text-muted); margin-top: .2rem; }
    .thread-messages {
      margin-top: .85rem; padding-top: .85rem; border-top: 1px solid var(--border);
      display: flex; flex-direction: column; gap: .65rem;
    }
    .bubble {
      padding: .75rem .95rem; border-radius: var(--radius-sm);
      border: 1px solid var(--border); background: rgba(255,255,255,.025);
      font-size: .85rem; color: var(--text-secondary); line-height: 1.55; white-space: pre-wrap;
    }
    .bubble.mine {
      background: rgba(0,212,255,.07); border-color: rgba(0,212,255,.25);
    }
    .bubble-meta {
      font-size: .71rem; color: var(--text-muted); margin-bottom: .3rem;
      display: flex; justify-content: space-between; gap: .5rem; flex-wrap: wrap;
    }
    .msg-lecture-box {
      margin-top: .65rem; padding: .7rem .95rem; border-radius: var(--radius-sm);
      background: rgba(124,58,237,.08); border: 1px solid rgba(124,58,237,.28);
      font-size: .78rem; color: var(--text-secondary); line-height: 1.6;
    }
    .msg-lecture-box strong { color: #c4b5fd; }
    .reply-form {
      margin-top: .75rem; display: flex; gap: .5rem; align-items: flex-end; flex-wrap: wrap;
    }
    .reply-form textarea { flex: 1 1 220px; min-height: 44px; resize: vertical; }
    .char-hint { font-size: .7rem; color: var(--text-muted); text-align: right; margin-top: .25rem; }
  </style>
</head>
<body>
<?php
  $role         = $user['role'] ?? ROLES['STUDENT'];
  $isAdmin      = $role === ROLES['ADMIN'];
  $isInstructor = $role === ROLES['INSTRUCTOR'];
  $isStudent    = $role === ROLES['STUDENT'];
?>
<div class="app-layout">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">✉️ Messages</h1>
        <p class="page-subtitle">
          <?php if ($isAdmin): ?>
            Message any instructor or student and reply inside conversation threads.
          <?php elseif ($isInstructor): ?>
            Message administration or students in your faculty. Unread: <strong id="msg-unread-count"><?= (int) ($unreadMessageCount ?? 0) ?></strong>.
          <?php else: ?>
            Message instructors in your faculty. Unread: <strong id="msg-unread-count"><?= (int) ($unreadMessageCount ?? 0) ?></strong>.
          <?php endif; ?>
        </p>
      </div>
      <div class="page-header-actions">
        <?php if ($isStudent): ?>
          <a href="<?= e(url('/student-requests')) ?>" class="btn btn-secondary">🔁 Change Requests (Admin)</a>
        <?php endif; ?>
        <a href="<?= e(url($isAdmin ? '/schedule-list' : ($isInstructor ? '/my-schedule' : '/student-home'))) ?>" class="btn btn-secondary">
          ← Back
        </a>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-title">📤 New Message</div>
        <div class="card-subtitle">
          <?php if ($isAdmin): ?>
            Choose any active instructor or student.
          <?php elseif ($isInstructor): ?>
            Available recipients: Administrators and students of your faculty only.
          <?php else: ?>
            Available recipients: Instructors of your faculty only. To reach an administrator, submit a <a href="<?= e(url('/student-requests')) ?>">Change Request</a>.
          <?php endif; ?>
        </div>

        <form id="compose-msg-form" novalidate>
          <div class="form-group">
            <label class="form-label" for="msg-recipient">Recipient</label>
            <select id="msg-recipient" class="form-control" required>
              <option value="">— Loading allowed recipients… —</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="msg-compose-subject">Subject</label>
            <input id="msg-compose-subject" type="text" class="form-control" maxlength="150" placeholder="Enter message subject (max 150 chars)" required />
          </div>
          <div class="form-group">
            <label class="form-label" for="msg-compose-body">Message</label>
            <textarea id="msg-compose-body" class="form-control" rows="4" maxlength="2000" placeholder="Write your message (max 2000 chars)…" required></textarea>
            <div class="char-hint"><span id="msg-char-count">0</span> / 2000</div>
          </div>
          <button type="submit" class="btn btn-primary btn-block" id="btn-compose-send">📤 Send Message</button>
        </form>
      </div>

      <div class="card">
        <div class="card-title">💬 Conversations (<span id="msg-total-count">0</span>)</div>
        <div class="card-subtitle">Click a conversation to view replies and mark unread messages as read.</div>
        <div id="messages-list" class="msg-list"></div>
        <div id="messages-empty" class="empty-state hidden">
          <div class="empty-icon">✉️</div>
          <p>No conversations yet.</p>
        </div>
      </div>
    </div>

  </main>
</div>

<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(assetUrl('/public/js/messages.js')) ?>"></script>
</body>
</html>

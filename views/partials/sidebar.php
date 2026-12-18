<?php
  $role = $user['role'] ?? ROLES['ADMIN'];
  $meta = ROLE_META[$role] ?? ROLE_META['Admin'];
  $unreadBadge = (int) ($unreadMessageCount ?? 0);
  $allNav = [
    ['icon' => '🏠', 'label' => 'Dashboard',     'href' => url('/home'),          'key' => 'home',          'section' => 'Main'],
    ['icon' => '🗓️', 'label' => 'Semesters',     'href' => url('/semesters'),     'key' => 'semesters',     'section' => 'Manage'],
    ['icon' => '📦', 'label' => 'Schedule Plans','href' => url('/plans'),         'key' => 'plans'],
    ['icon' => '📝', 'label' => 'Requests',         'href' => url('/requests'),               'key' => 'requests'],
    ['icon' => '🎓', 'label' => 'Student Requests', 'href' => url('/admin-student-requests'), 'key' => 'admin-student-requests'],
    ['icon' => '👥', 'label' => 'Users',         'href' => url('/users'),         'key' => 'users'],
    ['icon' => '🏛️', 'label' => 'Faculties',     'href' => url('/faculties'),     'key' => 'faculties'],
    ['icon' => '📚', 'label' => 'Courses',       'href' => url('/courses'),       'key' => 'courses'],
    ['icon' => '👤', 'label' => 'Instructors',   'href' => url('/instructors'),   'key' => 'instructors'],
    ['icon' => '🚪', 'label' => 'Rooms',         'href' => url('/rooms'),         'key' => 'rooms'],
    ['icon' => '🏢', 'label' => 'Buildings',     'href' => url('/buildings'),     'key' => 'buildings'],
    ['icon' => '🎓', 'label' => 'My Schedule',   'href' => url('/student-home'),  'key' => 'student-home',  'section' => 'Student'],
    ['icon' => '🔁', 'label' => 'Change Requests','href' => url('/student-requests'), 'key' => 'student-requests'],
    ['icon' => '📋', 'label' => 'My Schedule',   'href' => url('/my-schedule'),   'key' => 'my-schedule',   'section' => 'Schedule'],
    ['icon' => '📝', 'label' => 'My Requests',   'href' => url('/instructor-requests'), 'key' => 'instructor-requests'],
    ['icon' => '📋', 'label' => 'Schedule List', 'href' => url('/schedule-list'), 'key' => 'schedule-list', 'section' => 'View'],
    ['icon' => '📅', 'label' => 'Timetable',     'href' => url('/timetable'),     'key' => 'timetable'],
    ['icon' => '✉️', 'label' => 'Messages',      'href' => url('/messages'),      'key' => 'messages',      'section' => 'Communication'],
    ['icon' => '📜', 'label' => 'Audit Log',     'href' => url('/audit-log'),     'key' => 'audit-log',     'section' => 'Security'],
  ];
  $navItems = array_filter($allNav, fn($i) => in_array($i['key'], $meta['navKeys'], true));
  $roleColors = [
    'Admin'      => ['bg' => 'rgba(0,212,255,0.12)',  'color' => 'var(--accent-1)'],
    'Instructor' => ['bg' => 'rgba(124,58,237,0.12)', 'color' => '#a78bfa'],
    'Student'    => ['bg' => 'rgba(16,185,129,0.12)', 'color' => 'var(--success)'],
  ];
  $badgeStyle = $roleColors[$role] ?? $roleColors['Admin'];
  $displayName = $user['name'] ?? ($user['username'] ?? 'User');
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">📅</div>
    <div class="logo-title">SchedMS</div>
    <div class="logo-subtitle">Timetable System</div>
    <?php if (!empty($activeSemester)): ?>
      <div style="margin-top:.55rem;">
        <span class="badge badge-teal" style="font-size:.66rem;">🗓️ <?= e($activeSemester['name']) ?></span>
      </div>
    <?php endif; ?>
  </div>
  <nav class="sidebar-nav">
    <?php $lastSec = null; ?>
    <?php foreach ($navItems as $item): ?>
      <?php if (!empty($item['section']) && $item['section'] !== $lastSec): $lastSec = $item['section']; ?>
        <div class="nav-section-label"><?= e($item['section']) ?></div>
      <?php endif; ?>
      <a href="<?= e($item['href']) ?>" class="nav-item <?= ($activePage ?? '') === $item['key'] ? 'active' : '' ?>" id="nav-<?= e($item['key']) ?>">
        <span class="nav-icon"><?= $item['icon'] ?></span>
        <span style="flex:1;"><?= e($item['label']) ?></span>
        <?php if ($item['key'] === 'messages' && $role === ROLES['INSTRUCTOR']): ?>
          <span id="unread-msg-badge"
                class="<?= $unreadBadge > 0 ? '' : 'hidden' ?>"
                style="background:var(--danger);color:#fff;font-size:.68rem;font-weight:700;padding:1px 7px;border-radius:99px;min-width:20px;text-align:center;">
            <?= $unreadBadge ?>
          </span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="user-avatar" style="background:<?= e($badgeStyle['bg']) ?>"><?= $meta['emoji'] ?></div>
      <div class="user-info">
        <div class="user-name"><?= e($displayName) ?></div>
        <div class="user-role">
          <span style="display:inline-block;padding:1px 7px;border-radius:99px;background:<?= e($badgeStyle['bg']) ?>;color:<?= e($badgeStyle['color']) ?>;font-size:.68rem;font-weight:700;"><?= e($role) ?></span>
          <?php if (!empty($user['studentId'])): ?>
            <span style="display:inline-block;margin-left:4px;font-size:.66rem;color:var(--text-secondary);font-weight:600;"><?= e($user['studentId']) ?></span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <button type="button" class="btn btn-secondary btn-sm btn-block" id="btn-logout">🚪 Logout</button>
  </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle menu">☰</button>

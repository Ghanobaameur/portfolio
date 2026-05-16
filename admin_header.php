<?php
// admin_sidebar.php — Shared admin sidebar
// Requires $unreadCount to already be set, or defaults to 0
if (!isset($unreadCount)) {
    $unreadCount = function_exists('getUnreadCount') ? getUnreadCount() : 0;
}
$currentPage = basename($_SERVER['PHP_SELF']);
function isActive(string $page, string $current): string {
    return $current === $page ? ' active' : '';
}
?>
<aside class="admin-sidebar" id="adminSidebar">
  <div class="sidebar-brand">
    <div>
      <div class="sidebar-brand-name">G·B</div>
      <div class="sidebar-brand-sub">Portfolio Admin</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="sidebar-nav-label">Main</div>
    <a href="dashboard.php" class="<?= isActive('dashboard.php', $currentPage) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
        <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
      </svg>
      Dashboard
    </a>

    <div class="sidebar-nav-label">Content</div>
    <a href="projects.php" class="<?= isActive('projects.php', $currentPage) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>
      </svg>
      Projects
    </a>
    <a href="add-project.php" class="<?= isActive('add-project.php', $currentPage) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>
      </svg>
      Add Project
    </a>
    <a href="categories.php" class="<?= isActive('categories.php', $currentPage) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
        <line x1="7" y1="7" x2="7.01" y2="7"/>
      </svg>
      Categories
    </a>

    <div class="sidebar-nav-label">Inbox</div>
    <a href="messages.php" class="<?= isActive('messages.php', $currentPage) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
        <polyline points="22,6 12,13 2,6"/>
      </svg>
      Messages
      <?php if ($unreadCount > 0): ?>
      <span class="sidebar-badge"><?= (int)$unreadCount ?></span>
      <?php endif; ?>
    </a>

    <div class="sidebar-nav-label">Settings</div>
    <a href="profile.php" class="<?= isActive('profile.php', $currentPage) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
        <circle cx="12" cy="7" r="4"/>
      </svg>
      Profile & Settings
    </a>
    <a href="change-password.php" class="<?= isActive('change-password.php', $currentPage) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
      </svg>
      Change Password
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="../index.php" target="_blank">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16">
        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3"/>
      </svg>
      View Site
    </a>
    <a href="logout.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>
      </svg>
      Log Out
    </a>
  </div>
</aside>

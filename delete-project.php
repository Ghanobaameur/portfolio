<?php
declare(strict_types=1);
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../config.php';

$pageTitle   = 'Dashboard';
$unreadCount = getUnreadCount();
$projects    = getProjects();
$messages    = getMessages();

$latestProjects = array_slice($projects, 0, 5);
$latestMessages = array_slice($messages, 0, 5);
$catCount       = count(getCategories());
$msgCount       = getMessagesCount();
$stats          = getProjectStats();

// Projects with expired warranty (handle missing columns gracefully)
$expiredWarranty = array_filter($projects, function($p) {
    $dateField = !empty($p['contract_date'] ?? '') ? $p['contract_date'] : $p['created_at'];
    return (int)(new DateTime())->diff(new DateTime($dateField ?? 'now'))->days > 90;
});
$lastMessage    = $messages[0] ?? null;
$settings       = getSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title><?= htmlspecialchars($pageTitle) ?> — Admin</title>
  <?php include __DIR__ . '/admin_styles.php'; ?>
</head>
<body>
<div class="admin-wrapper">
  <?php include __DIR__ . '/admin_sidebar.php'; ?>
  <main class="admin-main">
    <?php include __DIR__ . '/admin_header.php'; ?>
    <div class="admin-content">

      <!-- Warranty Alert -->
      <?php if (!empty($expiredWarranty)): ?>
      <div class="alert alert-warning" style="margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div style="display:flex;align-items:center;gap:10px;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
            <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
          </svg>
          <span>
            <strong><?= count($expiredWarranty) ?> project<?= count($expiredWarranty) > 1 ? 's' : '' ?></strong>
            with expired warranty:
            <?= implode(', ', array_map(fn($p) => '<strong>' . htmlspecialchars($p['title']) . '</strong>', array_slice($expiredWarranty, 0, 3))) ?>
            <?php if (count($expiredWarranty) > 3): ?>+ <?= count($expiredWarranty) - 3 ?> more<?php endif; ?>
          </span>
        </div>
        <a href="projects.php" class="btn btn-ghost btn-sm">View All</a>
      </div>
      <?php endif; ?>

      <!-- Stats Grid -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-card-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>
            </svg>
          </div>
          <div>
            <div class="stat-card-value"><?= $stats['total'] ?></div>
            <div class="stat-card-label">Projects</div>
            <div style="font-size:.68rem;color:var(--admin-muted);margin-top:3px;">
              <?= $stats['visible'] ?> visible · <?= $stats['hidden'] ?> hidden
            </div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
              <line x1="7" y1="7" x2="7.01" y2="7"/>
            </svg>
          </div>
          <div>
            <div class="stat-card-value"><?= $catCount ?></div>
            <div class="stat-card-label">Categories</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
              <polyline points="22,6 12,13 2,6"/>
            </svg>
          </div>
          <div>
            <div class="stat-card-value"><?= $msgCount ?></div>
            <div class="stat-card-label">Messages</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(248,81,73,.1);color:var(--admin-danger);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
          </div>
          <div>
            <div class="stat-card-value" style="color:var(--admin-danger)"><?= $unreadCount ?></div>
            <div class="stat-card-label">Unread Messages</div>
            <?php if ($latestMessages): ?>
            <div style="font-size:.68rem;color:var(--admin-muted);margin-top:4px;">
              Last: <?= htmlspecialchars(date('M j', strtotime($latestMessages[0]['created_at']))) ?>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Info bar -->
      <?php if ($lastMessage): ?>
      <div class="alert alert-info" style="margin-bottom:20px;font-size:.82rem;">
        📬 Last message from <strong><?= htmlspecialchars($lastMessage['name']) ?></strong>
        — <?= htmlspecialchars(date('M j, Y H:i', strtotime($lastMessage['created_at']))) ?>
        <?php if (!$lastMessage['is_read']): ?>
        <span class="badge badge-unread" style="margin-left:8px;">Unread</span>
        <?php endif; ?>
        <a href="messages.php?view=<?= $lastMessage['id'] ?>" style="margin-left:8px;">View →</a>
      </div>
      <?php endif; ?>

      <!-- Quick Actions -->
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px;">
        <a href="add-project.php"     class="btn btn-primary btn-sm">+ Add Project</a>
        <a href="categories.php"      class="btn btn-ghost btn-sm">Manage Categories</a>
        <a href="messages.php"        class="btn btn-ghost btn-sm">
          View Messages <?php if($unreadCount): ?><span class="sidebar-badge"><?= $unreadCount ?></span><?php endif; ?>
        </a>
        <a href="profile.php"         class="btn btn-ghost btn-sm">Settings</a>
        <a href="../portfolio-pdf.php" target="_blank" class="btn btn-ghost btn-sm">
          📄 Portfolio PDF
        </a>
        <a href="../index.php" target="_blank" class="btn btn-ghost btn-sm">↗ View Site</a>
      </div>

      <!-- Two-column section -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">

        <!-- Latest Projects -->
        <div class="card">
          <div class="card-header">
            <span class="card-title">Latest Projects</span>
            <a href="projects.php" class="btn btn-ghost btn-sm">View All</a>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Title</th>
                  <th>Year</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($latestProjects as $p): ?>
                <tr>
                  <td><?= htmlspecialchars($p['title']) ?></td>
                  <td><?= htmlspecialchars((string)$p['project_year']) ?></td>
                  <td class="actions">
                    <a href="edit-project.php?id=<?= $p['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$latestProjects): ?>
                <tr><td colspan="3" style="text-align:center;color:var(--admin-muted);">No projects yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Latest Messages -->
        <div class="card">
          <div class="card-header">
            <span class="card-title">Latest Messages</span>
            <a href="messages.php" class="btn btn-ghost btn-sm">View All</a>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>From</th>
                  <th>Subject</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($latestMessages as $m): ?>
                <tr class="<?= !$m['is_read'] ? 'unread' : '' ?>">
                  <td><?= htmlspecialchars($m['name']) ?></td>
                  <td><?= htmlspecialchars(mb_substr($m['subject'] ?: '(no subject)', 0, 28)) ?></td>
                  <td>
                    <span class="badge <?= $m['is_read'] ? 'badge-read' : 'badge-unread' ?>">
                      <?= $m['is_read'] ? 'Read' : 'Unread' ?>
                    </span>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$latestMessages): ?>
                <tr><td colspan="3" style="text-align:center;color:var(--admin-muted);">No messages yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div><!-- /admin-content -->
  </main>
</div>
</body>
</html>

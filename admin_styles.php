<?php
declare(strict_types=1);
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../config.php';

$pageTitle   = 'Messages';
$unreadCount = getUnreadCount();
$success     = '';
$errors      = [];

// ── Handle POST actions ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'reply') {
        $msgId = (int)($_POST['message_id'] ?? 0);
        $reply = sanitize(trim($_POST['reply'] ?? ''));
        if ($msgId > 0 && $reply !== '') {
            saveReply($msgId, $reply);
            $success = 'Reply saved successfully.';
        } else {
            $errors[] = 'Reply cannot be empty.';
        }
    }

    if ($action === 'delete') {
        $msgId = (int)($_POST['message_id'] ?? 0);
        if ($msgId > 0) {
            deleteMessage($msgId);
            header('Location: messages.php?flash=deleted');
            exit;
        }
    }

    if ($action === 'mark_read') {
        $msgId = (int)($_POST['message_id'] ?? 0);
        if ($msgId > 0) markAsRead($msgId);
        header('Location: messages.php');
        exit;
    }
}

$flash = $_GET['flash'] ?? '';

// ── View single message ─────────────────────────────────────
$viewId  = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$viewMsg = null;
if ($viewId > 0) {
    $viewMsg = getMessageById($viewId);
    if ($viewMsg && !$viewMsg['is_read']) {
        markAsRead($viewId);
        $viewMsg['is_read'] = 1;
        $unreadCount = getUnreadCount();
    }
}

// ── Pagination ──────────────────────────────────────────────
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 20;
$paged    = getMessagesPage($page, $perPage);
$messages = $paged['rows'];
$totalPages = $paged['pages'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title><?= htmlspecialchars($pageTitle) ?> — Admin</title>
  <?php include __DIR__ . '/admin_styles.php'; ?>
  <style>
    .msg-list { display: flex; flex-direction: column; gap: 0; }
    .msg-row {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 16px;
      border-bottom: 1px solid var(--admin-border);
      cursor: pointer;
      transition: background .15s;
      text-decoration: none;
      color: inherit;
    }
    .msg-row:hover { background: rgba(255,255,255,.03); }
    .msg-row.unread { background: rgba(91,141,238,.04); }
    .msg-row.active { background: rgba(91,141,238,.08); }
    .msg-dot {
      width: 8px; height: 8px;
      border-radius: 50%;
      flex-shrink: 0;
    }
    .msg-dot.unread { background: var(--admin-accent); }
    .msg-dot.read   { background: transparent; border: 1px solid var(--admin-border); }
    .msg-from { font-weight: 600; font-size: .88rem; min-width: 120px; }
    .msg-subject { font-size: .85rem; color: var(--admin-muted); flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .msg-date { font-size: .75rem; color: var(--admin-muted); white-space: nowrap; }

    .msg-detail { display: flex; flex-direction: column; gap: 20px; }
    .msg-detail-header { padding-bottom: 16px; border-bottom: 1px solid var(--admin-border); }
    .msg-detail-title { font-size: 1.1rem; font-weight: 700; margin-bottom: 8px; }
    .msg-meta-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; margin-top: 12px; }
    .msg-meta-item { font-size: .82rem; }
    .msg-meta-label { color: var(--admin-muted); text-transform: uppercase; font-size: .68rem; letter-spacing: .08em; margin-bottom: 2px; }
    .msg-body { background: var(--admin-bg); border-radius: var(--radius); padding: 16px; font-size: .9rem; line-height: 1.75; color: var(--admin-text); white-space: pre-wrap; }
    .msg-reply-box { background: rgba(91,141,238,.06); border: 1px solid rgba(91,141,238,.2); border-radius: var(--radius); padding: 16px; font-size: .88rem; line-height: 1.7; color: var(--admin-text); white-space: pre-wrap; }
  </style>
</head>
<body>
<div class="admin-wrapper">
  <?php include __DIR__ . '/admin_sidebar.php'; ?>
  <main class="admin-main">
    <?php include __DIR__ . '/admin_header.php'; ?>
    <div class="admin-content">

      <?php if ($flash === 'deleted'): ?>
      <div class="alert alert-success">Message deleted.</div>
      <?php endif; ?>
      <?php if ($success): ?>
      <div class="alert alert-success" role="alert" aria-live="polite"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($errors): ?>
      <div class="alert alert-error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
      <?php endif; ?>

      <div class="page-header">
        <div>
          <div class="page-title">Messages</div>
          <div class="page-sub"><?= $unreadCount ?> unread of <?= count($messages) ?> total</div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:360px 1fr;gap:24px;align-items:start;">

        <!-- Message list -->
        <div class="card" style="overflow:hidden;">
          <div class="card-header">
            <span class="card-title">Inbox</span>
          </div>
          <div class="msg-list">
            <?php foreach ($messages as $m): ?>
            <a href="messages.php?view=<?= $m['id'] ?>"
               class="msg-row <?= !$m['is_read'] ? 'unread' : '' ?> <?= $viewId === (int)$m['id'] ? 'active' : '' ?>">
              <span class="msg-dot <?= !$m['is_read'] ? 'unread' : 'read' ?>"></span>
              <span class="msg-from"><?= htmlspecialchars(mb_substr($m['name'], 0, 20)) ?></span>
              <span class="msg-subject"><?= htmlspecialchars($m['subject'] ?: '(no subject)') ?></span>
              <span class="msg-date"><?= htmlspecialchars(date('M j', strtotime($m['created_at']))) ?></span>
            </a>
            <?php endforeach; ?>
            <?php if (!$messages): ?>
            <div style="padding:32px;text-align:center;color:var(--admin-muted);">No messages yet.</div>
            <?php endif; ?>
            <?php if ($totalPages > 1): ?>
            <div style="padding:12px 16px;border-top:1px solid var(--admin-border);display:flex;gap:6px;justify-content:center;flex-wrap:wrap;">
              <?php for ($pg = 1; $pg <= $totalPages; $pg++): ?>
              <a href="messages.php?page=<?= $pg ?><?= $viewId ? '&view='.$viewId : '' ?>"
                 class="btn btn-ghost btn-sm <?= $pg === $page ? 'btn-primary' : '' ?>"
                 style="min-width:32px;justify-content:center;">
                <?= $pg ?>
              </a>
              <?php endfor; ?>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Message detail -->
        <div class="card">
          <?php if ($viewMsg): ?>
          <div class="card-header">
            <span class="card-title">Message Detail</span>
            <div style="display:flex;gap:8px;">
              <form method="POST" action="messages.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="message_id" value="<?= $viewMsg['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"
                        onclick="return confirm('Delete this message?')">Delete</button>
              </form>
            </div>
          </div>
          <div class="card-body">
            <div class="msg-detail">

              <div class="msg-detail-header">
                <div class="msg-detail-title">
                  <?= htmlspecialchars($viewMsg['subject'] ?: '(no subject)') ?>
                </div>
                <span class="badge <?= $viewMsg['is_read'] ? 'badge-read' : 'badge-unread' ?>">
                  <?= $viewMsg['is_read'] ? 'Read' : 'Unread' ?>
                </span>
                <div class="msg-meta-grid">
                  <div class="msg-meta-item">
                    <div class="msg-meta-label">From</div>
                    <div><?= htmlspecialchars($viewMsg['name']) ?></div>
                  </div>
                  <div class="msg-meta-item">
                    <div class="msg-meta-label">Email</div>
                    <div><a href="mailto:<?= htmlspecialchars($viewMsg['email']) ?>"><?= htmlspecialchars($viewMsg['email']) ?></a></div>
                  </div>
                  <?php if ($viewMsg['phone']): ?>
                  <div class="msg-meta-item">
                    <div class="msg-meta-label">Phone</div>
                    <div><?= htmlspecialchars($viewMsg['phone']) ?></div>
                  </div>
                  <?php endif; ?>
                  <?php if ($viewMsg['budget']): ?>
                  <div class="msg-meta-item">
                    <div class="msg-meta-label">Budget</div>
                    <div><?= htmlspecialchars($viewMsg['budget']) ?></div>
                  </div>
                  <?php endif; ?>
                  <div class="msg-meta-item">
                    <div class="msg-meta-label">Received</div>
                    <div><?= htmlspecialchars(date('M j, Y — H:i', strtotime($viewMsg['created_at']))) ?></div>
                  </div>
                </div>
              </div>

              <div>
                <div class="msg-meta-label" style="margin-bottom:8px;">Message</div>
                <div class="msg-body"><?= htmlspecialchars($viewMsg['message']) ?></div>
              </div>

              <?php if ($viewMsg['admin_reply']): ?>
              <div>
                <div class="msg-meta-label" style="margin-bottom:8px;">
                  Your Reply
                  <span style="font-size:.72rem;color:var(--admin-muted);margin-left:8px;">
                    <?= htmlspecialchars(date('M j, Y', strtotime($viewMsg['replied_at']))) ?>
                  </span>
                </div>
                <div class="msg-reply-box"><?= htmlspecialchars($viewMsg['admin_reply']) ?></div>
              </div>
              <?php endif; ?>

              <!-- Reply form -->
              <div>
                <div class="msg-meta-label" style="margin-bottom:8px;">
                  <?= $viewMsg['admin_reply'] ? 'Update Reply' : 'Write a Reply' ?>
                </div>
                <form method="POST" action="messages.php?view=<?= $viewMsg['id'] ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="reply">
                  <input type="hidden" name="message_id" value="<?= $viewMsg['id'] ?>">
                  <div class="form-group" style="margin-bottom:12px;">
                    <textarea name="reply" rows="5"
                              placeholder="Type your reply here…"><?= htmlspecialchars($viewMsg['admin_reply'] ?? '') ?></textarea>
                  </div>
                  <button type="submit" class="btn btn-primary btn-sm">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                      <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                    Save Reply
                  </button>
                </form>
              </div>

            </div>
          </div>

          <?php else: ?>
          <div class="card-body" style="text-align:center;padding:60px;color:var(--admin-muted);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40" style="margin:0 auto 16px;opacity:.4;">
              <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
              <polyline points="22,6 12,13 2,6"/>
            </svg>
            <p>Select a message to view it</p>
          </div>
          <?php endif; ?>
        </div>

      </div>
    </div>
  </main>
</div>
</body>
</html>

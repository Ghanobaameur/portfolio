<?php
declare(strict_types=1);
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../config.php';

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    require_once __DIR__ . '/../config.php';
    exportProjectsCSV();
    exit;
}

// Handle toggle visibility
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_visibility') {
    header('Content-Type: application/json');
    csrf_verify();
    $pid = (int)($_POST['id'] ?? 0);
    if ($pid > 0) {
        toggleProjectVisibility($pid);
        $p = getProjectById($pid);
        echo json_encode(['success' => true, 'visible' => (bool)$p['is_visible']]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}

// Handle AJAX reorder
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reorder') {
    header('Content-Type: application/json');
    csrf_verify();
    $order = array_values(array_map('intval', $_POST['order'] ?? []));
    try {
        reorderProjects($order);
        echo json_encode(['success' => true]);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Reorder failed.']);
    }
    exit;
}

$pageTitle   = 'Projects';
$unreadCount = getUnreadCount();
$flash       = $_GET['flash'] ?? '';
$search      = trim($_GET['q'] ?? '');
$projects    = $search ? searchProjects($search) : getProjects();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title><?= htmlspecialchars($pageTitle) ?> — Admin</title>
  <?php include __DIR__ . '/admin_styles.php'; ?>
  <style>
    /* ── Mobile card list ───────────────────────────── */
    .proj-list { display: none; flex-direction: column; gap: 8px; }

    .proj-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      background: var(--admin-card);
      border: 1px solid var(--admin-border);
      border-radius: var(--radius);
      touch-action: none;
      user-select: none;
      cursor: grab;
      transition: border-color .15s, box-shadow .15s;
    }
    .proj-item.dragging {
      opacity: .4;
      border-color: var(--admin-accent);
    }
    .proj-item.drag-over {
      border-color: var(--admin-accent);
      box-shadow: 0 0 0 2px rgba(91,141,238,.25);
    }
    .proj-item-handle {
      color: var(--admin-muted);
      font-size: 1.1rem;
      flex-shrink: 0;
      line-height: 1;
    }
    .proj-item-img {
      width: 52px; height: 38px;
      object-fit: cover;
      border-radius: 5px;
      border: 1px solid var(--admin-border);
      flex-shrink: 0;
    }
    .proj-item-noimg {
      width: 52px; height: 38px;
      background: var(--admin-bg);
      border-radius: 5px;
      border: 1px solid var(--admin-border);
      flex-shrink: 0;
    }
    .proj-item-info { flex: 1; min-width: 0; }
    .proj-item-title {
      font-size: .85rem;
      font-weight: 600;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .proj-item-year {
      font-size: .72rem;
      color: var(--admin-muted);
      margin-top: 1px;
    }
    .proj-item-num {
      font-size: .7rem;
      font-weight: 700;
      color: var(--admin-accent);
      background: rgba(91,141,238,.1);
      border-radius: 4px;
      padding: 2px 7px;
      flex-shrink: 0;
      min-width: 28px;
      text-align: center;
    }
    .proj-item-actions { display: flex; gap: 5px; flex-shrink: 0; }

    /* ── Warranty badge ─────────────────────────────────── */
    .warranty,
    .proj-item-warranty {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      border-radius: 6px;
      font-size: .75rem;
      font-weight: 500;
      white-space: nowrap;
      background: transparent;
    }
    .warranty.fresh,
    .proj-item-warranty.fresh {
      color: #3fb950;
      border: 1px solid #3fb950;
    }
    .warranty.aging,
    .proj-item-warranty.aging {
      color: #d29922;
      border: 1px solid #d29922;
    }

    @media (max-width: 768px) {
      .proj-table-card { display: none !important; }
      .proj-list        { display: flex !important; }
    }

    /* Ghost following finger */
    .sort-ghost {
      position: fixed;
      pointer-events: none;
      z-index: 9999;
      border-radius: var(--radius);
      border: 1px solid var(--admin-accent);
      background: var(--admin-card);
      box-shadow: 0 12px 32px rgba(0,0,0,.5);
      opacity: .9;
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
    }
  </style>
</head>
<body>
<div class="admin-wrapper">
  <?php include __DIR__ . '/admin_sidebar.php'; ?>
  <main class="admin-main">
    <?php include __DIR__ . '/admin_header.php'; ?>
    <div class="admin-content">

      <?php if ($flash === 'deleted'): ?><div class="alert alert-success" role="alert">Project deleted successfully.</div><?php endif; ?>
      <?php if ($flash === 'added'):   ?><div class="alert alert-success" role="alert">Project added successfully.</div><?php endif; ?>
      <?php if ($flash === 'updated'): ?><div class="alert alert-success" role="alert">Project updated successfully.</div><?php endif; ?>

      <!-- Search -->
      <form method="GET" action="projects.php" class="admin-search-form">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
               placeholder="Search projects…" style="flex:1;max-width:320px;">
        <button type="submit" class="btn btn-ghost btn-sm">Search</button>
        <?php if ($search): ?>
        <a href="projects.php" class="btn btn-ghost btn-sm">✕ Clear</a>
        <?php endif; ?>
      </form>

      <div class="page-header">
        <div>
          <div class="page-title">Projects</div>
          <div class="page-sub">
            <?= count($projects) ?> <?= $search ? 'results' : 'total' ?>
            <?= !$search ? '&middot; drag to reorder' : '' ?>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <button id="saveOrderBtn" class="btn btn-success btn-sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
              <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
              <polyline points="17 21 17 13 7 13 7 21"/>
            </svg>
            Save Order
          </button>
          <a href="../portfolio-pdf.php" target="_blank" class="btn btn-ghost btn-sm" title="Portfolio PDF">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
              <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
            </svg>
            Portfolio PDF
          </a>
          <a href="projects.php?export=csv" class="btn btn-ghost btn-sm" title="Export CSV">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
              <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            Export CSV
          </a>
          <a href="add-project.php" class="btn btn-primary btn-sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
              <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            Add Project
          </a>
        </div>
      </div>

      <!-- ══ DESKTOP: Table ══════════════════════════════════ -->
      <div class="card proj-table-card">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th style="width:36px;"></th>
                <th style="width:70px;">Image</th>
                <th>Title</th>
                <th>Technologies</th>
                <th>Year</th>
                <th>Status</th>
                <th>Warranty</th>
                <th>Views</th>
                <th>Order</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="sortableProjects">
              <?php foreach ($projects as $p): ?>
              <tr draggable="true" data-id="<?= $p['id'] ?>">
                <td><span class="drag-handle" title="Drag to reorder">⠿</span></td>
                <td>
                  <?php if ($p['image']): ?>
                  <img src="../<?= htmlspecialchars($p['image']) ?>" alt="" class="project-thumb">
                  <?php else: ?>
                  <div class="project-thumb-placeholder"></div>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?= htmlspecialchars($p['title']) ?></strong>
                  <?php if ($p['title_ar']): ?>
                  <div style="font-size:.78rem;color:var(--admin-muted);"><?= htmlspecialchars($p['title_ar']) ?></div>
                  <?php endif; ?>
                </td>
                <td style="max-width:200px;font-size:.82rem;color:var(--admin-muted);">
                  <?= htmlspecialchars(mb_substr($p['technologies'], 0, 60)) ?><?= mb_strlen($p['technologies']) > 60 ? '…' : '' ?>
                </td>
                <td><?= htmlspecialchars((string)$p['project_year']) ?></td>
                <td><?php
                  $statusMap = [
                    'completed'   => ['✅', 'Completed',   '#3fb950'],
                    'in_progress' => ['🔄', 'In Progress', '#5b8dee'],
                    'paused'      => ['⏸',  'Paused',      '#d29922'],
                  ];
                  $s = $statusMap[$p['status'] ?? 'completed'] ?? $statusMap['completed'];
                  echo '<span style="font-size:.75rem;color:'.$s[2].'">'.$s[0].' '.$s[1].'</span>';
                ?></td>
                <td><?php
                  $created = $p['created_at'] ?? null;
                  if ($created) {
                    $days   = (int)(new DateTime())->diff(new DateTime($created))->days;
                    $months = $days / 30;
                    $cls    = $months <= 3 ? 'fresh' : 'aging';
                    $label  = $months <= 3 ? 'ضمان ساري ✓' : 'انتهى الضمان';
                    echo '<span class="warranty ' . $cls . '">' . $label . '</span>';
                  } else {
                    echo '<span style="color:var(--admin-muted)">—</span>';
                  }
                ?></td>
                <td style="font-size:.8rem;color:var(--admin-muted);">
                  <?= number_format((int)($p['views'] ?? 0)) ?> 👁
                </td>
                <td class="sort-order-cell"><?= htmlspecialchars((string)$p['sort_order']) ?></td>
                <td class="actions">
                  <?php if (!empty($p['is_visible'])): ?>
                  <a href="../project.php?id=<?= $p['id'] ?>" target="_blank"
                     class="btn btn-ghost btn-sm" title="View on site">↗</a>
                  <?php endif; ?>
                  <a href="edit-project.php?id=<?= $p['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                  <button class="btn btn-ghost btn-sm toggle-vis-btn"
                          data-id="<?= $p['id'] ?>"
                          data-visible="<?= (int)($p['is_visible'] ?? 1) ?>"
                          title="<?= ($p['is_visible'] ?? 1) ? 'Hide from portfolio' : 'Show on portfolio' ?>"
                          style="color:<?= ($p['is_visible'] ?? 1) ? '#3fb950' : 'var(--admin-muted)' ?>">
                    <?= ($p['is_visible'] ?? 1) ? '👁' : '🙈' ?>
                  </button>
                  <form method="POST" action="delete-project.php" onsubmit="return confirm('Delete this project?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (!$projects): ?>
              <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--admin-muted);">
                No projects yet. <a href="add-project.php">Add one now.</a>
              </td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ══ MOBILE: Sortable list ════════════════════════════ -->
      <div class="proj-list" id="mobileList">
        <?php if (!$projects): ?>
        <p style="text-align:center;color:var(--admin-muted);padding:32px 0;">
          No projects yet. <a href="add-project.php">Add one.</a>
        </p>
        <?php endif; ?>
        <?php foreach ($projects as $i => $p): ?>
        <div class="proj-item" data-id="<?= $p['id'] ?>">
          <span class="proj-item-handle">⠿</span>
          <?php if ($p['image']): ?>
          <img src="../<?= htmlspecialchars($p['image']) ?>" class="proj-item-img" alt="">
          <?php else: ?>
          <div class="proj-item-noimg"></div>
          <?php endif; ?>
          <div class="proj-item-info">
            <div class="proj-item-title" style="<?= ($p['is_visible'] ?? 1) ? '' : 'opacity:.5' ?>">
              <?= htmlspecialchars($p['title']) ?>
              <?php if (!($p['is_visible'] ?? 1)): ?><span style="font-size:.68rem;color:var(--admin-muted);"> (hidden)</span><?php endif; ?>
            </div>
            <div class="proj-item-year">
              <?= htmlspecialchars((string)$p['project_year']) ?>
              <?php
                $statusIcons = ['completed'=>'✅','in_progress'=>'🔄','paused'=>'⏸'];
                echo ' · ' . ($statusIcons[$p['status'] ?? 'completed'] ?? '✅');
              ?>
              · <?= number_format((int)($p['views'] ?? 0)) ?> 👁
            </div>
          </div>
          <?php
            $created = $p['created_at'] ?? null;
            if ($created) {
              $days   = (int)(new DateTime())->diff(new DateTime($created))->days;
              $months = $days / 30;
              $cls    = $months <= 3 ? 'fresh' : 'aging';
              $label  = $months <= 3 ? '✓ ضمان' : '✗ منتهي';
              echo '<span class="proj-item-warranty '.$cls.'">'.$label.'</span>';
            }
          ?>
          <span class="proj-item-num" data-order-cell>#<?= $i + 1 ?></span>
          <div class="proj-item-actions">
            <a href="edit-project.php?id=<?= $p['id'] ?>" class="btn btn-ghost btn-sm">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
              </svg>
            </a>
            <form method="POST" action="delete-project.php"
                  onsubmit="return confirm('Delete?')" style="margin:0">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                  <polyline points="3 6 5 6 21 6"/>
                  <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                  <path d="M10 11v6M14 11v6M9 6V4h6v2"/>
                </svg>
              </button>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <input type="hidden" id="sortCsrf" value="<?= htmlspecialchars(csrf_token()) ?>">

    </div>
  </main>
</div>

<script>
(function () {
  const csrf    = document.getElementById('sortCsrf')?.value || '';
  const saveBtn = document.getElementById('saveOrderBtn');

  /* ════ Save order to server ════════════════════════════ */
  async function saveOrder(ids) {
    if (!saveBtn) return;
    const orig       = saveBtn.innerHTML;
    saveBtn.innerHTML = 'Saving…';
    saveBtn.disabled  = true;
    try {
      const res  = await fetch('projects.php', {
        method : 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body   : 'action=reorder&csrf_token=' + encodeURIComponent(csrf) + '&'
               + ids.map((id, i) => `order[${i}]=${id}`).join('&'),
      });
      const json = await res.json();
      if (json.success) {
        saveBtn.innerHTML        = '✓ Saved';
        saveBtn.style.background = 'var(--admin-success)';
        setTimeout(() => {
          saveBtn.innerHTML        = orig;
          saveBtn.style.background = '';
          saveBtn.disabled         = false;
        }, 1800);
      } else {
        alert('Error: ' + (json.message || 'Unknown'));
        saveBtn.innerHTML = orig;
        saveBtn.disabled  = false;
      }
    } catch {
      alert('Network error.');
      saveBtn.innerHTML = orig;
      saveBtn.disabled  = false;
    }
  }

  /* ════ Desktop: mouse drag on table rows ══════════════ */
  const tbody = document.getElementById('sortableProjects');
  if (tbody) {
    let src = null;
    tbody.addEventListener('dragstart', e => {
      src = e.target.closest('tr[data-id]');
      if (src) src.classList.add('dragging');
    });
    tbody.addEventListener('dragover', e => {
      e.preventDefault();
      const row = e.target.closest('tr[data-id]');
      if (!row || row === src) return;
      const r = row.getBoundingClientRect();
      tbody.insertBefore(src, e.clientY < r.top + r.height / 2 ? row : row.nextSibling);
    });
    tbody.addEventListener('dragend', () => {
      if (src) src.classList.remove('dragging');
      src = null;
      [...tbody.querySelectorAll('tr[data-id]')].forEach((r, i) => {
        const c = r.querySelector('.sort-order-cell');
        if (c) c.textContent = i + 1;
      });
    });
  }

  /* ════ Mobile: touch drag on cards ════════════════════ */
  const list = document.getElementById('mobileList');
  if (!list) return;

  let dragging = null;   // the real DOM item
  let ghost    = null;   // floating clone
  let ox = 0, oy = 0;   // finger offset from element top-left

  function getItems() {
    return [...list.querySelectorAll('.proj-item[data-id]')];
  }

  function refreshNumbers() {
    getItems().forEach((el, i) => {
      const b = el.querySelector('[data-order-cell]');
      if (b) b.textContent = '#' + (i + 1);
    });
  }

  function makeGhost(el) {
    const r = el.getBoundingClientRect();
    const g = document.createElement('div');
    g.className = 'sort-ghost';
    g.style.width  = r.width  + 'px';
    g.style.height = r.height + 'px';
    g.style.top    = r.top    + 'px';
    g.style.left   = r.left   + 'px';
    // simple content: handle + title only
    g.innerHTML = `<span style="color:var(--admin-muted);font-size:1.1rem">⠿</span>
                   <span style="font-size:.85rem;font-weight:600;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;flex:1">
                     ${el.querySelector('.proj-item-title')?.textContent || ''}
                   </span>`;
    document.body.appendChild(g);
    return g;
  }

  list.addEventListener('touchstart', e => {
    const item = e.target.closest('.proj-item[data-id]');
    // Don't drag if tapping a button or link
    if (!item || e.target.closest('a,button,form')) return;

    dragging = item;
    const r  = item.getBoundingClientRect();
    ox = e.touches[0].clientX - r.left;
    oy = e.touches[0].clientY - r.top;

    dragging.classList.add('dragging');
    ghost = makeGhost(dragging);
  }, { passive: true });

  list.addEventListener('touchmove', e => {
    if (!dragging || !ghost) return;
    e.preventDefault();

    const tx = e.touches[0].clientX;
    const ty = e.touches[0].clientY;

    // Move ghost
    ghost.style.left = (tx - ox) + 'px';
    ghost.style.top  = (ty - oy) + 'px';

    // Find target item under finger (hide ghost first)
    ghost.style.visibility = 'hidden';
    const under = document.elementFromPoint(tx, ty);
    ghost.style.visibility = '';

    const target = under?.closest('.proj-item[data-id]');
    if (target && target !== dragging) {
      const r   = target.getBoundingClientRect();
      const mid = r.top + r.height / 2;
      list.insertBefore(dragging, ty < mid ? target : target.nextSibling);
      // Visual feedback
      list.querySelectorAll('.proj-item').forEach(i => i.classList.remove('drag-over'));
      target.classList.add('drag-over');
    }
  }, { passive: false });

  function endDrag() {
    if (!dragging) return;
    dragging.classList.remove('dragging');
    list.querySelectorAll('.proj-item').forEach(i => i.classList.remove('drag-over'));
    if (ghost) { ghost.remove(); ghost = null; }
    refreshNumbers();
    // Auto-save on mobile
    saveOrder(getItems().map(el => el.dataset.id));
    dragging = null;
  }

  list.addEventListener('touchend',    endDrag);
  list.addEventListener('touchcancel', endDrag);

  /* ── Toggle Visibility ─────────────────────────────── */
  document.querySelectorAll('.toggle-vis-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const id  = btn.dataset.id;
      const res = await fetch('projects.php', {
        method : 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body   : 'action=toggle_visibility&id=' + id + '&csrf_token=' + encodeURIComponent(csrf),
      });
      const json = await res.json();
      if (json.success) {
        btn.dataset.visible = json.visible ? '1' : '0';
        btn.textContent     = json.visible ? '👁' : '🙈';
        btn.title           = json.visible ? 'Hide from portfolio' : 'Show on portfolio';
        btn.style.color     = json.visible ? '#3fb950' : 'var(--admin-muted)';
        // Reload to reflect changes fully
        setTimeout(() => location.reload(), 600);
      }
    });
  });

  /* ════ Save Order button (works for both views) ════════ */
  if (saveBtn) {
    saveBtn.addEventListener('click', () => {
      const mobile = window.innerWidth <= 768;
      const ids = mobile
        ? getItems().map(el => el.dataset.id)
        : [...(tbody?.querySelectorAll('tr[data-id]') || [])].map(r => r.dataset.id);
      saveOrder(ids);
    });
  }
})();
</script>
</body>
</html>

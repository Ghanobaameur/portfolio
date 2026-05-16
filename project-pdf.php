<?php
declare(strict_types=1);

if (!empty($_SERVER['PATH_INFO']) || strpos($_SERVER['REQUEST_URI'] ?? '', '.php/') !== false) {
    http_response_code(404); include __DIR__ . '/404.php'; exit;
}

require_once __DIR__ . '/config.php';

$id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$project = $id ? getProjectById($id) : false;

if (!$project || (isset($project['is_visible']) && !$project['is_visible'])) {
    header('Location: index.php#projects'); exit;
}

$settings = getSettings();
$gallery  = getProjectImages($id);
$techList = array_filter(array_map('trim', explode(',', $project['technologies'])));

// Warranty calculation
$dateField = !empty($project['contract_date']) ? $project['contract_date'] : $project['created_at'];
$days      = (int)(new DateTime())->diff(new DateTime($dateField))->days;
$months    = $days / 30;
$warrantyActive = $months <= 3;
$warrantyEnd    = (new DateTime($dateField))->modify('+3 months')->format('F j, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($project['title']) ?> — Project Brief</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Syne:wght@400;500;600&display=swap">
  <style>
    /* ── Reset ── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Syne', system-ui, sans-serif;
      background: #f5f5f5; color: #1a1d27; line-height: 1.6;
    }

    /* ── Screen toolbar ── */
    .screen-bar {
      position: fixed; top: 0; left: 0; right: 0;
      background: #1a1d27; color: #fff;
      padding: 12px 24px;
      display: flex; align-items: center; justify-content: space-between;
      gap: 12px; z-index: 999;
      font-family: 'Syne', sans-serif;
    }
    .screen-bar span { font-size: .9rem; opacity: .7; }
    .btn-print {
      display: inline-flex; align-items: center; gap: 8px;
      background: #5b8dee; color: #fff; border: none;
      border-radius: 8px; padding: 9px 20px;
      font-size: .88rem; font-weight: 600;
      cursor: pointer; font-family: inherit;
      transition: background .2s;
    }
    .btn-print:hover { background: #7aa3f5; }
    .btn-back {
      display: inline-flex; align-items: center; gap: 6px;
      color: rgba(255,255,255,.7); font-size: .85rem;
      text-decoration: none; transition: color .2s;
    }
    .btn-back:hover { color: #fff; }

    /* ── PDF Page ── */
    .pdf-page {
      width: 210mm;
      background: #fff;
      margin: 80px auto 40px;
      box-shadow: 0 4px 40px rgba(0,0,0,.15);
      border-radius: 4px;
      overflow: hidden;
    }

    /* ── Accent strip ── */
    .accent-strip {
      height: 6px;
      background: linear-gradient(90deg, #5b8dee, #7aa3f5, #5b8dee);
    }

    /* ── Header ── */
    .pdf-header {
      padding: 36px 48px 28px;
      border-bottom: 1px solid #e8eaf0;
      display: flex; justify-content: space-between;
      align-items: flex-start; gap: 24px;
    }
    .pdf-header-left { flex: 1; }
    .pdf-label {
      font-size: 8pt; font-weight: 600;
      text-transform: uppercase; letter-spacing: .1em;
      color: #5b8dee; margin-bottom: 8px;
    }
    .pdf-title {
      font-family: 'Playfair Display', serif;
      font-size: 22pt; font-weight: 700;
      color: #1a1d27; line-height: 1.2;
      margin-bottom: 12px;
    }
    .pdf-meta-row {
      display: flex; flex-wrap: wrap; gap: 16px;
      font-size: 9pt; color: #8890a4;
    }
    .pdf-meta-row span { display: flex; align-items: center; gap: 4px; }
    .pdf-header-right { flex-shrink: 0; }
    .pdf-logo {
      font-family: 'Playfair Display', serif;
      font-size: 20pt; font-weight: 700; color: #5b8dee;
    }
    .pdf-logo-sub {
      font-size: 8pt; color: #8890a4;
      text-align: right; margin-top: 2px;
    }

    /* ── Body ── */
    .pdf-body { padding: 32px 48px; }

    /* ── Two columns ── */
    .pdf-cols {
      display: grid; grid-template-columns: 1fr 220px;
      gap: 32px; align-items: start;
    }

    /* ── Section ── */
    .pdf-section { margin-bottom: 28px; }
    .pdf-section-title {
      font-size: 8.5pt; font-weight: 600;
      text-transform: uppercase; letter-spacing: .1em;
      color: #5b8dee; margin-bottom: 10px;
      padding-bottom: 6px;
      border-bottom: 1px solid #e8eaf0;
    }

    /* ── Description ── */
    .pdf-desc {
      font-size: 10pt; color: #4a5168;
      line-height: 1.8;
    }

    /* ── Image ── */
    .pdf-main-img {
      width: 100%; max-height: 160px;
      object-fit: cover; border-radius: 8px;
      border: 1px solid #e8eaf0;
      margin-bottom: 20px;
      display: block;
    }

    /* ── Tech tags ── */
    .pdf-techs { display: flex; flex-wrap: wrap; gap: 5px; }
    .pdf-tech {
      font-size: 8pt; color: #3b6dd4;
      background: #f0f4ff; border: 1px solid #c8d4f5;
      padding: 3px 8px; border-radius: 4px; font-weight: 500;
    }

    /* ── Sidebar card ── */
    .sidebar-card {
      background: #f8f9fc; border: 1px solid #e8eaf0;
      border-radius: 8px; padding: 16px;
      margin-bottom: 14px;
    }
    .sidebar-card-title {
      font-size: 8pt; font-weight: 600;
      text-transform: uppercase; letter-spacing: .1em;
      color: #8890a4; margin-bottom: 10px;
    }
    .sidebar-row {
      display: flex; flex-direction: column; gap: 8px;
      font-size: 9pt;
    }
    .sidebar-item { display: flex; flex-direction: column; gap: 1px; }
    .sidebar-item-label { font-size: 7.5pt; color: #8890a4; }
    .sidebar-item-value { color: #1a1d27; font-weight: 500; }

    /* ── Warranty badge ── */
    .warranty-badge {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 6px 12px; border-radius: 6px;
      font-size: 9pt; font-weight: 600;
      width: 100%; justify-content: center;
    }
    .warranty-active {
      background: rgba(63,185,80,.1);
      border: 1px solid #3fb950; color: #3fb950;
    }
    .warranty-expired {
      background: rgba(210,153,34,.1);
      border: 1px solid #d29922; color: #d29922;
    }

    /* ── Links ── */
    .pdf-links { display: flex; flex-direction: column; gap: 8px; }
    .pdf-link {
      display: flex; align-items: center; gap: 6px;
      font-size: 9pt; color: #5b8dee;
      text-decoration: none;
      border-bottom: 1px solid rgba(91,141,238,.25);
      padding-bottom: 6px;
      word-break: break-all;
    }
    .pdf-link:last-child { border-bottom: none; padding-bottom: 0; }

    /* ── Gallery ── */
    .pdf-gallery {
      display: grid; grid-template-columns: repeat(3, 1fr);
      gap: 8px; margin-top: 8px;
    }
    .pdf-gallery img {
      width: 100%; aspect-ratio: 4/3;
      object-fit: cover; border-radius: 6px;
      border: 1px solid #e8eaf0;
    }

    /* ── Footer ── */
    .pdf-footer {
      background: #f8f9fc; border-top: 1px solid #e8eaf0;
      padding: 16px 48px;
      display: flex; justify-content: space-between;
      align-items: center; flex-wrap: wrap; gap: 12px;
      font-size: 8pt; color: #8890a4;
    }
    .pdf-footer a { color: #5b8dee; text-decoration: none; }

    /* ── Divider ── */
    hr { border: none; border-top: 1px solid #e8eaf0; margin: 20px 0; }

    /* ── Print ── */
    @media print {
      .screen-bar { display: none !important; }
      body { background: #fff; }
      .pdf-page { width: 100%; margin: 0; box-shadow: none; border-radius: 0; }
      @page { size: A4; margin: 10mm 12mm; }
      .pdf-cols { break-inside: avoid; }
    }
  </style>
</head>
<body>

<!-- Screen toolbar -->
<div class="screen-bar">
  <a href="project.php?id=<?= $id ?>" class="btn-back">← Back to Project</a>
  <span><?= htmlspecialchars($project['title']) ?> — Project Brief</span>
  <button class="btn-print" onclick="window.print()">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
      <polyline points="6 9 6 2 18 2 18 9"/>
      <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
      <rect x="6" y="14" width="12" height="8"/>
    </svg>
    Download PDF
  </button>
</div>

<!-- PDF Page -->
<div class="pdf-page">
  <div class="accent-strip"></div>

  <!-- Header -->
  <div class="pdf-header">
    <div class="pdf-header-left">
      <div class="pdf-label">Project Brief</div>
      <div class="pdf-title"><?= htmlspecialchars($project['title']) ?></div>
      <div class="pdf-meta-row">
        <span>📅 <?= htmlspecialchars((string)$project['project_year']) ?></span>
        <?php if (!empty($project['client_name'])): ?>
        <span>🏢 <?= htmlspecialchars($project['client_name']) ?></span>
        <?php endif; ?>
        <?php if (!empty($project['status'])): ?>
        <?php $statusMap = ['completed'=>'✅ Completed','in_progress'=>'🔄 In Progress','paused'=>'⏸ Paused']; ?>
        <span><?= $statusMap[$project['status']] ?? '✅ Completed' ?></span>
        <?php endif; ?>
      </div>
    </div>
    <div class="pdf-header-right">
      <div class="pdf-logo">G·B</div>
      <?php if ($settings['email']): ?>
      <div class="pdf-logo-sub"><?= htmlspecialchars($settings['email']) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Body -->
  <div class="pdf-body">
    <div class="pdf-cols">

      <!-- Left: main content -->
      <div>
        <?php if ($project['image']): ?>
        <img src="<?= htmlspecialchars((strpos($project['image'], 'http') === 0 ? '' : '') . $project['image']) ?>"
             alt="<?= htmlspecialchars($project['title']) ?>"
             class="pdf-main-img">
        <?php endif; ?>

        <div class="pdf-section">
          <div class="pdf-section-title">Project Description</div>
          <?php
          $paragraphs = array_filter(array_map('trim', explode("\n", $project['description'])));
          foreach ($paragraphs as $para):
          ?>
          <p class="pdf-desc" style="margin-bottom:10px;"><?= htmlspecialchars($para) ?></p>
          <?php endforeach; ?>
        </div>

        <?php if ($techList): ?>
        <div class="pdf-section">
          <div class="pdf-section-title">Technologies Used</div>
          <div class="pdf-techs">
            <?php foreach ($techList as $tech): ?>
            <span class="pdf-tech"><?= htmlspecialchars($tech) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($gallery): ?>
        <div class="pdf-section">
          <div class="pdf-section-title">Gallery</div>
          <div class="pdf-gallery">
            <?php foreach (array_slice($gallery, 0, 6) as $img): ?>
            <img src="<?= htmlspecialchars($img['image_path']) ?>" alt="Screenshot">
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Right: sidebar -->
      <div>

        <!-- Warranty status -->
        <div class="sidebar-card">
          <div class="sidebar-card-title">Warranty Status</div>
          <div class="warranty-badge <?= $warrantyActive ? 'warranty-active' : 'warranty-expired' ?>">
            <?= $warrantyActive ? '✓ Active' : '✗ Expired' ?>
          </div>
          <div style="font-size:8pt;color:#8890a4;text-align:center;margin-top:8px;">
            <?php if ($warrantyActive): ?>
            Expires <?= htmlspecialchars($warrantyEnd) ?>
            <?php else: ?>
            Expired <?= htmlspecialchars($warrantyEnd) ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- Project info -->
        <div class="sidebar-card">
          <div class="sidebar-card-title">Project Details</div>
          <div class="sidebar-row">
            <div class="sidebar-item">
              <span class="sidebar-item-label">Year</span>
              <span class="sidebar-item-value"><?= htmlspecialchars((string)$project['project_year']) ?></span>
            </div>
            <?php if (!empty($project['contract_date'])): ?>
            <div class="sidebar-item">
              <span class="sidebar-item-label">Delivery Date</span>
              <span class="sidebar-item-value"><?= htmlspecialchars(date('M j, Y', strtotime($project['contract_date']))) ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($project['category'])): ?>
            <div class="sidebar-item">
              <span class="sidebar-item-label">Category</span>
              <span class="sidebar-item-value"><?= htmlspecialchars($project['category']) ?></span>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Client info -->
        <?php if (!empty($project['client_name']) || !empty($project['client_email'])): ?>
        <div class="sidebar-card">
          <div class="sidebar-card-title">Client</div>
          <div class="sidebar-row">
            <?php if (!empty($project['client_name'])): ?>
            <div class="sidebar-item">
              <span class="sidebar-item-label">Name</span>
              <span class="sidebar-item-value"><?= htmlspecialchars($project['client_name']) ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($project['client_email'])): ?>
            <div class="sidebar-item">
              <span class="sidebar-item-label">Email</span>
              <span class="sidebar-item-value" style="word-break:break-all"><?= htmlspecialchars($project['client_email']) ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($project['client_phone'])): ?>
            <div class="sidebar-item">
              <span class="sidebar-item-label">Phone</span>
              <span class="sidebar-item-value"><?= htmlspecialchars($project['client_phone']) ?></span>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Links -->
        <?php if ($project['demo_link'] || $project['github_link']): ?>
        <div class="sidebar-card">
          <div class="sidebar-card-title">Links</div>
          <div class="pdf-links">
            <?php if ($project['demo_link']): ?>
            <a href="<?= htmlspecialchars($project['demo_link']) ?>" class="pdf-link">
              🌐 Live Demo
            </a>
            <?php endif; ?>
            <?php if ($project['github_link']): ?>
            <a href="<?= htmlspecialchars($project['github_link']) ?>" class="pdf-link">
              ⌥ GitHub
            </a>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Developer info -->
        <div class="sidebar-card">
          <div class="sidebar-card-title">Developer</div>
          <div class="sidebar-row">
            <div class="sidebar-item">
              <span class="sidebar-item-label">Name</span>
              <span class="sidebar-item-value">G·B</span>
            </div>
            <?php if ($settings['email']): ?>
            <div class="sidebar-item">
              <span class="sidebar-item-label">Email</span>
              <span class="sidebar-item-value" style="word-break:break-all"><?= htmlspecialchars($settings['email']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($settings['phone']): ?>
            <div class="sidebar-item">
              <span class="sidebar-item-label">Phone</span>
              <span class="sidebar-item-value"><?= htmlspecialchars($settings['phone']) ?></span>
            </div>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Footer -->
  <div class="pdf-footer">
    <span>Generated <?= date('F j, Y') ?></span>
    <span>
      <?= htmlspecialchars($project['title']) ?> —
      <?php if ($settings['email']): ?>
      <a href="mailto:<?= htmlspecialchars($settings['email']) ?>"><?= htmlspecialchars($settings['email']) ?></a>
      <?php endif; ?>
    </span>
    <span>Confidential</span>
  </div>
</div>

</body>
</html>

<?php
declare(strict_types=1);

// Block PATH_INFO attacks
if (!empty($_SERVER['PATH_INFO']) || strpos($_SERVER['REQUEST_URI'] ?? '', '.php/') !== false) {
    http_response_code(404); include __DIR__ . '/404.php'; exit;
}

require_once __DIR__ . '/config.php';

$settings = getSettings();
$projects = array_values(array_filter(getProjects(), fn($p) => !isset($p['is_visible']) || $p['is_visible']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portfolio — <?= htmlspecialchars($settings['email'] ?: 'Developer') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Syne:wght@400;500;600&display=swap">
  <style>
    /* ── Screen styles ── */
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Syne', system-ui, sans-serif;
      background: #f5f5f5;
      color: #1a1d27;
      line-height: 1.6;
    }
    .screen-bar {
      position: fixed; top: 0; left: 0; right: 0;
      background: #1a1d27; color: #fff;
      padding: 12px 24px;
      display: flex; align-items: center; justify-content: space-between;
      gap: 12px; z-index: 999;
      font-family: 'Syne', sans-serif;
    }
    .screen-bar span { font-size: .9rem; opacity: .8; }
    .btn-print {
      display: inline-flex; align-items: center; gap: 8px;
      background: #5b8dee; color: #fff;
      border: none; border-radius: 8px;
      padding: 9px 20px; font-size: .88rem; font-weight: 600;
      cursor: pointer; font-family: inherit;
      transition: background .2s;
    }
    .btn-print:hover { background: #7aa3f5; }
    .btn-back {
      display: inline-flex; align-items: center; gap: 6px;
      color: rgba(255,255,255,.7); font-size: .85rem; text-decoration: none;
      transition: color .2s;
    }
    .btn-back:hover { color: #fff; }

    /* ── PDF Page ── */
    .pdf-page {
      width: 210mm;
      min-height: 297mm;
      background: #fff;
      margin: 80px auto 40px;
      box-shadow: 0 4px 40px rgba(0,0,0,.15);
      border-radius: 4px;
      overflow: hidden;
    }

    /* ── Header ── */
    .pdf-header {
      background: #0d0f14;
      padding: 40px 48px;
      color: #fff;
      position: relative;
      overflow: hidden;
    }
    .pdf-header::before {
      content: '';
      position: absolute; top: -60px; right: -60px;
      width: 240px; height: 240px;
      border-radius: 50%;
      background: rgba(91,141,238,.15);
    }
    .pdf-header-top {
      display: flex; justify-content: space-between;
      align-items: flex-start; gap: 24px;
      position: relative; z-index: 1;
    }
    .pdf-name {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 32pt;
      font-weight: 700;
      color: #fff;
      line-height: 1;
      margin-bottom: 8px;
    }
    .pdf-role {
      font-size: 11pt;
      color: rgba(255,255,255,.65);
      letter-spacing: .06em;
      text-transform: uppercase;
      margin-bottom: 20px;
    }
    .pdf-contacts {
      display: flex; flex-wrap: wrap; gap: 16px;
      font-size: 9pt; color: rgba(255,255,255,.75);
    }
    .pdf-contacts span { display: flex; align-items: center; gap: 5px; }
    .pdf-stats {
      display: flex; gap: 28px; margin-top: 28px;
      padding-top: 24px;
      border-top: 1px solid rgba(255,255,255,.12);
      position: relative; z-index: 1;
    }
    .pdf-stat-num {
      font-family: 'Playfair Display', serif;
      font-size: 22pt; font-weight: 700;
      color: #5b8dee; line-height: 1;
    }
    .pdf-stat-label {
      font-size: 8pt; color: rgba(255,255,255,.5);
      text-transform: uppercase; letter-spacing: .08em;
      margin-top: 2px;
    }

    /* ── Body ── */
    .pdf-body { padding: 36px 48px; }

    /* ── Section Title ── */
    .pdf-section-title {
      font-family: 'Playfair Display', serif;
      font-size: 14pt; font-weight: 700;
      color: #1a1d27; margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #5b8dee;
      display: flex; align-items: center; gap: 10px;
    }
    .pdf-section-title::before {
      content: '';
      display: inline-block;
      width: 4px; height: 18px;
      background: #5b8dee;
      border-radius: 2px;
    }

    /* ── About ── */
    .pdf-about {
      font-size: 10pt; color: #4a5168;
      line-height: 1.75; margin-bottom: 32px;
    }

    /* ── Skills ── */
    .pdf-skills {
      display: flex; flex-wrap: wrap; gap: 6px;
      margin-bottom: 32px;
    }
    .pdf-skill {
      font-size: 8.5pt; font-weight: 500;
      padding: 4px 10px;
      border: 1px solid #d0d5e8;
      border-radius: 4px; color: #3b6dd4;
      background: #f0f4ff;
    }

    /* ── Projects ── */
    .pdf-projects { margin-bottom: 32px; }
    .pdf-project {
      border: 1px solid #e8eaf0;
      border-radius: 8px;
      padding: 16px 18px;
      margin-bottom: 12px;
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .pdf-project-header {
      display: flex; justify-content: space-between;
      align-items: flex-start; gap: 12px; margin-bottom: 8px;
    }
    .pdf-project-title {
      font-family: 'Playfair Display', serif;
      font-size: 12pt; font-weight: 600; color: #1a1d27;
    }
    .pdf-project-year {
      font-size: 8pt; color: #8890a4;
      background: #f5f6fa; border-radius: 4px;
      padding: 3px 8px; white-space: nowrap;
      border: 1px solid #e8eaf0;
    }
    .pdf-project-desc {
      font-size: 9pt; color: #4a5168;
      line-height: 1.65; margin-bottom: 10px;
    }
    .pdf-project-footer {
      display: flex; align-items: center;
      justify-content: space-between; flex-wrap: wrap; gap: 8px;
    }
    .pdf-project-techs { display: flex; flex-wrap: wrap; gap: 4px; }
    .pdf-tech {
      font-size: 7.5pt; color: #3b6dd4;
      background: #f0f4ff; border: 1px solid #c8d4f5;
      padding: 2px 7px; border-radius: 3px;
    }
    .pdf-project-links { display: flex; gap: 10px; }
    .pdf-project-links a {
      font-size: 8pt; color: #5b8dee; text-decoration: none;
      border-bottom: 1px solid rgba(91,141,238,.3);
    }

    /* ── Services ── */
    .pdf-services {
      display: grid; grid-template-columns: 1fr 1fr;
      gap: 12px; margin-bottom: 32px;
    }
    .pdf-service {
      border: 1px solid #e8eaf0; border-radius: 8px;
      padding: 14px 16px;
    }
    .pdf-service-title {
      font-weight: 600; font-size: 10pt;
      color: #1a1d27; margin-bottom: 5px;
    }
    .pdf-service-desc {
      font-size: 8.5pt; color: #4a5168; line-height: 1.6;
    }

    /* ── Footer ── */
    .pdf-footer {
      background: #f8f9fc;
      padding: 20px 48px;
      border-top: 1px solid #e8eaf0;
      display: flex; justify-content: space-between; align-items: center;
      font-size: 8pt; color: #8890a4;
    }
    .pdf-footer-logo {
      font-family: 'Playfair Display', serif;
      font-size: 14pt; font-weight: 700; color: #5b8dee;
    }

    /* ── Print styles ── */
    @media print {
      .screen-bar { display: none !important; }
      body { background: #fff; }
      .pdf-page {
        width: 100%; margin: 0;
        box-shadow: none; border-radius: 0;
      }
      @page {
        size: A4;
        margin: 0;
      }
    }
  </style>
</head>
<body>

<!-- Screen toolbar -->
<div class="screen-bar">
  <a href="javascript:history.back()" class="btn-back">
    ← Back
  </a>
  <span>Portfolio PDF Preview</span>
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

  <!-- Header -->
  <div class="pdf-header">
    <div class="pdf-header-top">
      <div>
        <div class="pdf-name">G·B</div>
        <div class="pdf-role">Full-Stack Developer &amp; UI Enthusiast</div>
        <div class="pdf-contacts">
          <?php if ($settings['email']): ?>
          <span>✉ <?= htmlspecialchars($settings['email']) ?></span>
          <?php endif; ?>
          <?php if ($settings['phone']): ?>
          <span>📞 <?= htmlspecialchars($settings['phone']) ?></span>
          <?php endif; ?>
          <?php if ($settings['location']): ?>
          <span>📍 <?= htmlspecialchars($settings['location']) ?></span>
          <?php endif; ?>
          <?php if ($settings['social_github']): ?>
          <span>⌥ <?= htmlspecialchars($settings['social_github']) ?></span>
          <?php endif; ?>
          <?php if ($settings['social_linkedin']): ?>
          <span>in <?= htmlspecialchars($settings['social_linkedin']) ?></span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="pdf-stats">
      <div>
        <div class="pdf-stat-num">5+</div>
        <div class="pdf-stat-label">Years Exp.</div>
      </div>
      <div>
        <div class="pdf-stat-num"><?= count($projects) ?>+</div>
        <div class="pdf-stat-label">Projects</div>
      </div>
      <div>
        <div class="pdf-stat-num">15+</div>
        <div class="pdf-stat-label">Clients</div>
      </div>
    </div>
  </div>

  <!-- Body -->
  <div class="pdf-body">

    <!-- About -->
    <div class="pdf-section-title">About Me</div>
    <p class="pdf-about">
      I'm a Full-Stack Developer with 5+ years of experience turning complex ideas into elegant,
      performant web products. I specialise in building fast, accessible, and scalable web
      applications — from pixel-perfect UIs to robust APIs and database architecture.
    </p>

    <!-- Skills -->
    <div class="pdf-section-title">Tech Stack</div>
    <div class="pdf-skills">
      <?php
      $skills = ['PHP 8', 'MySQL', 'JavaScript', 'React', 'Vue.js', 'Node.js',
                 'Python', 'Docker', 'Redis', 'REST API', 'Figma', 'TypeScript'];
      foreach ($skills as $s):
      ?>
      <span class="pdf-skill"><?= htmlspecialchars($s) ?></span>
      <?php endforeach; ?>
    </div>

    <!-- Projects -->
    <div class="pdf-section-title">Selected Projects</div>
    <div class="pdf-projects">
      <?php foreach ($projects as $p):
        $techList = array_filter(array_map('trim', explode(',', $p['technologies'])));
        $desc = mb_strlen($p['description']) > 200
          ? mb_substr($p['description'], 0, 197) . '…'
          : $p['description'];
      ?>
      <div class="pdf-project">
        <div class="pdf-project-header">
          <div class="pdf-project-title"><?= htmlspecialchars($p['title']) ?></div>
          <span class="pdf-project-year"><?= htmlspecialchars((string)$p['project_year']) ?></span>
        </div>
        <p class="pdf-project-desc"><?= htmlspecialchars($desc) ?></p>
        <div class="pdf-project-footer">
          <div class="pdf-project-techs">
            <?php foreach (array_slice($techList, 0, 5) as $tech): ?>
            <span class="pdf-tech"><?= htmlspecialchars($tech) ?></span>
            <?php endforeach; ?>
          </div>
          <div class="pdf-project-links">
            <?php if ($p['demo_link']): ?>
            <a href="<?= htmlspecialchars($p['demo_link']) ?>">Live Demo</a>
            <?php endif; ?>
            <?php if ($p['github_link']): ?>
            <a href="<?= htmlspecialchars($p['github_link']) ?>">GitHub</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Services -->
    <div class="pdf-section-title">Services</div>
    <div class="pdf-services">
      <?php
      $services = [
        ['Web Development',  'Full-stack web applications built for performance, scalability and clean code.'],
        ['UI/UX Design',     'User-centred interfaces with a focus on clarity, accessibility and aesthetics.'],
        ['API Development',  'RESTful and GraphQL APIs with authentication, documentation and performance.'],
        ['Consulting',       'Tech audits, architecture reviews and hands-on mentoring for teams.'],
      ];
      foreach ($services as [$title, $desc]):
      ?>
      <div class="pdf-service">
        <div class="pdf-service-title"><?= htmlspecialchars($title) ?></div>
        <div class="pdf-service-desc"><?= htmlspecialchars($desc) ?></div>
      </div>
      <?php endforeach; ?>
    </div>

  </div><!-- /pdf-body -->

  <!-- Footer -->
  <div class="pdf-footer">
    <div class="pdf-footer-logo">G·B</div>
    <div>Generated <?= date('F j, Y') ?></div>
    <div>
      <?php if ($settings['email']): ?>
      <?= htmlspecialchars($settings['email']) ?>
      <?php endif; ?>
    </div>
  </div>

</div><!-- /pdf-page -->

</body>
</html>

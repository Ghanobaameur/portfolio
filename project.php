<?php
declare(strict_types=1);

// Block PATH_INFO attacks
if (!empty($_SERVER['PATH_INFO']) || strpos($_SERVER['REQUEST_URI'] ?? '', '.php/') !== false) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

require_once __DIR__ . '/config.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$project = $id ? getProjectById($id) : false;

if (!$project || (isset($project['is_visible']) && !$project['is_visible'])) {
    header('Location: index.php#projects');
    exit;
}

// Count this visit
incrementProjectViews($id);

$gallery  = getProjectImages($id);
$settings = getSettings();

// Related projects (2 random, excluding current)
$allProjects = getProjects();
$related = array_filter($allProjects, fn($p) => (int)$p['id'] !== $id);
shuffle($related);
$related = array_slice($related, 0, 2);

$techList = array_filter(array_map('trim', explode(',', $project['technologies'])));
$descParagraphs    = array_filter(array_map('trim', explode("\n", $project['description'])));
$descParagraphsAr  = array_filter(array_map('trim', explode("\n", $project['description_ar'])));
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title id="pageTitle"><?= htmlspecialchars($project['title']) ?> — Portfolio</title>
  <meta name="data-title-ar" content="<?= htmlspecialchars($project['title_ar'] ?: $project['title']) ?>">
  <meta name="description" content="<?= htmlspecialchars(mb_substr($project['description'], 0, 160)) ?>">
  <link rel="canonical" href="<?= htmlspecialchars((isset($_SERVER['HTTPS'])? 'https':'http').'://'.$_SERVER['HTTP_HOST'].'/project.php?id='.(int)$project['id']) ?>">
  <meta property="og:url"         content="<?= htmlspecialchars((isset($_SERVER['HTTPS'])? 'https':'http').'://'.$_SERVER['HTTP_HOST'].'/project.php?id='.(int)$project['id']) ?>">
  <meta property="og:type"        content="article">
  <meta property="og:title"       content="<?= htmlspecialchars($project['title']) ?>">
  <meta property="og:description" content="<?= htmlspecialchars(mb_substr($project['description'], 0, 160)) ?>">
  <?php if ($project['image']): ?>
  <meta property="og:image"       content="<?= htmlspecialchars($project['image']) ?>">
  <?php endif; ?>

  <!-- Preload critical font -->
  <link rel="preload" as="font" crossorigin="anonymous"
        href="https://fonts.gstatic.com/s/syne/v22/8vIS7w4qzmVxsWxjBZRjr0FKM_04uQ.woff2">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Syne:wght@400;500;600;700&family=DM+Mono:wght@400;500&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap"
        media="print" onload="this.media='all'">
  <noscript>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Syne:wght@400;500;600;700&family=DM+Mono:wght@400;500&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
  </noscript>

  <link rel="icon" type="image/svg+xml" href="favicon.svg">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/lang.css">
  <!-- Prevent theme flash -->
  <script>
    (function(){
      var t=localStorage.getItem('portfolio-theme');
      if(!t) t=window.matchMedia('(prefers-color-scheme:light)').matches?'light':'dark';
      document.documentElement.setAttribute('data-theme',t);
    })();
  </script>
</head>
<body>

<!-- Custom Cursor -->
<div id="cursor-dot"></div>
<div id="cursor-ring"></div>

<!-- Navigation -->
<nav id="navbar" class="navbar">
  <div class="nav-container">
    <a href="index.php" class="nav-logo">G·B</a>
    <ul class="nav-links">
      <li><a href="index.php#about"    data-en="About"    data-ar="عني">About</a></li>
      <li><a href="index.php#projects" data-en="Projects" data-ar="المشاريع">Projects</a></li>
      <li><a href="index.php#services" data-en="Services" data-ar="الخدمات">Services</a></li>
      <li><a href="index.php#contact"  data-en="Contact"  data-ar="التواصل">Contact</a></li>
    </ul>
    <div class="nav-actions">
      <button class="lang-toggle" id="langToggle" aria-label="Toggle language">
        <span class="lang-track">
          <span class="lang-label lang-en">EN</span>
          <span class="lang-thumb"></span>
          <span class="lang-label lang-ar">AR</span>
        </span>
      </button>
      <button class="theme-toggle" id="themeToggle" aria-label="Toggle theme">
        <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/>
          <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
          <line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/>
          <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
        </svg>
        <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
        </svg>
      </button>
      <button class="hamburger" id="hamburger" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</nav>

<!-- Mobile Menu -->
<div class="mobile-menu" id="mobileMenu">
  <ul>
    <li><a href="index.php#about"    data-en="About"    data-ar="عني">About</a></li>
    <li><a href="index.php#projects" data-en="Projects" data-ar="المشاريع">Projects</a></li>
    <li><a href="index.php#services" data-en="Services" data-ar="الخدمات">Services</a></li>
    <li><a href="index.php#contact"  data-en="Contact"  data-ar="التواصل">Contact</a></li>
  </ul>
</div>

<!-- ═══════════════════════════════════════════════
     PROJECT HEADER
════════════════════════════════════════════════ -->
<section class="project-hero">
  <div class="container">
    <a href="index.php#projects" class="back-link" onclick="if(document.referrer){{history.back();return false;}}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
        <path d="M19 12H5M12 5l-7 7 7 7"/>
      </svg>
      <span data-en="Back to Projects" data-ar="عودة للمشاريع">Back to Projects</span>
    </a>

    <div class="project-hero-content">
      <div class="project-hero-meta">
        <span class="project-year-badge"><?= htmlspecialchars((string)$project['project_year']) ?></span>
        <?php foreach (array_slice($techList, 0, 3) as $tech): ?>
        <span class="tech-tag"><?= htmlspecialchars($tech) ?></span>
        <?php endforeach; ?>
        <?php if (count($techList) > 3): ?>
        <span class="tech-tag tech-more">+<?= count($techList) - 3 ?></span>
        <?php endif; ?>
      </div>

      <h1 class="project-hero-title"
          data-en="<?= htmlspecialchars($project['title']) ?>"
          data-ar="<?= htmlspecialchars($project['title_ar'] ?: $project['title']) ?>">
        <?= htmlspecialchars($project['title']) ?>
      </h1>

      <div class="project-hero-actions">
        <?php if ($project['demo_link']): ?>
        <a href="<?= htmlspecialchars($project['demo_link']) ?>" target="_blank" rel="noopener" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3"/>
          </svg>
          <span data-en="Live Demo" data-ar="عرض حي">Live Demo</span>
        </a>
        <?php endif; ?>
        <?php if ($project['github_link']): ?>
        <a href="<?= htmlspecialchars($project['github_link']) ?>" target="_blank" rel="noopener" class="btn btn-ghost">
          <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
            <path d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0 1 12 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0 0 22 12.017C22 6.484 17.522 2 12 2z"/>
          </svg>
          <span data-en="View Code" data-ar="الكود">View Code</span>
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════
     PROJECT BODY
════════════════════════════════════════════════ -->
<section class="project-body section">
  <div class="container">
    <div class="project-layout">

      <!-- Main Content -->
      <div class="project-main">

        <!-- Detail Meta -->
        <div class="project-detail-meta">
          <div class="detail-meta-item">
            <span class="detail-meta-label" data-en="Year" data-ar="السنة">Year</span>
            <span class="detail-meta-value"><?= htmlspecialchars((string)$project['project_year']) ?></span>
          </div>
          <div class="detail-meta-item">
            <span class="detail-meta-label" data-en="Technologies" data-ar="التقنيات">Technologies</span>
            <span class="detail-meta-value">
              <?= htmlspecialchars(implode(', ', array_slice($techList, 0, 2))) ?>
              <?php if (count($techList) > 2): ?>
              <span class="tech-count">+<?= count($techList) - 2 ?> more</span>
              <?php endif; ?>
            </span>
          </div>
          <div class="detail-meta-item">
            <span class="detail-meta-label" data-en="Type" data-ar="النوع">Type</span>
            <span class="detail-meta-value" data-en="Web Application" data-ar="تطبيق ويب">Web Application</span>
          </div>
        </div>

        <!-- Main Image -->
        <?php if ($project['image']): ?>
        <div class="project-main-image">
          <img src="<?= htmlspecialchars($project['image']) ?>"
               alt="<?= htmlspecialchars($project['title']) ?>"
               loading="eager">
        </div>
        <?php endif; ?>

        <!-- Description -->
        <div class="project-description">
          <div class="desc-en">
            <?php foreach ($descParagraphs as $para): ?>
            <p><?= htmlspecialchars($para) ?></p>
            <?php endforeach; ?>
          </div>
          <?php if ($project['description_ar']): ?>
          <div class="desc-ar" style="display:none;">
            <?php foreach ($descParagraphsAr as $para): ?>
            <p><?= htmlspecialchars($para) ?></p>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Gallery -->
        <?php if ($gallery): ?>
        <div class="project-gallery">
          <h2 class="gallery-title" data-en="Gallery" data-ar="معرض الصور">Gallery</h2>
          <div class="gallery-grid">
            <?php foreach ($gallery as $img): ?>
            <div class="gallery-item" data-src="<?= htmlspecialchars($img['image_path']) ?>">
              <img src="<?= htmlspecialchars($img['image_path']) ?>"
                   alt="<?= htmlspecialchars($project['title']) ?> screenshot"
                   loading="lazy">
              <div class="gallery-item-overlay">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                  <path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/>
                </svg>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Sidebar -->
      <aside class="project-sidebar">
        <div class="sidebar-card">
          <h3 class="sidebar-title" data-en="Tech Stack" data-ar="التقنيات المستخدمة">Tech Stack</h3>
          <div class="sidebar-techs">
            <?php foreach ($techList as $tech): ?>
            <span class="sidebar-tech-tag"><?= htmlspecialchars($tech) ?></span>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="sidebar-card">
          <h3 class="sidebar-title" data-en="Project Links" data-ar="روابط المشروع">Project Links</h3>
          <div class="sidebar-links">
            <?php if ($project['demo_link']): ?>
            <a href="<?= htmlspecialchars($project['demo_link']) ?>" target="_blank" rel="noopener" class="sidebar-link">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3"/>
              </svg>
              <span data-en="Live Demo" data-ar="عرض حي">Live Demo</span>
            </a>
            <?php endif; ?>
            <?php if ($project['github_link']): ?>
            <a href="<?= htmlspecialchars($project['github_link']) ?>" target="_blank" rel="noopener" class="sidebar-link">
              <svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16">
                <path d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0 1 12 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0 0 22 12.017C22 6.484 17.522 2 12 2z"/>
              </svg>
              <span data-en="View Code" data-ar="الكود">View Code</span>
            </a>
            <?php endif; ?>
          </div>
        </div>

        <div class="sidebar-card">
          <h3 class="sidebar-title" data-en="Year" data-ar="السنة">Year</h3>
          <p class="sidebar-year"><?= htmlspecialchars((string)$project['project_year']) ?></p>
        </div>
      </aside>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════
     RELATED PROJECTS
════════════════════════════════════════════════ -->
<?php if ($related): ?>
<section class="section related-section">
  <div class="container">
    <h2 class="section-title" data-en="Related Projects" data-ar="مشاريع مشابهة">Related Projects</h2>
    <div class="related-grid">
      <?php foreach ($related as $rp):
        $techListR = array_filter(array_map('trim', explode(',', $rp['technologies'])));
        $descR = mb_strlen($rp['description']) > 120 ? mb_substr($rp['description'], 0, 117) . '…' : $rp['description'];
      ?>
      <article class="project-card">
        <div class="project-card-image">
          <?php if ($rp['image']): ?>
          <img src="<?= htmlspecialchars($rp['image']) ?>" alt="<?= htmlspecialchars($rp['title']) ?>" loading="lazy">
          <?php else: ?>
          <div class="project-card-placeholder"></div>
          <?php endif; ?>
          <div class="project-card-overlay">
            <a href="project.php?id=<?= $rp['id'] ?>" class="btn btn-primary btn-sm"
               data-en="View Details" data-ar="التفاصيل">View Details</a>
          </div>
        </div>
        <div class="project-card-body">
          <div class="project-card-meta">
            <span class="project-year"><?= htmlspecialchars((string)$rp['project_year']) ?></span>
          </div>
          <h3 class="project-title">
            <a href="project.php?id=<?= $rp['id'] ?>"
               data-en="<?= htmlspecialchars($rp['title']) ?>"
               data-ar="<?= htmlspecialchars($rp['title_ar'] ?: $rp['title']) ?>">
              <?= htmlspecialchars($rp['title']) ?>
            </a>
          </h3>
          <p class="project-desc" data-en="<?= htmlspecialchars($descR) ?>" data-ar="<?= htmlspecialchars($descR) ?>">
            <?= htmlspecialchars($descR) ?>
          </p>
          <div class="project-techs">
            <?php foreach (array_slice($techListR, 0, 3) as $tech): ?>
            <span class="tech-tag"><?= htmlspecialchars($tech) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Footer -->
<footer class="footer">
  <div class="container footer-inner">
    <div class="footer-brand">
      <a href="index.php" class="footer-logo">G·B</a>
    </div>
    <p class="footer-copy">&copy; <?= date('Y') ?> &mdash; <span data-en="All rights reserved." data-ar="جميع الحقوق محفوظة.">All rights reserved.</span></p>
  </div>
</footer>

<button id="backToTop" class="back-to-top" aria-label="Back to top">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 15l-6-6-6 6"/></svg>
</button>

<!-- Lightbox -->
<div id="lightbox" class="lightbox" role="dialog" aria-modal="true" aria-label="Image viewer">
  <button class="lightbox-close" id="lightboxClose" aria-label="Close">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="28" height="28">
      <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
    </svg>
  </button>
  <img id="lightboxImg" src="" alt="Gallery image">
</div>

<script src="assets/js/main.js"></script>
<script src="assets/js/lang.js"></script>
</body>
</html>

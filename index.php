<?php
declare(strict_types=1);

// Block PATH_INFO attacks
if (!empty($_SERVER['PATH_INFO']) || strpos($_SERVER['REQUEST_URI'] ?? '', '.php/') !== false) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

require_once __DIR__ . '/config.php';

// Only show visible projects on frontend
$allProjects = getProjects();
$projects = array_filter($allProjects, fn($p) => !isset($p['is_visible']) || $p['is_visible']);
$projects = array_values($projects);
$settings  = getSettings();
$categories = getCategories();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title data-en="Full-Stack Developer Portfolio" data-ar="ملف مطوّر فول ستاك">Full-Stack Developer Portfolio</title>
  <meta name="description" content="Professional portfolio of a Full-Stack Developer specializing in modern web applications.">
  <link rel="canonical" href="<?= htmlspecialchars((isset($_SERVER['HTTPS'])? 'https':'http').'://'.$_SERVER['HTTP_HOST'].'/') ?>">
  <meta property="og:url"          content="<?= htmlspecialchars((isset($_SERVER['HTTPS'])? 'https':'http').'://'.$_SERVER['HTTP_HOST'].'/') ?>">
  <meta property="og:type"         content="website">
  <meta property="og:title"       content="Full-Stack Developer Portfolio">
  <meta property="og:description" content="Professional portfolio of a Full-Stack Developer specializing in modern web applications.">
  <meta name="twitter:card"       content="summary_large_image">

  <!-- Fonts (non-blocking) -->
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

<!-- Skip to content (accessibility) -->
<a href="#hero" class="skip-link">Skip to content</a>

<!-- ═══════════════════════════════════════════════
     LOADER
════════════════════════════════════════════════ -->
<div id="loader" class="loader">
  <div class="loader-inner">
    <div class="loader-logo">G·B</div>
    <div class="loader-bar"><div class="loader-progress"></div></div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════
     CUSTOM CURSOR
════════════════════════════════════════════════ -->
<div id="cursor-dot"></div>
<div id="cursor-ring"></div>

<!-- ═══════════════════════════════════════════════
     NAVIGATION
════════════════════════════════════════════════ -->
<nav id="navbar" class="navbar">
  <div class="nav-container">
    <a href="#hero" class="nav-logo" data-href="#hero">G·B</a>

    <ul class="nav-links">
      <li><a href="#about"    data-href="#about"    data-en="About"    data-ar="عني">About</a></li>
      <li><a href="#projects" data-href="#projects" data-en="Projects" data-ar="المشاريع">Projects</a></li>
      <li><a href="#services" data-href="#services" data-en="Services" data-ar="الخدمات">Services</a></li>
      <li><a href="#clients"  data-href="#clients"  data-en="Clients"  data-ar="العملاء">Clients</a></li>
      <li><a href="#contact"  data-href="#contact"  data-en="Contact"  data-ar="التواصل">Contact</a></li>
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
    <li><a href="#about"    data-href="#about"    data-en="About"    data-ar="عني">About</a></li>
    <li><a href="#projects" data-href="#projects" data-en="Projects" data-ar="المشاريع">Projects</a></li>
    <li><a href="#services" data-href="#services" data-en="Services" data-ar="الخدمات">Services</a></li>
    <li><a href="#clients"  data-href="#clients"  data-en="Clients"  data-ar="العملاء">Clients</a></li>
    <li><a href="#contact"  data-href="#contact"  data-en="Contact"  data-ar="التواصل">Contact</a></li>
  </ul>
</div>

<!-- ═══════════════════════════════════════════════
     HERO
════════════════════════════════════════════════ -->
<main id="main-content">
<section id="hero" class="hero">
  <div class="hero-bg-gradient"></div>
  <div class="hero-noise"></div>
  <div class="container hero-container">
    <div class="hero-content">
      <span class="hero-label" data-en="✦ Available for work" data-ar="✦ متاح للعمل">✦ Available for work</span>
      <h1 class="hero-title">
        <span data-en="Crafting Digital" data-ar="صناعة تجارب">Crafting Digital</span><br>
        <em data-en="Experiences" data-ar="رقمية مميزة">Experiences</em>
      </h1>
      <p class="hero-subtitle" data-en="Full-Stack Developer &amp; UI Enthusiast" data-ar="مطوّر فول ستاك ومهتم بواجهات المستخدم">Full-Stack Developer &amp; UI Enthusiast</p>
      <p class="hero-desc" data-en="I design and build fast, accessible, and beautiful web applications that make users happy." data-ar="أصمّم وأبني تطبيقات ويب سريعة وجذابة وسهلة الوصول تُسعد المستخدمين.">
        I design and build fast, accessible, and beautiful web applications that make users happy.
      </p>
      <div class="hero-cta">
        <a href="#projects" data-href="#projects" class="btn btn-primary" data-en="View Work" data-ar="أعمالي">View Work</a>
        <a href="#contact"  data-href="#contact"  class="btn btn-ghost"   data-en="Get In Touch" data-ar="تواصل معي">Get In Touch</a>
      </div>
      <div class="hero-stats">
        <div class="hero-stat">
          <span class="stat-number">5+</span>
          <span class="stat-label" data-en="Years Exp." data-ar="سنوات خبرة">Years Exp.</span>
        </div>
        <div class="hero-stat">
          <span class="stat-number">30+</span>
          <span class="stat-label" data-en="Projects" data-ar="مشروع">Projects</span>
        </div>
        <div class="hero-stat">
          <span class="stat-number">15+</span>
          <span class="stat-label" data-en="Clients" data-ar="عميل">Clients</span>
        </div>
      </div>
    </div>
    <div class="hero-image-wrap">
      <?php if ($settings['profile_image']): ?>
      <div class="hero-image">
        <img src="<?= htmlspecialchars($settings['profile_image']) ?>" alt="Profile Photo" loading="eager" width="340" height="340" style="aspect-ratio:1">
        <div class="hero-image-ring"></div>
        <div class="hero-image-dots"></div>
      </div>
      <?php else: ?>
      <div class="hero-image hero-image-placeholder">
        <div class="hero-image-ring"></div>
        <svg viewBox="0 0 200 200" fill="none">
          <circle cx="100" cy="80" r="40" fill="var(--accent)" opacity=".3"/>
          <ellipse cx="100" cy="160" rx="60" ry="35" fill="var(--accent)" opacity=".2"/>
        </svg>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="hero-scroll-hint">
    <span data-en="Scroll" data-ar="مرّر">Scroll</span>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
  </div>
</section>

<!-- ═══════════════════════════════════════════════
     MARQUEE STRIP
════════════════════════════════════════════════ -->
<div class="marquee-strip">
  <div class="marquee-track">
    <?php
    $techs = ['PHP', 'MySQL', 'JavaScript', 'React', 'Vue.js', 'Node.js',
              'Python', 'Docker', 'Redis', 'Figma', 'Tailwind CSS', 'TypeScript',
              'Next.js', 'PostgreSQL', 'Git', 'REST API'];
    $marqueeItems = '';
    foreach ($techs as $t) {
        $marqueeItems .= '<span class="marquee-item">' . htmlspecialchars($t) . '</span><span class="marquee-sep">✦</span>';
    }
    echo $marqueeItems . $marqueeItems; // double for seamless loop
    ?>
  </div>
</div>

<!-- ═══════════════════════════════════════════════
     ABOUT
════════════════════════════════════════════════ -->
<section id="about" class="section about-section">
  <div class="container">
    <div class="section-label reveal" data-en="01 — About Me" data-ar="٠١ — عني">01 — About Me</div>
    <div class="about-grid">
      <div class="about-left reveal">
        <h2 class="section-title">
          <span data-en="Building Things" data-ar="بناء الأشياء">Building Things</span><br>
          <em data-en="People Love" data-ar="التي يُحبّها الناس">People Love</em>
        </h2>
        <p class="about-text" data-en="I'm a Full-Stack Developer with 5+ years of experience turning complex ideas into elegant, performant web products. I love clean code, thoughtful design, and solving problems that matter." data-ar="أنا مطوّر فول ستاك بخبرة تتجاوز 5 سنوات في تحويل الأفكار المعقدة إلى منتجات ويب أنيقة وعالية الأداء. أحب الكود النظيف والتصميم المدروس وحلّ المشكلات الحقيقية.">
          I'm a Full-Stack Developer with 5+ years of experience turning complex ideas into elegant, performant web products. I love clean code, thoughtful design, and solving problems that matter.
        </p>
        <p class="about-text" data-en="From pixel-perfect UIs to robust APIs and database architecture — I handle the full spectrum and enjoy every layer of the stack." data-ar="من واجهات دقيقة حتى خوادم API قوية وهندسة قواعد البيانات — أتعامل مع كامل الطيف وأستمتع بكل طبقة.">
          From pixel-perfect UIs to robust APIs and database architecture — I handle the full spectrum and enjoy every layer of the stack.
        </p>
        <a href="#contact" data-href="#contact" class="btn btn-primary" data-en="Work With Me" data-ar="تعاوَن معي">Work With Me</a>
      </div>
      <div class="about-right reveal">
        <div class="skills-grid">
          <?php
          $skills = [
            ['PHP 8.x', '🐘'], ['MySQL', '🗄️'], ['JavaScript', '⚡'], ['React', '⚛️'],
            ['Node.js', '🟢'], ['Python', '🐍'], ['Docker', '🐳'], ['Figma', '🎨'],
            ['TypeScript', '📘'], ['Redis', '🔴'], ['REST API', '🔌'], ['Git', '🌿'],
          ];
          foreach ($skills as [$name, $icon]) {
            echo '<div class="skill-tag"><span class="skill-icon">' . $icon . '</span><span>' . htmlspecialchars($name) . '</span></div>';
          }
          ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════
     PROJECTS
════════════════════════════════════════════════ -->
<section id="projects" class="section projects-section">
  <div class="container">
    <div class="section-label reveal" data-en="02 — Projects" data-ar="٠٢ — المشاريع">02 — Projects</div>
    <div class="section-header reveal">
      <h2 class="section-title" data-en="Selected Work" data-ar="أعمال مختارة">Selected Work</h2>
      <p class="section-sub" data-en="A curated selection of projects I'm proud of." data-ar="مجموعة مختارة من المشاريع التي أفخر بها.">A curated selection of projects I'm proud of.</p>
    </div>

    <!-- Filter buttons -->
    <div class="filter-bar reveal">
      <button class="filter-btn active" data-filter="all" data-en="All" data-ar="الكل">All</button>
      <?php foreach ($categories as $cat): ?>
      <button class="filter-btn"
              data-filter="<?= htmlspecialchars($cat['name']) ?>"
              data-en="<?= htmlspecialchars($cat['name']) ?>"
              data-ar="<?= htmlspecialchars($cat['name_ar']) ?>">
        <?= htmlspecialchars($cat['name']) ?>
      </button>
      <?php endforeach; ?>
    </div>

    <!-- Projects grid -->
    <div class="projects-grid" id="projectsGrid">
      <?php foreach ($projects as $p):
        $techList = array_filter(array_map('trim', explode(',', $p['technologies'])));
        $descShort = mb_strlen($p['description']) > 140
            ? mb_substr($p['description'], 0, 137) . '…'
            : $p['description'];
        $filterCats = $p['category'] ?? '';
      ?>
      <article class="project-card reveal"
               data-categories="<?= htmlspecialchars($filterCats) ?>"
               data-year="<?= htmlspecialchars((string)$p['project_year']) ?>">
        <div class="project-card-image">
          <?php if ($p['image']): ?>
          <img src="<?= htmlspecialchars($p['image']) ?>"
               alt="<?= htmlspecialchars($p['title']) ?>"
               loading="lazy" width="360" height="225">
          <?php else: ?>
          <div class="project-card-placeholder"></div>
          <?php endif; ?>
          <div class="project-card-overlay">
            <a href="project.php?id=<?= $p['id'] ?>" class="btn btn-primary btn-sm"
               data-en="View Details" data-ar="التفاصيل">View Details</a>
          </div>
        </div>
        <div class="project-card-body">
          <div class="project-card-meta">
            <span class="project-year"><?= htmlspecialchars((string)$p['project_year']) ?></span>
            <div class="project-links">
              <?php if ($p['demo_link']): ?>
              <a href="<?= htmlspecialchars($p['demo_link']) ?>" target="_blank" rel="noopener" aria-label="Live demo">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                  <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3"/>
                </svg>
              </a>
              <?php endif; ?>
              <?php if ($p['github_link']): ?>
              <a href="<?= htmlspecialchars($p['github_link']) ?>" target="_blank" rel="noopener" aria-label="GitHub">
                <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                  <path d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0 1 12 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0 0 22 12.017C22 6.484 17.522 2 12 2z"/>
                </svg>
              </a>
              <?php endif; ?>
            </div>
          </div>
          <h3 class="project-title">
            <a href="project.php?id=<?= $p['id'] ?>"
               data-en="<?= htmlspecialchars($p['title']) ?>"
               data-ar="<?= htmlspecialchars($p['title_ar'] ?: $p['title']) ?>">
              <?= htmlspecialchars($p['title']) ?>
            </a>
          </h3>
          <p class="project-desc"
             data-en="<?= htmlspecialchars($descShort) ?>"
             data-ar="<?= htmlspecialchars(mb_strlen($p['description_ar']) > 140 ? mb_substr($p['description_ar'], 0, 137) . '…' : ($p['description_ar'] ?: $descShort)) ?>">
            <?= htmlspecialchars($descShort) ?>
          </p>
          <div class="project-techs">
            <?php foreach (array_slice($techList, 0, 4) as $tech): ?>
            <span class="tech-tag"><?= htmlspecialchars($tech) ?></span>
            <?php endforeach; ?>
            <?php if (count($techList) > 4): ?>
            <span class="tech-tag tech-more">+<?= count($techList) - 4 ?></span>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════
     SERVICES
════════════════════════════════════════════════ -->
<section id="services" class="section services-section">
  <div class="container">
    <div class="section-label reveal" data-en="03 — Services" data-ar="٠٣ — الخدمات">03 — Services</div>
    <h2 class="section-title reveal" data-en="What I Do" data-ar="ماذا أفعل">What I Do</h2>
    <div class="services-grid">
      <?php
      $services = [
        [
          'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>',
          'en_title' => 'Web Development', 'ar_title' => 'تطوير الويب',
          'en_desc' => 'Full-stack web apps built with modern frameworks. Performant, scalable, and maintainable.',
          'ar_desc' => 'تطبيقات ويب متكاملة بأحدث الأطر. سريعة وقابلة للتوسع والصيانة.',
        ],
        [
          'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><path d="M8 12h8M12 8v8"/></svg>',
          'en_title' => 'UI/UX Design', 'ar_title' => 'تصميم واجهات',
          'en_desc' => 'User-centred design with a focus on clarity, accessibility and aesthetic delight.',
          'ar_desc' => 'تصميم يمحور المستخدم مع التركيز على الوضوح وسهولة الوصول والجماليات.',
        ],
        [
          'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
          'en_title' => 'API Development', 'ar_title' => 'تطوير الـ API',
          'en_desc' => 'RESTful and GraphQL APIs with authentication, documentation and performance in mind.',
          'ar_desc' => 'واجهات API بصيغتَي REST وGraphQL مع المصادقة والتوثيق والأداء.',
        ],
        [
          'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
          'en_title' => 'Consulting', 'ar_title' => 'الاستشارات',
          'en_desc' => 'Tech stack audits, architecture reviews and hands-on mentoring for your team.',
          'ar_desc' => 'مراجعة المكدس التقني والهندسة المعمارية والتوجيه العملي لفريقك.',
        ],
      ];
      foreach ($services as $i => $svc):
      ?>
      <div class="service-card reveal">
        <div class="service-icon"><?= $svc['icon'] ?></div>
        <h3 class="service-title" data-en="<?= htmlspecialchars($svc['en_title']) ?>" data-ar="<?= htmlspecialchars($svc['ar_title']) ?>">
          <?= htmlspecialchars($svc['en_title']) ?>
        </h3>
        <p class="service-desc" data-en="<?= htmlspecialchars($svc['en_desc']) ?>" data-ar="<?= htmlspecialchars($svc['ar_desc']) ?>">
          <?= htmlspecialchars($svc['en_desc']) ?>
        </p>
        <span class="service-number">0<?= $i + 1 ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════
     TESTIMONIALS
════════════════════════════════════════════════ -->
<section id="clients" class="section testimonials-section">
  <div class="container">
    <div class="section-label reveal" data-en="04 — Testimonials" data-ar="٠٤ — آراء العملاء">04 — Testimonials</div>
    <h2 class="section-title reveal" data-en="What Clients Say" data-ar="ماذا يقول العملاء">What Clients Say</h2>
    <div class="testimonials-grid">
      <?php
      $testimonials = [
        ['name' => 'Sarah Mitchell', 'role' => 'CEO, TechFlow Inc.', 'text' => 'Delivered an outstanding e-commerce platform ahead of schedule. The code quality was impeccable and the UI is something our customers love.', 'stars' => 5],
        ['name' => 'Ahmed Al-Rashid', 'role' => 'CTO, StartupHub', 'text' => 'Exceptional technical skills combined with great communication. Transformed our legacy system into a modern, performant application.', 'stars' => 5],
        ['name' => 'Lena Hoffmann', 'role' => 'Product Manager, DesignCo', 'text' => 'Brought our design vision to life with pixel-perfect precision. A rare developer who truly understands UI/UX principles.', 'stars' => 5],
      ];
      foreach ($testimonials as $t):
      ?>
      <div class="testimonial-card reveal">
        <div class="testimonial-stars">
          <?= str_repeat('★', $t['stars']) ?>
        </div>
        <p class="testimonial-text">"<?= htmlspecialchars($t['text']) ?>"</p>
        <div class="testimonial-author">
          <div class="testimonial-avatar"><?= htmlspecialchars(mb_substr($t['name'], 0, 1)) ?></div>
          <div>
            <div class="testimonial-name"><?= htmlspecialchars($t['name']) ?></div>
            <div class="testimonial-role"><?= htmlspecialchars($t['role']) ?></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════
     CONTACT
════════════════════════════════════════════════ -->
<section id="contact" class="section contact-section">
  <div class="container">
    <div class="section-label reveal" data-en="05 — Contact" data-ar="٠٥ — التواصل">05 — Contact</div>
    <div class="contact-grid">
      <div class="contact-info reveal">
        <h2 class="section-title" data-en="Let's Build Something Together" data-ar="لنبني شيئاً معاً">Let's Build Something Together</h2>
        <p class="contact-desc" data-en="Have a project in mind? I'd love to hear about it. Drop me a message and I'll get back within 24 hours." data-ar="هل لديك مشروع في ذهنك؟ أودّ أن أسمع عنه. أرسل لي رسالة وسأردّ خلال 24 ساعة.">
          Have a project in mind? I'd love to hear about it. Drop me a message and I'll get back within 24 hours.
        </p>
        <ul class="contact-details">
          <?php if ($settings['email']): ?>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="20" height="20"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            <a href="mailto:<?= htmlspecialchars($settings['email']) ?>"><?= htmlspecialchars($settings['email']) ?></a>
          </li>
          <?php endif; ?>
          <?php if ($settings['phone']): ?>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="20" height="20"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.38a2 2 0 0 1 1.97-2.18h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L7.91 8.5a16 16 0 0 0 6 6l.91-.91a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            <span><?= htmlspecialchars($settings['phone']) ?></span>
          </li>
          <?php endif; ?>
          <?php if ($settings['location']): ?>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="20" height="20"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <span><?= htmlspecialchars($settings['location']) ?></span>
          </li>
          <?php endif; ?>
        </ul>
        <div class="contact-social">
          <?php
          $socials = [
            'social_github'    => ['GitHub',    'M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0 1 12 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0 0 22 12.017C22 6.484 17.522 2 12 2z'],
            'social_linkedin'  => ['LinkedIn',  'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 0 1-2.063-2.065 2.064 2.064 0 1 1 2.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z'],
            'social_twitter'   => ['Twitter/X', 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.763l7.723-8.836L1.754 2.25H8.08l4.253 5.622zm-1.161 17.52h1.833L7.084 4.126H5.117z'],
            'social_instagram' => ['Instagram', 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z'],
          ];
          foreach ($socials as $key => [$label, $path]):
            if (!$settings[$key]) continue;
          ?>
          <a href="<?= htmlspecialchars($settings[$key]) ?>" target="_blank" rel="noopener" aria-label="<?= htmlspecialchars($label) ?>" class="social-icon">
            <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="<?= $path ?>"/></svg>
          </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Contact Form -->
      <div class="contact-form-wrap reveal">
        <form id="contactForm" class="contact-form" novalidate>
          <div class="form-row">
            <div class="form-group">
              <label for="cf-name" data-en="Name *" data-ar="الاسم *">Name *</label>
              <input type="text" id="cf-name" name="name" required
                     placeholder="John Doe"
                     data-placeholder-en="John Doe" data-placeholder-ar="محمد علي">
            </div>
            <div class="form-group">
              <label for="cf-email" data-en="Email *" data-ar="البريد الإلكتروني *">Email *</label>
              <input type="email" id="cf-email" name="email" required
                     placeholder="john@example.com"
                     data-placeholder-en="john@example.com" data-placeholder-ar="john@example.com">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="cf-phone" data-en="Phone" data-ar="الهاتف">Phone</label>
              <input type="tel" id="cf-phone" name="phone"
                     placeholder="+1 234 567 890"
                     data-placeholder-en="+1 234 567 890" data-placeholder-ar="+213 555 123 456">
            </div>
            <div class="form-group">
              <label for="cf-subject" data-en="Subject" data-ar="الموضوع">Subject</label>
              <input type="text" id="cf-subject" name="subject"
                     placeholder="Project Inquiry"
                     data-placeholder-en="Project Inquiry" data-placeholder-ar="استفسار مشروع">
            </div>
          </div>
          <div class="form-group">
            <label for="cf-budget" data-en="Budget" data-ar="الميزانية">Budget</label>
            <select id="cf-budget" name="budget">
              <option value=""      data-en="Select budget range" data-ar="اختر نطاق الميزانية">Select budget range</option>
              <option value="Under $1,000"       data-en="Under $1,000"       data-ar="أقل من $1,000">Under $1,000</option>
              <option value="$1,000 – $5,000"    data-en="$1,000 – $5,000"   data-ar="$1,000 – $5,000">$1,000 – $5,000</option>
              <option value="$5,000 – $10,000"   data-en="$5,000 – $10,000"  data-ar="$5,000 – $10,000">$5,000 – $10,000</option>
              <option value="$10,000 – $25,000"  data-en="$10,000 – $25,000" data-ar="$10,000 – $25,000">$10,000 – $25,000</option>
              <option value="$25,000+"           data-en="$25,000+"          data-ar="أكثر من $25,000">$25,000+</option>
              <option value="Let's discuss"      data-en="Let's discuss"      data-ar="نتفاوض">Let's discuss</option>
            </select>
          </div>
          <div class="form-group">
            <label for="cf-message" data-en="Message *" data-ar="الرسالة *">Message *</label>
            <textarea id="cf-message" name="message" required rows="5"
                      placeholder="Tell me about your project..."
                      data-placeholder-en="Tell me about your project..." data-placeholder-ar="أخبرني عن مشروعك..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-full" id="cfSubmit">
            <span data-en="Send Message" data-ar="إرسال الرسالة">Send Message</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
          </button>
          <div id="cfFeedback" class="form-feedback" role="alert" aria-live="polite"></div>
        </form>
      </div>
    </div>
  </div>
</section>

</main>

<!-- ═══════════════════════════════════════════════
     FOOTER
════════════════════════════════════════════════ -->
<footer class="footer">
  <div class="container footer-inner">
    <div class="footer-brand">
      <span class="footer-logo">G·B</span>
      <p data-en="Crafting digital experiences, one line at a time." data-ar="صناعة التجارب الرقمية، سطراً تلو الآخر.">Crafting digital experiences, one line at a time.</p>
    </div>
    <ul class="footer-links">
      <li><a href="#about"    data-href="#about"    data-en="About"    data-ar="عني">About</a></li>
      <li><a href="#projects" data-href="#projects" data-en="Projects" data-ar="المشاريع">Projects</a></li>
      <li><a href="#services" data-href="#services" data-en="Services" data-ar="الخدمات">Services</a></li>
      <li><a href="#contact"  data-href="#contact"  data-en="Contact"  data-ar="التواصل">Contact</a></li>
    </ul>
    <p class="footer-copy">
      &copy; <?= date('Y') ?> &mdash; <span data-en="All rights reserved." data-ar="جميع الحقوق محفوظة.">All rights reserved.</span>
    </p>
  </div>
</footer>

<!-- Back to Top -->
<button id="backToTop" class="back-to-top" aria-label="Back to top">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 15l-6-6-6 6"/></svg>
</button>

<script src="assets/js/main.js"></script>
<script src="assets/js/lang.js"></script>
</body>
</html>

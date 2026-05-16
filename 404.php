<?php
declare(strict_types=1);
http_response_code(404);

// Try to load settings for social links — fail gracefully
$settings = [];
try {
    require_once __DIR__ . '/config.php';
    $settings = getSettings();
} catch (Throwable $e) {
    // Silent fail — show 404 without DB
}

$requested = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>404 — Page Not Found</title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Syne:wght@400;500;600;700&family=DM+Mono:wght@400;500&display=swap"
        media="print" onload="this.media='all'">
  <script>
    (function(){
      var t = localStorage.getItem('portfolio-theme');
      if (!t) t = window.matchMedia('(prefers-color-scheme:light)').matches ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', t);
    })();
  </script>
  <style>
    /* ── Variables ── */
    :root {
      --bg:       #0d0f14;
      --bg2:      #12151c;
      --card:     #181b24;
      --text:     #e8eaf0;
      --muted:    #8890a4;
      --accent:   #5b8dee;
      --accent2:  #7aa3f5;
      --border:   rgba(255,255,255,.08);
      --glow:     rgba(91,141,238,.25);
      --mono:     'DM Mono', monospace;
      --heading:  'Playfair Display', Georgia, serif;
      --ui:       'Syne', system-ui, sans-serif;
    }
    [data-theme="light"] {
      --bg:     #f8f9fc;
      --bg2:    #ffffff;
      --card:   #ffffff;
      --text:   #1a1d27;
      --muted:  #4a5168;
      --accent: #3b6dd4;
      --border: rgba(0,0,0,.08);
      --glow:   rgba(59,109,212,.15);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 16px; scroll-behavior: smooth; }
    body {
      font-family: var(--ui);
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      overflow-x: hidden;
    }
    a { color: inherit; text-decoration: none; }

    /* ── Background effects ── */
    .bg-glow {
      position: fixed; inset: 0; pointer-events: none; z-index: 0;
      background:
        radial-gradient(ellipse 60% 50% at 20% 20%, rgba(91,141,238,.1) 0%, transparent 60%),
        radial-gradient(ellipse 40% 40% at 80% 80%, rgba(91,141,238,.06) 0%, transparent 50%);
    }
    .bg-noise {
      position: fixed; inset: 0; pointer-events: none; z-index: 0; opacity: .03;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='300' height='300' filter='url(%23n)'/%3E%3C/svg%3E");
    }

    /* ── Main layout ── */
    .page {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 40px 24px;
      position: relative;
      z-index: 1;
      text-align: center;
    }

    /* ── 404 number ── */
    .error-number {
      font-family: var(--heading);
      font-size: clamp(7rem, 25vw, 14rem);
      font-weight: 700;
      line-height: .9;
      letter-spacing: -.02em;
      background: linear-gradient(135deg, var(--accent) 0%, var(--accent2) 50%, rgba(91,141,238,.3) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      position: relative;
      animation: floatUp .8s cubic-bezier(.22,1,.36,1) both;
      user-select: none;
    }
    .error-number::after {
      content: '404';
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg, var(--accent) 0%, var(--accent2) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      filter: blur(32px);
      opacity: .35;
      z-index: -1;
    }

    /* ── Content ── */
    .error-content {
      margin-top: 24px;
      animation: floatUp .8s cubic-bezier(.22,1,.36,1) .15s both;
    }
    .error-tag {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-family: var(--mono);
      font-size: .72rem;
      letter-spacing: .12em;
      text-transform: uppercase;
      color: var(--accent);
      background: rgba(91,141,238,.1);
      border: 1px solid rgba(91,141,238,.25);
      padding: 5px 14px;
      border-radius: 100px;
      margin-bottom: 20px;
    }
    .error-title {
      font-family: var(--heading);
      font-size: clamp(1.6rem, 4vw, 2.8rem);
      font-weight: 700;
      line-height: 1.2;
      margin-bottom: 14px;
    }
    .error-title em { font-style: italic; color: var(--accent); }
    .error-desc {
      color: var(--muted);
      font-size: 1rem;
      line-height: 1.75;
      max-width: 460px;
      margin: 0 auto 32px;
    }

    /* ── URL display ── */
    .error-url {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-family: var(--mono);
      font-size: .78rem;
      color: var(--muted);
      background: var(--card);
      border: 1px solid var(--border);
      padding: 8px 16px;
      border-radius: 8px;
      margin-bottom: 36px;
      max-width: 100%;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .error-url svg { flex-shrink: 0; opacity: .6; }

    /* ── Buttons ── */
    .error-actions {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
      justify-content: center;
      margin-bottom: 48px;
      animation: floatUp .8s cubic-bezier(.22,1,.36,1) .3s both;
    }
    .btn {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 12px 28px; border-radius: 100px;
      font-family: var(--ui); font-size: .9rem; font-weight: 600;
      cursor: pointer; border: none; transition: all .3s ease;
      white-space: nowrap;
    }
    .btn-primary { background: var(--accent); color: #fff; }
    .btn-primary:hover { background: var(--accent2); transform: translateY(-2px); box-shadow: 0 8px 24px var(--glow); }
    .btn-ghost {
      background: transparent; color: var(--text);
      border: 1px solid var(--border);
    }
    .btn-ghost:hover { border-color: var(--accent); color: var(--accent); transform: translateY(-2px); }

    /* ── Quick links ── */
    .quick-links {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      justify-content: center;
      animation: floatUp .8s cubic-bezier(.22,1,.36,1) .45s both;
    }
    .quick-link {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 7px 16px;
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 100px;
      font-size: .82rem;
      color: var(--muted);
      transition: all .25s ease;
    }
    .quick-link:hover { border-color: var(--accent); color: var(--accent); background: rgba(91,141,238,.06); }
    .quick-link svg { width: 14px; height: 14px; }

    /* ── Footer ── */
    footer {
      position: relative; z-index: 1;
      padding: 20px 24px;
      text-align: center;
      font-size: .78rem;
      color: var(--muted);
      border-top: 1px solid var(--border);
    }
    footer a { color: var(--accent); }
    footer a:hover { color: var(--accent2); }

    /* ── Animations ── */
    @keyframes floatUp {
      from { opacity: 0; transform: translateY(24px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* ── Responsive ── */
    @media (max-width: 480px) {
      .error-actions { flex-direction: column; align-items: center; }
      .btn { width: 100%; justify-content: center; }
    }
  </style>
</head>
<body>

<div class="bg-glow"></div>
<div class="bg-noise"></div>

<main class="page">

  <div class="error-number">404</div>

  <div class="error-content">
    <div class="error-tag">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12">
        <circle cx="12" cy="12" r="10"/>
        <line x1="12" y1="8" x2="12" y2="12"/>
        <line x1="12" y1="16" x2="12.01" y2="16"/>
      </svg>
      Page Not Found
    </div>

    <h1 class="error-title">
      Looks like you're<br><em>lost in space</em>
    </h1>

    <p class="error-desc">
      The page you're looking for doesn't exist, was moved, or the URL might have a typo.
    </p>

    <?php if ($requested && $requested !== '/'): ?>
    <div class="error-url">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
      </svg>
      <?= $requested ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="error-actions">
    <a href="/" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
      Go Home
    </a>
    <button onclick="history.back()" class="btn btn-ghost">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
        <path d="M19 12H5M12 5l-7 7 7 7"/>
      </svg>
      Go Back
    </button>
  </div>

  <div class="quick-links">
    <a href="/#about" class="quick-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
      </svg>
      About
    </a>
    <a href="/#projects" class="quick-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>
      </svg>
      Projects
    </a>
    <a href="/#services" class="quick-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/>
      </svg>
      Services
    </a>
    <a href="/#contact" class="quick-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
        <polyline points="22,6 12,13 2,6"/>
      </svg>
      Contact
    </a>
  </div>

</main>

<footer>
  <p>
    &copy; <?= date('Y') ?> G·B &mdash;
    <a href="/">Back to portfolio</a>
    <?php if (!empty($settings['email'])): ?>
    &middot; <a href="mailto:<?= htmlspecialchars($settings['email']) ?>"><?= htmlspecialchars($settings['email']) ?></a>
    <?php endif; ?>
  </p>
</footer>

</body>
</html>

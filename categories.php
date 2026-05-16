<!-- admin_styles.php — Shared CSS/meta for admin panel -->
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/svg+xml" href="../favicon.svg">
<script>
  // Prevent theme flash on front-end pages (no-op in admin, always dark)
  (function(){
    var t=localStorage.getItem('portfolio-theme');
    if(t) document.documentElement.setAttribute('data-theme', t);
  })();
</script>
<style>
/* ── Admin CSS Variables ────────────────────────────────── */
:root {
  --admin-bg:      #0d1117;
  --admin-sidebar: #161b22;
  --admin-card:    #21262d;
  --admin-border:  #30363d;
  --admin-text:    #c9d1d9;
  --admin-muted:   #8b949e;
  --admin-accent:  #5b8dee;
  --admin-accent-hover: #7aa3f5;
  --admin-danger:  #f85149;
  --admin-success: #3fb950;
  --admin-warning: #d29922;
  --sidebar-w:     240px;
  --header-h:      60px;
  --radius:        8px;
  --transition:    0.2s ease;
}

/* ── Reset ──────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { font-size: 15px; }
body {
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  background: var(--admin-bg);
  color: var(--admin-text);
  line-height: 1.6;
}
a { color: var(--admin-accent); text-decoration: none; }
a:hover { color: var(--admin-accent-hover); }
img { max-width: 100%; height: auto; display: block; }
ul { list-style: none; }

/* ── Layout ─────────────────────────────────────────────── */
.admin-wrapper { display: flex; min-height: 100vh; }
.admin-sidebar {
  width: var(--sidebar-w);
  background: var(--admin-sidebar);
  border-right: 1px solid var(--admin-border);
  position: fixed;
  top: 0; bottom: 0; left: 0;
  overflow-y: auto;
  z-index: 200;
  display: flex;
  flex-direction: column;
}
.admin-main {
  margin-left: var(--sidebar-w);
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}
.admin-header {
  height: var(--header-h);
  background: var(--admin-sidebar);
  border-bottom: 1px solid var(--admin-border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 24px;
  position: sticky;
  top: 0;
  z-index: 100;
}
.admin-content { padding: 28px 24px; flex: 1; }

/* ── Sidebar Brand ──────────────────────────────────────── */
.sidebar-brand {
  padding: 20px 16px;
  border-bottom: 1px solid var(--admin-border);
  display: flex;
  align-items: center;
  gap: 10px;
}
.sidebar-brand-name {
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--admin-accent);
  font-family: Georgia, serif;
}
.sidebar-brand-sub {
  font-size: .7rem;
  color: var(--admin-muted);
  margin-top: 1px;
}

/* ── Sidebar Nav ────────────────────────────────────────── */
.sidebar-nav { padding: 12px 8px; flex: 1; }
.sidebar-nav-label {
  font-size: .65rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .1em;
  color: var(--admin-muted);
  padding: 12px 10px 6px;
  margin-top: 4px;
}
.sidebar-nav a {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px 10px;
  border-radius: var(--radius);
  color: var(--admin-muted);
  font-size: .88rem;
  font-weight: 500;
  transition: all var(--transition);
  margin-bottom: 2px;
}
.sidebar-nav a:hover,
.sidebar-nav a.active {
  background: rgba(91,141,238,.1);
  color: var(--admin-text);
}
.sidebar-nav a.active { color: var(--admin-accent); }
.sidebar-nav svg { width: 16px; height: 16px; flex-shrink: 0; }

.sidebar-badge {
  margin-left: auto;
  background: var(--admin-danger);
  color: #fff;
  font-size: .65rem;
  font-weight: 700;
  padding: 2px 6px;
  border-radius: 100px;
  min-width: 18px;
  text-align: center;
}

.sidebar-footer {
  padding: 12px 8px;
  border-top: 1px solid var(--admin-border);
}
.sidebar-footer a {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px 10px;
  border-radius: var(--radius);
  color: var(--admin-muted);
  font-size: .88rem;
  transition: all var(--transition);
}
.sidebar-footer a:hover { color: var(--admin-danger); background: rgba(248,81,73,.1); }

/* ── Header Elements ────────────────────────────────────── */
.header-title { font-size: 1rem; font-weight: 600; }
.header-actions { display: flex; align-items: center; gap: 12px; }
.header-actions a {
  font-size: .82rem;
  color: var(--admin-muted);
  display: flex;
  align-items: center;
  gap: 6px;
  transition: color var(--transition);
}
.header-actions a:hover { color: var(--admin-accent); }

/* ── Cards ──────────────────────────────────────────────── */
.card {
  background: var(--admin-card);
  border: 1px solid var(--admin-border);
  border-radius: var(--radius);
  overflow: hidden;
}
.card-header {
  padding: 16px 20px;
  border-bottom: 1px solid var(--admin-border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
.card-title { font-size: .95rem; font-weight: 600; }
.card-body { padding: 20px; }

/* ── Stat Cards ─────────────────────────────────────────── */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 16px;
  margin-bottom: 28px;
}
.stat-card {
  background: var(--admin-card);
  border: 1px solid var(--admin-border);
  border-radius: var(--radius);
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 16px;
}
.stat-card-icon {
  width: 44px; height: 44px;
  border-radius: var(--radius);
  background: rgba(91,141,238,.12);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--admin-accent);
  flex-shrink: 0;
}
.stat-card-icon svg { width: 22px; height: 22px; }
.stat-card-value { font-size: 1.7rem; font-weight: 700; line-height: 1; }
.stat-card-label { font-size: .78rem; color: var(--admin-muted); margin-top: 3px; }

/* ── Tables ─────────────────────────────────────────────── */
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: .88rem; }
thead th {
  text-align: left;
  padding: 10px 14px;
  font-size: .72rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .07em;
  color: var(--admin-muted);
  border-bottom: 1px solid var(--admin-border);
  white-space: nowrap;
}
tbody tr {
  border-bottom: 1px solid rgba(48,54,61,.6);
  transition: background var(--transition);
}
tbody tr:hover { background: rgba(255,255,255,.03); }
tbody tr:last-child { border-bottom: none; }
td { padding: 12px 14px; vertical-align: middle; }
td.actions { display: flex; gap: 8px; align-items: center; white-space: nowrap; }

.project-thumb {
  width: 56px; height: 40px;
  object-fit: cover;
  border-radius: 4px;
  border: 1px solid var(--admin-border);
}
.project-thumb-placeholder {
  width: 56px; height: 40px;
  background: var(--admin-bg);
  border-radius: 4px;
  border: 1px solid var(--admin-border);
}
tr.dragging { opacity: .5; background: rgba(91,141,238,.05); }
tr[draggable="true"] { cursor: grab; }
tr[draggable="true"]:active { cursor: grabbing; }
.drag-handle { color: var(--admin-muted); cursor: grab; padding: 4px; }

/* ── Buttons ────────────────────────────────────────────── */
.btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 18px;
  border-radius: 6px;
  font-size: .85rem;
  font-weight: 500;
  cursor: pointer;
  border: 1px solid transparent;
  transition: all var(--transition);
  font-family: inherit;
  white-space: nowrap;
}
.btn-primary { background: var(--admin-accent); color: #fff; }
.btn-primary:hover { background: var(--admin-accent-hover); }
.btn-danger  { background: transparent; color: var(--admin-danger); border-color: var(--admin-danger); }
.btn-danger:hover  { background: rgba(248,81,73,.1); }
.btn-success { background: var(--admin-success); color: #fff; }
.btn-ghost { background: transparent; color: var(--admin-muted); border-color: var(--admin-border); }
.btn-ghost:hover { color: var(--admin-text); border-color: rgba(255,255,255,.2); }
.btn-sm { padding: 5px 12px; font-size: .78rem; }
.btn svg { width: 15px; height: 15px; }

/* ── Forms ──────────────────────────────────────────────── */
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group.full { grid-column: 1 / -1; }
label {
  font-size: .78rem;
  font-weight: 600;
  color: var(--admin-muted);
  text-transform: uppercase;
  letter-spacing: .04em;
}
input[type="text"], input[type="url"], input[type="number"],
input[type="email"], input[type="password"],
textarea, select {
  background: var(--admin-bg);
  border: 1px solid var(--admin-border);
  border-radius: 6px;
  padding: 9px 12px;
  color: var(--admin-text);
  font-size: .88rem;
  font-family: inherit;
  transition: border-color var(--transition);
  width: 100%;
}
input:focus, textarea:focus, select:focus {
  outline: none;
  border-color: var(--admin-accent);
  box-shadow: 0 0 0 3px rgba(91,141,238,.15);
}
textarea { resize: vertical; min-height: 110px; }
select { cursor: pointer; }

/* Image preview */
.image-preview {
  width: 100%; max-width: 240px;
  aspect-ratio: 16/10;
  object-fit: cover;
  border-radius: var(--radius);
  border: 1px solid var(--admin-border);
  margin-top: 10px;
}
.image-preview-placeholder {
  width: 100%; max-width: 240px;
  aspect-ratio: 16/10;
  background: var(--admin-bg);
  border: 2px dashed var(--admin-border);
  border-radius: var(--radius);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--admin-muted);
  font-size: .82rem;
  margin-top: 10px;
}

/* Category chips */
.category-chips { display: flex; flex-wrap: wrap; gap: 8px; }
.category-chip {
  padding: 6px 14px;
  border: 1px solid var(--admin-border);
  border-radius: 100px;
  font-size: .82rem;
  cursor: pointer;
  background: transparent;
  color: var(--admin-muted);
  transition: all var(--transition);
  font-family: inherit;
}
.category-chip.selected {
  background: rgba(91,141,238,.15);
  border-color: var(--admin-accent);
  color: var(--admin-accent);
}
input[type="hidden"].chip-input { display: none; }

/* ── Flash Messages ─────────────────────────────────────── */
.alert {
  padding: 12px 16px;
  border-radius: var(--radius);
  font-size: .88rem;
  font-weight: 500;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 10px;
}
.alert-success { background: rgba(63,185,80,.1); border: 1px solid rgba(63,185,80,.3); color: var(--admin-success); }
.alert-error   { background: rgba(248,81,73,.1);  border: 1px solid rgba(248,81,73,.3);  color: var(--admin-danger); }
.alert-warning { background: rgba(210,153,34,.1); border: 1px solid rgba(210,153,34,.3); color: var(--admin-warning); }
.alert-info    { background: rgba(91,141,238,.1); border: 1px solid rgba(91,141,238,.3); color: var(--admin-accent); }

/* ── Badges ─────────────────────────────────────────────── */
.badge {
  display: inline-block;
  padding: 2px 8px;
  border-radius: 100px;
  font-size: .7rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .05em;
}
.badge-unread { background: rgba(248,81,73,.15); color: var(--admin-danger); }
.badge-read   { background: rgba(63,185,80,.1);  color: var(--admin-success); }

/* ── Page Header ────────────────────────────────────────── */
.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 24px;
  gap: 16px;
  flex-wrap: wrap;
}
.page-title { font-size: 1.35rem; font-weight: 700; }
.page-sub {
  font-size: .82rem;
  color: var(--admin-muted);
  margin-top: 2px;
}

/* ── Gallery multi-upload preview ──────────────────────── */
.gallery-previews {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 10px;
}
.gallery-preview-item {
  position: relative;
  width: 90px; height: 70px;
}
.gallery-preview-item img {
  width: 100%; height: 100%;
  object-fit: cover;
  border-radius: 4px;
  border: 1px solid var(--admin-border);
}
.gallery-preview-item button {
  position: absolute;
  top: -5px; right: -5px;
  width: 18px; height: 18px;
  background: var(--admin-danger);
  color: #fff;
  border: none;
  border-radius: 50%;
  font-size: .7rem;
  cursor: pointer;
  line-height: 1;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* ── Unread row ─────────────────────────────────────────── */
tr.unread { background: rgba(91,141,238,.04); }

/* ── Mobile Hamburger Button ────────────────────────────── */
.admin-menu-btn {
  display: none;
  align-items: center;
  justify-content: center;
  width: 38px; height: 38px;
  background: var(--admin-card);
  border: 1px solid var(--admin-border);
  border-radius: var(--radius);
  color: var(--admin-text);
  cursor: pointer;
  flex-shrink: 0;
}
.admin-menu-btn svg { width: 18px; height: 18px; }

/* Sidebar overlay */
.sidebar-overlay {
  display: none;
  position: fixed; inset: 0;
  background: rgba(0,0,0,.6);
  z-index: 199;
  backdrop-filter: blur(2px);
}
.sidebar-overlay.visible { display: block; }

/* ── Responsive ─────────────────────────────────────────── */
@media (max-width: 768px) {
  /* Sidebar: hidden off-screen, slides in */
  .admin-sidebar {
    transform: translateX(-100%);
    transition: transform .25s ease;
    z-index: 200;
  }
  .admin-sidebar.open { transform: translateX(0); }

  /* Main content: full width */
  .admin-main { margin-left: 0; }

  /* Header: show hamburger */
  .admin-menu-btn { display: flex; }
  .admin-header { padding: 0 16px; gap: 12px; }
  .header-title { font-size: .92rem; }

  /* Content padding */
  .admin-content { padding: 16px; }

  /* Forms */
  .form-grid { grid-template-columns: 1fr; }

  /* Stats: 2 columns on mobile */
  .stats-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
  .stat-card { padding: 14px; gap: 10px; }
  .stat-card-value { font-size: 1.4rem; }

  /* Page header: stack on mobile */
  .page-header { flex-direction: column; align-items: flex-start; gap: 10px; }
  .page-header > div:last-child { width: 100%; }
  .page-header .btn { width: 100%; justify-content: center; }

  /* Tables: horizontal scroll */
  .table-wrap { -webkit-overflow-scrolling: touch; }
  td, th { padding: 8px 10px; font-size: .80rem; }

  /* Cards */
  .card-header { padding: 12px 14px; flex-wrap: wrap; gap: 8px; }
  .card-body { padding: 14px; }

  /* Two-column grids used in dashboard/categories → stack */
  [style*="grid-template-columns: 1fr 1fr"],
  [style*="grid-template-columns:1fr 1fr"] {
    grid-template-columns: 1fr !important;
  }

  /* Add/Edit project sidebar → stack */
  [style*="grid-template-columns: 1fr 320px"],
  [style*="grid-template-columns:1fr 320px"],
  [style*="grid-template-columns: 1fr 380px"],
  [style*="grid-template-columns:1fr 380px"] {
    grid-template-columns: 1fr !important;
  }

  /* Messages layout */
  [style*="grid-template-columns: 360px 1fr"],
  [style*="grid-template-columns:360px 1fr"] {
    grid-template-columns: 1fr !important;
  }

  /* Alerts */
  .alert { font-size: .82rem; padding: 10px 12px; }

  /* Buttons in table actions */
  td.actions { flex-wrap: wrap; gap: 6px; }
  td.actions .btn { padding: 4px 10px; font-size: .75rem; }
}

@media (max-width: 480px) {
  .stats-grid { grid-template-columns: 1fr; }
  html { font-size: 14px; }
}

  /* ── Pagination active page ─────────────────────────────── */
  a.btn.btn-primary { background: var(--admin-accent); color: #fff; border-color: var(--admin-accent); }

  /* ── Admin search input ─────────────────────────────────── */
  .admin-search-form input[type="text"] {
    background: var(--admin-card);
    border: 1px solid var(--admin-border);
    border-radius: 6px;
    padding: 8px 12px;
    color: var(--admin-text);
    font-family: inherit;
    font-size: .88rem;
    transition: border-color .2s;
    width: 100%;
  }
  .admin-search-form input[type="text"]:focus {
    outline: none;
    border-color: var(--admin-accent);
    box-shadow: 0 0 0 3px rgba(91,141,238,.15);
  }
  .admin-search-form { display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap; align-items: center; }
  @media (max-width: 768px) { .admin-search-form { flex-direction: column; } }


  /* ── Loading state for buttons ──────────────────────────── */
  .btn[disabled] { opacity: .6; cursor: not-allowed; }

  /* ── Better focus styles for accessibility ──────────────── */
  :focus-visible {
    outline: 2px solid var(--admin-accent);
    outline-offset: 2px;
    border-radius: 4px;
  }

  /* ── Smooth transitions for page elements ───────────────── */
  .card, .stat-card, .alert {
    transition: border-color .2s, box-shadow .2s;
  }

  /* ── Badge count animation ──────────────────────────────── */
  .sidebar-badge {
    animation: badgePop .3s cubic-bezier(.175,.885,.32,1.275) both;
  }
  @keyframes badgePop {
    from { transform: scale(0); }
    to   { transform: scale(1); }
  }

  /* ── Scrollbar for admin ────────────────────────────────── */
  ::-webkit-scrollbar       { width: 5px; height: 5px; }
  ::-webkit-scrollbar-track { background: var(--admin-bg); }
  ::-webkit-scrollbar-thumb { background: var(--admin-border); border-radius: 3px; }
  ::-webkit-scrollbar-thumb:hover { background: var(--admin-muted); }

</style>

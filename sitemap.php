<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

// Dynamic sitemap
$domain = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc><?= htmlspecialchars($domain) ?>/</loc>
    <changefreq>weekly</changefreq>
    <priority>1.0</priority>
  </url>
  <?php foreach (getProjects() as $p): ?>
  <url>
    <loc><?= htmlspecialchars($domain) ?>/project.php?id=<?= (int)$p['id'] ?></loc>
    <lastmod><?= htmlspecialchars(date('Y-m-d', strtotime($p['created_at']))) ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.8</priority>
  </url>
  <?php endforeach; ?>
</urlset>

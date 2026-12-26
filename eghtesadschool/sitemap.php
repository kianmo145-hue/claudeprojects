<?php
require __DIR__ . '/app/site.php';
base('home'); header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach (array_keys(PAGES) as $p) echo '<url><loc>', e(origin() . url($p)), "</loc></url>\n";
foreach (rows('news') as $r) if ($r['body'] !== '' && $r['id']) echo '<url><loc>', e(origin() . url('news', (int)$r['id'])), '</loc><lastmod>', gmdate('Y-m-d', (int)$r['at']), "</lastmod></url>\n";
echo "</urlset>\n";

<?php
// خروجی عمومی و فقط‌خواندنی برای صفحهٔ سایت: تنها کلاس‌های منتشرشده.
declare(strict_types=1);
require __DIR__ . '/../app/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache');
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) { http_response_code(405); exit('{}'); }
try {
    $rows = q('SELECT title,level,season,year,teacher,days,hours,capacity,state,note,link,top FROM courses WHERE shown=1 AND gone IS NULL ORDER BY pos,id')->fetchAll();
    foreach ($rows as &$r) { $r['level'] = (int)$r['level']; $r['top'] = (bool)$r['top']; $r['season'] = $r['season'] ? SEASONS[$r['season']] : ''; $r['stateText'] = $r['state'] ? STATES[$r['state']] : ''; }
    $t = []; foreach (TEXTS as $k => $_) $t[$k] = text($k);
    echo json_encode(['courses' => $rows, 'texts' => $t], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $x) { error_log((string)$x); http_response_code(500); echo '{}'; }

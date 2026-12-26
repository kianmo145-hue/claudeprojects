<?php
// شمارش ساده و بی‌نام بازدید: فقط روز، نام صفحه و تعداد.
require __DIR__ . '/../app/site.php';
http_response_code(204); header('Cache-Control: no-store');
$p = str_in($_GET, 'p', 12);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset(PAGES[$p]) || !same_site() || preg_match('/bot|crawl|spider|headless/i', $_SERVER['HTTP_USER_AGENT'] ?? 'bot')) exit;
try {
    $d = (new DateTime('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    q('INSERT OR IGNORE INTO hits VALUES(?,?,0)', [$d, $p]); q('UPDATE hits SET n=n+1 WHERE day=? AND page=?', [$d, $p]);
} catch (Throwable $x) { error_log((string)$x); }

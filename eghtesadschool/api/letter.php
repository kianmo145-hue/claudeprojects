<?php
// عضویت خبرنامه؛ فقط وقتی از پنل روشن شده باشد.
require __DIR__ . '/../app/site.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
$say = function (int $c, string $m) { http_response_code($c); exit(json_encode(['message' => $m], JSON_UNESCAPED_UNICODE)); };
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !set('letter')) $say(404, 'در دسترس نیست.');
    if (!same_site()) $say(403, 'صفحه را دوباره باز کنید.');
    $m = mb_strtolower(str_in($_POST, 'mail', 120)); if (!filter_var($m, FILTER_VALIDATE_EMAIL)) $say(422, 'ایمیل را کامل بنویسید، مثل name@example.com');
    if (too_many('letter', 5)) $say(429, 'لطفاً ۱۵ دقیقه دیگر دوباره امتحان کنید.');
    q('INSERT OR IGNORE INTO subs VALUES(?,?)', [$m, time()]); $say(200, 'ثبت شد. ممنون از شما.');
} catch (Throwable $x) { error_log((string)$x); $say(500, 'ثبت نشد. لطفاً دوباره امتحان کنید.'); }

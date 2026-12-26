<?php
// هستهٔ مشترک: پایگاه داده، نشست، ورود، و اعتبارسنجی. مستقیم از وب باز نمی‌شود.
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'lib.php') { http_response_code(404); exit; }

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

const IDLE = 1800;            // خروج خودکار پس از ۳۰ دقیقه بی‌کاری
const LIFE = 28800;           // سقف عمر هر ورود: ۸ ساعت
const TRIES = 5;              // تلاش ناموفق مجاز برای هر نشانی
const WINDOW = 900;           // در هر ۱۵ دقیقه
const MIN_PASS = 12;

const LEVELS = [0 => 'هر دو دوره', 1 => 'متوسطه اول', 2 => 'متوسطه دوم'];
const SEASONS = ['' => 'بدون فصل', 'spring' => 'بهار', 'summer' => 'تابستان', 'autumn' => 'پاییز', 'winter' => 'زمستان'];
const STATES = ['' => 'نشان نده', 'open' => 'ثبت‌نام باز است', 'soon' => 'به‌زودی', 'full' => 'تکمیل شد', 'done' => 'پایان یافته'];
// تنظیمات قابل ویرایش از پنل: کلید => [عنوان، مقدار اولیه، نوع، راهنما]
const SETTINGS = [
    'متن دوره‌ها و معرفی' => [
        'levels_lead' => ['جملهٔ بالای صفحهٔ دوره‌ها', 'از پایهٔ هفتم تا دوازدهم در خدمت دانش‌آموزان پسر هستیم.', 'area', ''],
        'level1' => ['متوسطه اول', 'علاوه بر درس‌های مدرسه، هر فصل کلاس مهارتی داریم. نمرهٔ مهارت هر ماه ثبت می‌شود و خانواده‌ها می‌توانند آن را در سامانه ببینند.', 'area', ''],
        'level2' => ['متوسطه دوم', 'هر سه رشته را داریم، ولی بیشترین تمرکز ما روی ریاضی است. دانش‌آموزان ریاضی، درس اقتصاد و مدیریت هم می‌خوانند.', 'area', ''],
        'about' => ['دربارهٔ مدرسه', "دبیرستان اقتصاد یک مدرسهٔ پسرانه در جنوب اصفهان است و به مجموعهٔ اصفهان سیتی سنتر وابسته است.\n\nمدرسه کنار سازمان فنی و حرفه‌ای استان قرار دارد و دانش‌آموزان از کارگاه‌ها و آزمایشگاه‌های آن هم استفاده می‌کنند. خط شمال به جنوب مترو هم نزدیک مدرسه است.", 'area', 'هر پاراگراف را با یک خط خالی جدا کنید.'],
        'video' => ['ویدیوی معرفی', '', 'video', 'نشانی ویدیو در آپارات، مثل https://www.aparat.com/v/abc12. خالی باشد، بخش ویدیو نشان داده نمی‌شود.'],
    ],
    'راه‌های تماس' => [
        'phone' => ['تلفن', '03136703630', 'tel', ''],
        'email' => ['ایمیل', 'info@eghtesadschool.ir', 'email', ''],
        'address' => ['نشانی', 'اصفهان، خیابان هزار جریب، خیابان کارگر، جنب سازمان فنی و حرفه‌ای استان اصفهان', 'area', ''],
        'map' => ['پیوند نقشه', 'https://www.google.com/maps/search/?api=1&query=%D8%AF%D8%A8%DB%8C%D8%B1%D8%B3%D8%AA%D8%A7%D9%86+%D8%A7%D9%82%D8%AA%D8%B5%D8%A7%D8%AF+%D8%A7%D8%B5%D9%81%D9%87%D8%A7%D9%86', 'url', 'می‌توانید پیوند مدرسه در نشان یا بلد را بگذارید.'],
    ],
    'پیام‌رسان و شبکه‌های اجتماعی' => [
        'eitaa' => ['ایتا', '', 'url', 'هر کدام خالی باشد، در سایت دیده نمی‌شود.'], 'bale' => ['بله', '', 'url', ''], 'whatsapp' => ['واتساپ', '', 'url', ''],
        'telegram' => ['تلگرام', '', 'url', ''], 'instagram' => ['اینستاگرام', '', 'url', ''], 'aparat' => ['کانال آپارات', '', 'url', ''],
    ],
    'سامانه‌های مدرسه' => [
        'sys_online' => ['آموزش آنلاین', 'https://eghtesadschool.ir/', 'url', ''], 'sys_1' => ['سامانهٔ متوسطه اول', 'https://eghtesadschool.ir/', 'url', ''], 'sys_2' => ['سامانهٔ متوسطه دوم', 'https://eghtesadschool.ir/', 'url', ''],
    ],
    'خبرنامه' => [
        'letter' => ['فرم عضویت در سایت نشان داده شود', '', 'check', 'فقط وقتی روشن کنید که کسی قرار است واقعاً خبرنامه بفرستد. نشانی‌ها در بخش «پیام‌ها» جمع می‌شوند.'],
    ],
];
// محتوای فهرستی: هر نوع با فیلدهای خودش
const KINDS = [
    'news' => ['اخبار و نوشته‌ها', ['title' => 'عنوان', 'date' => 'تاریخ', 'sub' => 'خلاصهٔ یک‌خطی', 'body' => 'متن کامل', 'link' => 'پیوند بیرونی', 'image' => 'تصویر', 'alt' => 'توضیح تصویر'], 'اگر متن کامل بنویسید، خبر صفحهٔ خودش را دارد. وگرنه به پیوند بیرونی می‌رود.'],
    'faq' => ['سؤال‌های متداول', ['title' => 'سؤال', 'body' => 'پاسخ'], ''],
    'team' => ['همکاران مدرسه', ['title' => 'نام', 'sub' => 'سمت', 'body' => 'توضیح کوتاه', 'image' => 'عکس'], ''],
    'work' => ['کارهای دانش‌آموزان', ['title' => 'عنوان', 'sub' => 'کلاس یا سال', 'body' => 'توضیح', 'link' => 'پیوند', 'image' => 'تصویر', 'alt' => 'توضیح تصویر'], 'نام کامل یا عکس دانش‌آموز را فقط با اجازهٔ خانواده بگذارید.'],
    'voice' => ['نظر خانواده‌ها', ['title' => 'نام', 'sub' => 'نسبت، مثل پدر دانش‌آموز پایهٔ نهم', 'body' => 'متن نظر'], 'فقط نظر واقعی و با اجازهٔ گوینده.'],
    'partner' => ['همکاران و حامیان', ['title' => 'نام', 'link' => 'سایت', 'image' => 'لوگو'], ''],
    'permit' => ['مجوزها', ['title' => 'نام مجوز', 'sub' => 'شماره یا مرجع صدور', 'link' => 'پیوند استعلام', 'image' => 'تصویر'], ''],
];

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function fa($s): string { return strtr((string)$s, array_combine(range(0, 9), ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'])); }
function en($s): string {
    return strtr((string)$s, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
}

// داده‌ها ترجیحاً بیرون از پوشهٔ عمومی سایت می‌مانند.
function data_dir(): string {
    static $dir;
    if ($dir) return $dir;
    $set = getenv('EGHTESAD_DATA');
    if (!$set && is_file(__DIR__ . '/config.php')) $set = (require __DIR__ . '/config.php')['data'] ?? '';
    if (!$set) {
        $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
        $up = $root ? dirname($root) : '';
        $set = $up && $up !== '/' && (is_dir("$up/eghtesad-data") || is_writable($up)) ? "$up/eghtesad-data" : __DIR__ . '/data';
    }
    $old = umask(0077);
    if (!is_dir($set) && !mkdir($set, 0700, true) && !is_dir($set)) throw new RuntimeException('data directory is not writable');
    if (!is_file("$set/.htaccess")) copy(__DIR__ . '/.htaccess', "$set/.htaccess");
    if (!is_file("$set/index.html")) file_put_contents("$set/index.html", '');
    if (!is_dir("$set/sessions")) mkdir("$set/sessions", 0700);
    umask($old);
    return $dir = $set;
}

function db(): PDO {
    static $db;
    if ($db) return $db;
    $dir = data_dir();
    $lock = fopen("$dir/.lock", 'c'); flock($lock, LOCK_EX);
    $old = umask(0077);
    // نام فایل حدس‌زدنی نیست، تا حتی روی هاست بدتنظیم هم دانلود نشود
    $file = glob("$dir/school-*.sqlite")[0] ?? "$dir/school-" . bin2hex(random_bytes(12)) . '.sqlite';
    $new = !is_file($file);
    $db = new PDO("sqlite:$file", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]);
    $db->exec('PRAGMA foreign_keys=ON; PRAGMA secure_delete=ON');
    if ($new) {
        $db->beginTransaction();
        $db->exec("CREATE TABLE admin(id INTEGER PRIMARY KEY CHECK(id=1), user TEXT NOT NULL, pass TEXT NOT NULL, totp TEXT, step INTEGER NOT NULL DEFAULT 0, ver INTEGER NOT NULL DEFAULT 1);
            CREATE TABLE tries(what TEXT NOT NULL, ip TEXT NOT NULL, at INTEGER NOT NULL); CREATE INDEX tries_ip ON tries(what, ip, at);
            CREATE TABLE items(id INTEGER PRIMARY KEY, kind TEXT NOT NULL, title TEXT NOT NULL, sub TEXT NOT NULL DEFAULT '', body TEXT NOT NULL DEFAULT '', link TEXT NOT NULL DEFAULT '', image TEXT NOT NULL DEFAULT '',
              alt TEXT NOT NULL DEFAULT '', date TEXT NOT NULL DEFAULT '', at INTEGER NOT NULL DEFAULT 0, shown INTEGER NOT NULL DEFAULT 1, pos INTEGER NOT NULL DEFAULT 0, gone INTEGER);
            CREATE INDEX items_kind ON items(kind, pos);
            CREATE TABLE messages(id INTEGER PRIMARY KEY, at INTEGER NOT NULL, name TEXT NOT NULL, phone TEXT NOT NULL, body TEXT NOT NULL, seen INTEGER NOT NULL DEFAULT 0);
            CREATE TABLE subs(email TEXT PRIMARY KEY, at INTEGER NOT NULL);
            CREATE TABLE hits(day TEXT NOT NULL, page TEXT NOT NULL, n INTEGER NOT NULL, PRIMARY KEY(day, page));
            CREATE TABLE log(id INTEGER PRIMARY KEY, at INTEGER NOT NULL, ip TEXT NOT NULL, what TEXT NOT NULL);
            CREATE TABLE texts(k TEXT PRIMARY KEY, v TEXT NOT NULL);
            CREATE TABLE courses(id INTEGER PRIMARY KEY, title TEXT NOT NULL, level INTEGER NOT NULL DEFAULT 0, season TEXT NOT NULL DEFAULT '', year INTEGER,
              teacher TEXT NOT NULL DEFAULT '', days TEXT NOT NULL DEFAULT '', hours TEXT NOT NULL DEFAULT '', capacity INTEGER, state TEXT NOT NULL DEFAULT '',
              note TEXT NOT NULL DEFAULT '', link TEXT NOT NULL DEFAULT '', shown INTEGER NOT NULL DEFAULT 1, top INTEGER NOT NULL DEFAULT 0, pos INTEGER NOT NULL DEFAULT 0, gone INTEGER)");
        $q = $db->prepare('INSERT INTO courses(title,level,season,year,link,top,pos) VALUES(?,?,?,?,?,?,?)');
        $seed = require __DIR__ . '/seed.php';
        foreach ($seed['courses'] as $i => $r) $q->execute([$r['title'], $r['level'], $r['season'], $r['year'], $r['link'], $r['top'], $i]);
        $q = $db->prepare('INSERT INTO items(kind,title,sub,body,link,date,at,pos) VALUES(?,?,?,?,?,?,?,?)');
        foreach ($seed['items'] as $i => $r) $q->execute([$r['kind'], $r['title'], $r['sub'], $r['body'], $r['link'], $r['date'], time(), $i]);
        $db->commit();
    }
    umask($old); flock($lock, LOCK_UN); fclose($lock);
    return $db;
}
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }

// مقدار یک تنظیم؛ اگر پایگاه داده در دسترس نباشد، مقدار اولیه.
function set(string $k): string {
    static $all;
    if ($all === null) {
        $all = []; foreach (SETTINGS as $g) foreach ($g as $n => $f) $all[$n] = $f[1];
        try { $all = q('SELECT k,v FROM texts')->fetchAll(PDO::FETCH_KEY_PAIR) + $all; } catch (Throwable $x) { error_log((string)$x); }
    }
    return $all[$k];
}
function ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '-'; }
function note(string $what): void {
    q('INSERT INTO log(at,ip,what) VALUES(?,?,?)', [time(), ip(), $what]);
    q('DELETE FROM log WHERE id <= (SELECT MAX(id) FROM log) - 500');
}
function admin(): ?array { return q('SELECT * FROM admin WHERE id=1')->fetch() ?: null; }

function is_local(): bool {
    $h = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
    return in_array($h, ['localhost', '127.0.0.1', '[::1]'], true) && in_array(ip(), ['127.0.0.1', '::1'], true);
}
function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function boot_session(): void {
    session_save_path(data_dir() . '/sessions');
    foreach (['use_strict_mode' => 1, 'use_only_cookies' => 1, 'gc_maxlifetime' => LIFE, 'gc_probability' => 1, 'gc_divisor' => 50] as $k => $v) ini_set("session.$k", (string)$v);
    $s = is_https();
    session_name($s ? '__Host-eghtesad' : 'eghtesad-local');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $s, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function logged_in(): bool {
    $a = $_SESSION['auth'] ?? null; $u = $a ? admin() : null; $t = time();
    if (!$a || !$u || $a['ver'] !== (int)$u['ver'] || $t - $a['seen'] > IDLE || $t - $a['from'] > LIFE) { unset($_SESSION['auth']); return false; }
    $_SESSION['auth']['seen'] = $t;
    return true;
}
function open_session(array $u): void {
    session_regenerate_id(true);
    $_SESSION = ['csrf' => bin2hex(random_bytes(32)), 'auth' => ['ver' => (int)$u['ver'], 'from' => time(), 'seen' => time()]];
}
function check_post(): bool {
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'], $t)) return false;
    $o = $_SERVER['HTTP_ORIGIN'] ?? '';
    return $o === '' || preg_replace('#^https?://#', '', $o) === ($_SERVER['HTTP_HOST'] ?? '');
}

// کد دومرحله‌ای استاندارد (RFC 6238)
function b32(string $raw): string {
    $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; $out = '';
    foreach (str_split($raw) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    foreach (str_split($bits, 5) as $b) $out .= $a[bindec(str_pad($b, 5, '0'))];
    return $out;
}
function unb32(string $s): string {
    $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; $out = '';
    foreach (str_split($s) as $c) $bits .= str_pad(decbin((int)strpos($a, $c)), 5, '0', STR_PAD_LEFT);
    foreach (str_split($bits, 8) as $b) if (strlen($b) === 8) $out .= chr(bindec($b));
    return $out;
}
function totp(string $secret, int $step): string {
    $h = hash_hmac('sha1', pack('J', $step), unb32($secret), true); $o = ord($h[19]) & 15;
    return str_pad((string)((unpack('N', substr($h, $o, 4))[1] & 0x7fffffff) % 1000000), 6, '0', STR_PAD_LEFT);
}
function totp_step(string $secret, string $code, int $after): int { // صفر یعنی نادرست یا تکراری
    $now = intdiv(time(), 30); $hit = 0;
    foreach ([-1, 0, 1] as $d) if ($now + $d > $after && hash_equals(totp($secret, $now + $d), $code)) $hit = $now + $d;
    return $hit;
}

function pass_hash(string $p): string { return password_hash($p, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT); }
function str_in(array $src, string $k, int $max): string {
    $v = $src[$k] ?? ''; if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) return '';
    return mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $v)), 0, $max);
}
function pass_in(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) && strlen($v) <= 1024 ? $v : ''; }
function pass_error(string $p, string $again, string $user): string {
    if (mb_strlen($p) < MIN_PASS) return 'گذرواژه باید دست‌کم ' . fa(MIN_PASS) . ' نویسه باشد.';
    if (count(array_unique(mb_str_split($p))) < 6 || ($user !== '' && mb_stripos($p, $user) !== false) || preg_match('/eghtesad|password|12345678/i', $p)) return 'این گذرواژه ساده است. چند کلمهٔ نامرتبط کنار هم بگذارید.';
    return hash_equals($p, $again) ? '' : 'تکرار گذرواژه با خودش یکی نیست.';
}

function too_many(string $what = 'login', int $max = TRIES): bool {
    q('DELETE FROM tries WHERE at < ?', [time() - WINDOW]);
    q('INSERT INTO tries VALUES(?,?,?)', [$what, ip(), time()]); // پیش از بررسی ثبت می‌شود تا درخواست‌های همزمان هم شمرده شوند
    return (int)q('SELECT COUNT(*) FROM tries WHERE what=? AND ip=?', [$what, ip()])->fetchColumn() > $max;
}
function forgive(): void { q("DELETE FROM tries WHERE what='login' AND ip=?", [ip()]); }
function login(string $user, string $pass, string $code): string {
    if (too_many()) { note('ورود بسته شد: تلاش زیاد'); return 'تلاش‌های ناموفق زیاد بود. لطفاً ۱۵ دقیقه دیگر دوباره امتحان کنید.'; }
    $u = admin();
    $ok = password_verify($pass, $u['pass']) & (int)hash_equals(mb_strtolower($u['user']), mb_strtolower($user));
    if ($ok && $u['totp']) {
        $step = totp_step($u['totp'], $code, (int)$u['step']);
        $ok = $step && q('UPDATE admin SET step=? WHERE step<?', [$step, $step])->rowCount();
    }
    if (!$ok) { note('ورود ناموفق'); return 'نام کاربری، گذرواژه یا کد درست نیست.'; }
    forgive();
    if (password_needs_rehash($u['pass'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) q('UPDATE admin SET pass=?', [pass_hash($pass)]);
    open_session($u); note('ورود');
    return '';
}

// راه‌اندازی نخست فقط با کلیدی ممکن است که روی خود هاست نوشته می‌شود.
function setup_key(): string {
    $f = glob(data_dir() . '/setup-key-*.txt')[0] ?? '';
    if (!$f) { $old = umask(0077); $f = data_dir() . '/setup-key-' . bin2hex(random_bytes(6)) . '.txt'; file_put_contents($f, implode('-', str_split(bin2hex(random_bytes(12)), 6)), LOCK_EX); umask($old); }
    return trim((string)file_get_contents($f));
}
// بازیابی: ساختن فایلی به نام reset در پوشهٔ داده‌ها، حساب مدیر را پاک می‌کند و کلاس‌ها دست نمی‌خورند.
function check_reset(): void {
    $f = data_dir() . '/reset';
    if (is_file($f) && unlink($f)) { q('DELETE FROM admin'); note('حساب مدیر از روی هاست بازنشانی شد'); }
}

const BAD_URL = 'پیوند باید با https:// شروع شود.';
function good_url(string $u): bool { return $u === '' || (preg_match('#^https?://[^\s<>"\']+$#iu', $u) && parse_url($u, PHP_URL_HOST)); }
function aparat_id(string $u): string { return preg_match('#^https?://(?:www\.)?aparat\.com/v/([A-Za-z0-9]{3,20})(?:[/?].*)?$#', $u, $m) ? $m[1] : ''; }
function phone_in(string $s): string { return preg_replace('/[\s\-()]+/', '', en($s)); }

function item_in(string $kind, array $p): array { // [داده، خطاها]
    $max = ['title' => 160, 'sub' => 200, 'body' => 20000, 'link' => 1000, 'alt' => 200, 'date' => 40]; $err = []; $c = [];
    foreach (KINDS[$kind][1] as $k => $_) if ($k !== 'image') $c[$k] = str_in($p, $k, $max[$k]);
    if ($c['title'] === '') $err['title'] = 'این مورد را بنویسید.';
    if (isset($c['link']) && !good_url($c['link'])) $err['link'] = BAD_URL;
    if (in_array($kind, ['faq', 'voice'], true) && $c['body'] === '') $err['body'] = 'این مورد را بنویسید.';
    $c['shown'] = isset($p['shown']) ? 1 : 0;
    return [$c, $err];
}

// تصویر از نو ساخته می‌شود؛ فایل اصلی، نامش و هر چیزی که در آن پنهان باشد هرگز ذخیره نمی‌شود.
function uploads(): string { return dirname(__DIR__) . '/uploads'; }
function image_in(array $f): array { // [نام فایل، خطا]
    if (($f['error'] ?? 4) === UPLOAD_ERR_NO_FILE) return ['', ''];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || ($f['size'] ?? 0) > 8 << 20) return ['', 'حجم تصویر باید کمتر از ۸ مگابایت باشد.'];
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return ['', 'تصویر کامل بارگذاری نشد. دوباره امتحان کنید.'];
    if (!function_exists('imagewebp')) return ['', 'افزونهٔ GD روی هاست فعال نیست.'];
    $i = @getimagesize($f['tmp_name']);
    if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return ['', 'فقط تصویر JPG، PNG یا WebP پذیرفته می‌شود.'];
    if ($i[0] * $i[1] > 24000000) return ['', 'ابعاد تصویر خیلی بزرگ است.'];
    $im = @imagecreatefromstring((string)file_get_contents($f['tmp_name'])); if (!$im) return ['', 'این تصویر خراب است.'];
    if ($i[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { $r = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($f['tmp_name'])['Orientation'] ?? 1] ?? 0; if ($r) $im = imagerotate($im, $r, 0); }
    imagepalettetotruecolor($im); if (imagesx($im) > 1400) $im = imagescale($im, 1400);
    imagealphablending($im, false); imagesavealpha($im, true);
    $d = uploads(); if (!is_dir($d)) mkdir($d, 0755);
    if (!is_file("$d/.htaccess")) file_put_contents("$d/.htaccess", "Options -Indexes -ExecCGI\nRemoveHandler .php .phtml .phar\n<FilesMatch \"(?<!\\.webp)$\">\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n</FilesMatch>\n");
    $n = bin2hex(random_bytes(12)) . '.webp';
    return imagewebp($im, "$d/$n", 82) ? [$n, ''] : ['', 'ذخیرهٔ تصویر ممکن نشد. اجازهٔ نوشتن پوشهٔ uploads را بررسی کنید.'];
}
function image_drop(string $n): void { if (preg_match('/^[0-9a-f]{24}\.webp$/', $n) && is_file(uploads() . "/$n")) unlink(uploads() . "/$n"); }

// نسخهٔ پشتیبان بدون حساب مدیر
function backup(string $to): void {
    if (is_file($to)) return;
    $src = glob(data_dir() . '/school-*.sqlite')[0]; $old = umask(0077);
    db()->exec('BEGIN IMMEDIATE'); copy($src, "$to.tmp"); db()->exec('ROLLBACK');
    $b = new PDO("sqlite:$to.tmp"); $b->exec('PRAGMA secure_delete=ON; DELETE FROM admin; DELETE FROM tries; DELETE FROM log; VACUUM'); $b = null;
    rename("$to.tmp", $to); umask($old);
}
function daily(): void { // روزی یک نسخه، تا ۱۴ روز؛ و پاک شدن پیام‌های قدیمی‌تر از یک سال
    $d = data_dir() . '/backups'; if (!is_dir($d)) mkdir($d, 0700);
    $f = "$d/" . date('Y-m-d') . '.sqlite'; if (is_file($f)) return;
    q('DELETE FROM messages WHERE at < ?', [time() - 365 * 86400]);
    backup($f);
    $all = glob("$d/*.sqlite"); sort($all); foreach (array_slice($all, 0, -14) as $x) unlink($x);
}

function course_in(array $p): array { // [داده، خطاها]
    $err = []; $c = ['title' => str_in($p, 'title', 120), 'teacher' => str_in($p, 'teacher', 80), 'days' => str_in($p, 'days', 80), 'hours' => str_in($p, 'hours', 60), 'note' => str_in($p, 'note', 1000), 'link' => str_in($p, 'link', 1000)];
    if ($c['title'] === '') $err['title'] = 'نام کلاس را بنویسید.';
    $c['level'] = (int)str_in($p, 'level', 1); if (!isset(LEVELS[$c['level']])) $c['level'] = 0;
    $c['season'] = str_in($p, 'season', 10); if (!isset(SEASONS[$c['season']])) $c['season'] = '';
    $c['state'] = str_in($p, 'state', 10); if (!isset(STATES[$c['state']])) $c['state'] = '';
    foreach (['year' => [1390, 1450, 'سال را چهاررقمی بنویسید، مثل ۱۴۰۵.'], 'capacity' => [1, 1000, 'ظرفیت باید عددی بین ۱ و ۱۰۰۰ باشد.']] as $k => [$lo, $hi, $m]) {
        $v = en(str_in($p, $k, 10)); $c[$k] = $v === '' ? null : $v;
        if ($v !== '' && (!ctype_digit($v) || $v < $lo || $v > $hi)) $err[$k] = $m; elseif ($v !== '') $c[$k] = (int)$v;
    }
    if (!good_url($c['link'])) $err['link'] = BAD_URL;
    $c['shown'] = isset($p['shown']) ? 1 : 0; $c['top'] = isset($p['top']) ? 1 : 0;
    return [$c, $err];
}

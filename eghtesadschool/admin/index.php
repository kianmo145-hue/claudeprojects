<?php
// پنل مدیریت دوره‌ها
declare(strict_types=1);
require __DIR__ . '/../app/lib.php';

header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cross-Origin-Opener-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=utf-8');
header_remove('X-Powered-By');

function logo(): string {
    return '<svg class="mark" viewBox="70 130 960 860" aria-hidden="true"><path class="frame" d="M497 160 873 542 497 922 118 542z"/><path class="c1" d="M350 493 100 745 312 960"/><path class="c2" d="M530 363 710 545 477 782"/><path class="c3" d="M868 411 1003 545 880 667"/></svg>';
}
function page(string $title, string $body, string $tab = ''): void {
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>', e($title), ' | پنل دبیرستان اقتصاد</title><link rel="icon" href="../assets/logo.svg" type="image/svg+xml"><link rel="stylesheet" href="admin.css"></head><body class="', $tab ? 'in' : 'gate', '">';
    if ($tab) {
        echo '<header><a class="brand" href="./">', logo(), '<span>پنل دوره‌ها</span></a><nav aria-label="بخش‌های پنل">';
        foreach (['list' => ['./', 'کلاس‌ها'], 'texts' => ['?p=texts', 'متن دوره‌ها'], 'safe' => ['?p=safe', 'امنیت']] as $k => [$h, $l]) echo '<a href="', $h, '"', $k === $tab ? ' aria-current="page"' : '', '>', $l, '</a>';
        echo '</nav><div class="end"><a href="../#skills" target="_blank" rel="noopener">دیدن سایت</a>', form('logout', '<button>خروج</button>'), '</div></header>';
    }
    echo '<main>';
    if ($flash) echo '<div class="flash" role="status"><span>', e($flash[0]), '</span>', isset($flash[1]) ? form('restore', '<input type="hidden" name="id" value="' . (int)$flash[1] . '"><button>برگرداندن</button>') : '', '</div>';
    echo $body, '</main><script src="admin.js"></script></body></html>';
    exit;
}
function form(string $act, string $in, string $cls = '', string $attr = ''): string {
    return '<form method="post" action="./"' . ($cls ? " class=\"$cls\"" : '') . " $attr>" . '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '"><input type="hidden" name="act" value="' . e($act) . '">' . $in . '</form>';
}
function go(string $to = './', ?string $msg = null, ?int $undo = null): void {
    if ($msg !== null) $_SESSION['flash'] = $undo ? [$msg, $undo] : [$msg];
    header("Location: $to", true, 303); exit;
}
function field(string $id, string $label, string $val, array $err = [], string $attr = '', string $help = ''): string {
    $m = $err[$id] ?? ''; $d = $m || $help ? " aria-describedby=\"$id-d\"" : '';
    return "<div class=\"f\"><label for=\"$id\">$label</label><input id=\"$id\" name=\"$id\" value=\"" . e($val) . "\" $attr$d" . ($m ? ' aria-invalid="true"' : '') . '>' . ($m ? "<p class=\"bad\" id=\"$id-d\">" . e($m) . '</p>' : ($help ? "<p class=\"help\" id=\"$id-d\">$help</p>" : '')) . '</div>';
}
function choose(string $id, string $label, array $opts, $val): string {
    $o = ''; foreach ($opts as $k => $l) $o .= '<option value="' . e($k) . '"' . ((string)$k === (string)$val ? ' selected' : '') . '>' . e($l) . '</option>';
    return "<div class=\"f\"><label for=\"$id\">$label</label><select id=\"$id\" name=\"$id\">$o</select></div>";
}
function pass_field(string $id, string $label, string $auto, string $help = ''): string {
    return "<div class=\"f\"><label for=\"$id\">$label</label><input id=\"$id\" name=\"$id\" type=\"password\" autocomplete=\"$auto\" required maxlength=\"1024\" dir=\"ltr\">" . ($help ? "<p class=\"help\">$help</p>" : '') . '</div>';
}
function alert(string $m): string { return $m ? '<p class="alert" role="alert">' . e($m) . '</p>' : ''; }

function gate(string $err = ''): void {
    $two = !empty(admin()['totp']);
    page('ورود', '<section class="card">' . logo() . '<h1>ورود به پنل</h1>' . alert($err) . form('login',
        field('user', 'نام کاربری', '', [], 'autocomplete="username" required maxlength="60" dir="ltr" autofocus') . pass_field('pass', 'گذرواژه', 'current-password')
        . ($two ? field('code', 'کد دومرحله‌ای', '', [], 'inputmode="numeric" autocomplete="one-time-code" required maxlength="6" dir="ltr"') : '')
        . '<button class="main">ورود</button>') . '</section>');
}
function setup(string $err = '', string $user = ''): void {
    setup_key();
    page('راه‌اندازی', '<section class="card">' . logo() . '<h1>ساخت حساب مدیر</h1><p>کلید راه‌اندازی در پوشهٔ داده‌های پنل روی هاست نوشته شده است: فایلی که نامش با <b dir="ltr">setup-key</b> شروع می‌شود. آن را از File Manager هاست باز کنید و اینجا وارد کنید.</p>' . alert($err) . form('setup',
        field('key', 'کلید راه‌اندازی', '', [], 'required maxlength="60" autocomplete="off" dir="ltr"') . field('user', 'نام کاربری', $user, [], 'autocomplete="username" required maxlength="60" dir="ltr"')
        . pass_field('pass', 'گذرواژه', 'new-password', 'دست‌کم ' . fa(MIN_PASS) . ' نویسه. چند کلمهٔ نامرتبط کنار هم، هم امن است هم یادتان می‌ماند.') . pass_field('again', 'تکرار گذرواژه', 'new-password') . '<button class="main">ساخت حساب</button>') . '</section>');
}

function show_list(): void {
    $rows = q('SELECT * FROM courses WHERE gone IS NULL ORDER BY pos,id')->fetchAll(); $n = count($rows); $li = '';
    foreach ($rows as $i => $c) {
        $id = (int)$c['id']; $hid = "<input type=\"hidden\" name=\"id\" value=\"$id\">";
        $meta = array_filter([LEVELS[$c['level']], trim(($c['season'] ? SEASONS[$c['season']] : '') . ' ' . fa($c['year'] ?? '')), $c['teacher'], trim($c['days'] . ' ' . fa($c['hours'])), $c['capacity'] ? 'ظرفیت ' . fa($c['capacity']) : '']);
        $li .= '<li data-level="' . (int)$c['level'] . '" data-shown="' . (int)$c['shown'] . '"' . ($c['shown'] ? '' : ' class="off"') . '><div class="move">'
            . form('move', $hid . '<input type="hidden" name="dir" value="-1"><button aria-label="بالا بردن ' . e($c['title']) . '"' . ($i ? '' : ' disabled') . '><svg viewBox="0 0 24 24"><path d="M6 15l6-6 6 6"/></svg></button>')
            . form('move', $hid . '<input type="hidden" name="dir" value="1"><button aria-label="پایین بردن ' . e($c['title']) . '"' . ($i < $n - 1 ? '' : ' disabled') . '><svg viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg></button>') . '</div>'
            . "<a class=\"what\" href=\"?p=edit&amp;id=$id\"><b>" . e($c['title']) . '</b><small>' . e(implode('، ', $meta)) . '</small></a>'
            . '<div class="tags">' . ($c['top'] ? '<span class="tag top">بالای صفحه</span>' : '') . ($c['state'] ? '<span class="tag ' . e($c['state']) . '">' . e(STATES[$c['state']]) . '</span>' : '') . '</div>'
            . form('toggle', $hid . '<button class="switch" role="switch" aria-checked="' . ($c['shown'] ? 'true' : 'false') . '" aria-label="نمایش ' . e($c['title']) . ' در سایت"><i></i><span>' . ($c['shown'] ? 'در سایت' : 'پنهان') . '</span></button>') . '</li>';
    }
    $gone = (int)q('SELECT COUNT(*) FROM courses WHERE gone IS NOT NULL')->fetchColumn();
    page('کلاس‌ها', '<div class="head"><h1>کلاس‌ها</h1><a class="main" href="?p=edit">افزودن کلاس</a></div>'
        . ($n ? '<div class="tools"><input id="find" type="search" placeholder="جست‌وجوی نام یا مدرس" aria-label="جست‌وجو"><select id="lvl" aria-label="دوره"><option value="">همهٔ دوره‌ها</option><option value="1">متوسطه اول</option><option value="2">متوسطه دوم</option></select><select id="vis" aria-label="وضعیت نمایش"><option value="">همه</option><option value="1">در سایت</option><option value="0">پنهان</option></select></div><ul class="rows" id="rows">' . $li . '</ul><p class="none" id="none" hidden>کلاسی با این مشخصات پیدا نشد.</p>'
            : '<div class="empty"><p>هنوز کلاسی ثبت نشده است.</p><a class="main" href="?p=edit">افزودن اولین کلاس</a></div>')
        . ($gone ? '<p class="foot"><a href="?p=bin">سطل بازیافت (' . fa($gone) . ')</a></p>' : ''), 'list');
}
function show_bin(): void {
    $li = ''; foreach (q('SELECT * FROM courses WHERE gone IS NOT NULL ORDER BY gone DESC')->fetchAll() as $c) { $hid = '<input type="hidden" name="id" value="' . (int)$c['id'] . '">';
        $li .= '<li><div class="what"><b>' . e($c['title']) . '</b><small>' . e(LEVELS[$c['level']]) . '</small></div>' . form('restore', $hid . '<button class="plain">برگرداندن</button>') . form('purge', $hid . '<button class="danger">حذف همیشگی</button>', '', 'data-ask="این کلاس برای همیشه پاک شود؟"') . '</li>'; }
    page('سطل بازیافت', '<div class="head"><h1>سطل بازیافت</h1><a class="plain" href="./">بازگشت به کلاس‌ها</a></div>' . ($li ? "<ul class=\"rows bin\">$li</ul>" : '<div class="empty"><p>چیزی اینجا نیست.</p></div>'), 'list');
}
function show_edit(?array $c, array $err = []): void {
    $id = (int)($c['id'] ?? 0); $c = ($c ?? []) + ['title' => '', 'level' => 0, 'season' => '', 'year' => '', 'teacher' => '', 'days' => '', 'hours' => '', 'capacity' => '', 'state' => '', 'note' => '', 'link' => '', 'shown' => 1, 'top' => 0];
    $chk = fn($k, $l, $h) => "<label class=\"check\"><input type=\"checkbox\" id=\"$k\" name=\"$k\" value=\"1\"" . ($c[$k] ? ' checked' : '') . "><span><b>$l</b><small>$h</small></span></label>";
    page($id ? 'ویرایش کلاس' : 'کلاس تازه', '<div class="head"><h1>' . ($id ? 'ویرایش کلاس' : 'کلاس تازه') . '</h1><a class="plain" href="./">بازگشت</a></div>' . ($err ? alert('چند مورد نیاز به اصلاح دارد. زیر هر کدام توضیح داده شده است.') : '')
        . form('save', "<input type=\"hidden\" name=\"id\" value=\"$id\">" . '<fieldset><legend>مشخصات</legend>' . field('title', 'نام کلاس', (string)$c['title'], $err, 'required maxlength="120"') . '<div class="cols">' . choose('level', 'دوره', LEVELS, $c['level']) . field('teacher', 'مدرس', (string)$c['teacher'], $err, 'maxlength="80"') . '</div></fieldset>'
            . '<fieldset><legend>زمان</legend><div class="cols">' . choose('season', 'فصل', SEASONS, $c['season']) . field('year', 'سال', fa($c['year'] ?? ''), $err, 'inputmode="numeric" maxlength="4" placeholder="۱۴۰۵"') . field('days', 'روزها', (string)$c['days'], $err, 'maxlength="80" placeholder="شنبه و دوشنبه"') . field('hours', 'ساعت', fa($c['hours']), $err, 'maxlength="60" placeholder="۱۶ تا ۱۷:۳۰"') . '</div></fieldset>'
            . '<fieldset><legend>ثبت‌نام</legend><div class="cols">' . choose('state', 'وضعیت', STATES, $c['state']) . field('capacity', 'ظرفیت', fa($c['capacity'] ?? ''), $err, 'inputmode="numeric" maxlength="4"') . '</div>' . field('link', 'پیوند ثبت‌نام یا توضیحات', (string)$c['link'], $err, 'type="url" dir="ltr" maxlength="1000" placeholder="https://"')
            . '<div class="f"><label for="note">توضیح کوتاه</label><textarea id="note" name="note" rows="4" maxlength="1000">' . e($c['note']) . '</textarea></div></fieldset>'
            . '<fieldset><legend>نمایش</legend>' . $chk('shown', 'در سایت نشان بده', 'اگر خاموش باشد، فقط در پنل دیده می‌شود.') . $chk('top', 'بالای صفحهٔ مهارت بیاید', 'فقط یک کلاس می‌تواند بالای صفحه باشد.') . '</fieldset><div class="bar"><button class="main">ذخیره</button><a class="plain" href="./">انصراف</a></div>', 'edit', 'id="edit" novalidate')
        . ($id ? form('delete', "<input type=\"hidden\" name=\"id\" value=\"$id\"><button class=\"danger\">انتقال به سطل بازیافت</button>", 'del') : ''), 'list');
}
function show_texts(array $v = [], string $err = ''): void {
    $in = ''; foreach (TEXTS as $k => [$l]) $in .= "<div class=\"f\"><label for=\"$k\">$l</label><textarea id=\"$k\" name=\"$k\" rows=\"" . ($k === 'levels_lead' ? 2 : 4) . '" maxlength="600" required>' . e($v[$k] ?? text($k)) . '</textarea></div>';
    page('متن دوره‌ها', '<div class="head"><h1>متن صفحهٔ دوره‌ها</h1></div>' . alert($err) . form('texts', "<fieldset>$in</fieldset><div class=\"bar\"><button class=\"main\">ذخیره</button></div>", 'edit'), 'texts');
}
function show_safe(string $err = ''): void {
    $u = admin();
    if ($u['totp']) $two = '<p class="good">روشن است. هنگام ورود، کد برنامهٔ گوشی هم پرسیده می‌شود.</p>' . form('totp_off', pass_field('pass0', 'گذرواژهٔ فعلی', 'current-password') . '<button class="danger">خاموش کردن</button>');
    else { $s = $_SESSION['totp_new'] ??= b32(random_bytes(20));
        $two = '<p>با روشن کردن آن، کسی که گذرواژه را هم بداند بدون گوشی شما وارد نمی‌شود. در Google Authenticator یا برنامهٔ مشابه، گزینهٔ <bdi dir="ltr">Enter a setup key</bdi> را بزنید و این کلید را وارد کنید:</p><p class="secret" dir="ltr">' . e(trim(chunk_split($s, 4, ' '))) . '</p><p><a href="otpauth://totp/' . rawurlencode('Eghtesad School:' . $u['user']) . '?secret=' . e($s) . '&amp;issuer=Eghtesad%20School">اگر با گوشی هستید، مستقیم در برنامه باز کنید</a></p>'
            . form('totp_on', field('code', 'کد شش‌رقمی برنامه', '', [], 'inputmode="numeric" autocomplete="one-time-code" required maxlength="6" dir="ltr"') . pass_field('pass0', 'گذرواژهٔ فعلی', 'current-password') . '<button class="main">روشن کردن</button>'); }
    $log = ''; $z = new DateTimeZone('Asia/Tehran');
    foreach (q('SELECT * FROM log ORDER BY id DESC LIMIT 20')->fetchAll() as $r) $log .= '<li><span>' . e($r['what']) . '</span><small>' . e(when((int)$r['at'], $z)) . ' <bdi dir="ltr">' . e($r['ip']) . '</bdi></small></li>';
    page('امنیت', '<div class="head"><h1>امنیت</h1></div>' . alert($err) . '<div class="pair"><fieldset><legend>ورود دومرحله‌ای</legend>' . $two . '</fieldset><fieldset><legend>تغییر گذرواژه</legend>'
        . form('password', '<input type="hidden" name="username" autocomplete="username" value="' . e($u['user']) . '">' . pass_field('old', 'گذرواژهٔ فعلی', 'current-password') . pass_field('pass', 'گذرواژهٔ تازه', 'new-password', 'دست‌کم ' . fa(MIN_PASS) . ' نویسه') . pass_field('again', 'تکرار گذرواژهٔ تازه', 'new-password') . '<button class="main">تغییر گذرواژه</button>') . '</fieldset></div><fieldset><legend>آخرین رویدادها</legend><ul class="log">' . $log . '</ul></fieldset>', 'safe');
}
function when(int $t, DateTimeZone $z): string { // تاریخ خورشیدی، بدون نیاز به افزونهٔ intl
    $d = (new DateTime("@$t"))->setTimezone($z); [$gy, $gm, $gd] = array_map('intval', explode('-', $d->format('Y-n-j')));
    $g = [0,31,59,90,120,151,181,212,243,273,304,334]; $g2 = $gm > 2 ? $gy + 1 : $gy;
    $n = 355666 + 365 * $gy + intdiv($g2 + 3, 4) - intdiv($g2 + 99, 100) + intdiv($g2 + 399, 400) + $gd + $g[$gm - 1];
    $jy = -1595 + 33 * intdiv($n, 12053); $n %= 12053; $jy += 4 * intdiv($n, 1461); $n %= 1461;
    if ($n > 365) { $jy += intdiv($n - 1, 365); $n = ($n - 1) % 365; }
    [$jm, $jd] = $n < 186 ? [1 + intdiv($n, 31), 1 + $n % 31] : [7 + intdiv($n - 186, 30), 1 + ($n - 186) % 30];
    return fa(sprintf('%d/%02d/%02d، %s', $jy, $jm, $jd, $d->format('H:i')));
}

try {
    // گذرواژه هرگز روی اتصال ناامن رد و بدل نمی‌شود
    if (!is_https() && !is_local()) { http_response_code(403); $_SESSION = ['csrf' => '']; page('اتصال ناامن', '<section class="card">' . logo() . '<h1>اتصال امن نیست</h1><p>پنل فقط با https باز می‌شود. اگر گواهی SSL سایت منقضی شده، اول آن را از پنل هاست تمدید کنید.</p></section>'); }
    boot_session(); check_reset();
    $post = $_SERVER['REQUEST_METHOD'] === 'POST'; $act = $post ? str_in($_POST, 'act', 20) : '';
    if (!$post && !in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) { http_response_code(405); exit; }
    if ($post && !check_post()) { http_response_code(403); page('درخواست نامعتبر', '<section class="card"><h1>این صفحه قدیمی شده</h1><p>برای امنیت، فرم پذیرفته نشد. صفحه را دوباره باز کنید و ادامه دهید.</p><a class="main" href="./">باز کردن پنل</a></section>'); }

    if (!admin()) {
        if ($act !== 'setup') setup();
        $user = str_in($_POST, 'user', 60); $p = pass_in('pass');
        if (too_many()) { http_response_code(429); setup('تلاش‌ها زیاد بود. ۱۵ دقیقه دیگر دوباره امتحان کنید.', $user); }
        if (!hash_equals(setup_key(), str_in($_POST, 'key', 60))) { http_response_code(403); setup('کلید راه‌اندازی درست نیست.', $user); }
        if ($user === '') setup('نام کاربری را بنویسید.');
        if ($m = pass_error($p, pass_in('again'), $user)) { q('DELETE FROM tries WHERE ip=?', [ip()]); setup($m, $user); }
        q('INSERT INTO admin(id,user,pass,ver) VALUES(1,?,?,?)', [$user, pass_hash($p), random_int(1, PHP_INT_MAX >> 1)]);
        array_map('unlink', glob(data_dir() . '/setup-key-*.txt')); q('DELETE FROM tries');
        note('حساب مدیر ساخته شد'); open_session(admin()); go('./', 'حساب شما ساخته شد. پیشنهاد می‌کنیم از بخش «امنیت» ورود دومرحله‌ای را هم روشن کنید.');
    }
    if (!logged_in()) {
        if ($act !== 'login') { if ($post) http_response_code(403); gate($post ? 'برای ادامه دوباره وارد شوید.' : ''); }
        $m = login(str_in($_POST, 'user', 60), pass_in('pass'), en(str_in($_POST, 'code', 6)));
        if ($m) { http_response_code(401); gate($m); }
        go();
    }

    if (!$post) {
        $p = str_in($_GET, 'p', 10);
        if ($p === 'texts') show_texts(); if ($p === 'safe') show_safe(); if ($p === 'bin') show_bin();
        if ($p === 'edit') { $id = (int)str_in($_GET, 'id', 12); $c = $id ? (q('SELECT * FROM courses WHERE id=? AND gone IS NULL', [$id])->fetch() ?: null) : null; if ($id && !$c) go('./', 'این کلاس پیدا نشد.'); show_edit($c); }
        show_list();
    }

    $id = (int)str_in($_POST, 'id', 12); $now = $id ? (q('SELECT * FROM courses WHERE id=?', [$id])->fetch() ?: null) : null;
    if (in_array($act, ['toggle', 'move', 'delete', 'restore', 'purge'], true) && !$now) go('./', 'این کلاس پیدا نشد.');
    switch ($act) {
        case 'logout': note('خروج'); $_SESSION = []; session_regenerate_id(true); go();
        case 'save':
            if ($id && (!$now || $now['gone'])) go('./', 'این کلاس پیدا نشد.');
            [$c, $err] = course_in($_POST); if ($err) { http_response_code(422); show_edit(['id' => $id] + $c, $err); }
            db()->beginTransaction();
            if ($c['top']) q('UPDATE courses SET top=0');
            if ($id) q('UPDATE courses SET ' . implode(',', array_map(fn($k) => "$k=:$k", array_keys($c))) . ' WHERE id=:id', $c + ['id' => $id]);
            else q('INSERT INTO courses(' . implode(',', array_keys($c)) . ',pos) VALUES(:' . implode(',:', array_keys($c)) . ',(SELECT COALESCE(MIN(pos),0)-1 FROM courses))', $c);
            note(($id ? 'ویرایش کلاس: ' : 'افزودن کلاس: ') . $c['title']); db()->commit(); go('./', 'ذخیره شد.');
        case 'toggle': q('UPDATE courses SET shown=1-shown WHERE id=?', [$id]); note(($now['shown'] ? 'پنهان شد: ' : 'منتشر شد: ') . $now['title']); go('./', $now['shown'] ? 'از سایت پنهان شد.' : 'در سایت نشان داده می‌شود.');
        case 'move':
            $ids = array_map('intval', q('SELECT id FROM courses WHERE gone IS NULL ORDER BY pos,id')->fetchAll(PDO::FETCH_COLUMN)); $i = array_search($id, $ids, true); $j = $i === false ? -1 : $i + (str_in($_POST, 'dir', 2) === '1' ? 1 : -1);
            if (isset($ids[$j])) { [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; db()->beginTransaction(); foreach ($ids as $n => $x) q('UPDATE courses SET pos=? WHERE id=?', [$n, $x]); db()->commit(); }
            go();
        case 'delete': q('UPDATE courses SET gone=? WHERE id=?', [time(), $id]); note('حذف کلاس: ' . $now['title']); go('./', '«' . $now['title'] . '» به سطل بازیافت رفت.', $id);
        case 'restore': q('UPDATE courses SET gone=NULL, top=CASE WHEN EXISTS(SELECT 1 FROM courses WHERE top=1 AND gone IS NULL) THEN 0 ELSE top END WHERE id=?', [$id]); note('برگرداندن کلاس: ' . $now['title']); go('./', 'برگردانده شد.');
        case 'purge': q('DELETE FROM courses WHERE id=? AND gone IS NOT NULL', [$id]); note('حذف همیشگی: ' . $now['title']); go('?p=bin', 'برای همیشه پاک شد.');
        case 'texts':
            $v = []; foreach (TEXTS as $k => $_) $v[$k] = str_in($_POST, $k, 600);
            if (in_array('', $v, true)) { http_response_code(422); show_texts($v, 'هیچ‌کدام از متن‌ها نباید خالی باشد.'); }
            foreach ($v as $k => $t) q('REPLACE INTO texts VALUES(?,?)', [$k, $t]);
            note('ویرایش متن دوره‌ها'); go('?p=texts', 'ذخیره شد.');
        case 'password': case 'totp_on': case 'totp_off':
            $u = admin();
            if (too_many()) { http_response_code(429); show_safe('تلاش‌ها زیاد بود. ۱۵ دقیقه دیگر دوباره امتحان کنید.'); }
            if (!password_verify(pass_in($act === 'password' ? 'old' : 'pass0'), $u['pass'])) { http_response_code(403); note('گذرواژهٔ نادرست در بخش امنیت'); show_safe('گذرواژهٔ فعلی درست نیست.'); }
            q('DELETE FROM tries WHERE ip=?', [ip()]);
            if ($act === 'password') { $p = pass_in('pass'); if ($m = pass_error($p, pass_in('again'), $u['user'])) { http_response_code(422); show_safe($m); }
                q('UPDATE admin SET pass=?, ver=?', [pass_hash($p), random_int(1, PHP_INT_MAX >> 1)]); note('تغییر گذرواژه'); $msg = 'گذرواژه عوض شد و دستگاه‌های دیگر از پنل خارج شدند.'; }
            elseif ($act === 'totp_on') { $s = $_SESSION['totp_new'] ?? ''; $step = $s ? totp_step($s, en(str_in($_POST, 'code', 6)), 0) : 0; if (!$step) { http_response_code(422); show_safe('کد درست نیست. ساعت گوشی باید روی تنظیم خودکار باشد.'); }
                q('UPDATE admin SET totp=?, step=?, ver=?', [$s, $step, random_int(1, PHP_INT_MAX >> 1)]); note('ورود دومرحله‌ای روشن شد'); $msg = 'ورود دومرحله‌ای روشن شد.'; }
            else { q('UPDATE admin SET totp=NULL, step=0, ver=?', [random_int(1, PHP_INT_MAX >> 1)]); note('ورود دومرحله‌ای خاموش شد'); $msg = 'ورود دومرحله‌ای خاموش شد.'; }
            open_session(admin()); go('?p=safe', $msg);
    }
    go();
} catch (Throwable $x) {
    error_log((string)$x); http_response_code(500);
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>خطا</title><link rel="stylesheet" href="admin.css"><body class="gate"><main><section class="card"><h1>مشکلی پیش آمد</h1><p>لطفاً کمی بعد دوباره امتحان کنید. اگر ادامه داشت، فعال بودن افزونهٔ PDO SQLite و اجازهٔ نوشتن در پوشهٔ داده‌ها را روی هاست بررسی کنید.</p></section></main></body></html>';
}

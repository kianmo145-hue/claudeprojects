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
        echo '<header><a class="brand" href="./">', logo(), '<span>پنل مدرسه</span></a><nav aria-label="بخش‌های پنل">';
        $new = (int)q('SELECT COUNT(*) FROM messages WHERE seen=0')->fetchColumn();
        foreach (['list' => ['./', 'کلاس‌ها'], 'items' => ['?p=items', 'محتوا'], 'inbox' => ['?p=inbox', 'پیام‌ها'], 'stats' => ['?p=stats', 'آمار'], 'texts' => ['?p=texts', 'تنظیمات'], 'safe' => ['?p=safe', 'امنیت']] as $k => [$h, $l]) echo '<a href="', $h, '"', $k === $tab ? ' aria-current="page"' : '', '>', $l, $k === 'inbox' && $new ? '<i class="badge">' . fa($new) . '</i>' : '', '</a>';
        echo '</nav><div class="end"><a href="../" target="_blank" rel="noopener">دیدن سایت</a>', form('logout', '<button>خروج</button>'), '</div></header>';
    }
    echo '<main>';
    if ($flash) echo '<div class="flash" role="status"><span>', e($flash[0]), '</span>', isset($flash[1]) ? form('restore', '<input type="hidden" name="in" value="' . e($flash[2] ?? 'courses') . '"><input type="hidden" name="id" value="' . (int)$flash[1] . '"><button>برگرداندن</button>') : '', '</div>';
    echo $body, '</main><script src="admin.js"></script></body></html>';
    exit;
}
function form(string $act, string $in, string $cls = '', string $attr = ''): string {
    return '<form method="post" action="./"' . ($cls ? " class=\"$cls\"" : '') . " $attr>" . '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '"><input type="hidden" name="act" value="' . e($act) . '">' . $in . '</form>';
}
function go(string $to = './', ?string $msg = null, ?int $undo = null, string $in = 'courses'): void {
    if ($msg !== null) $_SESSION['flash'] = $undo ? [$msg, $undo, $in] : [$msg];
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
    static $n = 0; $act = $id === 'pass0' && $n++ ? 'b' : ''; // شناسهٔ یکتا وقتی دو فرم در یک صفحه‌اند
    return "<div class=\"f\"><label for=\"$act$id\">$label</label><input id=\"$act$id\" name=\"$id\" type=\"password\" autocomplete=\"$auto\" required maxlength=\"1024\" dir=\"ltr\">" . ($help ? "<p class=\"help\">$help</p>" : '') . '</div>';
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

function hid(string $in, int $id): string { return "<input type=\"hidden\" name=\"in\" value=\"$in\"><input type=\"hidden\" name=\"id\" value=\"$id\">"; }
function movers(string $h, string $t, bool $first, bool $last): string {
    return '<div class="move">' . form('move', $h . '<input type="hidden" name="dir" value="-1"><button aria-label="بالا بردن ' . e($t) . '"' . ($first ? ' disabled' : '') . '><svg viewBox="0 0 24 24"><path d="M6 15l6-6 6 6"/></svg></button>')
        . form('move', $h . '<input type="hidden" name="dir" value="1"><button aria-label="پایین بردن ' . e($t) . '"' . ($last ? ' disabled' : '') . '><svg viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg></button>') . '</div>';
}
function switcher(string $h, string $t, bool $on): string { return form('toggle', $h . '<button class="switch" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="نمایش ' . e($t) . ' در سایت"><i></i><span>' . ($on ? 'در سایت' : 'پنهان') . '</span></button>'); }
function show_list(): void {
    $rows = q('SELECT * FROM courses WHERE gone IS NULL ORDER BY pos,id')->fetchAll(); $n = count($rows); $li = '';
    foreach ($rows as $i => $c) {
        $id = (int)$c['id']; $hid = hid('courses', $id);
        $meta = array_filter([LEVELS[$c['level']], trim(($c['season'] ? SEASONS[$c['season']] : '') . ' ' . fa($c['year'] ?? '')), $c['teacher'], trim($c['days'] . ' ' . fa($c['hours'])), $c['capacity'] ? 'ظرفیت ' . fa($c['capacity']) : '']);
        $li .= '<li data-level="' . (int)$c['level'] . '" data-shown="' . (int)$c['shown'] . '"' . ($c['shown'] ? '' : ' class="off"') . '>' . movers($hid, $c['title'], !$i, $i === $n - 1)
            . "<a class=\"what\" href=\"?p=edit&amp;id=$id\"><b>" . e($c['title']) . '</b><small>' . e(implode('، ', $meta)) . '</small></a>'
            . '<div class="tags">' . ($c['top'] ? '<span class="tag top">بالای صفحه</span>' : '') . ($c['state'] ? '<span class="tag ' . e($c['state']) . '">' . e(STATES[$c['state']]) . '</span>' : '') . '</div>'
            . switcher($hid, $c['title'], (bool)$c['shown']) . '</li>';
    }
    page('کلاس‌ها', '<div class="head"><h1>کلاس‌ها</h1><a class="main" href="?p=edit">افزودن کلاس</a></div>'
        . ($n ? '<div class="tools"><input id="find" type="search" placeholder="جست‌وجوی نام یا مدرس" aria-label="جست‌وجو"><select id="lvl" aria-label="دوره"><option value="">همهٔ دوره‌ها</option><option value="1">متوسطه اول</option><option value="2">متوسطه دوم</option></select><select id="vis" aria-label="وضعیت نمایش"><option value="">همه</option><option value="1">در سایت</option><option value="0">پنهان</option></select></div><ul class="rows" id="rows">' . $li . '</ul><p class="none" id="none" hidden>کلاسی با این مشخصات پیدا نشد.</p>'
            : '<div class="empty"><p>هنوز کلاسی ثبت نشده است.</p><a class="main" href="?p=edit">افزودن اولین کلاس</a></div>')
        . binlink(), 'list');
}
function show_bin(): void {
    $li = ''; $all = q("SELECT 'courses' AS t, 'کلاس' AS kind, id, title, gone FROM courses WHERE gone IS NOT NULL UNION ALL SELECT 'items', kind, id, title, gone FROM items WHERE gone IS NOT NULL ORDER BY gone DESC")->fetchAll();
    foreach ($all as $c) { $h = hid($c['t'], (int)$c['id']); $li .= '<li><div class="what"><b>' . e($c['title']) . '</b><small>' . e(KINDS[$c['kind']][0] ?? $c['kind']) . '</small></div>' . form('restore', $h . '<button class="plain">برگرداندن</button>') . form('purge', $h . '<button class="danger">حذف همیشگی</button>', '', 'data-ask="این مورد برای همیشه پاک شود؟"') . '</li>'; }
    page('سطل بازیافت', '<div class="head"><h1>سطل بازیافت</h1><a class="plain" href="./">بازگشت به کلاس‌ها</a></div>' . ($li ? "<ul class=\"rows bin\">$li</ul>" : '<div class="empty"><p>چیزی اینجا نیست.</p></div>'), 'list');
}
function binlink(): string { $n = (int)q('SELECT (SELECT COUNT(*) FROM courses WHERE gone IS NOT NULL)+(SELECT COUNT(*) FROM items WHERE gone IS NOT NULL)')->fetchColumn(); return $n ? '<p class="foot"><a href="?p=bin">سطل بازیافت (' . fa($n) . ')</a></p>' : ''; }

function show_items(string $kind): void {
    $tabs = ''; foreach (KINDS as $k => $d) $tabs .= "<a href=\"?p=items&amp;k=$k\"" . ($k === $kind ? ' aria-current="page"' : '') . '>' . $d[0] . '</a>';
    $rows = q('SELECT * FROM items WHERE kind=? AND gone IS NULL ORDER BY pos,id', [$kind])->fetchAll(); $n = count($rows); $li = '';
    foreach ($rows as $i => $c) { $id = (int)$c['id']; $h = hid('items', $id);
        $li .= '<li' . ($c['shown'] ? '' : ' class="off"') . '>' . movers($h, $c['title'], !$i, $i === $n - 1) . "<a class=\"what\" href=\"?p=item&amp;id=$id\"><b>" . e($c['title']) . '</b><small>' . e(implode('، ', array_filter([$c['sub'], $c['date']])) ?: mb_substr($c['body'], 0, 90)) . '</small></a><div class="tags">' . ($c['image'] ? '<span class="tag">تصویر دارد</span>' : '') . '</div>' . switcher($h, $c['title'], (bool)$c['shown']) . '</li>'; }
    page(KINDS[$kind][0], '<div class="kinds">' . $tabs . '</div><div class="head"><h1>' . KINDS[$kind][0] . '</h1><a class="main" href="?p=item&amp;k=' . $kind . '">افزودن</a></div>' . (KINDS[$kind][2] ? '<p class="hint">' . KINDS[$kind][2] . '</p>' : '')
        . ($li ? "<ul class=\"rows\">$li</ul>" : '<div class="empty"><p>هنوز چیزی اینجا نیست. تا وقتی خالی باشد، این بخش در سایت دیده نمی‌شود.</p></div>') . binlink(), 'items');
}
function show_item(string $kind, ?array $c, array $err = []): void {
    $id = (int)($c['id'] ?? 0); $c = ($c ?? []) + ['title' => '', 'sub' => '', 'body' => '', 'link' => '', 'image' => '', 'alt' => '', 'date' => '', 'shown' => 1]; $in = '';
    foreach (KINDS[$kind][1] as $k => $l) {
        if ($k === 'body') $in .= "<div class=\"f\"><label for=\"body\">$l</label><textarea id=\"body\" name=\"body\" rows=\"" . ($kind === 'news' ? 12 : 5) . '" maxlength="20000"' . (isset($err['body']) ? ' aria-invalid="true"' : '') . '>' . e($c['body']) . '</textarea>' . (isset($err['body']) ? '<p class="bad">' . e($err['body']) . '</p>' : ($kind === 'news' ? '<p class="help">بین پاراگراف‌ها یک خط خالی بگذارید.</p>' : '')) . '</div>';
        elseif ($k === 'image') $in .= "<div class=\"f\"><label for=\"image\">$l</label>" . ($c['image'] ? '<img class="thumb" src="../uploads/' . e($c['image']) . '" alt=""><label class="check"><input type="checkbox" name="noimage" value="1"><span><b>این تصویر برداشته شود</b></span></label>' : '') . '<input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"' . (isset($err['image']) ? ' aria-invalid="true"' : '') . '><p class="' . (isset($err['image']) ? 'bad' : 'help') . '">' . e($err['image'] ?? 'JPG، PNG یا WebP، تا ۸ مگابایت. خودکار کوچک و سبک می‌شود.') . '</p></div>';
        else $in .= field($k, $l, (string)$c[$k], $err, ($k === 'title' ? 'required maxlength="160"' : ($k === 'link' ? 'type="url" dir="ltr" maxlength="1000" placeholder="https://"' : ($k === 'date' ? 'maxlength="40" placeholder="۷ تیر ۱۴۰۵"' : 'maxlength="200"'))), $k === 'alt' ? 'برای کسانی که تصویر را نمی‌بینند: در تصویر چه هست؟' : '');
    }
    $t = $id ? 'ویرایش' : 'افزودن';
    page("$t " . KINDS[$kind][0], "<div class=\"head\"><h1>$t: " . KINDS[$kind][0] . "</h1><a class=\"plain\" href=\"?p=items&amp;k=$kind\">بازگشت</a></div>" . ($err ? alert('چند مورد نیاز به اصلاح دارد. زیر هر کدام توضیح داده شده است.') : '')
        . form('item', "<input type=\"hidden\" name=\"id\" value=\"$id\"><input type=\"hidden\" name=\"kind\" value=\"$kind\"><fieldset>$in</fieldset><fieldset><label class=\"check\"><input type=\"checkbox\" name=\"shown\" value=\"1\"" . ($c['shown'] ? ' checked' : '') . "><span><b>در سایت نشان بده</b></span></label></fieldset><div class=\"bar\"><button class=\"main\">ذخیره</button><a class=\"plain\" href=\"?p=items&amp;k=$kind\">انصراف</a></div>", 'edit', 'id="edit" enctype="multipart/form-data" novalidate')
        . ($id ? form('delete', hid('items', $id) . '<button class="danger">انتقال به سطل بازیافت</button>', 'del') : ''), 'items');
}
function show_inbox(): void {
    $z = new DateTimeZone('Asia/Tehran'); $li = '';
    foreach (q('SELECT * FROM messages ORDER BY seen,id DESC LIMIT 300')->fetchAll() as $m) { $h = '<input type="hidden" name="id" value="' . (int)$m['id'] . '">';
        $li .= '<li class="msg' . ($m['seen'] ? '' : ' new') . '"><div><b>' . e($m['name']) . '</b> <a dir="ltr" href="tel:' . e($m['phone']) . '">' . e(fa($m['phone'])) . '</a><small>' . when((int)$m['at'], $z) . '</small></div><p>' . nl2br(e($m['body']), false) . '</p><div class="acts">' . form('seen', $h . '<button class="plain">' . ($m['seen'] ? 'خوانده‌نشده' : 'خوانده شد') . '</button>') . form('msgdel', $h . '<button class="danger">پاک کردن</button>', '', 'data-ask="این پیام برای همیشه پاک شود؟"') . '</div></li>'; }
    $n = (int)q('SELECT COUNT(*) FROM subs')->fetchColumn();
    page('پیام‌ها', '<div class="head"><h1>پیام‌ها</h1></div>' . ($li ? "<ul class=\"msgs\">$li</ul>" : '<div class="empty"><p>هنوز پیامی نیامده است.</p></div>') . '<fieldset class="letter"><legend>خبرنامه</legend><p>' . ($n ? fa($n) . ' نفر عضو شده‌اند.' : 'هنوز کسی عضو نشده است.') . (set('letter') ? '' : ' فرم عضویت خاموش است و از «تنظیمات» روشن می‌شود.') . '</p>' . ($n ? form('subs', '<button class="plain">دریافت فهرست (CSV)</button>') . form('unsub', field('mail', 'حذف یک نشانی', '', [], 'type="email" dir="ltr" maxlength="120" required') . '<button class="danger">حذف</button>') : '') . '</fieldset>', 'inbox');
}
function show_stats(): void {
    $names = ['home' => 'خانه', 'levels' => 'دوره‌ها', 'skills' => 'مهارت', 'news' => 'اخبار', 'contact' => 'تماس', 'about' => 'دربارهٔ مدرسه', 'faq' => 'سؤال‌ها', 'privacy' => 'حریم خصوصی'];
    $day = fn($n) => (new DateTime("-$n days", new DateTimeZone('Asia/Tehran')))->format('Y-m-d'); $sum = fn($n) => (int)q('SELECT COALESCE(SUM(n),0) FROM hits WHERE day>=?', [$day($n)])->fetchColumn(); $tr = '';
    foreach (q('SELECT page, SUM(CASE WHEN day>=? THEN n ELSE 0 END) a, SUM(n) b FROM hits WHERE day>=? GROUP BY page ORDER BY b DESC', [$day(6), $day(29)])->fetchAll() as $r) $tr .= '<tr><th scope="row">' . e($names[$r['page']] ?? $r['page']) . '</th><td>' . fa(number_format((int)$r['a'])) . '</td><td>' . fa(number_format((int)$r['b'])) . '</td></tr>';
    page('آمار', '<div class="head"><h1>آمار بازدید</h1></div><dl class="nums"><div><dt>امروز</dt><dd>' . fa(number_format($sum(0))) . '</dd></div><div><dt>۷ روز گذشته</dt><dd>' . fa(number_format($sum(6))) . '</dd></div><div><dt>۳۰ روز گذشته</dt><dd>' . fa(number_format($sum(29))) . '</dd></div></dl>'
        . ($tr ? "<fieldset><table><thead><tr><th>صفحه</th><th>۷ روز</th><th>۳۰ روز</th></tr></thead><tbody>$tr</tbody></table></fieldset>" : '<div class="empty"><p>هنوز بازدیدی ثبت نشده است.</p></div>') . '<p class="hint">تعداد دیده شدن صفحه‌هاست، نه تعداد افراد. بدون کوکی و بدون سرویس خارجی شمرده می‌شود.</p>', 'stats');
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
        . ($id ? form('delete', hid('courses', $id) . "<button class=\"danger\">انتقال به سطل بازیافت</button>", 'del') : ''), 'list');
}
function show_texts(array $v = [], array $err = []): void {
    $in = ''; foreach (SETTINGS as $g => $fs) { $in .= "<fieldset><legend>$g</legend>"; foreach ($fs as $k => [$l, $_, $t, $help]) { $x = $v[$k] ?? set($k);
        if ($t === 'area') $in .= "<div class=\"f\"><label for=\"$k\">$l</label><textarea id=\"$k\" name=\"$k\" rows=\"" . ($k === 'about' ? 7 : 3) . '" maxlength="3000"' . (isset($err[$k]) ? ' aria-invalid="true"' : '') . '>' . e($x) . '</textarea>' . (isset($err[$k]) ? '<p class="bad">' . e($err[$k]) . '</p>' : ($help ? "<p class=\"help\">$help</p>" : '')) . '</div>';
        elseif ($t === 'check') $in .= "<label class=\"check\"><input type=\"checkbox\" name=\"$k\" value=\"1\"" . ($x ? ' checked' : '') . "><span><b>$l</b><small>$help</small></span></label>";
        else $in .= field($k, $l, $x, $err, 'dir="ltr" maxlength="1000"' . ($t === 'tel' ? ' inputmode="tel"' : ''), $help); } $in .= '</fieldset>'; }
    page('تنظیمات', '<div class="head"><h1>تنظیمات سایت</h1></div>' . ($err ? alert('چند مورد نیاز به اصلاح دارد. زیر هر کدام توضیح داده شده است.') : '') . form('texts', $in . '<div class="bar"><button class="main">ذخیره</button></div>', 'edit', 'id="edit" novalidate'), 'texts');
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
        . form('password', '<input type="hidden" name="username" autocomplete="username" value="' . e($u['user']) . '">' . pass_field('old', 'گذرواژهٔ فعلی', 'current-password') . pass_field('pass', 'گذرواژهٔ تازه', 'new-password', 'دست‌کم ' . fa(MIN_PASS) . ' نویسه') . pass_field('again', 'تکرار گذرواژهٔ تازه', 'new-password') . '<button class="main">تغییر گذرواژه</button>') . '</fieldset></div><fieldset><legend>نسخهٔ پشتیبان</legend><p>هر روزی که وارد پنل شوید یک نسخه روی هاست ساخته می‌شود و ۱۴ نسخهٔ آخر می‌ماند. گاهی یک نسخه هم روی کامپیوتر خودتان نگه دارید. پیام‌های خانواده‌ها داخل آن است، پس جای امنی بگذارید.</p>' . form('backup', pass_field('pass0', 'گذرواژهٔ فعلی', 'current-password') . '<button class="plain">دریافت نسخهٔ پشتیبان</button>', 'narrow') . '</fieldset><fieldset><legend>آخرین رویدادها</legend><ul class="log">' . $log . '</ul></fieldset>', 'safe');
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
        if ($m = pass_error($p, pass_in('again'), $user)) { forgive(); setup($m, $user); }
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

    daily();
    if (!$post) {
        $p = str_in($_GET, 'p', 10);
        if ($p === 'items') { $k = str_in($_GET, 'k', 10); show_items(isset(KINDS[$k]) ? $k : 'news'); }
        if ($p === 'item') { $id = (int)str_in($_GET, 'id', 12); $c = $id ? (q('SELECT * FROM items WHERE id=? AND gone IS NULL', [$id])->fetch() ?: null) : null; $k = $c['kind'] ?? str_in($_GET, 'k', 10); if (($id && !$c) || !isset(KINDS[$k])) go('?p=items', 'این مورد پیدا نشد.'); show_item($k, $c); }
        if ($p === 'inbox') show_inbox(); if ($p === 'stats') show_stats();
        if ($p === 'texts') show_texts(); if ($p === 'safe') show_safe(); if ($p === 'bin') show_bin();
        if ($p === 'edit') { $id = (int)str_in($_GET, 'id', 12); $c = $id ? (q('SELECT * FROM courses WHERE id=? AND gone IS NULL', [$id])->fetch() ?: null) : null; if ($id && !$c) go('./', 'این کلاس پیدا نشد.'); show_edit($c); }
        show_list();
    }

    $in = $act === 'item' || str_in($_POST, 'in', 10) === 'items' ? 'items' : 'courses'; // نام جدول فقط یکی از این دو است
    $id = (int)str_in($_POST, 'id', 12); $now = $id ? (q("SELECT * FROM $in WHERE id=?", [$id])->fetch() ?: null) : null;
    $home = $in === 'items' ? '?p=items&k=' . ($now['kind'] ?? 'news') : './';
    if (in_array($act, ['toggle', 'move', 'delete', 'restore', 'purge'], true) && !$now) go($home, 'این مورد پیدا نشد.');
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
        case 'item':
            $k = $now['kind'] ?? str_in($_POST, 'kind', 10); if (!isset(KINDS[$k]) || ($id && (!$now || $now['gone']))) go('?p=items', 'این مورد پیدا نشد.');
            [$c, $err] = item_in($k, $_POST); $old = $now['image'] ?? '';
            if (isset(KINDS[$k][1]['image'])) { [$img, $m] = $err ? ['', ''] : image_in(is_array($_FILES['image'] ?? null) && !is_array($_FILES['image']['name']) ? $_FILES['image'] : []); if ($m) $err['image'] = $m; $c['image'] = $img ?: (isset($_POST['noimage']) ? '' : $old); }
            if ($err) { http_response_code(422); show_item($k, ['id' => $id, 'image' => $old] + $c, $err); }
            if ($id) q('UPDATE items SET ' . implode(',', array_map(fn($x) => "$x=:$x", array_keys($c))) . ' WHERE id=:id', $c + ['id' => $id]);
            else q('INSERT INTO items(' . implode(',', array_keys($c)) . ',kind,at,pos) VALUES(:' . implode(',:', array_keys($c)) . ',:kind,:at,(SELECT COALESCE(' . ($k === 'news' ? 'MIN(pos),0)-1' : 'MAX(pos),0)+1') . ' FROM items WHERE kind=:kind))', $c + ['kind' => $k, 'at' => time()]);
            if ($old && ($c['image'] ?? '') !== $old) image_drop($old);
            note(($id ? 'ویرایش ' : 'افزودن به ') . KINDS[$k][0] . ': ' . $c['title']); go("?p=items&k=$k", 'ذخیره شد.');
        case 'toggle': q("UPDATE $in SET shown=1-shown WHERE id=?", [$id]); note(($now['shown'] ? 'پنهان شد: ' : 'منتشر شد: ') . $now['title']); go($home, $now['shown'] ? 'از سایت پنهان شد.' : 'در سایت نشان داده می‌شود.');
        case 'move':
            $ids = array_map('intval', ($in === 'items' ? q('SELECT id FROM items WHERE gone IS NULL AND kind=? ORDER BY pos,id', [$now['kind']]) : q('SELECT id FROM courses WHERE gone IS NULL ORDER BY pos,id'))->fetchAll(PDO::FETCH_COLUMN)); $i = array_search($id, $ids, true); $j = $i === false ? -1 : $i + (str_in($_POST, 'dir', 2) === '1' ? 1 : -1);
            if (isset($ids[$j])) { [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; db()->beginTransaction(); foreach ($ids as $n => $x) q("UPDATE $in SET pos=? WHERE id=?", [$n, $x]); db()->commit(); }
            go($home);
        case 'delete': q("UPDATE $in SET gone=? WHERE id=?", [time(), $id]); note('حذف: ' . $now['title']); go($home, '«' . $now['title'] . '» به سطل بازیافت رفت.', $id, $in);
        case 'restore': q($in === 'items' ? 'UPDATE items SET gone=NULL WHERE id=?' : 'UPDATE courses SET gone=NULL, top=CASE WHEN EXISTS(SELECT 1 FROM courses WHERE top=1 AND gone IS NULL) THEN 0 ELSE top END WHERE id=?', [$id]); note('برگرداندن: ' . $now['title']); go($home, 'برگردانده شد.');
        case 'purge': if ($now['gone']) { q("DELETE FROM $in WHERE id=?", [$id]); image_drop($now['image'] ?? ''); note('حذف همیشگی: ' . $now['title']); } go('?p=bin', 'برای همیشه پاک شد.');
        case 'seen': q('UPDATE messages SET seen=1-seen WHERE id=?', [$id]); go('?p=inbox');
        case 'msgdel': q('DELETE FROM messages WHERE id=?', [$id]); note('یک پیام پاک شد'); go('?p=inbox', 'پیام پاک شد.');
        case 'unsub': $n = q('DELETE FROM subs WHERE email=?', [mb_strtolower(str_in($_POST, 'mail', 120))])->rowCount(); go('?p=inbox', $n ? 'از خبرنامه حذف شد.' : 'این نشانی در فهرست نبود.');
        case 'subs':
            note('دریافت فهرست خبرنامه'); header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="newsletter.csv"');
            foreach (q('SELECT email FROM subs ORDER BY at')->fetchAll(PDO::FETCH_COLUMN) as $m) echo '"', preg_match('/^[=+\-@]/', $m) ? "'" : '', str_replace('"', '""', $m), "\"\r\n"; exit;
        case 'texts':
            $v = []; $err = [];
            foreach (SETTINGS as $fs) foreach ($fs as $k => [$l, $_, $t]) { $x = $v[$k] = $t === 'check' ? (isset($_POST[$k]) ? '1' : '') : str_in($_POST, $k, $t === 'area' ? 3000 : 1000);
                if ($t === 'area' && $x === '') $err[$k] = 'این متن نباید خالی باشد.'; if ($t === 'url' && !good_url($x)) $err[$k] = BAD_URL; if ($t === 'video' && $x !== '' && !aparat_id($x)) $err[$k] = 'نشانی ویدیو در آپارات را وارد کنید، مثل https://www.aparat.com/v/abc12';
                if ($t === 'email' && !filter_var($x, FILTER_VALIDATE_EMAIL)) $err[$k] = 'ایمیل درست نیست.'; if ($t === 'tel' && !preg_match('/^0\d{9,10}$/', $v[$k] = phone_in($x))) $err[$k] = 'شماره را با کد شهر بنویسید، مثل 03136703630.'; }
            if ($err) { http_response_code(422); show_texts($v, $err); }
            db()->beginTransaction(); foreach ($v as $k => $t) q('REPLACE INTO texts VALUES(?,?)', [$k, $t]); db()->commit();
            note('ویرایش تنظیمات'); go('?p=texts', 'ذخیره شد.');
        case 'password': case 'totp_on': case 'totp_off': case 'backup':
            $u = admin();
            if (too_many()) { http_response_code(429); show_safe('تلاش‌ها زیاد بود. ۱۵ دقیقه دیگر دوباره امتحان کنید.'); }
            if (!password_verify(pass_in($act === 'password' ? 'old' : 'pass0'), $u['pass'])) { http_response_code(403); note('گذرواژهٔ نادرست در بخش امنیت'); show_safe('گذرواژهٔ فعلی درست نیست.'); }
            forgive();
            if ($act === 'backup') { $f = data_dir() . '/backups/out-' . bin2hex(random_bytes(6)) . '.sqlite'; backup($f); note('دریافت نسخهٔ پشتیبان'); header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="eghtesad-' . date('Y-m-d') . '.sqlite"'); header('Content-Length: ' . filesize($f)); readfile($f); unlink($f); exit; }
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

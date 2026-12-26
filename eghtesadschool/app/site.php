<?php
// صفحه‌های عمومی سایت. هر صفحه یک پوشه با index.php دارد که فقط site('نام') را صدا می‌زند.
declare(strict_types=1);
require __DIR__ . '/lib.php';

const PAGES = [ // عنوان صفحه، توضیح برای موتور جست‌وجو
    'home' => ['دبیرستان اقتصاد اصفهان | متوسطه اول و دوم پسرانه', 'دبیرستان پسرانهٔ اقتصاد در جنوب اصفهان؛ متوسطه اول و دوم، رشته‌های ریاضی، تجربی و انسانی، و کلاس‌های مهارتی.'],
    'levels' => ['دوره‌های تحصیلی', 'پایه‌های هفتم تا دوازدهم در دبیرستان اقتصاد اصفهان؛ متوسطه اول، و متوسطه دوم در رشته‌های ریاضی، تجربی و انسانی.'],
    'skills' => ['کلاس‌های مهارتی', 'برنامهٔ کلاس‌های مهارتی دبیرستان اقتصاد اصفهان برای متوسطه اول و دوم، به تفکیک فصل.'],
    'news' => ['اخبار و اطلاعیه‌ها', 'خبرها، اطلاعیه‌ها و نوشته‌های دبیرستان اقتصاد اصفهان.'],
    'contact' => ['تماس با مدرسه', 'تلفن، نشانی، نقشه و فرم پیام دبیرستان اقتصاد اصفهان، خیابان هزار جریب، خیابان کارگر.'],
    'about' => ['دربارهٔ مدرسه', 'آشنایی با دبیرستان اقتصاد اصفهان، سابقه، محل مدرسه و همکاران.'],
    'faq' => ['سؤال‌های متداول', 'پاسخ سؤال‌های خانواده‌ها دربارهٔ پایه‌ها، رشته‌ها، ثبت‌نام و محل دبیرستان اقتصاد اصفهان.'],
    'privacy' => ['حریم خصوصی و قوانین', 'اینکه سایت دبیرستان اقتصاد چه اطلاعاتی می‌گیرد، چقدر نگه می‌دارد و قوانین استفاده از سایت.'],
];
const TABS = ['home' => 'خانه', 'levels' => 'دوره‌ها', 'skills' => 'مهارت', 'news' => 'اخبار', 'contact' => 'تماس'];
const NETS = ['eitaa' => 'ایتا', 'bale' => 'بله', 'whatsapp' => 'واتساپ', 'telegram' => 'تلگرام', 'instagram' => 'اینستاگرام', 'aparat' => 'آپارات'];
const GO = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>';
const MARK = '<svg class="mark" viewBox="70 130 960 860" aria-hidden="true"><path class="frame" pathLength="1" d="M497 160 873 542 497 922 118 542z"/><path class="c1" pathLength="1" d="M350 493 100 745 312 960"/><path class="c2" pathLength="1" d="M530 363 710 545 477 782"/><path class="c3" pathLength="1" d="M868 411 1003 545 880 667"/></svg>';

function base(string $page = ''): string { static $b; if ($page !== '') { $d = dirname($_SERVER['SCRIPT_NAME']); $b = rtrim($page === 'home' ? $d : dirname($d), '/\\') . '/'; } return $b; }
function url(string $page, int $id = 0): string { return base() . ($page === 'home' ? '' : "$page/") . ($id ? "?id=$id" : ''); }
function origin(): string { $h = $_SERVER['HTTP_HOST'] ?? ''; return (is_https() ? 'https' : 'http') . '://' . (preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $h) ? $h : 'eghtesadschool.ir'); }
function asset(string $f): string { return base() . $f . '?v=' . substr(md5((string)@filemtime(dirname(__DIR__) . "/$f")), 0, 8); }

function rows(string $what): array { // محتوای منتشرشده؛ با خرابی پایگاه داده سایت خاموش نمی‌شود
    try { return $what === 'courses' ? q('SELECT * FROM courses WHERE shown=1 AND gone IS NULL ORDER BY pos,id')->fetchAll() : q('SELECT * FROM items WHERE kind=? AND shown=1 AND gone IS NULL ORDER BY pos,id', [$what])->fetchAll(); }
    catch (Throwable $x) { error_log((string)$x); $s = require __DIR__ . '/seed.php'; return $what === 'courses' ? $s['courses'] : array_values(array_filter($s['items'], fn($r) => $r['kind'] === $what)); }
}
function prose(string $t): string { return implode('', array_map(fn($p) => '<p>' . nl2br(e(trim($p)), false) . '</p>', array_filter(preg_split('/\R\s*\R/u', $t), fn($p) => trim($p) !== ''))); }
function pic(array $r, string $cls = ''): string {
    if (!$r['image'] || !($z = @getimagesize(uploads() . '/' . basename($r['image'])))) return '';
    return '<img' . ($cls ? " class=\"$cls\"" : '') . ' src="' . base() . 'uploads/' . e(basename($r['image'])) . "\" width=\"$z[0]\" height=\"$z[1]\" loading=\"lazy\" decoding=\"async\" alt=\"" . e($r['alt'] ?: $r['title']) . '">';
}
function tel_link(): string { return 'tel:' . preg_replace('/^0/', '+98', phone_in(set('phone'))); }
function tel_show(): string { $p = phone_in(set('phone')); return fa(preg_match('/^(\d{3})(\d{4})(\d{4})$/', $p, $m) ? "$m[1] $m[2] $m[3]" : $p); }
function row(string $href, string $t, string $small = '', string $attr = ''): string {
    $in = '<span><b>' . e($t) . '</b>' . $small . '</span>';
    return $href === '' ? "<div class=\"row\" $attr>$in</div>" : '<a class="row" ' . $attr . ' href="' . e($href) . "\">$in" . GO . '</a>';
}
function small(string ...$l): string { return implode('', array_map(fn($x) => '<small>' . e($x) . '</small>', array_filter($l, fn($x) => $x !== ''))); }
function news_row(array $r): string { return row($r['body'] !== '' && $r['id'] ? url('news', (int)$r['id']) : $r['link'], $r['title'], small(implode('، ', array_filter([$r['sub'], $r['date']])))); }
function course_lines(array $c): array {
    $when = trim(($c['season'] ? SEASONS[$c['season']] : '') . ' ' . fa($c['year'] ?? '')); if ($when !== '' && mb_strpos(fa($c['title']), SEASONS[$c['season']]) !== false && $c['season']) $when = '';
    return array_values(array_filter([implode('، ', array_filter([$c['level'] ? LEVELS[$c['level']] : '', $when, $c['teacher']])), implode('، ', array_filter([$c['days'], fa($c['hours']), $c['capacity'] ? 'ظرفیت ' . fa($c['capacity']) . ' نفر' : ''])), $c['note']], fn($x) => $x !== ''));
}
function head(string $page): string { return '<h1 tabindex="-1">' . e(PAGES[$page][0]) . '</h1>'; }
function field(string $n, string $l, string $in, string $err): string { return "<div class=\"f\"><label for=\"$n\">$l</label>" . str_replace('>', ($err ? ' aria-invalid="true"' : '') . " aria-describedby=\"$n-e\">", $in) . ($n === 'body' ? '</textarea>' : '') . "<p class=\"bad\" id=\"$n-e\">" . e($err) . '</p></div>'; }

function v_home(): string {
    $sys = ''; foreach (['sys_online' => 'کلاس‌های آنلاین مدرسه', 'sys_1' => 'پایه‌های هفتم، هشتم و نهم', 'sys_2' => 'پایه‌های دهم، یازدهم و دوازدهم'] as $k => $d) if (set($k)) $sys .= row(set($k), SETTINGS['سامانه‌های مدرسه'][$k][0], small($d));
    $h = '<div class="hero"><h1 tabindex="-1">دبیرستان اقتصاد</h1><div class="acts glass"><p>متوسطه اول و دوم پسرانه در جنوب اصفهان، کنار سازمان فنی و حرفه‌ای</p><div><a class="btn dark" href="' . url('contact') . '">تماس برای ثبت‌نام</a><a class="btn pale" href="' . url('skills') . '">کلاس‌های مهارتی</a></div></div></div>';
    if ($sys) $h .= "<h2 class=\"sec\">سامانه‌های مدرسه</h2><div class=\"list wide glass\">$sys</div>";
    if ($n = array_slice(rows('news'), 0, 3)) $h .= '<h2 class="sec">تازه‌ها</h2><div class="list glass">' . implode('', array_map('news_row', $n)) . '</div>';
    if ($v = rows('voice')) $h .= '<h2 class="sec">نظر خانواده‌ها</h2><div class="grid two">' . implode('', array_map(fn($r) => '<figure class="voice glass"><blockquote>' . prose($r['body']) . '</blockquote><figcaption><b>' . e($r['title']) . '</b>' . small($r['sub']) . '</figcaption></figure>', $v)) . '</div>';
    if ($p = rows('partner')) $h .= '<h2 class="sec">همکاران و حامیان</h2><ul class="logos glass">' . implode('', array_map(fn($r) => '<li>' . ($r['link'] ? '<a href="' . e($r['link']) . '">' : '') . (pic($r) ?: '<b>' . e($r['title']) . '</b>') . ($r['link'] ? '</a>' : '') . '</li>', $p)) . '</ul>';
    return $h . '<h2 class="sec">بیشتر بدانید</h2><div class="list pair glass">' . row(url('about'), 'دربارهٔ مدرسه', small('سابقه، محل و همکاران')) . row(url('faq'), 'سؤال‌های متداول', small('پایه‌ها، رشته‌ها و ثبت‌نام')) . '</div>';
}
function v_levels(): string {
    $card = fn($t, $chips, $k, $a) => "<article class=\"level glass\"><h2>$t</h2><ul class=\"chips\"><li>" . implode('</li><li>', $chips) . '</li></ul>' . prose(set($k)) . $a . '</article>';
    return head('levels') . '<p class="lead">' . e(set('levels_lead')) . '</p><div class="grid two">' . $card('متوسطه اول', ['هفتم', 'هشتم', 'نهم'], 'level1', '<a class="btn pale" href="' . url('skills') . '">کلاس‌های مهارتی</a>') . $card('متوسطه دوم', ['ریاضی', 'تجربی', 'انسانی'], 'level2', '<a class="btn dark" href="' . url('contact') . '">تماس برای ثبت‌نام</a>') . '</div>';
}
function v_skills(): string {
    $all = rows('courses'); $top = null; foreach ($all as $c) if ($c['top']) { $top = $c; break; }
    $h = head('skills') . '<p class="lead">برنامهٔ هر فصل را اینجا می‌گذاریم. برای دیدن کلاس‌ها، فصل مورد نظرتان را انتخاب کنید.</p>';
    if ($top) $h .= '<article class="feat glass"><h2>' . e(fa($top['title'])) . '</h2>' . implode('', array_map(fn($l) => '<p>' . e($l) . '</p>', course_lines($top))) . ($top['link'] ? '<a class="btn dark" href="' . e($top['link']) . '">' . ($top['state'] === 'open' ? 'ثبت‌نام' : 'دیدن برنامه') . '</a>' : '') . '</article>';
    $h .= '<div class="seg glass" role="group" aria-label="دورهٔ تحصیلی"><button type="button" value="all" aria-pressed="true">همه</button><button type="button" value="1" aria-pressed="false">متوسطه اول</button><button type="button" value="2" aria-pressed="false">متوسطه دوم</button></div><div class="list glass" id="classes">';
    foreach ($all as $c) if ($c !== $top) $h .= row($c['link'], fa($c['title']), small(...course_lines($c)) . ($c['state'] ? '<i class="state ' . e($c['state']) . '">' . e(STATES[$c['state']]) . '</i>' : ''), 'data-level="' . (int)$c['level'] . '"');
    $h .= '</div>';
    if ($w = rows('work')) $h .= '<h2 class="sec">کارهای دانش‌آموزان</h2><div class="grid three">' . implode('', array_map(fn($r) => '<article class="work glass">' . pic($r) . '<div><h3>' . e($r['title']) . '</h3>' . small($r['sub']) . prose($r['body']) . ($r['link'] ? '<a class="more" href="' . e($r['link']) . '">دیدن کار</a>' : '') . '</div></article>', $w)) . '</div>';
    return $h;
}
function v_news(?array $post): string {
    if ($post) return '<article class="post glass"><a class="more" href="' . url('news') . '">همهٔ خبرها</a><h1 tabindex="-1">' . e($post['title']) . '</h1>' . ($post['date'] ? '<p class="when">' . e($post['date']) . '</p>' : '') . pic($post) . prose($post['body']) . ($post['link'] ? '<a class="btn pale" href="' . e($post['link']) . '">پیوند مرتبط</a>' : '') . '</article>';
    $n = rows('news');
    return head('news') . '<p class="lead">برنامه‌ها، کارگاه‌های والدین و نوشته‌های مدرسه.</p>' . ($n ? '<div class="list glass">' . implode('', array_map('news_row', $n)) . '</div>' : '<p class="reach glass">هنوز خبری منتشر نشده است.</p>');
}
function v_contact(array $f): string {
    $er = $f['err'] ?? []; $v = $f['val'] ?? []; $nets = '';
    foreach (NETS as $k => $l) if (set($k)) $nets .= '<a class="btn pale" href="' . e(set($k)) . "\">$l</a>";
    $form = !empty($f['ok']) ? '<div class="done" role="status"><h2 tabindex="-1">پیام شما رسید</h2><p>همکاران ما با شماره‌ای که نوشتید تماس می‌گیرند.</p></div>'
        : '<h2>پیام بگذارید</h2><form method="post" action="' . url('contact') . '" id="msg" novalidate><p class="alert" role="alert">' . e($er['all'] ?? '') . '</p>'
        . field('name', 'نام شما', '<input id="name" name="name" autocomplete="name" required maxlength="80" value="' . e($v['name'] ?? '') . '">', $er['name'] ?? '')
        . field('tel', 'شمارهٔ تماس', '<input id="tel" name="tel" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" required maxlength="20" value="' . e($v['tel'] ?? '') . '">', $er['tel'] ?? '')
        . '<div class="f"><label for="body">پیام</label><textarea id="body" name="body" rows="4" required maxlength="2000" aria-describedby="body-e"' . (isset($er['body']) ? ' aria-invalid="true"' : '') . '>' . e($v['body'] ?? '') . '</textarea><p class="bad" id="body-e">' . e($er['body'] ?? '') . '</p></div>'
        . '<div class="trap" aria-hidden="true"><label for="site">این خانه را خالی بگذارید</label><input id="site" name="site" tabindex="-1" autocomplete="off"></div>'
        . '<button class="btn dark"><span>فرستادن پیام</span></button><p class="fine">با فرستادن پیام، <a href="' . url('privacy') . '">حریم خصوصی</a> سایت را می‌پذیرید.</p></form>';
    return head('contact') . '<p class="lead">برای ثبت‌نام یا هر سؤالی، لطفاً با ما تماس بگیرید.</p><div class="grid two"><div class="grid"><div class="reach glass"><h2>تلفن</h2><a class="tel ltr" href="' . tel_link() . '">' . tel_show() . '</a><div class="btns"><a class="btn dark" href="' . tel_link() . '">تماس</a><button type="button" class="btn pale" data-copy="' . e(phone_in(set('phone'))) . '">کپی شماره</button></div></div>'
        . '<div class="reach glass"><h2>نشانی</h2><p>' . e(set('address')) . '</p><div class="btns">' . (set('map') ? '<a class="btn dark" href="' . e(set('map')) . '">مسیریابی</a>' : '') . '<button type="button" class="btn pale" data-copy="' . e(set('address')) . '">کپی نشانی</button></div><h2>ایمیل</h2><a class="ltr" href="mailto:' . e(set('email')) . '">' . e(set('email')) . '</a></div>'
        . ($nets ? "<div class=\"reach glass\"><h2>پیام‌رسان‌ها</h2><div class=\"btns\">$nets</div></div>" : '') . '</div><div class="reach glass">' . $form . '</div></div>';
}
function v_about(): string {
    $h = head('about') . '<div class="reach glass prose">' . prose(set('about')) . '</div><div class="path glass"><p><strong>۱۳۹۷</strong>شروع متوسطه اول</p><p><strong>۱۴۰۰</strong>شروع متوسطه دوم</p></div>';
    if ($a = aparat_id(set('video'))) $h .= '<h2 class="sec">ویدیوی معرفی</h2><div class="video glass"><button type="button" class="btn dark" data-video="https://www.aparat.com/video/video/embed/videohash/' . $a . '/vt/frame">پخش ویدیو</button><a href="' . e(set('video')) . '">دیدن در آپارات</a></div>';
    if ($t = rows('team')) $h .= '<h2 class="sec">همکاران مدرسه</h2><ul class="team">' . implode('', array_map(fn($r) => '<li class="glass">' . pic($r) . '<div><h3>' . e($r['title']) . '</h3>' . small($r['sub']) . prose($r['body']) . '</div></li>', $t)) . '</ul>';
    if ($p = rows('permit')) $h .= '<h2 class="sec">مجوزها</h2><div class="list glass">' . implode('', array_map(fn($r) => row($r['link'], $r['title'], small($r['sub']) . pic($r)), $p)) . '</div>';
    return $h;
}
function v_faq(): string {
    return head('faq') . '<p class="lead">اگر جواب سؤالتان اینجا نبود، لطفاً تماس بگیرید.</p><div class="list glass faq">' . implode('', array_map(fn($r) => '<details><summary>' . e($r['title']) . GO . '</summary>' . prose($r['body']) . '</details>', rows('faq'))) . '</div><p class="after"><a class="btn dark" href="' . url('contact') . '">تماس با مدرسه</a></p>';
}
function v_privacy(): string {
    $s = ['چه چیزی از شما می‌گیریم؟' => 'فقط چیزی که خودتان در فرم تماس می‌نویسید: نام، شمارهٔ تماس و متن پیام.' . (set('letter') ? ' اگر عضو خبرنامه شوید، ایمیل شما را هم نگه می‌داریم.' : ''),
        'با آن چه می‌کنیم؟' => 'پیام‌ها را فقط همکاران مدرسه می‌بینند و برای پاسخ دادن به شما استفاده می‌شود. آن را به کسی نمی‌دهیم و پس از یک سال پاک می‌شود.',
        'آمار بازدید' => 'سایت فقط تعداد بازدید هر صفحه را در هر روز می‌شمارد. برای آمار، کوکی نمی‌گذاریم و بازدیدکننده‌ها را دنبال نمی‌کنیم.',
        'جلوگیری از سوءاستفاده' => 'برای جلوگیری از پیام‌های پشت سر هم، نشانی اینترنتی (IP) فرستنده مدت کوتاهی نگه داشته می‌شود.',
        'پیوند به سایت‌های دیگر' => 'بعضی پیوندها، مثل نقشه یا ویدیو، به سایت‌های دیگر می‌روند و قوانین خودشان را دارند.',
        'استفاده از مطالب سایت' => 'نقل مطالب با آوردن نام مدرسه آزاد است. لطفاً از عکس‌های دانش‌آموزان بدون اجازهٔ مدرسه استفاده نکنید.',
        'دیدن یا پاک کردن اطلاعات' => 'اگر می‌خواهید اطلاعاتی را که فرستاده‌اید ببینید یا پاک شود، با مدرسه تماس بگیرید.'];
    $h = head('privacy') . '<div class="reach glass prose">'; foreach ($s as $t => $p) $h .= "<h2>$t</h2><p>$p</p>"; return $h . '</div>';
}

// پیام‌ها و خبرنامه
function same_site(): bool {
    $o = $_SERVER['HTTP_ORIGIN'] ?? ''; $s = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin';
    return $s === 'same-origin' && ($o === '' || preg_replace('#^https?://#', '', $o) === ($_SERVER['HTTP_HOST'] ?? ''));
}
function take_message(): array {
    $v = ['name' => str_in($_POST, 'name', 80), 'tel' => str_in($_POST, 'tel', 20), 'body' => str_in($_POST, 'body', 2000)]; $e = [];
    if (mb_strlen($v['name']) < 2) $e['name'] = 'نامتان را بنویسید.';
    if (!preg_match('/^(\+98|0098|0)\d{9,10}$/', phone_in($v['tel']))) $e['tel'] = 'شماره را کامل بنویسید، مثل ۰۹۱۳۱۲۳۴۵۶۷.';
    if (mb_strlen($v['body']) < 5) $e['body'] = 'پیامتان را بنویسید.';
    if ($e) return ['err' => $e, 'val' => $v];
    if (str_in($_POST, 'site', 50) !== '') return ['ok' => true]; // ربات
    try {
        if (!same_site()) return ['err' => ['all' => 'صفحه را دوباره باز کنید و پیام را بفرستید.'], 'val' => $v];
        if (too_many('message', 4)) return ['err' => ['all' => 'چند پیام پشت سر هم فرستاده شد. لطفاً ۱۵ دقیقه دیگر امتحان کنید یا تلفن بزنید.'], 'val' => $v, 'code' => 429];
        q('INSERT INTO messages(at,name,phone,body) VALUES(?,?,?,?)', [time(), $v['name'], phone_in($v['tel']), $v['body']]);
    } catch (Throwable $x) { error_log((string)$x); return ['err' => ['all' => 'پیام فرستاده نشد. لطفاً دوباره امتحان کنید یا تلفن بزنید.'], 'val' => $v, 'code' => 500]; }
    return ['ok' => true];
}

function ld(string $page, ?array $post): string {
    $o = origin(); $home = $o . base();
    $g = [['@type' => 'HighSchool', '@id' => $home . '#school', 'name' => 'دبیرستان اقتصاد', 'alternateName' => 'Eghtesad School', 'url' => $home, 'logo' => $home . 'assets/logo.svg', 'image' => $home . 'assets/share.jpg', 'telephone' => preg_replace('/^tel:/', '', tel_link()), 'email' => set('email'),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => set('address'), 'addressLocality' => 'اصفهان', 'addressCountry' => 'IR'], 'sameAs' => array_values(array_filter(array_map('set', array_keys(NETS))))]];
    if (!$g[0]['sameAs']) unset($g[0]['sameAs']);
    if ($page !== 'home') { $c = [['دبیرستان اقتصاد', $home], [PAGES[$page][0], $o . url($page)]]; if ($post) $c[] = [$post['title'], $o . url('news', (int)$post['id'])];
        $g[] = ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn($x, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $x[0], 'item' => $x[1]], $c, array_keys($c))]; }
    if ($page === 'faq') $g[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($r) => ['@type' => 'Question', 'name' => $r['title'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $r['body']]], rows('faq'))];
    if ($post) $g[] = ['@type' => 'NewsArticle', 'headline' => $post['title'], 'datePublished' => gmdate('c', (int)$post['at']), 'publisher' => ['@id' => $home . '#school'], 'mainEntityOfPage' => $o . url('news', (int)$post['id'])];
    return json_encode(['@context' => 'https://schema.org', '@graph' => $g], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
}

function site(string $page): void {
    base($page); $code = 200; $post = null; $form = [];
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-src https://www.aparat.com; form-action 'self'; base-uri 'none'; frame-ancestors 'self'");
    header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: strict-origin-when-cross-origin'); header('Permissions-Policy: camera=(), microphone=(), geolocation=()'); header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-cache'); header_remove('X-Powered-By');
    if ($page === 'news' && ($id = (int)str_in($_GET, 'id', 12))) { foreach (rows('news') as $r) if ((int)$r['id'] === $id && $r['body'] !== '') $post = $r; if (!$post) $code = 404; }
    if ($page === 'contact' && $_SERVER['REQUEST_METHOD'] === 'POST') { $form = take_message(); if (!empty($form['err'])) $code = $form['code'] ?? 422; }
    http_response_code($code);
    [$t, $d] = PAGES[$page]; if ($post) { $t = $post['title']; $d = $post['sub'] ?: mb_substr(preg_replace('/\s+/u', ' ', $post['body']), 0, 155); }
    $title = $page === 'home' ? $t : "$t | دبیرستان اقتصاد اصفهان"; $here = origin() . url($page, $post ? (int)$post['id'] : 0);
    $body = $code === 404 ? '<h1 tabindex="-1">این خبر پیدا نشد</h1><p class="lead">شاید برداشته شده باشد.</p><a class="btn dark" href="' . url('news') . '">همهٔ خبرها</a>' : ('v_' . $page)(...($page === 'news' ? [$post] : ($page === 'contact' ? [$form] : [])));
    $tab = array_search($page, array_keys(TABS), true); $a = base() . 'assets/';
    $ic = ['home' => 'M5 20v-8.500Q5 7 12 3q7 4 7 8.500V20zM10 20v-4q0-1.700 2-2.800 2 1.100 2 2.800v4', 'levels' => 'M12 5 2.500 9.500 12 14l9.500-4.500zM6.500 11.500V16q5.500 4 11 0v-4.500', 'skills' => 'M14.500 6.500a4.500 4.500 0 0 1 5.800-2.300L17.500 7l.5 2.500 2.500.5 1-1a4.500 4.500 0 0 1-6.200 4.200L8 20.500a2.500 2.500 0 0 1-3.500-3.500l7.300-7.300a4.500 4.500 0 0 1 2.700-3.200z', 'news' => 'M6 17V11a6 6 0 0 1 12 0v6l1.500 1.500h-15zM10 21h4', 'contact' => 'M12 21.500Q5 15 5 10a7 7 0 0 1 14 0q0 5-7 11.500zM12 12.500a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5z'];
    ?><!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($d) ?>">
<?php if ($code !== 200): ?><meta name="robots" content="noindex">
<?php endif ?><link rel="canonical" href="<?= e($here) ?>">
<meta property="og:type" content="<?= $post ? 'article' : 'website' ?>"><meta property="og:locale" content="fa_IR"><meta property="og:site_name" content="دبیرستان اقتصاد">
<meta property="og:title" content="<?= e($t) ?>"><meta property="og:description" content="<?= e($d) ?>"><meta property="og:url" content="<?= e($here) ?>"><meta property="og:image" content="<?= e(origin()) . $a ?>share.jpg"><meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#e4e8ef">
<link rel="icon" href="<?= $a ?>logo.svg" type="image/svg+xml">
<link rel="preload" href="<?= $a ?>vazirmatn.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('style.css') ?>">
<script type="application/ld+json"><?= ld($page, $post) ?></script>
</head>
<body data-view="<?= $page ?>" data-base="<?= e(base()) ?>">
<a class="skip" href="#main">رفتن به متن اصلی</a>
<div class="scene" aria-hidden="true"><picture>
  <source media="(min-aspect-ratio:7/10) and (max-width:1300px)" srcset="<?= $a ?>scene-wide-m.webp">
  <source media="(min-aspect-ratio:7/10)" srcset="<?= $a ?>scene-wide.webp">
  <source srcset="<?= $a ?>scene-tall-s.webp 800w, <?= $a ?>scene-tall.webp 1200w" sizes="114vw">
  <img src="<?= $a ?>scene-tall-s.webp" alt="" width="1200" height="2133" fetchpriority="high">
</picture></div>
<header>
  <a class="brand glass" href="<?= url('home') ?>"><?= MARK ?><span>دبیرستان اقتصاد</span></a>
  <a class="call glass" href="<?= tel_link() ?>" aria-label="تماس با مدرسه، <?= tel_show() ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.500 3.500h3l1.500 4-2 1.500a11 11 0 0 0 6 6l1.500-2 4 1.500v3a2 2 0 0 1-2.200 2A16.500 16.500 0 0 1 4.500 5.700a2 2 0 0 1 2-2.200z"/></svg></a>
</header>
<nav class="glass lens" aria-label="بخش‌های سایت" data-tab="<?= $tab === false ? 'none' : $tab ?>">
  <span class="drop" aria-hidden="true"></span>
<?php foreach (TABS as $k => $l): ?>  <a href="<?= url($k) ?>"<?= $k === $page ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $ic[$k] ?>"/></svg><?= $l ?></a>
<?php endforeach ?></nav>
<main id="main" tabindex="-1">
<section class="view on" data-page="<?= $page ?>"><?= $body ?></section>
</main>
<footer>
  <div class="who"><a class="sig" href="<?= url('home') ?>"><?= MARK ?><span>دبیرستان اقتصاد</span></a><p>متوسطه اول و دوم پسرانه<br>وابسته به مجموعهٔ اصفهان سیتی سنتر</p></div>
  <div><h2>بخش‌های سایت</h2><ul><?php foreach (['levels' => 'دوره‌ها', 'skills' => 'کلاس‌های مهارتی', 'news' => 'اخبار و اطلاعیه‌ها', 'about' => 'دربارهٔ مدرسه', 'faq' => 'سؤال‌های متداول'] as $k => $l) echo '<li><a href="', url($k), "\">$l</a></li>" ?></ul></div>
  <div><h2>سامانه‌ها</h2><ul><?php foreach (['sys_online' => 'آموزش آنلاین', 'sys_1' => 'متوسطه اول', 'sys_2' => 'متوسطه دوم'] as $k => $l) if (set($k)) echo '<li><a href="', e(set($k)), "\">$l</a></li>" ?></ul></div>
  <address><h2>تماس</h2><p><?= e(set('address')) ?></p><a class="ltr" href="<?= tel_link() ?>"><?= tel_show() ?></a><a class="ltr" href="mailto:<?= e(set('email')) ?>"><?= e(set('email')) ?></a><?php $n = ''; foreach (NETS as $k => $l) if (set($k)) $n .= '<a href="' . e(set($k)) . "\">$l</a>"; echo $n ? "<p class=\"nets\">$n</p>" : '' ?></address>
<?php if (set('letter')): ?>  <form class="letter" id="letter" method="post" action="<?= base() ?>api/letter.php" novalidate><label for="mail">عضویت در خبرنامهٔ مدرسه</label><div><input id="mail" name="mail" type="email" autocomplete="email" dir="ltr" required maxlength="120" placeholder="name@example.com" aria-describedby="mail-e"><button class="btn pale"><span>عضویت</span></button></div><p class="bad" id="mail-e" role="status"></p></form>
<?php endif ?>  <p class="end"><span>© دبیرستان اقتصاد اصفهان. همهٔ حقوق محفوظ است.</span><a href="<?= url('privacy') ?>">حریم خصوصی و قوانین</a></p>
</footer>
<script src="<?= asset('app.js') ?>" defer></script>
</body>
</html>
<?php }

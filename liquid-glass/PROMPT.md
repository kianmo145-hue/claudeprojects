# پرامپت: رابط لیکویید گلس پاستلی با نوار شناور

تو طراح و توسعه‌دهندهٔ ارشد فرانت‌اند هستی. یک رابط وب با شیشهٔ مایع واقعی (Liquid Glass) بساز: راست‌چین، پاستلی، آرام و خوانا. فقط HTML، CSS و جاوااسکریپت خام؛ بدون فریم‌ورک و کتابخانه. کد بخش‌های ۷ تا ۹ تست شده است. مقدارهایش را عیناً نگه دار و فقط محتوا، نام تب‌ها و صحنه را با پروژهٔ من عوض کن.

## ۱. جای نوار

| دستگاه | جای نوار | شکل |
|---|---|---|
| گوشی | شناور پایین، ۱۴ پیکسل بالاتر از لبه (یا `safe-area`) | آیکون و نوشته، بلندی هر تب ۵۶ پیکسل |
| تبلت، عمودی و افقی | شناور پایین و وسط، پهنای حداکثر ۴۴۰ پیکسل | مثل گوشی |
| دسکتاپ | ثابت بالا و وسط، ۲۰ پیکسل پایین‌تر از لبه، پهنای ۵۴۰ | فقط نوشته، بلندی ۳۸ پیکسل |

تشخیص دسکتاپ فقط با عرض صفحه نیست، چون تبلت افقی هم عریض است. شرط درست این است:
`@media (min-width:1024px) and (hover:hover) and (pointer:fine)`

## ۲. شیشهٔ واقعی از پنج لایه ساخته می‌شود

یک `blur` ساده شیشه نیست. هر پنج لایه لازم است:

1. **مات شدن پشت:** `blur(22px) saturate(1.3) brightness(1.04)`. اشباع و روشنایی باعث می‌شود رنگ پشت زنده بماند و خاکستری نشود.
2. **لبهٔ روشن:** چهار سایهٔ داخلی سفید؛ بالا پررنگ‌ترین، چون نور از بالا می‌تابد.
3. **برق مورب:** گرادینت ۱۵۵ درجه با `::before`؛ گوشهٔ بالا و پایین روشن، وسط شفاف.
4. **سایهٔ رنگی و بلند:** بنفش کم‌رنگ، نه سیاه. شیشه باید بالاتر از صحنه شناور دیده شود.
5. **شکست نور در لبه:** فقط روی نوار. ۲۰ پیکسل لبه، تصویر پشت را مثل عدسی خم می‌کند. با نقشهٔ جابه‌جایی روی canvas و `feDisplacementMap` ساخته می‌شود. فقط مرورگرهای Chromium این را دارند؛ سافاری و فایرفاکس چهار لایهٔ اول را می‌بینند و نباید چیزی خراب شود.

**شیشه بدون صحنه دیده نمی‌شود.** پشت آن باید تصویری ثابت با چند لبهٔ واضح باشد. روی زمینهٔ یک‌دست، نتیجه فقط یک مستطیل سفید است.

شفافیت سه درجه دارد: نوار ۰٫۴، کارت روی صحنه ۰٫۵، کارت پرمتن ۰٫۷۸.

## ۳. رنگ پاستلی

- صحنه: بنفش `#cdbff5`، آبی `#b4d6f6`، نعنایی `#b2e3cf`، صورتی `#f6bfd3`، هلویی `#fdd3b8`، روی آسمان `#e3e0fb` تا `#fdeedd`.
- نوشته همیشه تیره: `#2b2950` و کم‌رنگ‌ترش `#474468`. نوشتهٔ پاستلی یا سفید روی پاستلی ممنوع است.
- دکمهٔ اصلی: گرادینت `#d3c9f9` به `#b5a7ef` با نوشتهٔ تیره.
- کنتراست هر نوشته با پشتش دست‌کم ۴٫۵ باشد.

## ۴. حرکت‌ها

همه با یک منحنی: `cubic-bezier(.65,0,.35,1)`. آرام شروع می‌شود، وسط سرعت می‌گیرد، آرام می‌نشیند. `linear`، `ease` پیش‌فرض و حرکت فنری ممنوع است.

| حرکت | چه می‌شود | زمان |
|---|---|---|
| قطرهٔ زیر تب فعال | تا تب تازه می‌لغزد؛ وسط راه تا ۱٫۵ برابر کش می‌آید و ارتفاعش ۰٫۸۶ می‌شود، بعد به شکل اول برمی‌گردد | ۶۲۰ + ۶۰ میلی‌ثانیه برای هر تب فاصله |
| رفتن صفحهٔ قبلی | ۸ پیکسل بالا می‌رود و محو می‌شود | ۲۸۰ |
| آمدن صفحهٔ تازه | تیتر و کارت‌ها از ۲۲ پیکسل پایین‌تر بالا می‌آیند و پیدا می‌شوند | ۸۰۰، هر کارت ۷۰ دیرتر از قبلی |
| صحنه | با هر تب کمی به پهلو می‌رود، انگار عمق دارد | ۱۴۰۰ |
| مه روی صحنه | با اسکرول یا در صفحه‌های داخلی، صحنه کم‌رنگ می‌شود تا متن خوانا بماند | ۹۰۰ |
| فشردن دکمه | کوچک شدن تا ۰٫۹۷ | ۴۰۰ |

ترتیب تعویض صفحه: قطره و صحنه بلافاصله راه می‌افتند، صفحهٔ قبلی محو می‌شود، بعد از ۲۸۰ میلی‌ثانیه صفحهٔ تازه می‌آید.

## ۵. ممنوع‌ها

- خود `blur` یا `backdrop-filter` را انیمیت نکن؛ گوشی کند می‌شود. فقط `transform` و `opacity`.
- شیشه داخل شیشه نگذار. دکمه و چیپ روی کارت، رنگ ساده دارند.
- شکست نور را روی کارت‌های بزرگ نگذار؛ فقط نوار.
- `:hover` را بیرون از شرط `(hover:hover) and (pointer:fine)` ننویس، وگرنه بعد از لمس گیر می‌کند.
- کادر آبی هنگام لمس نباید دیده شود، ولی قاب فوکوس برای کیبورد باید بماند.
- نئون، سایهٔ سیاه، گوشهٔ تیز و ایموجی به‌جای آیکون نداشته باش.

## ۶. حالت‌های کاربر

`prefers-reduced-motion` همهٔ حرکت‌ها را خاموش کند (شامل `::before` و `::after`). `prefers-reduced-transparency` شیشه را رنگ ساده کند. اگر مرورگر `backdrop-filter` ندارد، زمینهٔ ۹۴٪ مات بیاید.

## ۷. HTML

داخل `<html lang="fa" dir="rtl">` و `<body data-view="home">`. متای viewport باید `viewport-fit=cover` داشته باشد. فونت: Vazirmatn. برای صفحهٔ چپ‌چین فقط `dir` را عوض کن؛ قطره خودش جهت را می‌فهمد. اگر تعداد تب‌ها ۵ نیست، عدد ۵ را در `repeat(5,…)` و `/5` عوض کن.

```html
<div class="scene" aria-hidden="true">
  <!-- به‌جای این SVG می‌شود یک <img> گذاشت: تصویری روشن، با آسمان خالی در بالا و چند لبهٔ واضح -->
  <svg viewBox="0 0 1000 1000" preserveAspectRatio="xMidYMid slice">
    <defs>
      <linearGradient id="s" x2="0" y2="1"><stop stop-color="#e3e0fb"/><stop offset=".6" stop-color="#fbe6e6"/><stop offset="1" stop-color="#fdeedd"/></linearGradient>
      <linearGradient id="a" x2="0" y2="1"><stop stop-color="#cdbff5"/><stop offset="1" stop-color="#e3dafb"/></linearGradient>
      <linearGradient id="b" x2="0" y2="1"><stop stop-color="#b4d6f6"/><stop offset="1" stop-color="#d9ecfc"/></linearGradient>
      <linearGradient id="c" x2="0" y2="1"><stop stop-color="#b2e3cf"/><stop offset="1" stop-color="#d8f3e7"/></linearGradient>
      <linearGradient id="d" x2="0" y2="1"><stop stop-color="#f6bfd3"/><stop offset="1" stop-color="#fbdce7"/></linearGradient>
    </defs>
    <path fill="url(#s)" d="M0 0h1000v1000H0z"/>
    <circle cx="640" cy="430" r="105" fill="#fdd3b8"/>
    <path fill="url(#a)" d="M0 560C150 440 280 420 420 520S700 660 1000 470V1000H0z"/>
    <path fill="url(#b)" d="M0 690C180 590 330 620 500 690s320 60 500-50v360H0z"/>
    <path fill="url(#c)" d="M0 800c200-80 360-40 520 10s300 40 480-40v230H0z"/>
    <path fill="url(#d)" d="M0 910c220-60 420-10 600 10s280 0 400-40v120H0z"/>
  </svg>
</div>

<nav class="glass lens" aria-label="بخش‌ها">
  <span class="drop" aria-hidden="true"></span>
  <a href="#home"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/></svg>خانه</a>
  <a href="#courses"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5 2.5 9.500 12 14l9.500-4.500zM6.500 11.500V16q5.500 4 11 0v-4.500"/></svg>دوره‌ها</a>
  <a href="#skills"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.600 5.600 6.100.7-4.500 4.200 1.200 6L12 16.500 6.600 19.500l1.200-6L3.300 9.300l6.100-.7z"/></svg>مهارت</a>
  <a href="#news"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 17V11a6 6 0 0 1 12 0v6l1.500 1.500h-15zM10 21h4"/></svg>اخبار</a>
  <a href="#contact"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.500Q5 15 5 10a7 7 0 0 1 14 0q0 5-7 11.500zM12 12.500a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5z"/></svg>تماس</a>
</nav>

<main>
  <section class="view" id="home"><h1 tabindex="-1">عنوان صفحه</h1><div class="grid"><article class="glass card"><h2>کارت شیشه‌ای</h2><p>پشت این کارت صحنه دیده می‌شود، ولی مات و نرم.</p><a class="btn" href="#contact">دکمهٔ اصلی</a></article></div></section>
  <section class="view" id="courses"><h1 tabindex="-1">دوره‌ها</h1><div class="grid"><article class="glass dense card"><h2>کارت یک</h2><p>متن نمونه</p></article><article class="glass dense card"><h2>کارت دو</h2><p>متن نمونه</p></article><article class="glass dense card"><h2>کارت سه</h2><p>متن نمونه</p></article></div></section>
  <section class="view" id="skills"><h1 tabindex="-1">مهارت</h1><div class="grid"><article class="glass dense card"><h2>کارت</h2><p>متن نمونه</p></article></div></section>
  <section class="view" id="news"><h1 tabindex="-1">اخبار</h1><div class="grid"><article class="glass dense card"><h2>کارت</h2><p>متن نمونه</p></article></div></section>
  <section class="view" id="contact"><h1 tabindex="-1">تماس</h1><div class="grid"><article class="glass dense card"><h2>کارت</h2><p>متن نمونه</p></article></div></section>
</main>
```

## ۸. CSS

```css
:root{
  color-scheme:light;
  /* پالت پاستلی: زمینه‌ها روشن و کم‌رنگ، نوشته همیشه تیره */
  --lav:#d9d2f6; --sky:#cde3fa; --mint:#cfeee1; --peach:#fcdfcf; --rose:#f8d5e2; --butter:#fbf0c9;
  --ink:#2b2950; --soft:#474468; --bg:#eeebfa; --mist:#f3f1fc;
  --main1:#d3c9f9; --main2:#b5a7ef;

  --ease:cubic-bezier(.65,0,.35,1);             /* تنها منحنی حرکت در کل صفحه */
  --glass:rgba(252,251,255,.5);                 /* کارت روی صحنه */
  --bar:rgba(252,251,255,.4);                   /* نوار: شفاف‌ترین، تا خم شدن نور در لبه دیده شود */
  --dense:rgba(252,251,255,.78);                /* کارت‌های پرمتن */
  --r:30px; --tab:0; --dir:1;                   /* --tab شمارهٔ تب فعال */
  --edge:inset 0 1px 0 rgba(255,255,255,.95),inset 1px 0 0 rgba(255,255,255,.5),inset 0 -1px 1px rgba(255,255,255,.45),inset 0 0 22px rgba(255,255,255,.32);
  --lift:0 18px 44px -18px rgba(92,82,146,.34),0 2px 6px rgba(92,82,146,.07);
}
[dir=rtl]{--dir:-1}
*{box-sizing:border-box;min-width:0;-webkit-tap-highlight-color:transparent}
body{margin:0;background:var(--bg);color:var(--ink);font:400 16px/1.85 Vazirmatn,Tahoma,sans-serif;overflow-x:clip}
h1,h2,p{margin:0} a{color:inherit;text-decoration:none} svg{display:block;flex:none}
:focus{outline:none} a:focus-visible{outline:3px solid #6a5bc4;outline-offset:3px} .tapped :focus-visible{outline:none}

/* ۱. صحنه: ثابت پشت همه‌چیز. شیشه بدون چیزی در پشتش دیده نمی‌شود */
.scene{position:fixed;inset:0;height:100lvh;z-index:-1;overflow:hidden;background:var(--bg)}
.scene>*{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transform:scale(1.14) translateX(calc(var(--tab)*1.4% - 2.8%));transition:transform 1.4s var(--ease)}
.scene::after{content:"";position:absolute;inset:0;background:var(--mist);opacity:0;transition:opacity .9s var(--ease)}
.deep .scene::after,body:not([data-view=home]) .scene::after{opacity:.6}

/* ۲. شیشه: مات + لبهٔ روشن + برق مورب + سایهٔ رنگی */
.glass{position:relative;border-radius:var(--r);background:var(--glass);
  -webkit-backdrop-filter:blur(22px) saturate(1.3) brightness(1.04);backdrop-filter:blur(22px) saturate(1.3) brightness(1.04);
  box-shadow:var(--edge),var(--lift)}
.glass::before{content:"";position:absolute;inset:0;border-radius:inherit;pointer-events:none;
  background:linear-gradient(155deg,rgba(255,255,255,.55),rgba(255,255,255,0) 34%,rgba(255,255,255,0) 72%,rgba(255,255,255,.28))}
.glass>*{position:relative}
.dense{--glass:var(--dense)}

/* ۳. نوار: در گوشی و تبلت پایین */
nav.glass{position:fixed;z-index:6;inset-inline:0;margin-inline:auto;bottom:max(14px,env(safe-area-inset-bottom));width:min(calc(100% - 28px),440px);
  border-radius:36px;padding:6px;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));--glass:var(--bar)}
nav a{display:grid;justify-items:center;align-content:center;gap:2px;height:56px;border-radius:30px;font-size:13px;font-weight:600;line-height:1.3;color:var(--soft);transition:color .5s var(--ease)}
nav a[aria-current]{color:var(--ink);font-weight:750}
nav svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
/* قطره: زیر تب فعال می‌لغزد */
nav .drop{position:absolute;top:6px;bottom:6px;inset-inline-start:6px;width:calc((100% - 12px)/5);border-radius:30px;background:rgba(255,255,255,.78);
  box-shadow:inset 0 1px 0 #fff,inset 0 0 10px rgba(255,255,255,.8),0 5px 14px -5px rgba(92,82,146,.4);transform:translateX(calc(var(--tab)*var(--dir)*100%))}

/* ۴. صفحه‌ها: قدیمی بالا می‌رود و محو می‌شود، کارت‌های تازه یکی‌یکی می‌نشینند */
main{max-width:1100px;margin:auto;padding:0 max(16px,env(safe-area-inset-right)) calc(120px + env(safe-area-inset-bottom)) max(16px,env(safe-area-inset-left))}
.view{display:none;padding-top:56px;transition:opacity .28s var(--ease),transform .28s var(--ease)}
.view.on{display:block}
.view.out{opacity:0;transform:translateY(-8px)}
.view.in>*{animation:rise .8s var(--ease) backwards;animation-delay:calc(var(--n,0)*70ms)}
@keyframes rise{from{opacity:0;transform:translateY(22px)}}

.btn{display:inline-flex;align-items:center;justify-content:center;min-height:52px;padding:8px 26px;border-radius:99px;font-weight:700;background:linear-gradient(180deg,var(--main1),var(--main2));
  box-shadow:inset 0 1px 0 rgba(255,255,255,.8),0 12px 24px -12px rgba(120,102,205,.75);transition:transform .4s var(--ease)}
.btn:active{transform:scale(.97)}

/* ۵. دسکتاپ با موس: نوار بالا، بدون آیکون. تبلت لمسی در هر اندازه‌ای پایین می‌ماند */
@media(min-width:1024px) and (hover:hover) and (pointer:fine){
  nav.glass{bottom:auto;top:20px;width:540px}
  nav a{height:38px;font-size:15px}
  nav svg{display:none}
  main{padding-bottom:48px}
  .view{padding-top:130px}
  .btn:hover{transform:translateY(-2px)}
}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}}
@media(prefers-reduced-transparency:reduce){.glass{background:#f6f4fd;-webkit-backdrop-filter:none;backdrop-filter:none}}
@supports not ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){.glass{background:rgba(247,245,253,.94)}}
```

## ۹. JavaScript

در انتهای `body`.

```js
{
  const root = document.documentElement, $ = (s, p = document) => p.querySelector(s), $$ = (s, p = document) => [...p.querySelectorAll(s)];
  const views = $$('.view'), tabs = $$('nav a'), drop = $('.drop');
  const ease = 'cubic-bezier(.65,0,.35,1)', calm = matchMedia('(prefers-reduced-motion:reduce)');
  const dir = getComputedStyle(root).direction === 'rtl' ? -1 : 1, wait = ms => new Promise(r => setTimeout(r, ms));
  views.forEach(v => { let n = 0; for (const c of [...v.children].flatMap(c => c.classList.contains('grid') ? [c, ...c.children] : [c])) c.style.setProperty('--n', Math.min(n++, 5)); });

  let at = -1, turn = 0;
  const show = async () => {
    const i = Math.max(0, views.findIndex(v => v.id === location.hash.slice(1))), from = at, mine = ++turn;
    if (i === at) return;
    at = i;
    tabs.forEach((t, n) => n === i ? t.setAttribute('aria-current', 'page') : t.removeAttribute('aria-current'));
    root.style.setProperty('--tab', i);               // قطره و صحنه هر دو از همین عدد حرکت می‌کنند
    document.body.dataset.view = views[i].id;
    if (from < 0) { views[i].classList.add('on'); return; }
    if (!calm.matches) {
      const far = Math.abs(i - from);
      drop.animate([                                  // وسط راه کش می‌آید و کمی باریک می‌شود، بعد می‌نشیند
        { transform: `translateX(${from * dir * 100}%) scale(1,1)` },
        { transform: `translateX(${(from + i) * dir * 50}%) scale(${1 + Math.min(.5, far * .22)},.86)` },
        { transform: `translateX(${i * dir * 100}%) scale(1,1)` }
      ], { duration: 620 + far * 60, easing: ease });
      $('.view.on')?.classList.add('out');
      await wait(280);
      if (mine !== turn) return;                      // اگر وسط راه تب دیگری زده شد
    }
    views.forEach((v, n) => { v.classList.remove('out', 'in'); v.classList.toggle('on', n === i); });
    if (!calm.matches) views[i].classList.add('in');
    scrollTo({ top: 0, behavior: 'instant' });
    $('h1', views[i]).focus({ preventScroll: true });
  };
  addEventListener('hashchange', show); show();

  const mist = () => root.classList.toggle('deep', scrollY > innerHeight * .3);
  addEventListener('scroll', mist, { passive: true }); mist();

  // لمس هیچ کادری نمی‌کشد؛ قاب فوکوس فقط برای کیبورد است
  addEventListener('pointerdown', () => root.classList.add('tapped'), true);
  addEventListener('keydown', e => { if (e.key === 'Tab') root.classList.remove('tapped'); }, true);

  // شکست نور در لبه، مثل عدسی. فقط Chromium فیلتر SVG را در backdrop-filter می‌پذیرد؛ بقیه شیشهٔ مات می‌بینند.
  if (navigator.userAgentData?.brands.some(b => b.brand === 'Chromium') && !matchMedia('(prefers-reduced-transparency:reduce)').matches) {
    const NS = 'http://www.w3.org/2000/svg', svg = document.body.appendChild(document.createElementNS(NS, 'svg'));
    svg.setAttribute('width', 0); svg.setAttribute('height', 0); svg.setAttribute('aria-hidden', 'true'); svg.style.position = 'absolute';
    const lens = (el, n) => {
      const w = Math.round(el.offsetWidth), h = Math.round(el.offsetHeight);
      if (!w || !h) return;
      const r = Math.min(parseFloat(getComputedStyle(el).borderRadius) || 0, w / 2, h / 2), rim = Math.min(20, h / 2);
      const c = Object.assign(document.createElement('canvas'), { width: w, height: h }), x = c.getContext('2d'), im = x.createImageData(w, h);
      for (let j = 0; j < h; j++) for (let i = 0; i < w; i++) {
        const px = i + .5 - w / 2, py = j + .5 - h / 2, qx = Math.abs(px) - (w / 2 - r), qy = Math.abs(py) - (h / 2 - r);
        const mx = Math.max(qx, 0), my = Math.max(qy, 0), len = Math.hypot(mx, my), depth = r - len - Math.min(Math.max(qx, qy), 0); // فاصله تا لبه
        let nx = 0, ny = 0;
        if (len) { nx = mx / len * Math.sign(px); ny = my / len * Math.sign(py); } else if (qx > qy) nx = Math.sign(px); else ny = Math.sign(py);
        const t = Math.min(1, Math.max(0, 1 - depth / rim)), k = t * t * 127, o = (j * w + i) * 4;                                  // فقط ۲۰ پیکسل لبه خم می‌شود
        im.data[o] = 128 - nx * k; im.data[o + 1] = 128 - ny * k; im.data[o + 2] = 128; im.data[o + 3] = 255;
      }
      x.putImageData(im, 0, 0);
      let f = $('#lens' + n);
      if (!f) { svg.insertAdjacentHTML('beforeend', `<filter id="lens${n}" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB"><feImage result="m" preserveAspectRatio="none"/><feDisplacementMap in="SourceGraphic" in2="m" scale="46" xChannelSelector="R" yChannelSelector="G"/></filter>`); f = $('#lens' + n); }
      const map = $('feImage', f);
      map.setAttribute('href', c.toDataURL()); map.setAttribute('width', w); map.setAttribute('height', h);
      el.style.backdropFilter = `blur(11px) url(#lens${n}) saturate(1.3) brightness(1.06)`;
    };
    $$('.lens').forEach((el, n) => new ResizeObserver(() => lens(el, n)).observe(el));
  }
}
```

## ۱۰. پیش از تحویل، خودت بررسی کن

صفحه را در مرورگر باز کن، عکس بگیر و این‌ها را ببین:

1. در ۳۹۰×۸۴۴ و ۸۲۰×۱۱۸۰ و ۱۱۸۰×۸۲۰ لمسی، نوار پایین است. در ۱۳۶۶×۸۰۰ با موس، بالاست.
2. ۳۳۰ میلی‌ثانیه بعد از زدن تبی دور، قطره بین راه و کشیده است.
3. رنگ صحنه از پشت کارت و نوار دیده می‌شود، ولی هیچ لبه‌ای از پشت، نوشته را ناخوانا نمی‌کند.
4. اگر چند تب پشت سر هم سریع زده شود، فقط صفحهٔ آخر می‌ماند.
5. در عرض ۳۴۰ پیکسل اسکرول افقی نیست.
6. بعد از لمس، هیچ کادر یا رنگ مانده‌ای روی دکمه و تب نیست.
7. آخرین کارت هر صفحه زیر نوار پایین گم نمی‌شود.

اگر هر کدام درست نبود، قبل از تحویل اصلاحش کن. در پایان کوتاه بگو چه ساختی و چه چیزی را تست کردی.

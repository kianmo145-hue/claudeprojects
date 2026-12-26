{
  const root = document.documentElement, $ = (s, p = document) => p.querySelector(s), $$ = (s, p = document) => [...p.querySelectorAll(s)];
  root.classList.add('js');
  const main = $('main'), nav = $('nav'), drop = $('.drop'), tabs = $$('nav a');
  const ease = 'cubic-bezier(.65,0,.35,1)', calm = matchMedia('(prefers-reduced-motion:reduce)'), live = location.protocol.startsWith('http') && !root.dataset.demo;
  const base = document.body.dataset.base, wait = ms => new Promise(r => setTimeout(r, ms));

  // Pages are real addresses. Inside the site they are fetched and swapped, so the move stays smooth.
  const cache = new Map();
  const key = u => u.pathname + u.search;
  const load = u => {
    const k = key(u);
    if (!cache.has(k)) cache.set(k, fetch(u, { headers: { accept: 'text/html' } }).then(async r => {
      const d = new DOMParser().parseFromString(await r.text(), 'text/html'), v = $('.view', d);
      if (!v) throw 0;
      return { v, title: d.title, tab: $('nav', d).dataset.tab };
    }).catch(e => { cache.delete(k); throw e; }));
    return cache.get(k);
  };
  const inside = a => {
    if (!a || a.target || a.hasAttribute('download')) return null;
    const u = new URL(a.href);
    return u.origin === location.origin && u.pathname.startsWith(base) && !/^(admin|api|uploads|assets)\//.test(u.pathname.slice(base.length)) && !u.hash ? u : null;
  };

  let tab = nav.dataset.tab, turn = 0;
  const slide = to => {
    const from = tab; tab = to;
    tabs.forEach((t, n) => String(n) === to ? t.setAttribute('aria-current', 'page') : t.removeAttribute('aria-current'));
    nav.dataset.tab = to;
    if (to === 'none') return;
    root.style.setProperty('--tab', to);
    if (from === 'none' || from === to || calm.matches) return;
    // the droplet stretches as it travels, then settles
    const a = +from, b = +to;
    drop.animate([
      { transform: `translateX(${a * -100}%) scale(1,1)` },
      { transform: `translateX(${(a + b) * -50}%) scale(${1 + Math.min(.5, Math.abs(b - a) * .22)},.86)` },
      { transform: `translateX(${b * -100}%) scale(1,1)` }
    ], { duration: 620 + Math.abs(b - a) * 60, easing: ease });
  };
  const wake = v => { [...v.children].forEach((c, n) => c.style.setProperty('--n', Math.min(n, 5))); setup(v); };
  const swap = async (get, y = 0) => {
    const mine = ++turn, old = $('.view.on'), slow = setTimeout(() => root.classList.add('busy'), 350);
    if (!calm.matches) old.classList.add('out');
    try {
      const [p] = await Promise.all([get(), calm.matches ? 0 : wait(280)]);
      if (mine !== turn) return true;
      const v = document.adoptNode(p.v.cloneNode(true));
      v.classList.add('on'); if (!calm.matches) v.classList.add('in');
      $$('.view.on').forEach(x => x.remove()); main.append(v);
      document.title = p.title; document.body.dataset.view = v.dataset.page;
      if (tab !== p.tab) slide(p.tab);
      wake(v); scrollTo({ top: y, behavior: 'instant' }); mist();
      $('h1', v).focus({ preventScroll: true }); count(v.dataset.page);
      return true;
    } catch { return false; } finally { clearTimeout(slow); if (mine === turn) root.classList.remove('busy'); }
  };
  const count = p => { if (live) navigator.sendBeacon?.(`${base}api/hit.php?p=${p}`); };

  // past the first screen the scene fades into mist, so headings stay readable
  const mist = () => root.classList.toggle('deep', scrollY > innerHeight * .3);
  addEventListener('scroll', mist, { passive: true });

  // The focus ring is for keyboards; a tap or click never draws one.
  addEventListener('pointerdown', () => root.classList.add('tapped'), true);
  addEventListener('keydown', e => { if (e.key === 'Tab') root.classList.remove('tapped'); }, true);

  addEventListener('click', async e => {
    const a = e.target.closest('a'), copy = e.target.closest('[data-copy]'), film = e.target.closest('[data-video]'), seg = e.target.closest('.seg button');
    if (seg) {
      $$('.seg button').forEach(x => x.setAttribute('aria-pressed', x === seg));
      $$('#classes .row').forEach(r => r.hidden = seg.value !== 'all' && r.dataset.level !== seg.value && r.dataset.level !== '0');
    } else if (copy) {
      copy.dataset.label ??= copy.textContent;
      try { await navigator.clipboard.writeText(copy.dataset.copy); copy.textContent = 'کپی شد'; } catch { copy.textContent = 'کپی نشد'; }
      setTimeout(() => copy.textContent = copy.dataset.label, 1800);
    } else if (film) {
      // nothing is asked of Aparat until someone presses play
      const f = Object.assign(document.createElement('iframe'), { src: film.dataset.video, allowFullscreen: true, title: 'ویدیوی معرفی دبیرستان اقتصاد' });
      film.replaceWith(f);
    } else if (a && live && !e.defaultPrevented && !e.button && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey) {
      const u = inside(a);
      if (!u) return;
      e.preventDefault();
      if (key(u) === key(location)) { scrollTo({ top: 0, behavior: 'smooth' }); return; }
      const n = tabs.findIndex(t => t.pathname === u.pathname); slide(n < 0 ? 'none' : String(n));
      history.replaceState({ y: scrollY }, ''); history.pushState({ y: 0 }, '', u);
      if (!await swap(() => load(u))) location.assign(u);
    }
  });
  if (live) {
    history.scrollRestoration = 'manual';
    addEventListener('popstate', async e => { const u = new URL(location); if (!await swap(() => load(u), e.state?.y ?? 0)) location.reload(); });
    // start fetching as the finger lands
    addEventListener('pointerdown', e => { const u = inside(e.target.closest?.('a')); if (u && key(u) !== key(location)) load(u).catch(() => {}); }, { passive: true });
  }

  // Forms: check while typing, show the wait, and say plainly what went wrong.
  const rules = {
    name: v => v.trim().length > 1 ? '' : 'نامتان را بنویسید.',
    tel: v => /^(\+98|0098|0)\d{9,10}$/.test(v.replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[\s\-()]/g, '')) ? '' : 'شماره را کامل بنویسید، مثل ۰۹۱۳۱۲۳۴۵۶۷.',
    body: v => v.trim().length > 4 ? '' : 'پیامتان را بنویسید.',
    mail: v => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) ? '' : 'ایمیل را کامل بنویسید، مثل name@example.com'
  };
  const check = i => { const m = rules[i.name]?.(i.value) ?? ''; $(`#${i.id}-e`).textContent = m; m ? i.setAttribute('aria-invalid', 'true') : i.removeAttribute('aria-invalid'); return !m; };
  const setup = v => {
    for (const f of $$('form', v)) {
      const inputs = $$('input,textarea', f).filter(i => rules[i.name]), b = $('button', f), say = b.firstElementChild, label = say.textContent;
      inputs.forEach(i => { i.addEventListener('blur', () => i.value && check(i)); i.addEventListener('input', () => i.hasAttribute('aria-invalid') && check(i)); });
      f.addEventListener('submit', async e => {
        e.preventDefault();
        const bad = inputs.filter(i => !check(i));
        if (bad.length) { bad[0].focus(); return; }
        const tell = $('.alert', f) ?? $('.bad', f);
        if (!live) { tell.textContent = 'این فقط پیش‌نمایش است. فرم بعد از نصب روی هاست کار می‌کند.'; return; }
        if (b.ariaBusy === 'true') return;
        b.ariaBusy = 'true'; say.textContent = 'در حال فرستادن'; tell.textContent = '';
        try {
          const r = await fetch(f.action, { method: 'POST', body: new URLSearchParams(new FormData(f)) });
          if (f.id === 'letter') { const d = await r.json(); tell.textContent = d.message; tell.classList.toggle('good', r.ok); if (r.ok) f.reset(); }
          else {
            const d = new DOMParser().parseFromString(await r.text(), 'text/html'), done = $('.done', d), box = f.parentElement;
            if (done) { box.replaceChildren(document.adoptNode(done)); $('h2', box).focus(); }
            else { const er = $$('#msg .bad', d); if (!er.length) throw 0; tell.textContent = $('#msg .alert', d).textContent; er.forEach(x => { const o = $('#' + x.id, f); if (o) o.textContent = x.textContent; }); }
          }
        } catch { tell.textContent = 'ارتباط برقرار نشد. اینترنت را بررسی کنید و دوباره بفرستید.'; }
        b.ariaBusy = 'false'; say.textContent = label;
      });
    }
  };

  if (tab !== 'none') root.style.setProperty('--tab', tab);
  mist(); wake($('.view.on')); setup($('footer')); count(document.body.dataset.view);

  // One-file preview: every page is already in the document and the hash picks one.
  if (root.dataset.demo !== undefined) {
    const all = new Map($$('template[data-id]').map(t => [t.dataset.id, t]));
    const go = () => { const t = all.get(location.hash.slice(1) || 'home') ?? all.get('home'); return swap(async () => ({ v: t.content.firstElementChild, title: t.dataset.title, tab: t.dataset.tab })); };
    addEventListener('hashchange', go);
    if (location.hash.length > 1) go();
  }

  // Liquid edge: bend the scene at the rim of the floating bars, as a lens does.
  // Only Chromium accepts an SVG filter in backdrop-filter; others keep the plain frost.
  if (navigator.userAgentData?.brands.some(b => b.brand === 'Chromium') && !matchMedia('(prefers-reduced-transparency:reduce)').matches) {
    const svg = document.body.appendChild(document.createElementNS('http://www.w3.org/2000/svg', 'svg'));
    svg.setAttribute('width', 0); svg.setAttribute('height', 0); svg.setAttribute('aria-hidden', 'true'); svg.style.position = 'absolute';
    const lens = (el, n) => {
      const w = Math.round(el.offsetWidth), h = Math.round(el.offsetHeight);
      if (!w || !h) return;
      const r = Math.min(parseFloat(getComputedStyle(el).borderRadius) || 0, w / 2, h / 2), rim = Math.min(20, h / 2);
      const c = Object.assign(document.createElement('canvas'), { width: w, height: h }), x = c.getContext('2d'), im = x.createImageData(w, h);
      for (let j = 0; j < h; j++) for (let i = 0; i < w; i++) {
        const px = i + .5 - w / 2, py = j + .5 - h / 2;
        const qx = Math.abs(px) - (w / 2 - r), qy = Math.abs(py) - (h / 2 - r);
        const mx = Math.max(qx, 0), my = Math.max(qy, 0), len = Math.hypot(mx, my);
        const depth = r - len - Math.min(Math.max(qx, qy), 0);           // distance in from the rim
        let nx = 0, ny = 0;
        if (len) { nx = mx / len * Math.sign(px); ny = my / len * Math.sign(py); }
        else if (qx > qy) nx = Math.sign(px); else ny = Math.sign(py);
        const t = Math.min(1, Math.max(0, 1 - depth / rim)), k = t * t * 127, o = (j * w + i) * 4;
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

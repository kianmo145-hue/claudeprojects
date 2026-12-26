{
  const root = document.documentElement, $ = (s, p = document) => p.querySelector(s), $$ = (s, p = document) => [...p.querySelectorAll(s)];
  root.classList.add('js');

  // Views: the address hash picks one, the tab bar's droplet slides to it.
  const views = $$('.view'), tabs = $$('nav a');
  const drop = $('.drop'), ease = 'cubic-bezier(.65,0,.35,1)', calm = matchMedia('(prefers-reduced-motion:reduce)');
  const wait = ms => new Promise(r => setTimeout(r, ms));
  views.forEach(v => [...v.children].forEach((c, n) => c.style.setProperty('--n', Math.min(n, 5))));
  let at = -1, turn = 0;
  const show = async () => {
    const id = location.hash.slice(1), i = Math.max(0, views.findIndex(v => v.id === id)), from = at, mine = ++turn;
    if (i === at) return;
    at = i;
    tabs.forEach((t, n) => n === i ? t.setAttribute('aria-current', 'page') : t.removeAttribute('aria-current'));
    root.style.setProperty('--tab', i);
    document.body.dataset.view = views[i].id;
    if (from < 0) { views[i].classList.add('on'); return; }
    if (!calm.matches) {
      // the droplet stretches as it travels, then settles
      drop.animate([
        { transform: `translateX(${from * -100}%) scale(1,1)` },
        { transform: `translateX(${(from + i) * -50}%) scale(${1 + Math.min(.5, Math.abs(i - from) * .22)},.86)` },
        { transform: `translateX(${i * -100}%) scale(1,1)` }
      ], { duration: 620 + Math.abs(i - from) * 60, easing: ease });
      const old = $('.view.on'); old?.classList.add('out');
      await wait(280);
      if (mine !== turn) return;
    }
    views.forEach((v, n) => { v.classList.remove('out', 'in'); v.classList.toggle('on', n === i); });
    if (!calm.matches) views[i].classList.add('in');
    scrollTo({ top: 0, behavior: 'instant' });
    $('h1,h2', views[i]).focus({ preventScroll: true });
  };
  // past the first screen the scene fades into mist, so headings stay readable
  const mist = () => root.classList.toggle('deep', scrollY > innerHeight * .3);
  addEventListener('scroll', mist, { passive: true });
  mist();
  addEventListener('hashchange', show);
  show();

  // Skill lists filter
  const seg = $$('.seg button');
  seg.forEach(b => b.addEventListener('click', () => {
    seg.forEach(x => x.setAttribute('aria-pressed', x === b));
    $$('#classes .row').forEach(r => r.hidden = b.value !== 'all' && r.dataset.level !== b.value);
  }));

  // Copy buttons
  $$('[data-copy]').forEach(b => {
    const label = b.textContent;
    b.addEventListener('click', async () => {
      try { await navigator.clipboard.writeText(b.dataset.copy); b.textContent = 'کپی شد'; }
      catch { b.textContent = 'کپی نشد'; }
      setTimeout(() => b.textContent = label, 1800);
    });
  });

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

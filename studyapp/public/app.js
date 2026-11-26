const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
let material = '';

// ---- Preferences (theme, font size, language) ----
const store = {
  get(k, d) { try { return localStorage.getItem(k) ?? d; } catch { return d; } },
  set(k, v) { try { localStorage.setItem(k, v); } catch {} },
};
function applyPrefs() {
  document.documentElement.dataset.theme = $('#theme').value;
  document.documentElement.style.setProperty('--fs', $('#fontSize').value + 'px');
}
$('#theme').value = store.get('theme', 'light');
$('#fontSize').value = store.get('fs', '18');
$('#lang').value = store.get('lang', 'auto');
applyPrefs();
$('#theme').onchange = () => { store.set('theme', $('#theme').value); applyPrefs(); };
$('#fontSize').oninput = () => { store.set('fs', $('#fontSize').value); applyPrefs(); };
$('#lang').onchange = () => store.set('lang', $('#lang').value);

// ---- Loading material ----
function setStatus(msg, err) { const s = $('#status'); s.textContent = msg; s.className = err ? 'error' : 'muted'; }

async function pdfToText(file) {
  pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  const pdf = await pdfjsLib.getDocument({ data: await file.arrayBuffer() }).promise;
  let text = '';
  for (let i = 1; i <= pdf.numPages; i++) {
    const page = await pdf.getPage(i);
    const content = await page.getTextContent();
    text += content.items.map((it) => it.str).join(' ') + '\n\n';
  }
  return text;
}

$('#file').onchange = async (e) => {
  const f = e.target.files[0];
  if (!f) return;
  setStatus('Reading file…');
  try {
    $('#paste').value = f.name.toLowerCase().endsWith('.pdf') ? await pdfToText(f) : await f.text();
    setStatus(`Loaded ${f.name}. Click "Open in reader".`);
  } catch (err) { setStatus('Could not read the file: ' + err.message, true); }
};

$('#load').onclick = () => {
  material = $('#paste').value.trim();
  if (material.length < 50) return setStatus('Please add more text (at least a few sentences).', true);
  $('#reader').textContent = material;
  $('#study').hidden = false;
  ['summary', 'explain'].forEach((k) => ($('#out-' + k).textContent = ''));
  $('#cards').innerHTML = ''; $('#quiz').innerHTML = '';
  setStatus(`${material.length.toLocaleString()} characters loaded.` + (material.length > 60000 ? ' Only the first 60,000 are sent to the AI.' : ''));
  $('#study').scrollIntoView({ behavior: 'smooth' });
};

// ---- Tabs ----
$$('.tabs button').forEach((b) => (b.onclick = () => {
  $$('.tabs button').forEach((x) => x.classList.toggle('active', x === b));
  $$('.pane').forEach((p) => (p.hidden = p.id !== 'tab-' + b.dataset.tab));
}));

// ---- AI calls ----
async function callAI(action, text) {
  const r = await fetch('/api/ai', {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify({ action, text, lang: $('#lang').value }),
  });
  const data = await r.json();
  if (!r.ok) throw new Error(data.error || 'Request failed');
  return data.result;
}

function selectedText() {
  const s = String(window.getSelection()).trim();
  return s.length >= 20 ? s : '';
}

$$('[data-run]').forEach((btn) => (btn.onclick = async () => {
  const action = btn.dataset.run;
  const text = action === 'explain' ? selectedText() || material : material;
  const out = action === 'flashcards' ? $('#cards') : action === 'quiz' ? $('#quiz') : $('#out-' + action);
  btn.disabled = true; const label = btn.textContent; btn.textContent = 'Working…';
  out.className = 'out'; out.textContent = '';
  try {
    const result = await callAI(action, text);
    if (action === 'flashcards') renderCards(result, out);
    else if (action === 'quiz') renderQuiz(result, out);
    else out.textContent = result;
  } catch (err) { out.className = 'out error'; out.textContent = err.message; }
  btn.disabled = false; btn.textContent = label;
}));

function el(tag, cls, text) { const e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

function renderCards(cards, root) {
  root.innerHTML = '';
  cards.forEach((c) => {
    const d = el('div', 'flip'); d.dir = 'auto';
    d.append(el('div', 'qtext', c.q), el('div', 'a', c.a));
    d.onclick = () => d.classList.toggle('open');
    root.append(d);
  });
}

function renderQuiz(questions, root) {
  root.innerHTML = '';
  let answered = 0, correct = 0;
  const score = el('div', 'score');
  questions.forEach((q, qi) => {
    const box = el('div', 'q'); box.dir = 'auto';
    box.append(el('strong', null, `${qi + 1}. ${q.q}`));
    const why = el('div', 'why'); why.hidden = true; why.textContent = q.why || '';
    q.options.forEach((o, oi) => {
      const b = el('button', 'opt', o);
      b.onclick = () => {
        if (box.dataset.done) return;
        box.dataset.done = '1'; answered++;
        const ok = oi === q.answer; if (ok) correct++;
        b.classList.add(ok ? 'correct' : 'wrong');
        if (!ok) box.querySelectorAll('.opt')[q.answer].classList.add('correct');
        why.hidden = false;
        score.textContent = `Score: ${correct}/${answered}` + (answered === questions.length ? ' — done!' : '');
      };
      box.append(b);
    });
    box.append(why); root.append(box);
  });
  root.append(score);
}

{
  const $ = s => document.querySelector(s);
  const find = $('#find'), lvl = $('#lvl'), vis = $('#vis'), rows = [...document.querySelectorAll('#rows li')];
  if (find) {
    const plain = s => s.replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/\u200c/g, ' ').toLowerCase();
    const sift = () => {
      let n = 0;
      for (const r of rows) {
        const ok = plain(r.querySelector('.what').textContent).includes(plain(find.value.trim()))
          && (!lvl.value || r.dataset.level === lvl.value || r.dataset.level === '0') && (!vis.value || r.dataset.shown === vis.value);
        r.hidden = !ok; n += ok;
      }
      $('#none').hidden = n > 0; $('#rows').hidden = !n;
    };
    for (const x of [find, lvl, vis]) x.addEventListener('input', sift);
    sift();
  }

  // unsaved edits
  let dirty = false;
  const edit = $('#edit');
  edit?.addEventListener('input', () => dirty = true);
  edit?.addEventListener('submit', () => dirty = false);
  addEventListener('beforeunload', ev => { if (dirty) ev.preventDefault(); });
  $('[aria-invalid]')?.focus();

  // one question before anything that cannot be undone
  for (const f of document.querySelectorAll('form[data-ask]')) f.addEventListener('submit', ev => {
    ev.preventDefault();
    const d = document.createElement('dialog'), p = document.createElement('p'), box = document.createElement('div');
    const no = Object.assign(document.createElement('button'), { className: 'plain', textContent: 'انصراف' }), yes = Object.assign(document.createElement('button'), { className: 'danger', textContent: 'پاک شود' });
    p.textContent = f.dataset.ask; box.append(yes, no); d.append(p, box); document.body.append(d); d.showModal(); no.focus();
    no.onclick = () => d.close(); yes.onclick = () => f.submit(); d.onclose = () => d.remove();
  });
}

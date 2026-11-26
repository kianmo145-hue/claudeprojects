// Minimal dependency-free server: serves /public and proxies AI calls to the Anthropic API.
// Run: ANTHROPIC_API_KEY=sk-... node server.js
const http = require('http');
const fs = require('fs');
const path = require('path');

const PORT = process.env.PORT || 3000;
const MODEL = process.env.STUDY_MODEL || 'claude-haiku-5-5';
const PUBLIC = path.join(__dirname, 'public');
const MAX_BODY = 600 * 1024;
const MAX_TEXT = 60000;
const TYPES = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript; charset=utf-8', '.css': 'text/css; charset=utf-8' };

const LANG = { auto: 'Answer in the same language as the source text.', fa: 'Answer in Persian (Farsi).', en: 'Answer in English.' };
const PROMPTS = {
  summary: (l) => `You are an expert study tutor. Summarize the material for exam preparation: a short overview, then key points as bullet lists grouped under headings, then any important terms with one-line definitions. Use Markdown. ${l}`,
  explain: (l) => `You are a patient tutor. Explain the given text simply, as if to a smart beginner: plain words, a concrete example or analogy, and a one-sentence takeaway. Use Markdown. ${l}`,
  flashcards: (l) => `Create 10 to 15 high-quality study flashcards from the material. Return ONLY a JSON array, no prose, no code fence: [{"q":"question","a":"concise answer"}]. ${l}`,
  quiz: (l) => `Create 8 multiple-choice questions from the material, with exactly 4 options each and one correct answer. Return ONLY a JSON array, no prose, no code fence: [{"q":"question","options":["A","B","C","D"],"answer":0,"why":"short explanation"}] where answer is the 0-based index of the correct option. ${l}`,
};

function send(res, code, body, type = 'application/json; charset=utf-8') {
  res.writeHead(code, { 'Content-Type': type });
  res.end(typeof body === 'string' || Buffer.isBuffer(body) ? body : JSON.stringify(body));
}

function readBody(req) {
  return new Promise((resolve, reject) => {
    let size = 0; const chunks = [];
    req.on('data', (c) => { size += c.length; if (size > MAX_BODY) { reject(new Error('Body too large')); req.destroy(); } else chunks.push(c); });
    req.on('end', () => resolve(Buffer.concat(chunks).toString('utf8')));
    req.on('error', reject);
  });
}

function extractJson(s) {
  const m = s.match(/\[[\s\S]*\]/);
  if (!m) throw new Error('Model did not return JSON');
  return JSON.parse(m[0]);
}

async function handleAI(req, res) {
  const key = process.env.ANTHROPIC_API_KEY;
  if (!key) return send(res, 500, { error: 'ANTHROPIC_API_KEY is not set on the server.' });
  let payload;
  try { payload = JSON.parse(await readBody(req)); } catch { return send(res, 400, { error: 'Invalid JSON body.' }); }
  const { action, text, lang = 'auto' } = payload;
  if (!PROMPTS[action]) return send(res, 400, { error: 'Unknown action.' });
  if (typeof text !== 'string' || text.trim().length < 20) return send(res, 400, { error: 'Text is too short.' });

  const r = await fetch('https://api.anthropic.com/v1/messages', {
    method: 'POST',
    headers: { 'content-type': 'application/json', 'x-api-key': key, 'anthropic-version': '2023-06-01' },
    body: JSON.stringify({
      model: MODEL,
      max_tokens: 3000,
      system: PROMPTS[action](LANG[lang] || LANG.auto),
      messages: [{ role: 'user', content: text.slice(0, MAX_TEXT) }],
    }),
  });
  const data = await r.json();
  if (!r.ok) return send(res, 502, { error: data?.error?.message || 'Upstream API error.' });
  const out = (data.content || []).filter((b) => b.type === 'text').map((b) => b.text).join('\n');
  if (action === 'flashcards' || action === 'quiz') {
    try { return send(res, 200, { result: extractJson(out) }); }
    catch { return send(res, 502, { error: 'Could not parse the AI response. Try again.' }); }
  }
  send(res, 200, { result: out });
}

http.createServer(async (req, res) => {
  try {
    if (req.method === 'POST' && req.url === '/api/ai') return await handleAI(req, res);
    if (req.method !== 'GET') return send(res, 405, { error: 'Method not allowed' });
    const url = new URL(req.url, 'http://x').pathname;
    const file = path.normalize(path.join(PUBLIC, url === '/' ? 'index.html' : url));
    if (!file.startsWith(PUBLIC)) return send(res, 403, 'Forbidden', 'text/plain');
    fs.readFile(file, (err, buf) => err ? send(res, 404, 'Not found', 'text/plain') : send(res, 200, buf, TYPES[path.extname(file)] || 'application/octet-stream'));
  } catch (e) {
    send(res, 500, { error: e.message });
  }
}).listen(PORT, () => console.log(`StudyApp on http://localhost:${PORT} (model: ${MODEL}, key ${process.env.ANTHROPIC_API_KEY ? 'set' : 'MISSING'})`));

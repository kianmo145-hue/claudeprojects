# StudyApp (MVP)

AI study helper: upload a PDF or paste text, then read it with themes (light/dark/sepia/midnight),
get a summary, a simple explanation of any selected passage, flashcards, and a quiz.
No dependencies; needs Node 18+.

    ANTHROPIC_API_KEY=sk-ant-... node server.js     # http://localhost:3000
    STUDY_MODEL=claude-sonnet-5-5 ...               # optional, default claude-haiku-5-5

The API key stays on the server (`/api/ai` proxies to Anthropic). PDF text is extracted in the browser with pdf.js.
Scanned PDFs (images without text) are not supported yet.

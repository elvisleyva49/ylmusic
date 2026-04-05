<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>YL Music — YouTube a MP3</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
/* ── Reset & Variables ─────────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --bg:        #080a0f;
  --surface:   #0f1219;
  --border:    #1e2433;
  --accent:    #e8ff47;       /* amarillo neón */
  --accent2:   #47c8ff;       /* azul eléctrico */
  --muted:     #3a4259;
  --text:      #d4dbe8;
  --text-dim:  #6b7591;
  --danger:    #ff4757;
  --success:   #2ed573;
  --font-head: 'Bebas Neue', sans-serif;
  --font-body: 'DM Sans', sans-serif;
  --font-mono: 'DM Mono', monospace;
  --radius:    6px;
  --glow:      0 0 30px rgba(232,255,71,.15);
}

html { scroll-behavior: smooth; }

body {
  background: var(--bg);
  color: var(--text);
  font-family: var(--font-body);
  font-size: 15px;
  line-height: 1.6;
  min-height: 100vh;
  overflow-x: hidden;
}

/* ── Grain overlay ─────────────────────────────────────────────────────── */
body::before {
  content: '';
  position: fixed; inset: 0;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  opacity: .03;
  pointer-events: none;
  z-index: 9999;
}

/* ── Grid background ───────────────────────────────────────────────────── */
body::after {
  content: '';
  position: fixed; inset: 0;
  background-image:
    linear-gradient(rgba(232,255,71,.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(232,255,71,.03) 1px, transparent 1px);
  background-size: 60px 60px;
  pointer-events: none;
  z-index: 0;
}

/* ── Layout ────────────────────────────────────────────────────────────── */
.wrap {
  position: relative;
  z-index: 1;
  max-width: 860px;
  margin: 0 auto;
  padding: 0 24px;
}

/* ── Header ────────────────────────────────────────────────────────────── */
header {
  padding: 48px 0 0;
  text-align: center;
}

.logo-mark {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 20px;
}

.logo-icon {
  width: 44px; height: 44px;
  background: var(--accent);
  border-radius: 10px;
  display: grid; place-items: center;
}

.logo-icon svg { width: 24px; height: 24px; }

.logo-text {
  font-family: var(--font-head);
  font-size: 2rem;
  letter-spacing: .08em;
  color: #fff;
}

.logo-text span { color: var(--accent); }

h1 {
  font-family: var(--font-head);
  font-size: clamp(3.5rem, 10vw, 7rem);
  line-height: .9;
  letter-spacing: .04em;
  color: #fff;
  margin-bottom: 12px;
}

h1 em {
  font-style: normal;
  color: var(--accent);
  display: block;
}

.subtitle {
  color: var(--text-dim);
  font-size: .95rem;
  letter-spacing: .05em;
  text-transform: uppercase;
  margin-bottom: 52px;
}

/* ── Stats bar ─────────────────────────────────────────────────────────── */
.stats-bar {
  display: flex;
  justify-content: center;
  gap: 40px;
  padding: 20px 0;
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  margin-bottom: 48px;
}

.stat { text-align: center; }

.stat-num {
  font-family: var(--font-head);
  font-size: 2rem;
  color: var(--accent);
  display: block;
  line-height: 1;
}

.stat-label {
  font-size: .75rem;
  color: var(--text-dim);
  text-transform: uppercase;
  letter-spacing: .1em;
}

/* ── Main card ─────────────────────────────────────────────────────────── */
.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  overflow: hidden;
  margin-bottom: 32px;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 18px 24px;
  border-bottom: 1px solid var(--border);
  background: rgba(232,255,71,.03);
}

.card-title {
  font-family: var(--font-mono);
  font-size: .8rem;
  color: var(--accent);
  text-transform: uppercase;
  letter-spacing: .12em;
}

.badge {
  font-family: var(--font-mono);
  font-size: .72rem;
  padding: 3px 10px;
  background: rgba(232,255,71,.1);
  color: var(--accent);
  border-radius: 100px;
  border: 1px solid rgba(232,255,71,.2);
}

/* ── Textarea ──────────────────────────────────────────────────────────── */
.textarea-wrap { padding: 20px 24px; }

textarea {
  width: 100%;
  min-height: 280px;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  color: var(--text);
  font-family: var(--font-mono);
  font-size: .82rem;
  line-height: 1.8;
  padding: 16px;
  resize: vertical;
  outline: none;
  transition: border-color .2s;
}

textarea:focus {
  border-color: var(--accent);
  box-shadow: var(--glow);
}

textarea::placeholder { color: var(--muted); }

/* ── Counter ───────────────────────────────────────────────────────────── */
.counter-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 24px 20px;
}

#link-count {
  font-family: var(--font-mono);
  font-size: .8rem;
  color: var(--text-dim);
}

#link-count span {
  color: var(--accent);
  font-weight: 500;
}

.clear-btn {
  background: none;
  border: 1px solid var(--border);
  color: var(--text-dim);
  font-size: .75rem;
  font-family: var(--font-mono);
  padding: 5px 12px;
  border-radius: var(--radius);
  cursor: pointer;
  transition: all .2s;
}

.clear-btn:hover {
  border-color: var(--danger);
  color: var(--danger);
}

/* ── Submit button ─────────────────────────────────────────────────────── */
.btn-wrap {
  padding: 0 24px 24px;
}

.btn-submit {
  width: 100%;
  padding: 18px;
  background: var(--accent);
  color: #080a0f;
  font-family: var(--font-head);
  font-size: 1.3rem;
  letter-spacing: .1em;
  border: none;
  border-radius: var(--radius);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  transition: all .2s;
  position: relative;
  overflow: hidden;
}

.btn-submit::before {
  content: '';
  position: absolute;
  top: 50%; left: -100%;
  width: 60%; height: 100%;
  background: rgba(255,255,255,.15);
  transform: skewX(-20deg) translateY(-50%);
  transition: left .4s ease;
}

.btn-submit:hover::before { left: 150%; }
.btn-submit:hover { transform: translateY(-1px); box-shadow: 0 8px 30px rgba(232,255,71,.3); }
.btn-submit:disabled { opacity: .5; cursor: not-allowed; transform: none; }

/* ── Progress panel ────────────────────────────────────────────────────── */
#progress-panel {
  display: none;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  overflow: hidden;
  margin-bottom: 32px;
}

.progress-header {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 20px 24px;
  border-bottom: 1px solid var(--border);
}

.spinner {
  width: 20px; height: 20px;
  border: 2px solid var(--border);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: spin 1s linear infinite;
  flex-shrink: 0;
}

@keyframes spin { to { transform: rotate(360deg); } }

.progress-title {
  font-family: var(--font-head);
  font-size: 1.1rem;
  color: #fff;
  flex: 1;
}

.progress-pct {
  font-family: var(--font-mono);
  font-size: .85rem;
  color: var(--accent);
}

.progress-body { padding: 24px; }

.progress-bar-wrap {
  background: var(--bg);
  border-radius: 100px;
  height: 8px;
  overflow: hidden;
  margin-bottom: 16px;
}

.progress-bar {
  height: 100%;
  background: linear-gradient(90deg, var(--accent), var(--accent2));
  border-radius: 100px;
  width: 0%;
  transition: width .4s ease;
}

.progress-meta {
  display: flex;
  gap: 24px;
  font-size: .8rem;
  color: var(--text-dim);
  font-family: var(--font-mono);
}

.progress-meta strong { color: var(--text); }

.status-msg {
  margin-top: 12px;
  font-size: .82rem;
  color: var(--text-dim);
  font-family: var(--font-mono);
}

/* ── Result panel ──────────────────────────────────────────────────────── */
#result-panel {
  display: none;
  background: var(--surface);
  border: 1px solid var(--success);
  border-radius: 12px;
  overflow: hidden;
  margin-bottom: 32px;
  box-shadow: 0 0 40px rgba(46,213,115,.08);
}

.result-header {
  background: rgba(46,213,115,.06);
  padding: 20px 24px;
  display: flex;
  align-items: center;
  gap: 12px;
  border-bottom: 1px solid rgba(46,213,115,.15);
}

.result-icon { font-size: 1.5rem; }

.result-title {
  font-family: var(--font-head);
  font-size: 1.2rem;
  color: var(--success);
}

.result-body { padding: 24px; }

.result-info {
  display: flex;
  gap: 32px;
  margin-bottom: 24px;
}

.result-stat { }
.result-stat-num {
  font-family: var(--font-head);
  font-size: 2.2rem;
  color: #fff;
  display: block;
  line-height: 1;
}
.result-stat-label {
  font-size: .75rem;
  color: var(--text-dim);
  text-transform: uppercase;
  letter-spacing: .08em;
}

.btn-download {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 14px 32px;
  background: var(--success);
  color: #080a0f;
  font-family: var(--font-head);
  font-size: 1.1rem;
  letter-spacing: .08em;
  border-radius: var(--radius);
  text-decoration: none;
  transition: all .2s;
}

.btn-download:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 30px rgba(46,213,115,.3);
}

.btn-new {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-left: 12px;
  padding: 14px 24px;
  background: none;
  color: var(--text-dim);
  font-family: var(--font-body);
  font-size: .9rem;
  border: 1px solid var(--border);
  border-radius: var(--radius);
  cursor: pointer;
  transition: all .2s;
  text-decoration: none;
}

.btn-new:hover { border-color: var(--text-dim); color: var(--text); }

/* ── Error panel ───────────────────────────────────────────────────────── */
#error-panel {
  display: none;
  background: var(--surface);
  border: 1px solid var(--danger);
  border-radius: 12px;
  padding: 20px 24px;
  margin-bottom: 32px;
  color: var(--danger);
  font-family: var(--font-mono);
  font-size: .85rem;
}

/* ── Instructions ──────────────────────────────────────────────────────── */
.how-it-works {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-bottom: 48px;
}

.step {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 20px;
  position: relative;
  overflow: hidden;
}

.step::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 2px;
  background: linear-gradient(90deg, var(--accent), transparent);
}

.step-num {
  font-family: var(--font-head);
  font-size: 3rem;
  color: var(--border);
  line-height: 1;
  margin-bottom: 8px;
}

.step-title {
  font-size: .85rem;
  font-weight: 500;
  color: #fff;
  margin-bottom: 4px;
}

.step-desc {
  font-size: .78rem;
  color: var(--text-dim);
  line-height: 1.5;
}

/* ── Footer ────────────────────────────────────────────────────────────── */
footer {
  border-top: 1px solid var(--border);
  padding: 24px 0;
  text-align: center;
  color: var(--text-dim);
  font-size: .78rem;
  margin-top: 32px;
}

footer strong { color: var(--accent); }

/* ── Pulse animation on load ───────────────────────────────────────────── */
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(20px); }
  to   { opacity: 1; transform: translateY(0); }
}

header        { animation: fadeUp .6s ease both; }
.stats-bar    { animation: fadeUp .6s .1s ease both; }
.card         { animation: fadeUp .6s .2s ease both; }
.how-it-works { animation: fadeUp .6s .3s ease both; }

/* ── Responsive ────────────────────────────────────────────────────────── */
@media (max-width: 600px) {
  .stats-bar { gap: 20px; }
  .result-info { gap: 20px; }
  .btn-download, .btn-new { width: 100%; justify-content: center; margin-left: 0; margin-top: 8px; }
}
</style>
</head>
<body>

<div class="wrap">

  <!-- Header -->
  <header>
    <div class="logo-mark">
      <div class="logo-icon">
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M9 18V5l12-2v13" stroke="#080a0f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          <circle cx="6" cy="18" r="3" fill="#080a0f"/>
          <circle cx="18" cy="16" r="3" fill="#080a0f"/>
        </svg>
      </div>
      <span class="logo-text">YL <span>Music</span></span>
    </div>
    <h1>YOUTUBE<em>TO MP3</em></h1>
    <p class="subtitle">Pega hasta 30 links · Descarga en ZIP · Gratis</p>
  </header>

  <!-- Stats -->
  <div class="stats-bar">
    <div class="stat">
      <span class="stat-num">30</span>
      <span class="stat-label">Links máx.</span>
    </div>
    <div class="stat">
      <span class="stat-num">192k</span>
      <span class="stat-label">Calidad MP3</span>
    </div>
    <div class="stat">
      <span class="stat-num">ZIP</span>
      <span class="stat-label">Entrega</span>
    </div>
    <div class="stat">
      <span class="stat-num">100%</span>
      <span class="stat-label">Gratis</span>
    </div>
  </div>

  <!-- Error panel -->
  <div id="error-panel"></div>

  <!-- Progress panel -->
  <div id="progress-panel">
    <div class="progress-header">
      <div class="spinner" id="spinner"></div>
      <span class="progress-title">Procesando tu cola...</span>
      <span class="progress-pct" id="progress-pct">0%</span>
    </div>
    <div class="progress-body">
      <div class="progress-bar-wrap">
        <div class="progress-bar" id="progress-bar"></div>
      </div>
      <div class="progress-meta">
        <span>Descargadas: <strong id="p-done">0</strong></span>
        <span>Total: <strong id="p-total">0</strong></span>
        <span>Errores: <strong id="p-errors">0</strong></span>
      </div>
      <div class="status-msg" id="status-msg">Iniciando...</div>
    </div>
  </div>

  <!-- Result panel -->
  <div id="result-panel">
    <div class="result-header">
      <span class="result-icon">🎵</span>
      <span class="result-title">¡Tu ZIP está listo!</span>
    </div>
    <div class="result-body">
      <div class="result-info">
        <div class="result-stat">
          <span class="result-stat-num" id="r-count">0</span>
          <span class="result-stat-label">MP3s</span>
        </div>
        <div class="result-stat">
          <span class="result-stat-num" id="r-errors">0</span>
          <span class="result-stat-label">Errores</span>
        </div>
      </div>
      <a href="#" id="btn-download" class="btn-download" download>
        ⬇ Descargar ZIP
      </a>
      <a href="javascript:void(0)" class="btn-new" onclick="resetAll()">
        ↺ Nueva descarga
      </a>
    </div>
  </div>

  <!-- Main form card -->
  <div class="card" id="form-card">
    <div class="card-header">
      <span class="card-title">// Pega tus links de YouTube</span>
      <span class="badge">Máx. <?= MAX_LINKS ?></span>
    </div>
    <div class="textarea-wrap">
      <textarea
        id="links-input"
        placeholder="https://www.youtube.com/watch?v=...&#10;https://www.youtube.com/watch?v=...&#10;https://youtu.be/...&#10;&#10;Un link por línea."
        spellcheck="false"
      ></textarea>
    </div>
    <div class="counter-row">
      <span id="link-count">Links detectados: <span>0</span> / <?= MAX_LINKS ?></span>
      <button class="clear-btn" onclick="clearLinks()">Limpiar</button>
    </div>
    <div class="btn-wrap">
      <button class="btn-submit" id="btn-submit" onclick="submitLinks()">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
          <polyline points="7 10 12 15 17 10"/>
          <line x1="12" y1="15" x2="12" y2="3"/>
        </svg>
        CONVERTIR Y DESCARGAR
      </button>
    </div>
  </div>

  <!-- How it works -->
  <div class="how-it-works">
    <div class="step">
      <div class="step-num">01</div>
      <div class="step-title">Pega los links</div>
      <div class="step-desc">Un link de YouTube por línea. Hasta 30 por vez.</div>
    </div>
    <div class="step">
      <div class="step-num">02</div>
      <div class="step-title">Procesamos</div>
      <div class="step-desc">Descargamos y convertimos todo a MP3 de 192kbps en paralelo.</div>
    </div>
    <div class="step">
      <div class="step-num">03</div>
      <div class="step-title">Descarga ZIP</div>
      <div class="step-desc">Recibes un ZIP con todos los MP3s nombrados como el video en YouTube.</div>
    </div>
    <div class="step">
      <div class="step-num">04</div>
      <div class="step-title">Listo</div>
      <div class="step-desc">Sin registro. Sin límites. Gratis para siempre.</div>
    </div>
  </div>

  <footer>
    <strong>YL Music</strong> &mdash; Descarga música de YouTube de forma rápida y simple.
  </footer>

</div><!-- /wrap -->

<script>
const API_URL   = '<?= rtrim(API_URL, '/') ?>';
const MAX_LINKS = <?= MAX_LINKS ?>;

let currentJobId   = null;
let pollInterval   = null;

// ── Contar links ────────────────────────────────────────────────────────────
const textarea  = document.getElementById('links-input');
const countSpan = document.querySelector('#link-count span');

textarea.addEventListener('input', updateCount);

function getLinks() {
  return textarea.value
    .split('\n')
    .map(l => l.trim())
    .filter(l => l.startsWith('http'));
}

function updateCount() {
  const n = Math.min(getLinks().length, MAX_LINKS);
  countSpan.textContent = n;
  countSpan.style.color = n >= MAX_LINKS ? 'var(--accent)' : '';
}

function clearLinks() {
  textarea.value = '';
  updateCount();
  textarea.focus();
}

// ── Submit ──────────────────────────────────────────────────────────────────
async function submitLinks() {
  const links = getLinks().slice(0, MAX_LINKS);

  if (links.length === 0) {
    showError('No se detectaron links válidos. Asegúrate de que empiecen con http.');
    return;
  }

  hideAll();
  setFormVisible(false);
  showProgress();
  setProgressValues(0, links.length, 0, 'Enviando cola al servidor...');

  try {
    const res = await fetch(`${API_URL}/submit`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ urls: links }),
    });

    if (!res.ok) throw new Error(`Error del servidor: ${res.status}`);
    const data = await res.json();

    if (data.error) throw new Error(data.error);

    currentJobId = data.job_id;
    startPolling();

  } catch (e) {
    hideAll();
    setFormVisible(true);
    showError('No se pudo conectar con el servidor. ¿Está corriendo la API?<br><small>' + e.message + '</small>');
  }
}

// ── Polling ─────────────────────────────────────────────────────────────────
function startPolling() {
  pollInterval = setInterval(poll, 2000);
  poll(); // primera vez inmediata
}

async function poll() {
  if (!currentJobId) return;

  try {
    const res  = await fetch(`${API_URL}/status/${currentJobId}`);
    const data = await res.json();

    if (data.error) { stopPolling(); showFinalError(data.error); return; }

    const pct = data.total > 0 ? Math.round((data.done / data.total) * 100) : 0;

    const msgs = {
      queued:      'En cola — esperando worker...',
      downloading: `Descargando MP3s... (${data.done} de ${data.total})`,
      zipping:     'Comprimiendo en ZIP...',
      done:        '¡Listo!',
      error:       'Error en el proceso.',
    };

    setProgressValues(pct, data.total, data.errors, msgs[data.status] || data.status);

    if (data.status === 'done') {
      stopPolling();
      showResult(data.count, data.errors);
    } else if (data.status === 'error') {
      stopPolling();
      showFinalError(data.message || 'Ocurrió un error al procesar la cola.');
    }

  } catch {
    // red momentánea, seguimos intentando
  }
}

function stopPolling() {
  if (pollInterval) { clearInterval(pollInterval); pollInterval = null; }
}

// ── UI helpers ───────────────────────────────────────────────────────────────
function hideAll() {
  document.getElementById('progress-panel').style.display = 'none';
  document.getElementById('result-panel').style.display   = 'none';
  document.getElementById('error-panel').style.display    = 'none';
}

function setFormVisible(v) {
  document.getElementById('form-card').style.display   = v ? '' : 'none';
  document.getElementById('btn-submit').disabled        = !v;
}

function showProgress() {
  document.getElementById('progress-panel').style.display = '';
}

function showError(msg) {
  const p = document.getElementById('error-panel');
  p.innerHTML = '⚠ ' + msg;
  p.style.display = '';
}

function showFinalError(msg) {
  hideAll();
  setFormVisible(true);
  showError(msg);
}

function setProgressValues(pct, total, errors, msg) {
  document.getElementById('progress-bar').style.width   = pct + '%';
  document.getElementById('progress-pct').textContent   = pct + '%';
  document.getElementById('p-total').textContent        = total;
  document.getElementById('p-done').textContent         = Math.round((pct/100)*total);
  document.getElementById('p-errors').textContent       = errors;
  document.getElementById('status-msg').textContent     = msg;
}

function showResult(count, errors) {
  document.getElementById('progress-panel').style.display = 'none';
  document.getElementById('r-count').textContent  = count;
  document.getElementById('r-errors').textContent = errors;
  document.getElementById('btn-download').href    = `${API_URL}/download/${currentJobId}`;
  document.getElementById('result-panel').style.display = '';
}

function resetAll() {
  stopPolling();
  currentJobId = null;
  hideAll();
  setFormVisible(true);
  textarea.value = '';
  updateCount();
}
</script>
</body>
</html>

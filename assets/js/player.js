// assets/js/player.js
'use strict';

// ═══════════════════════════════════════════════════════
//  ANTI-COPY PROTECTIONS
// ═══════════════════════════════════════════════════════
(function applyProtections() {
  // Block right-click
  document.addEventListener('contextmenu', e => e.preventDefault());

  // Block keyboard shortcuts: Ctrl+S, Ctrl+U, F12, PrintScreen, Ctrl+Shift+I
  document.addEventListener('keydown', e => {
    const blocked = [
      (e.ctrlKey && e.key === 's'),
      (e.ctrlKey && e.key === 'u'),
      (e.ctrlKey && e.key === 'p'),
      (e.key === 'F12'),
      (e.key === 'PrintScreen'),
      (e.ctrlKey && e.shiftKey && e.key === 'I'),
      (e.ctrlKey && e.shiftKey && e.key === 'J'),
      (e.ctrlKey && e.shiftKey && e.key === 'C'),
    ];
    if (blocked.some(Boolean)) { e.preventDefault(); e.stopPropagation(); }
  });

  // Block drag on all media
  document.addEventListener('dragstart', e => e.preventDefault());

  // Detect DevTools (basic)
  setInterval(() => {
    const t = new Date();
    debugger;
    if (new Date() - t > 100) {
      document.body.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100vh;font-family:monospace;color:#ff4757;background:#0a0a0c;font-size:1.2rem;">⬡ Accès suspendu — Outils de développement détectés</div>';
    }
  }, 3000);

  // Visibility change: blur player
  document.addEventListener('visibilitychange', () => {
    if (document.hidden && window._mediaEl) {
      window._mediaEl.pause && window._mediaEl.pause();
    }
  });
})();

// ═══════════════════════════════════════════════════════
//  ACCESS & PLAYER LOGIC
// ═══════════════════════════════════════════════════════

const gateError = document.getElementById('gate-error');

function showError(msg) {
  if (gateError) { gateError.textContent = msg; }
}

async function requestAccess(method, extraData = {}) {
  const payload = { slug: PRODUCT.slug, method, ...extraData };
  const res = await fetch('api/access.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  return res.json();
}

function activatePlayer(token, productId) {
  document.getElementById('access-gate').style.display = 'none';
  document.getElementById('secure-player').style.display = 'block';

  const streamUrl = `api/stream.php?token=${token}&pid=${productId}`;
  window._token = token;

  // Watermark with token fragment
  const wm = document.getElementById('watermark');
  if (wm) wm.dataset.session = token.substring(0, 8);

  // Session info
  const si = document.getElementById('session-info');
  if (si) si.textContent = 'Session: ' + token.substring(0, 12) + '…';

  // Initialize correct player
  const fileType = PRODUCT.fileType;
  const playerType = PRODUCT.playerType;

  if (playerType === 'audio' || fileType === 'audio') {
    initAudioPlayer(streamUrl);
  } else if (playerType === 'video' || fileType === 'video') {
    initVideoPlayer(streamUrl);
  } else {
    initImageViewer(streamUrl);
  }
}

// ─── FREE ACCESS ─────────────────────────────────────────────────────────────
const btnFree = document.getElementById('btn-free-access');
if (btnFree) {
  btnFree.addEventListener('click', async () => {
    btnFree.disabled = true;
    btnFree.textContent = 'Connexion…';
    const data = await requestAccess('free');
    if (data.success) {
      activatePlayer(data.token, data.product_id);
    } else {
      showError(data.error);
      btnFree.disabled = false;
      btnFree.textContent = 'Lire maintenant';
    }
  });
}

// ─── CODE ACCESS ─────────────────────────────────────────────────────────────
const btnCode = document.getElementById('btn-code-access');
if (btnCode) {
  btnCode.addEventListener('click', async () => {
    const code = document.getElementById('code-input').value.trim().toUpperCase();
    if (!code) { showError('Entrez un code'); return; }
    btnCode.disabled = true;
    btnCode.textContent = 'Vérification…';
    const data = await requestAccess('code', { code });
    if (data.success) {
      activatePlayer(data.token, data.product_id);
    } else {
      showError(data.error || 'Code incorrect');
      btnCode.disabled = false;
      btnCode.textContent = 'Accéder';
      document.getElementById('code-input').style.borderColor = 'var(--error)';
    }
  });
  document.getElementById('code-input')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') btnCode.click();
    e.target.style.borderColor = '';
  });
}

// ─── PAID ACCESS (simulate — integrate Stripe in production) ─────────────────
const btnPay = document.getElementById('btn-pay');
if (btnPay) {
  btnPay.addEventListener('click', async () => {
    // In production: open Stripe Checkout, get payment_token from webhook
    // Demo simulation:
    const confirmed = confirm(`Simuler un paiement de $${btnPay.dataset.price}?\n(En production, ceci ouvre Stripe Checkout)`);
    if (!confirmed) return;
    btnPay.disabled = true;
    btnPay.textContent = 'Traitement…';
    const data = await requestAccess('paid', { payment_token: 'demo_tok_' + Date.now() });
    if (data.success) {
      activatePlayer(data.token, data.product_id);
    } else {
      showError(data.error);
      btnPay.disabled = false;
      btnPay.textContent = 'Payer & Lire';
    }
  });
}

// ═══════════════════════════════════════════════════════
//  AUDIO PLAYER
// ═══════════════════════════════════════════════════════
function initAudioPlayer(src) {
  const audio = document.getElementById('vault-audio-el');
  if (!audio) return;
  window._mediaEl = audio;

  audio.src = src;
  audio.load();

  const btnPlay = document.getElementById('au-play');
  const progress = document.getElementById('au-progress');
  const progressBar = document.getElementById('au-progress-bar');
  const curEl = document.getElementById('au-current');
  const durEl = document.getElementById('au-duration');
  const volEl = document.getElementById('au-volume');
  const vinyl = document.getElementById('vinyl-anim');

  function fmt(s) {
    s = Math.floor(s || 0);
    return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
  }

  btnPlay.addEventListener('click', () => {
    if (audio.paused) { audio.play(); btnPlay.textContent = '⏸'; vinyl?.classList.add('spinning'); }
    else { audio.pause(); btnPlay.textContent = '▶'; vinyl?.classList.remove('spinning'); }
  });

  audio.addEventListener('timeupdate', () => {
    const pct = audio.duration ? (audio.currentTime / audio.duration) * 100 : 0;
    progress.style.width = pct + '%';
    curEl.textContent = fmt(audio.currentTime);
  });

  audio.addEventListener('loadedmetadata', () => {
    durEl.textContent = fmt(audio.duration);
  });

  audio.addEventListener('ended', () => {
    btnPlay.textContent = '▶';
    vinyl?.classList.remove('spinning');
    progress.style.width = '0%';
  });

  progressBar.addEventListener('click', e => {
    if (!audio.duration) return;
    const rect = progressBar.getBoundingClientRect();
    audio.currentTime = ((e.clientX - rect.left) / rect.width) * audio.duration;
  });

  document.getElementById('au-back15').addEventListener('click', () => audio.currentTime = Math.max(0, audio.currentTime - 15));
  document.getElementById('au-fwd15').addEventListener('click', () => audio.currentTime = Math.min(audio.duration, audio.currentTime + 15));

  volEl.addEventListener('input', () => audio.volume = volEl.value);

  // PREVENT SAVING: intercept src fetch
  audio.addEventListener('contextmenu', e => e.preventDefault());
}

// ═══════════════════════════════════════════════════════
//  VIDEO PLAYER
// ═══════════════════════════════════════════════════════
function initVideoPlayer(src) {
  const video = document.getElementById('vault-video-el');
  if (!video) return;
  window._mediaEl = video;
  video.src = src;
  video.load();

  // Block PiP
  video.addEventListener('enterpictureinpicture', e => { e.preventDefault(); video.exitPictureInPicture?.(); });

  // Overlay to block right-click download on video
  const wrap = document.getElementById('vault-video');
  if (wrap) {
    const shield = document.createElement('div');
    shield.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:calc(100% - 36px);z-index:10;';
    shield.addEventListener('contextmenu', e => e.preventDefault());
    // Forward clicks to video controls
    shield.addEventListener('click', () => { video.paused ? video.play() : video.pause(); });
    wrap.style.position = 'relative';
    wrap.appendChild(shield);
  }
}

// ═══════════════════════════════════════════════════════
//  IMAGE VIEWER
// ═══════════════════════════════════════════════════════
function initImageViewer(src) {
  const img = document.getElementById('vault-image-el');
  if (!img) return;
  img.src = src;
  img.draggable = false;
  img.addEventListener('contextmenu', e => e.preventDefault());
  img.addEventListener('mousedown', e => e.preventDefault());

  // CSS: disable text selection / drag
  img.style.userSelect = 'none';
  img.style.webkitUserDrag = 'none';
  img.style.pointerEvents = 'none';
}

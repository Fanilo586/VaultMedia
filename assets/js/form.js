// assets/js/form.js
let currentStep = 1;

// ─── STEP NAVIGATION ───────────────────────────────────────────────────────
function goToStep(n) {
  document.querySelectorAll('.step-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.step').forEach((s, i) => {
    s.classList.remove('active', 'done');
    if (i + 1 < n) s.classList.add('done');
    if (i + 1 === n) s.classList.add('active');
  });
  document.getElementById('panel-' + n).classList.add('active');
  currentStep = n;

  if (n === 4) updateSummary();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

// ─── PLAYER SELECTOR ────────────────────────────────────────────────────────
function selectPlayer(type) {
  document.querySelectorAll('.player-opt').forEach(opt => {
    opt.classList.toggle('selected', opt.dataset.player === type);
  });
  document.getElementById('player_type').value = type;
}
document.getElementById('player-selector').addEventListener('click', e => {
  const opt = e.target.closest('.player-opt');
  if (opt) selectPlayer(opt.dataset.player);
});

// ─── AUTO SLUG ──────────────────────────────────────────────────────────────
document.getElementById('product_title').addEventListener('input', function () {
  const slug = this.value.toLowerCase()
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9\s-]/g, '')
    .trim().replace(/\s+/g, '-');
  document.getElementById('file_slug').value = slug || '';
});

// ─── ACCESS CARDS ───────────────────────────────────────────────────────────
document.querySelectorAll('.access-card input[type=radio]').forEach(radio => {
  radio.addEventListener('change', () => {
    document.querySelectorAll('.access-card').forEach(c => c.classList.remove('selected'));
    radio.closest('.access-card').classList.add('selected');

    const type = radio.value;
    document.getElementById('opts-paid').style.display = type === 'paid' ? 'block' : 'none';
    document.getElementById('opts-code').style.display = type === 'code' ? 'block' : 'none';
  });
});

// ─── CODE GENERATOR ─────────────────────────────────────────────────────────
document.getElementById('btn-gen-code').addEventListener('click', () => {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  let code = '';
  for (let i = 0; i < 8; i++) code += chars[Math.floor(Math.random() * chars.length)];
  document.getElementById('access_code').value = code;
});

// ─── SUMMARY ────────────────────────────────────────────────────────────────
function updateSummary() {
  const file = document.getElementById('file-name-display').textContent;
  const artist = document.getElementById('artist_name').value;
  const title = document.getElementById('product_title').value;
  const accessType = document.querySelector('[name=access_type]:checked')?.value;
  const player = document.getElementById('player_type').value;

  document.getElementById('sum-file').textContent = file || '—';
  document.getElementById('sum-artist').textContent = artist || '—';
  document.getElementById('sum-title').textContent = title || '—';

  const accessLabels = { free: '🔓 Gratuit', paid: '💰 Payant', code: '🔑 Code secret' };
  document.getElementById('sum-access').textContent = accessLabels[accessType] || '—';
  const playerLabels = { audio: '🎵 Audio', video: '🎬 Vidéo', image: '🖼 Image' };
  document.getElementById('sum-player').textContent = playerLabels[player] || '—';
}

// ─── FORM SUBMIT ─────────────────────────────────────────────────────────────
document.getElementById('vault-form').addEventListener('submit', async function (e) {
  e.preventDefault();

  const lockBtn = document.getElementById('btn-lock');
  lockBtn.disabled = true;
  lockBtn.innerHTML = '<span class="spinner"></span> Chiffrement en cours…';

  const formData = new FormData(this);

  // Fake progress simulation
  const fill = document.getElementById('progress-fill');
  const prog = document.getElementById('upload-progress');

  try {
    const res = await fetch('api/create.php', {
      method: 'POST',
      body: formData,
    });

    const data = await res.json();

    if (!data.success) throw new Error(data.error || 'Erreur inconnue');

    // Show result
    document.getElementById('vault-form').style.display = 'none';
    document.querySelector('.steps-bar').style.display = 'none';

    const resultPanel = document.getElementById('result-panel');
    resultPanel.style.display = 'block';

    document.getElementById('share-link').value = data.share_url;
    document.getElementById('vault-file-path').value = data.vault_url;
    document.getElementById('btn-download-vault').href = data.vault_url;

    if (data.access_code) {
      document.getElementById('row-code').style.display = 'block';
      document.getElementById('access-code-display').value = data.access_code;
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });

  } catch (err) {
    alert('Erreur: ' + err.message);
    lockBtn.disabled = false;
    lockBtn.innerHTML = '<span class="btn-lock-icon">⬡</span> Verrouiller & Générer';
  }
});

// ─── COPY LINK ───────────────────────────────────────────────────────────────
function copyLink(id) {
  const el = document.getElementById(id);
  navigator.clipboard.writeText(el.value).then(() => {
    const btn = el.nextElementSibling;
    const orig = btn.textContent;
    btn.textContent = '✓ Copié!';
    btn.style.color = 'var(--success)';
    setTimeout(() => { btn.textContent = orig; btn.style.color = ''; }, 2500);
  });
}

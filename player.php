<?php
// player.php — Secure content player
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$slug = $_GET['p'] ?? '';
if (!$slug) { header('Location: index.php'); exit; }

$db = getDB();
$product = $db->prepare("SELECT * FROM products WHERE slug=?") 
    ? $db->query("SELECT * FROM products WHERE slug=" . $db->quote($slug))->fetch()
    : null;

if (!$product) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($product['title']) ?> — VaultMedia</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=IBM+Plex+Mono:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">
<link rel="stylesheet" href="assets/css/player.css">
</head>
<body class="player-body">

<div class="noise-overlay"></div>

<!-- ANTI-COPY LAYER -->
<div id="shield-overlay" style="display:none"></div>

<header class="header">
  <div class="logo">
    <span class="logo-icon">⬡</span>
    <span class="logo-text">VAULT<em>MEDIA</em></span>
  </div>
  <div class="header-badge">
    <span class="badge-lock">🔒</span> Contenu protégé
  </div>
</header>

<main class="player-main">
  <div class="product-card">
    <div class="product-meta">
      <div class="product-type-badge"><?= strtoupper($product['file_type']) ?></div>
      <h1 class="product-title"><?= htmlspecialchars($product['title']) ?></h1>
      <p class="product-artist">par <?= htmlspecialchars($product['artist_name']) ?></p>
      <?php if ($product['description']): ?>
        <p class="product-desc"><?= htmlspecialchars($product['description']) ?></p>
      <?php endif; ?>
      <div class="product-tags">
        <?php if ($product['genre']): ?><span class="tag"><?= htmlspecialchars($product['genre']) ?></span><?php endif; ?>
        <?php if ($product['year']): ?><span class="tag"><?= $product['year'] ?></span><?php endif; ?>
        <span class="tag tag-access">
          <?= $product['access_type'] === 'free' ? '🔓 Gratuit' : ($product['access_type'] === 'paid' ? '💰 $' . number_format($product['price'],2) : '🔑 Code requis') ?>
        </span>
      </div>
    </div>
  </div>

  <!-- ACCESS GATE -->
  <div class="access-gate" id="access-gate">
    
    <?php if ($product['access_type'] === 'free'): ?>
      <div class="gate-inner gate-free">
        <div class="gate-icon">🔓</div>
        <h3>Accès libre</h3>
        <p>Ce contenu est accessible gratuitement sur VaultMedia</p>
        <button class="btn-access" id="btn-free-access" 
                data-slug="<?= $slug ?>" data-type="free">
          Lire maintenant
        </button>
      </div>

    <?php elseif ($product['access_type'] === 'paid'): ?>
      <div class="gate-inner gate-paid">
        <div class="gate-price">$<?= number_format($product['price'], 2) ?></div>
        <h3>Accès payant</h3>
        <p>Payez une fois pour accéder à ce contenu</p>
        <button class="btn-access btn-pay" id="btn-pay" 
                data-slug="<?= $slug ?>" data-price="<?= $product['price'] ?>">
          Payer & Lire — $<?= number_format($product['price'], 2) ?>
        </button>
        <!-- Payment modal would integrate Stripe here -->
        <p class="gate-note">Paiement sécurisé via Stripe</p>
      </div>

    <?php elseif ($product['access_type'] === 'code'): ?>
      <div class="gate-inner gate-code">
        <div class="gate-icon">🔑</div>
        <h3>Code d'accès requis</h3>
        <p>Entrez le code fourni par l'artiste</p>
        <div class="code-entry">
          <input type="text" id="code-input" placeholder="VOTRE-CODE" maxlength="20" autocomplete="off">
          <button class="btn-access" id="btn-code-access" data-slug="<?= $slug ?>" data-type="code">
            Accéder
          </button>
        </div>
        <div class="gate-error" id="gate-error"></div>
      </div>
    <?php endif; ?>

  </div>

  <!-- SECURE PLAYER (hidden until access granted) -->
  <div class="secure-player" id="secure-player" style="display:none"
       data-product-id="<?= $product['id'] ?>"
       data-player-type="<?= $product['player_type'] ?>"
       data-file-type="<?= $product['file_type'] ?>">

    <div class="watermark" id="watermark"></div>

    <!-- AUDIO PLAYER -->
    <?php if ($product['player_type'] === 'audio' || $product['file_type'] === 'audio'): ?>
    <div class="vault-audio-player" id="vault-audio">
      <div class="audio-artwork">
        <div class="audio-vinyl" id="vinyl-anim">
          <div class="vinyl-inner">🎵</div>
        </div>
      </div>
      <div class="audio-controls">
        <div class="audio-title" id="au-title"><?= htmlspecialchars($product['title']) ?></div>
        <div class="audio-artist" id="au-artist"><?= htmlspecialchars($product['artist_name']) ?></div>
        <div class="progress-track">
          <span id="au-current">0:00</span>
          <div class="progress-bar clickable" id="au-progress-bar">
            <div class="progress-fill" id="au-progress"></div>
          </div>
          <span id="au-duration">0:00</span>
        </div>
        <div class="audio-btns">
          <button class="au-btn" id="au-back15" title="−15s">⏮ 15s</button>
          <button class="au-btn au-play" id="au-play">▶</button>
          <button class="au-btn" id="au-fwd15" title="+15s">15s ⏭</button>
          <div class="volume-wrap">
            <span>🔊</span>
            <input type="range" id="au-volume" min="0" max="1" step="0.05" value="1">
          </div>
        </div>
      </div>
      <audio id="vault-audio-el" preload="none"></audio>
    </div>

    <!-- VIDEO PLAYER -->
    <?php elseif ($product['player_type'] === 'video' || $product['file_type'] === 'video'): ?>
    <div class="vault-video-player" id="vault-video">
      <video id="vault-video-el" controls controlsList="nodownload nofullscreen noremoteplayback"
             disablePictureInPicture preload="none"
             oncontextmenu="return false">
      </video>
    </div>

    <!-- IMAGE VIEWER -->
    <?php else: ?>
    <div class="vault-image-viewer" id="vault-image">
      <img id="vault-image-el" src="" alt="<?= htmlspecialchars($product['title']) ?>"
           oncontextmenu="return false" draggable="false">
    </div>
    <?php endif; ?>

    <div class="player-footer">
      <span class="vault-badge">⬡ VaultMedia — Lecture exclusive</span>
      <span class="session-info" id="session-info"></span>
    </div>
  </div>

</main>

<script>
const PRODUCT = {
  id: "<?= $product['id'] ?>",
  slug: "<?= $slug ?>",
  playerType: "<?= $product['player_type'] ?>",
  fileType: "<?= $product['file_type'] ?>",
  accessType: "<?= $product['access_type'] ?>"
};
</script>
<script src="assets/js/player.js"></script>
</body>
</html>

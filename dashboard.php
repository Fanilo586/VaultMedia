<?php
// dashboard.php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$db = getDB();
$products = $db->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — VaultMedia</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=IBM+Plex+Mono:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
<div class="noise-overlay"></div>

<header class="header">
  <div class="logo">
    <span class="logo-icon">⬡</span>
    <span class="logo-text">VAULT<em>MEDIA</em></span>
  </div>
  <nav class="nav">
    <a href="store.php" class="nav-link">Découvrir</a>
    <a href="index.php" class="nav-link">Créer</a>
    <a href="dashboard.php" class="nav-link active">Mes Produits</a>
  </nav>
</header>

<main class="main">
  <div class="dash-header">
    <h2>Mes Produits Verrouillés</h2>
    <a href="index.php" class="btn-new-small">+ Nouveau</a>
  </div>

  <?php if (empty($products)): ?>
    <div class="empty-state">
      <div class="empty-icon">⬡</div>
      <p>Aucun produit encore. <a href="index.php">Créez le premier →</a></p>
    </div>
  <?php else: ?>
  <div class="products-grid">
    <?php foreach ($products as $p): ?>
    <div class="product-row">
      <div class="pr-type">
        <?= $p['file_type'] === 'audio' ? '🎵' : ($p['file_type'] === 'video' ? '🎬' : '🖼') ?>
      </div>
      <div class="pr-info">
        <strong><?= htmlspecialchars($p['title']) ?></strong>
        <span><?= htmlspecialchars($p['artist_name']) ?></span>
      </div>
      <div class="pr-access">
        <?php if ($p['access_type'] === 'free'): ?>
          <span class="badge-free">🔓 Gratuit</span>
        <?php elseif ($p['access_type'] === 'paid'): ?>
          <span class="badge-paid">💰 $<?= number_format($p['price'],2) ?></span>
        <?php else: ?>
          <span class="badge-code">🔑 <?= htmlspecialchars($p['access_code']) ?></span>
        <?php endif; ?>
      </div>
      <div class="pr-date"><?= date('d/m/Y', strtotime($p['created_at'])) ?></div>
      <div class="pr-actions">
        <button class="btn-copy-link" onclick="copyToClip('<?= SITE_URL ?>/player.php?p=<?= $p['slug'] ?>')">🔗 Copier lien</button>
        <a href="player.php?p=<?= $p['slug'] ?>" class="btn-view" target="_blank">Voir</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>

<script>
function copyToClip(text) {
  navigator.clipboard.writeText(text).then(() => {
    const btn = event.target;
    const orig = btn.textContent;
    btn.textContent = '✓ Copié!';
    setTimeout(() => btn.textContent = orig, 2000);
  });
}
</script>
</body>
</html>

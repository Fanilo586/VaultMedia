<?php
// store.php — Page publique pour les fans
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$db = getDB();

// Filtres
$search  = trim($_GET['q'] ?? '');
$filter  = $_GET['type'] ?? 'all';   // all | audio | video | image
$sort    = $_GET['sort'] ?? 'new';   // new | price_asc | price_desc | free

$where = ["1=1"];
$params = [];

if ($search) {
    $where[] = "(p.title LIKE :q OR p.artist_name LIKE :q OR p.genre LIKE :q)";
    $params[':q'] = "%$search%";
}
if ($filter !== 'all') {
    $where[] = "p.file_type = :ft";
    $params[':ft'] = $filter;
}

$orderBy = match($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'free'       => "p.access_type = 'free' DESC, p.created_at DESC",
    default      => 'p.created_at DESC',
};

$sql = "SELECT p.*, 
    (SELECT COUNT(*) FROM view_log vl WHERE vl.product_id = p.id) as view_count
    FROM products p
    WHERE " . implode(' AND ', $where) . "
    ORDER BY $orderBy";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Stats globales
$stats = $db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN file_type='audio' THEN 1 ELSE 0 END) as audio,
    SUM(CASE WHEN file_type='video' THEN 1 ELSE 0 END) as video,
    SUM(CASE WHEN file_type='image' THEN 1 ELSE 0 END) as image,
    COUNT(DISTINCT artist_name) as artists
FROM products")->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VaultMedia — Découvrir les œuvres</title>
<meta name="description" content="Accédez aux œuvres exclusives d'artistes sur VaultMedia — musique, vidéos, images protégées.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=IBM+Plex+Mono:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">
<link rel="stylesheet" href="assets/css/store.css">
</head>
<body class="store-body">

<div class="noise-overlay"></div>

<!-- HEADER -->
<header class="header">
  <div class="logo">
    <span class="logo-icon">⬡</span>
    <span class="logo-text">VAULT<em>MEDIA</em></span>
  </div>
  <nav class="nav">
    <a href="store.php" class="nav-link active">Découvrir</a>
    <a href="index.php" class="nav-link">Artistes →</a>
  </nav>
</header>

<!-- HERO -->
<section class="hero">
  <div class="hero-bg-grid"></div>
  <div class="hero-content">
    <div class="hero-badge">⬡ Contenu exclusif & protégé</div>
    <h1 class="hero-title">Découvrez des œuvres<br><em>uniques</em></h1>
    <p class="hero-sub">Musique, vidéos, images — directement des artistes. Accès sécurisé, lecture exclusive.</p>

    <!-- SEARCH BAR -->
    <form class="search-form" action="store.php" method="GET">
      <div class="search-wrap">
        <span class="search-icon">⌕</span>
        <input type="text" name="q" placeholder="Rechercher un artiste, titre, genre…"
               value="<?= htmlspecialchars($search) ?>" autocomplete="off">
        <?php if ($filter !== 'all'): ?><input type="hidden" name="type" value="<?= $filter ?>"><?php endif; ?>
        <?php if ($sort !== 'new'): ?><input type="hidden" name="sort" value="<?= $sort ?>"><?php endif; ?>
        <button type="submit" class="btn-search">Chercher</button>
      </div>
    </form>

    <!-- STATS -->
    <div class="hero-stats">
      <div class="hstat"><strong><?= $stats['total'] ?></strong><span>Œuvres</span></div>
      <div class="hstat-sep"></div>
      <div class="hstat"><strong><?= $stats['artists'] ?></strong><span>Artistes</span></div>
      <div class="hstat-sep"></div>
      <div class="hstat"><strong><?= $stats['audio'] ?></strong><span>Audio</span></div>
      <div class="hstat-sep"></div>
      <div class="hstat"><strong><?= $stats['video'] ?></strong><span>Vidéos</span></div>
      <div class="hstat-sep"></div>
      <div class="hstat"><strong><?= $stats['image'] ?></strong><span>Images</span></div>
    </div>
  </div>
</section>

<!-- FILTERS BAR -->
<div class="filters-bar">
  <div class="filters-inner">
    <!-- Type filter -->
    <div class="filter-group">
      <?php
      $types = ['all' => '⬡ Tous', 'audio' => '🎵 Audio', 'video' => '🎬 Vidéo', 'image' => '🖼 Image'];
      foreach ($types as $val => $label):
        $active = $filter === $val ? 'active' : '';
        $href = '?' . http_build_query(array_merge($_GET, ['type' => $val, 'q' => $search]));
      ?>
      <a href="<?= $href ?>" class="filter-chip <?= $active ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>

    <!-- Sort -->
    <div class="sort-group">
      <span class="sort-label">Trier :</span>
      <?php
      $sorts = ['new' => 'Récents', 'free' => 'Gratuits', 'price_asc' => 'Prix ↑', 'price_desc' => 'Prix ↓'];
      foreach ($sorts as $val => $label):
        $active = $sort === $val ? 'active' : '';
        $href = '?' . http_build_query(array_merge($_GET, ['sort' => $val]));
      ?>
      <a href="<?= $href ?>" class="sort-chip <?= $active ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- CATALOG -->
<main class="catalog-main">
  <?php if ($search): ?>
  <div class="results-header">
    <p>
      <strong><?= count($products) ?></strong> résultat<?= count($products) > 1 ? 's' : '' ?> pour 
      "<em><?= htmlspecialchars($search) ?></em>"
      <a href="store.php" class="clear-search">✕ Effacer</a>
    </p>
  </div>
  <?php endif; ?>

  <?php if (empty($products)): ?>
  <div class="empty-catalog">
    <div class="empty-glyph">⬡</div>
    <h3>Aucune œuvre trouvée</h3>
    <p>Essayez une autre recherche ou explorez toutes les catégories.</p>
    <a href="store.php" class="btn-reset">Voir tout</a>
  </div>
  <?php else: ?>

  <div class="catalog-grid">
    <?php foreach ($products as $p):
      $icons = ['audio' => '🎵', 'video' => '🎬', 'image' => '🖼'];
      $icon  = $icons[$p['file_type']] ?? '📄';
      $accessLabel = match($p['access_type']) {
          'free' => ['label' => 'Gratuit', 'class' => 'free', 'icon' => '🔓'],
          'paid' => ['label' => '$' . number_format($p['price'], 2), 'class' => 'paid', 'icon' => '💰'],
          'code' => ['label' => 'Code requis', 'class' => 'code', 'icon' => '🔑'],
          default => ['label' => '—', 'class' => '', 'icon' => ''],
      };
    ?>
    <article class="product-card-fan" onclick="window.location='player.php?p=<?= $p['slug'] ?>'">

      <!-- Card header / artwork placeholder -->
      <div class="card-artwork card-artwork--<?= $p['file_type'] ?>">
        <div class="card-type-glyph"><?= $icon ?></div>
        <div class="card-lock-badge">🔒</div>
        <div class="card-access-badge badge--<?= $accessLabel['class'] ?>">
          <?= $accessLabel['icon'] ?> <?= $accessLabel['label'] ?>
        </div>
      </div>

      <!-- Card body -->
      <div class="card-body">
        <div class="card-meta-row">
          <span class="card-type-tag"><?= strtoupper($p['file_type']) ?></span>
          <?php if ($p['genre']): ?><span class="card-genre"><?= htmlspecialchars($p['genre']) ?></span><?php endif; ?>
        </div>

        <h3 class="card-title"><?= htmlspecialchars($p['title']) ?></h3>
        <p class="card-artist">par <strong><?= htmlspecialchars($p['artist_name']) ?></strong></p>

        <?php if ($p['description']): ?>
        <p class="card-desc"><?= htmlspecialchars(mb_strimwidth($p['description'], 0, 90, '…')) ?></p>
        <?php endif; ?>

        <div class="card-footer">
          <div class="card-stats">
            <span class="card-views">👁 <?= $p['view_count'] ?> écoutes</span>
            <?php if ($p['year']): ?><span class="card-year"><?= $p['year'] ?></span><?php endif; ?>
          </div>
          <a href="player.php?p=<?= $p['slug'] ?>" class="card-cta btn-cta--<?= $accessLabel['class'] ?>"
             onclick="event.stopPropagation()">
            <?= $p['access_type'] === 'free' ? 'Lire' : ($p['access_type'] === 'paid' ? 'Accéder' : 'Entrer le code') ?>
            →
          </a>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>

  <?php endif; ?>
</main>

<!-- FOOTER -->
<footer class="store-footer">
  <div class="footer-inner">
    <div class="footer-logo">
      <span class="logo-icon">⬡</span>
      <span class="logo-text">VAULT<em>MEDIA</em></span>
    </div>
    <p class="footer-note">Tout le contenu est protégé par chiffrement AES-256. Lecture exclusive sur cette plateforme.</p>
    <a href="index.php" class="footer-artist-link">Vous êtes artiste ? Protégez vos œuvres →</a>
  </div>
</footer>

</body>
</html>

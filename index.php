<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VaultMedia — Protect. Share. Monetize.</title>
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
    <a href="index.php" class="nav-link active">Créer</a>
    <a href="dashboard.php" class="nav-link">Mes Produits</a>
  </nav>
</header>

<main class="main">

  <!-- STEP INDICATOR -->
  <div class="steps-bar">
    <div class="step active" data-step="1">
      <span class="step-num">01</span>
      <span class="step-label">Upload</span>
    </div>
    <div class="step-line"></div>
    <div class="step" data-step="2">
      <span class="step-num">02</span>
      <span class="step-label">Infos</span>
    </div>
    <div class="step-line"></div>
    <div class="step" data-step="3">
      <span class="step-num">03</span>
      <span class="step-label">Accès</span>
    </div>
    <div class="step-line"></div>
    <div class="step" data-step="4">
      <span class="step-num">04</span>
      <span class="step-label">Verrou</span>
    </div>
  </div>

  <form id="vault-form" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= generateCSRF() ?>">

    <!-- STEP 1: UPLOAD -->
    <section class="step-panel active" id="panel-1">
      <div class="panel-header">
        <h2>Upload votre fichier</h2>
        <p>Audio · Vidéo · Image — max 500MB</p>
      </div>

      <div class="upload-zone" id="drop-zone">
        <div class="upload-inner">
          <div class="upload-icon">
            <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M32 8L32 44M32 8L20 20M32 8L44 20" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M8 48V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V48" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
            </svg>
          </div>
          <p class="upload-hint">Glissez votre fichier ici</p>
          <p class="upload-sub">ou</p>
          <label class="btn-upload" for="file-input">Choisir un fichier</label>
          <input type="file" id="file-input" name="media_file" accept="audio/*,video/*,image/*" hidden>
        </div>

        <div class="upload-preview" id="upload-preview" style="display:none">
          <div class="file-icon" id="file-type-icon">🎵</div>
          <div class="file-info">
            <p class="file-name" id="file-name-display">—</p>
            <p class="file-size" id="file-size-display">—</p>
          </div>
          <button type="button" class="btn-remove" id="btn-remove-file">✕</button>
        </div>
      </div>

      <div class="upload-progress" id="upload-progress" style="display:none">
        <div class="progress-bar"><div class="progress-fill" id="progress-fill"></div></div>
        <p class="progress-label" id="progress-label">Chargement…</p>
      </div>

      <div class="panel-actions">
        <button type="button" class="btn-next" id="btn-step1" disabled>Continuer →</button>
      </div>
    </section>

    <!-- STEP 2: PRODUCT INFO -->
    <section class="step-panel" id="panel-2">
      <div class="panel-header">
        <h2>Informations du produit</h2>
        <p>Identifiez votre œuvre</p>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label>Nom de l'artiste *</label>
          <input type="text" name="artist_name" id="artist_name" placeholder="Ex: DJ Roots, Painter M…" required>
        </div>
        <div class="form-group">
          <label>Titre du produit *</label>
          <input type="text" name="product_title" id="product_title" placeholder="Titre de l'œuvre" required>
        </div>
        <div class="form-group full">
          <label>Nom du fichier (auto-généré)</label>
          <input type="text" name="file_slug" id="file_slug" placeholder="sera-genere-automatiquement" readonly class="readonly-input">
        </div>
        <div class="form-group full">
          <label>Description</label>
          <textarea name="description" placeholder="Décrivez votre produit…" rows="3"></textarea>
        </div>
        <div class="form-group">
          <label>Genre / Catégorie</label>
          <input type="text" name="genre" placeholder="Musique, Art, Vidéo…">
        </div>
        <div class="form-group">
          <label>Année de création</label>
          <input type="number" name="year" value="<?= date('Y') ?>" min="1900" max="<?= date('Y') ?>">
        </div>
        <div class="form-group full">
          <label>Type de lecteur autorisé</label>
          <div class="player-selector" id="player-selector">
            <div class="player-opt selected" data-player="audio">
              <span class="player-ico">🎵</span>
              <span>Audio Player</span>
            </div>
            <div class="player-opt" data-player="video">
              <span class="player-ico">🎬</span>
              <span>Vidéo Player</span>
            </div>
            <div class="player-opt" data-player="image">
              <span class="player-ico">🖼</span>
              <span>Galerie Image</span>
            </div>
          </div>
          <input type="hidden" name="player_type" id="player_type" value="audio">
        </div>
      </div>

      <div class="panel-actions">
        <button type="button" class="btn-back" onclick="goToStep(1)">← Retour</button>
        <button type="button" class="btn-next" id="btn-step2" onclick="goToStep(3)">Continuer →</button>
      </div>
    </section>

    <!-- STEP 3: ACCESS CONTROL -->
    <section class="step-panel" id="panel-3">
      <div class="panel-header">
        <h2>Contrôle d'accès</h2>
        <p>Choisissez comment vos fans accèdent</p>
      </div>

      <div class="access-cards">
        <label class="access-card" for="access-free">
          <input type="radio" name="access_type" id="access-free" value="free">
          <div class="card-inner">
            <div class="card-icon">🔓</div>
            <h3>Accès Libre</h3>
            <p>Tout le monde peut lire sur la plateforme</p>
          </div>
        </label>

        <label class="access-card selected" for="access-paid">
          <input type="radio" name="access_type" id="access-paid" value="paid" checked>
          <div class="card-inner">
            <div class="card-icon">💰</div>
            <h3>Payant</h3>
            <p>Les fans paient pour obtenir l'accès</p>
          </div>
        </label>

        <label class="access-card" for="access-code">
          <input type="radio" name="access_type" id="access-code" value="code">
          <div class="card-inner">
            <div class="card-icon">🔑</div>
            <h3>Code d'accès</h3>
            <p>Partagez un code secret à vos fans</p>
          </div>
        </label>
      </div>

      <!-- PAID OPTIONS -->
      <div class="access-options" id="opts-paid">
        <div class="form-grid">
          <div class="form-group">
            <label>Prix (USD) *</label>
            <div class="input-prefix">
              <span>$</span>
              <input type="number" name="price" step="0.01" min="0.5" value="4.99" placeholder="4.99">
            </div>
          </div>
          <div class="form-group">
            <label>Durée d'accès</label>
            <select name="access_duration">
              <option value="unlimited">Illimitée</option>
              <option value="30">30 jours</option>
              <option value="7">7 jours</option>
              <option value="1">24 heures</option>
            </select>
          </div>
        </div>
      </div>

      <!-- CODE OPTIONS -->
      <div class="access-options" id="opts-code" style="display:none">
        <div class="form-grid">
          <div class="form-group">
            <label>Code d'accès *</label>
            <div class="code-input-row">
              <input type="text" name="access_code" id="access_code" placeholder="EX: SECRET2025" maxlength="20">
              <button type="button" class="btn-generate" id="btn-gen-code">Générer</button>
            </div>
          </div>
          <div class="form-group">
            <label>Utilisations max (0 = illimité)</label>
            <input type="number" name="max_uses" value="0" min="0">
          </div>
        </div>
      </div>

      <div class="panel-actions">
        <button type="button" class="btn-back" onclick="goToStep(2)">← Retour</button>
        <button type="button" class="btn-next" onclick="goToStep(4)">Continuer →</button>
      </div>
    </section>

    <!-- STEP 4: LOCK & GENERATE -->
    <section class="step-panel" id="panel-4">
      <div class="panel-header">
        <h2>Verrouillage du fichier</h2>
        <p>Votre fichier sera chiffré et lié à cette plateforme</p>
      </div>

      <div class="lock-summary" id="lock-summary">
        <div class="summary-row">
          <span>Fichier</span><strong id="sum-file">—</strong>
        </div>
        <div class="summary-row">
          <span>Artiste</span><strong id="sum-artist">—</strong>
        </div>
        <div class="summary-row">
          <span>Titre</span><strong id="sum-title">—</strong>
        </div>
        <div class="summary-row">
          <span>Type accès</span><strong id="sum-access">—</strong>
        </div>
        <div class="summary-row">
          <span>Lecteur</span><strong id="sum-player">—</strong>
        </div>
      </div>

      <div class="lock-features">
        <div class="lock-feature">
          <span class="lock-ico">🔒</span>
          <div>
            <strong>Chiffrement AES-256</strong>
            <p>Contenu chiffré côté serveur</p>
          </div>
        </div>
        <div class="lock-feature">
          <span class="lock-ico">🚫</span>
          <div>
            <strong>Anti-téléchargement</strong>
            <p>Aucune copie, drag, clic-droit possible</p>
          </div>
        </div>
        <div class="lock-feature">
          <span class="lock-ico">🌐</span>
          <p class="lock-desc">
          <div>
            <strong>Lecture exclusive</strong>
            <p>Uniquement sur cette plateforme</p>
          </div>
        </div>
        <div class="lock-feature">
          <span class="lock-ico">🪪</span>
          <div>
            <strong>Filigrane numérique</strong>
            <p>Chaque lecture est tracée</p>
          </div>
        </div>
      </div>

      <div class="panel-actions">
        <button type="button" class="btn-back" onclick="goToStep(3)">← Retour</button>
        <button type="submit" class="btn-lock" id="btn-lock">
          <span class="btn-lock-icon">⬡</span>
          Verrouiller & Générer
        </button>
      </div>
    </section>

  </form>

  <!-- SUCCESS RESULT -->
  <div class="result-panel" id="result-panel" style="display:none">
    <div class="result-inner">
      <div class="result-icon">✓</div>
      <h2>Produit verrouillé !</h2>
      <p>Votre fichier est chiffré et lié à VaultMedia</p>

      <div class="result-links">
        <div class="result-link-row">
          <label>Lien de partage</label>
          <div class="copy-row">
            <input type="text" id="share-link" readonly>
            <button class="btn-copy" onclick="copyLink('share-link')">Copier</button>
          </div>
        </div>
        <div class="result-link-row" id="row-code" style="display:none">
          <label>Code d'accès</label>
          <div class="copy-row">
            <input type="text" id="access-code-display" readonly>
            <button class="btn-copy" onclick="copyLink('access-code-display')">Copier</button>
          </div>
        </div>
        <div class="result-link-row">
          <label>Fichier .vault (partageable)</label>
          <div class="copy-row">
            <input type="text" id="vault-file-path" readonly>
            <a class="btn-copy" id="btn-download-vault" href="#">Télécharger</a>
          </div>
        </div>
      </div>

      <a href="index.php" class="btn-new">+ Nouveau produit</a>
    </div>
  </div>

</main>

<script src="assets/js/upload.js"></script>
<script src="assets/js/form.js"></script>
</body>
</html>

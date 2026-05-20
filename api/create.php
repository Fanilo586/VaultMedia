<?php
// api/create.php
session_start();
header('Content-Type: application/json');

require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Méthode invalide');

    // CSRF check
    if (!verifyCSRF($_POST['csrf'] ?? '')) throw new Exception('Token CSRF invalide');

    // Validate required fields
    $required = ['artist_name', 'product_title', 'access_type', 'player_type'];
    foreach ($required as $f) {
        if (empty($_POST[$f])) throw new Exception("Champ requis: $f");
    }

    // File upload validation
    if (empty($_FILES['media_file']) || $_FILES['media_file']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Erreur upload fichier');
    }

    $file = $_FILES['media_file'];
    if ($file['size'] > MAX_FILE_SIZE) throw new Exception('Fichier trop grand (max 500MB)');

    $mime = detectMime($file['tmp_name']);
    $allowed = ['audio/', 'video/', 'image/'];
    $ok = false;
    foreach ($allowed as $prefix) { if (str_starts_with($mime, $prefix)) { $ok = true; break; } }
    if (!$ok) throw new Exception('Type de fichier non autorisé');

    // Determine file type category
    $fileType = explode('/', $mime)[0]; // audio|video|image

    // Validate access specifics
    $accessType = $_POST['access_type'];
    $price = 0;
    $accessCode = null;
    $maxUses = 0;
    $accessDuration = $_POST['access_duration'] ?? 'unlimited';

    if ($accessType === 'paid') {
        $price = (float)($_POST['price'] ?? 0);
        if ($price < 0.5) throw new Exception('Prix minimum: $0.50');
    }
    if ($accessType === 'code') {
        $accessCode = strtoupper(trim($_POST['access_code'] ?? ''));
        if (strlen($accessCode) < 3) throw new Exception('Code trop court');
        $maxUses = max(0, (int)($_POST['max_uses'] ?? 0));
    }

    $db = getDB();

    // Build product
    $productId = generateId();
    $watermarkKey = bin2hex(random_bytes(8));
    $slug = uniqueSlug($_POST['product_title'], $db);

    // Move uploaded file to staging
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $stagePath = UPLOAD_DIR . $productId . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $stagePath)) {
        throw new Exception('Impossible de sauvegarder le fichier');
    }

    // LOCK the file
    $lockedFile = lockFile($stagePath, $productId, $watermarkKey, [
        'player_type' => $_POST['player_type'],
        'mime' => $mime,
    ]);

    // Remove original after locking
    @unlink($stagePath);

    // Save to DB
    $stmt = $db->prepare("
        INSERT INTO products 
        (id, artist_name, title, slug, description, genre, year, player_type, file_type, original_name, locked_file, file_size, access_type, price, access_duration, access_code, max_uses, watermark_key)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");
    $stmt->execute([
        $productId,
        trim($_POST['artist_name']),
        trim($_POST['product_title']),
        $slug,
        trim($_POST['description'] ?? ''),
        trim($_POST['genre'] ?? ''),
        (int)($_POST['year'] ?? date('Y')),
        $_POST['player_type'],
        $fileType,
        $file['name'],
        $lockedFile,
        $file['size'],
        $accessType,
        $price,
        $accessDuration,
        $accessCode,
        $maxUses,
        $watermarkKey,
    ]);

    // Build response
    $shareUrl = SITE_URL . '/player.php?p=' . $slug;
    $vaultUrl = SITE_URL . '/api/download-vault.php?id=' . $productId;

    echo json_encode([
        'success'    => true,
        'product_id' => $productId,
        'slug'       => $slug,
        'share_url'  => $shareUrl,
        'vault_url'  => $vaultUrl,
        'access_code'=> $accessCode,
        'access_type'=> $accessType,
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

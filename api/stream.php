<?php
// api/stream.php — Secure streaming of locked content
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$token = $_GET['token'] ?? '';
$productId = $_GET['pid'] ?? '';

if (!$token || !$productId) { http_response_code(403); die('Accès refusé'); }

$grant = validateToken($token);
if (!$grant || $grant['product_id'] !== $productId) {
    http_response_code(403);
    die('Token invalide ou expiré');
}

// Log the view
$db = getDB();
$db->prepare("INSERT INTO view_log (product_id, token, ip) VALUES (?,?,?)")
   ->execute([$productId, $token, $_SERVER['REMOTE_ADDR'] ?? '']);

// Decrypt and stream
$vaultPath = LOCKED_DIR . $grant['locked_file'];
if (!file_exists($vaultPath)) { http_response_code(404); die('Fichier introuvable'); }

$fileKey = VAULT_KEY . '_' . $productId;
$encrypted = file_get_contents($vaultPath);
$payload = decryptFile($encrypted, $fileKey);

if ($payload === false) { http_response_code(500); die('Erreur déchiffrement'); }

// Parse header
if (!str_starts_with($payload, 'VAULTMEDIA_V1||')) { http_response_code(500); die('Format invalide'); }

$parts = explode('||', $payload, 3);
$headerJson = $parts[1];
$rawData = $parts[2];
$meta = json_decode($headerJson, true);

$mime = $meta['mime'] ?? 'application/octet-stream';

// Security: NO download headers, only streaming
header('Content-Type: ' . $mime);
header('Content-Length: ' . strlen($rawData));
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
// Prevent saving via Content-Disposition: inline forces browser display
header('Content-Disposition: inline');
// No Accept-Ranges to block range-request download tricks
header('Accept-Ranges: none');

echo $rawData;
exit;

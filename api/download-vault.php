<?php
// api/download-vault.php — Let artist download their .vault file
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$id = $_GET['id'] ?? '';
if (!$id) { http_response_code(400); die(); }

$db = getDB();
$product = $db->query("SELECT * FROM products WHERE id=" . $db->quote($id))->fetch();
if (!$product) { http_response_code(404); die('Produit introuvable'); }

$vaultPath = LOCKED_DIR . $product['locked_file'];
if (!file_exists($vaultPath)) { http_response_code(404); die('Fichier introuvable'); }

// The .vault file is safe to share — it's encrypted and only readable on this platform
$fileName = $product['slug'] . '.vault';

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . filesize($vaultPath));
header('Cache-Control: no-store');

readfile($vaultPath);
exit;

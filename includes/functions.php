<?php
// includes/functions.php

function generateCSRF(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verifyCSRF(string $token): bool {
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function generateId(): string {
    return bin2hex(random_bytes(16));
}

function slugify(string $text): string {
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^\w\s-]/u', '', $text);
    $text = preg_replace('/[\s_]+/', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'product';
}

function uniqueSlug(string $base, PDO $db): string {
    $slug = slugify($base);
    $orig = $slug;
    $i = 1;
    while ($db->query("SELECT id FROM products WHERE slug='$slug'")->fetch()) {
        $slug = $orig . '-' . $i++;
    }
    return $slug;
}

/**
 * Encrypt file content using AES-256-CBC
 * Returns: [iv_hex + ':' + ciphertext_base64]
 */
function encryptFile(string $data, string $key): string {
    $iv = random_bytes(16);
    $keyBytes = hash('sha256', $key, true);
    $encrypted = openssl_encrypt($data, 'AES-256-CBC', $keyBytes, OPENSSL_RAW_DATA, $iv);
    return bin2hex($iv) . ':' . base64_encode($encrypted);
}

function decryptFile(string $payload, string $key): string|false {
    [$ivHex, $enc] = explode(':', $payload, 2);
    $iv = hex2bin($ivHex);
    $keyBytes = hash('sha256', $key, true);
    return openssl_decrypt(base64_decode($enc), 'AES-256-CBC', $keyBytes, OPENSSL_RAW_DATA, $iv);
}

/**
 * Lock a file: encrypt + embed metadata header + write .vault file
 */
function lockFile(string $sourcePath, string $productId, string $watermarkKey, array $meta): string {
    $raw = file_get_contents($sourcePath);
    $fileKey = VAULT_KEY . '_' . $productId;

    // Embed metadata as JSON header before encrypting
    $header = json_encode([
        'v'       => '1',
        'pid'     => $productId,
        'wk'      => $watermarkKey,
        'created' => time(),
        'domain'  => $_SERVER['HTTP_HOST'] ?? 'vaultmedia',
        'player'  => $meta['player_type'],
        'mime'    => $meta['mime'],
    ]);
    $payload = "VAULTMEDIA_V1||" . $header . "||" . $raw;
    $encrypted = encryptFile($payload, $fileKey);

    $outName = $productId . '.vault';
    $outPath = LOCKED_DIR . $outName;
    file_put_contents($outPath, $encrypted);
    chmod($outPath, 0600);

    return $outName;
}

/**
 * Issue a time-limited access token
 */
function issueToken(string $productId, string $accessDuration): string {
    $db = getDB();
    $token = bin2hex(random_bytes(24));
    $id = generateId();
    $expires = null;
    if (is_numeric($accessDuration)) {
        $expires = date('Y-m-d H:i:s', strtotime("+{$accessDuration} days"));
    }
    $stmt = $db->prepare("INSERT INTO access_grants (id,product_id,token,expires_at,ip,user_agent) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$id, $productId, $token, $expires, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);
    return $token;
}

function validateToken(string $token): array|false {
    $db = getDB();
    $row = $db->prepare("SELECT ag.*, p.* FROM access_grants ag JOIN products p ON ag.product_id=p.id WHERE ag.token=?");
    $row->execute([$token]);
    $grant = $row->fetch();
    if (!$grant) return false;
    if ($grant['expires_at'] && strtotime($grant['expires_at']) < time()) return false;
    return $grant;
}

function formatBytes(int $bytes): string {
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes/1024, 1) . ' KB';
    return round($bytes/1048576, 1) . ' MB';
}

function detectMime(string $path): string {
    $fi = new finfo(FILEINFO_MIME_TYPE);
    return $fi->file($path) ?: 'application/octet-stream';
}

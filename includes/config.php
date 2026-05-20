<?php
// includes/config.php
define('DB_FILE', __DIR__ . '/../data/vaultmedia.sqlite');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('LOCKED_DIR', __DIR__ . '/../locked/');
define('VAULT_KEY', 'VAULTMEDIA_SECRET_2025_CHANGE_THIS_IN_PRODUCTION');
define('SITE_URL', 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/vaultmedia');
define('MAX_FILE_SIZE', 500 * 1024 * 1024); // 500MB

// Security headers
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Create data dir
if (!is_dir(__DIR__ . '/../data')) mkdir(__DIR__ . '/../data', 0700, true);
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0700, true);
if (!is_dir(LOCKED_DIR)) mkdir(LOCKED_DIR, 0700, true);

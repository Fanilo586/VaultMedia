<?php
// includes/db.php
function getDB(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("PRAGMA journal_mode=WAL;");
    initDB($pdo);
    return $pdo;
}

function initDB(PDO $pdo): void {
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS products (
        id          TEXT PRIMARY KEY,
        artist_name TEXT NOT NULL,
        title       TEXT NOT NULL,
        slug        TEXT NOT NULL UNIQUE,
        description TEXT,
        genre       TEXT,
        year        INTEGER,
        player_type TEXT NOT NULL DEFAULT 'audio',
        file_type   TEXT NOT NULL,
        original_name TEXT NOT NULL,
        locked_file TEXT NOT NULL,
        file_size   INTEGER,
        access_type TEXT NOT NULL DEFAULT 'paid',
        price       REAL DEFAULT 0,
        access_duration TEXT DEFAULT 'unlimited',
        access_code TEXT,
        max_uses    INTEGER DEFAULT 0,
        use_count   INTEGER DEFAULT 0,
        created_at  TEXT DEFAULT (datetime('now')),
        watermark_key TEXT NOT NULL
    );

    CREATE TABLE IF NOT EXISTS access_grants (
        id          TEXT PRIMARY KEY,
        product_id  TEXT NOT NULL,
        token       TEXT NOT NULL UNIQUE,
        created_at  TEXT DEFAULT (datetime('now')),
        expires_at  TEXT,
        ip          TEXT,
        user_agent  TEXT,
        FOREIGN KEY(product_id) REFERENCES products(id)
    );

    CREATE TABLE IF NOT EXISTS view_log (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        product_id  TEXT NOT NULL,
        token       TEXT,
        ip          TEXT,
        viewed_at   TEXT DEFAULT (datetime('now'))
    );
    ");
}

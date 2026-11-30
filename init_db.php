<?php
if (php_sapi_name() !== 'cli') {
    exit('Run this from the command line only.');
}
require __DIR__ . '/db.php';

$pdo = db();

$tables = [
    "CREATE TABLE IF NOT EXISTS customers (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        name          TEXT    NOT NULL,
        email         TEXT    NOT NULL UNIQUE COLLATE NOCASE,
        password_hash TEXT    NOT NULL,
        points        INTEGER NOT NULL DEFAULT 0 CHECK (points >= 0),
        created_at    TEXT    NOT NULL DEFAULT (datetime('now'))
    )",

    "CREATE TABLE IF NOT EXISTS batches (
        id           INTEGER PRIMARY KEY AUTOINCREMENT,
        product_name TEXT    NOT NULL,
        points_value INTEGER NOT NULL CHECK (points_value > 0),
        status       TEXT    NOT NULL DEFAULT 'created' CHECK (status IN ('created', 'active', 'void')),
        expires_at   TEXT,
        created_at   TEXT    NOT NULL DEFAULT (datetime('now'))
    )",

    "CREATE TABLE IF NOT EXISTS codes (
        id        INTEGER PRIMARY KEY AUTOINCREMENT,
        batch_id  INTEGER NOT NULL REFERENCES batches(id),
        code_hash TEXT    NOT NULL UNIQUE,
        status    TEXT    NOT NULL DEFAULT 'unused' CHECK (status IN ('unused', 'used', 'void')),
        used_by   INTEGER REFERENCES customers(id),
        used_at   TEXT
    )",

    "CREATE TABLE IF NOT EXISTS rewards (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        name        TEXT    NOT NULL,
        points_cost INTEGER NOT NULL CHECK (points_cost > 0),
        stock       INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
        is_active   INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1))
    )",

    "CREATE TABLE IF NOT EXISTS claims (
        id           INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id  INTEGER NOT NULL REFERENCES customers(id),
        reward_id    INTEGER NOT NULL REFERENCES rewards(id),
        points_spent INTEGER NOT NULL CHECK (points_spent > 0),
        status       TEXT    NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'fulfilled', 'cancelled')),
        created_at   TEXT    NOT NULL DEFAULT (datetime('now'))
    )",

    "CREATE TABLE IF NOT EXISTS attempts (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id INTEGER REFERENCES customers(id),
        ip_address  TEXT    NOT NULL,
        success     INTEGER NOT NULL CHECK (success IN (0, 1)),
        created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
    )",

    "CREATE INDEX IF NOT EXISTS idx_codes_batch       ON codes(batch_id)",
    "CREATE INDEX IF NOT EXISTS idx_attempts_customer ON attempts(customer_id, created_at)",
    "CREATE INDEX IF NOT EXISTS idx_attempts_ip       ON attempts(ip_address, created_at)",
];

foreach ($tables as $sql) {
    $pdo->exec($sql);
}

echo "Database ready at " . DB_PATH . "\n\nTables:\n";
$list = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
foreach ($list as $t) {
    echo " - " . $t['name'] . "\n";
}
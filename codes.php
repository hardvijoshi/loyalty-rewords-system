<?php
require_once __DIR__ . '/db.php';

const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // no I, O, 0 or 1
const CODE_LENGTH   = 12;

// One random code, such as K7QMR2XD9HTA
function make_code(): string {
    $s = '';
    $max = strlen(CODE_ALPHABET) - 1;
    for ($i = 0; $i < CODE_LENGTH; $i++) {
        $s .= CODE_ALPHABET[random_int(0, $max)];
    }
    return $s;
}

// K7QMR2XD9HTA becomes K7QM-R2XD-9HTA
function format_code(string $raw): string {
    return implode('-', str_split($raw, 4));
}

// What a customer types is cleaned up: capitals only, no dashes or spaces
function normalize_code(string $input): string {
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input));
}

// The database stores only this keyed hash, never the plain code
function hash_code(string $normalized): string {
    $secret = env('CODE_SECRET', '');
    if (strlen($secret) < 32) {
        throw new RuntimeException('CODE_SECRET is missing or too short. Set it in .env.');
    }
    return hash_hmac('sha256', $normalized, $secret);
}

// Makes a batch and its codes in one transaction. Returns the plain codes (the only time they exist).
function create_batch(string $product, int $points, int $count): array {
    hash_code('CHECK');                         // fail early if the secret is not set
    $pdo = db();
    $plain = [];

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $pdo->prepare('INSERT INTO batches (product_name, points_value) VALUES (?, ?)')
            ->execute([$product, $points]);
        $batchId = (int)$pdo->lastInsertId();

        $insert = $pdo->prepare('INSERT INTO codes (batch_id, code_hash) VALUES (?, ?)');
        $seen = [];
        while (count($plain) < $count) {
            $code = make_code();
            if (isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            try {
                $insert->execute([$batchId, hash_code($code)]);
                $plain[] = format_code($code);
            } catch (PDOException $e) {
                // the same code already exists in another batch: try a new one
            }
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
    return ['batch_id' => $batchId, 'codes' => $plain];
}
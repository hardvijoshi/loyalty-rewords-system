<?php
// Reads KEY=value lines from .env (if the file exists).
function env($key, $default = null) {
    static $values = null;
    if ($values === null) {
        $values = [];
        $file = __DIR__ . '/.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $values[trim($k)] = trim($v);
            }
        }
    }
    return $values[$key] ?? $default;
}

define('DB_PATH', __DIR__ . '/data/loyalty.sqlite');

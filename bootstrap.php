<?php
require_once __DIR__ . '/db.php';

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,      // page scripts cannot read the session cookie
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

// Escape text before printing it in HTML
function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// ---------- CSRF protection ----------
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}
function csrf_check() {
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Invalid form token. Go back, refresh the page and try again.');
    }
}

// ---------- Logged-in customer ----------
function current_customer() {
    if (empty($_SESSION['customer_id'])) {
        return null;
    }
    $st = db()->prepare('SELECT id, name, email, points FROM customers WHERE id = ?');
    $st->execute([$_SESSION['customer_id']]);
    return $st->fetch() ?: null;
}
function require_login() {
    $c = current_customer();
    if (!$c) {
        header('Location: login.php');
        exit;
    }
    return $c;
}

// ---------- Shared page layout ----------
function page_header($title, $wide = false) { ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="card<?= $wide ? ' wide' : '' ?>">
<?php }

function page_footer() { ?>
  </div>
</body>
</html>
<?php }
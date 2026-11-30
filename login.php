<?php
require __DIR__ . '/bootstrap.php';

if (current_customer()) {
    header('Location: home.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = db()->prepare('SELECT id, password_hash FROM customers WHERE email = ?');
    $st->execute([$email]);
    $row = $st->fetch();

    // Always run password_verify, so an unknown email takes the same time as a wrong password
    $hash = $row['password_hash'] ?? '$2y$10$usesomesillystringforsaltandhashingXXXXXXXXXXXXXXXXXXXXXXXXX';
    $ok = password_verify($password, $hash);

    if ($row && $ok) {
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int)$row['id'];
        header('Location: home.php');
        exit;
    }
    $error = 'Wrong email or password.';     // same message for both cases on purpose
}

page_header('Log in');
?>
    <div class="big-icon">🔑</div>
    <h1>Welcome back</h1>
    <p class="msg">Log in to see your points and enter new codes.</p>

    <?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>

    <form method="POST" class="form">
      <?= csrf_field() ?>
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required maxlength="100" value="<?= h($email) ?>" autocomplete="email">

      <label for="password">Password</label>
      <input type="password" id="password" name="password" required maxlength="72" autocomplete="current-password">

      <button type="submit" class="btn">Log in</button>
    </form>
    <p class="switch">New here? <a href="register.php">Create an account</a></p>
<?php page_footer();
<?php
require __DIR__ . '/bootstrap.php';

if (current_customer()) {
    header('Location: home.php');
    exit;
}

$error = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($name === '' || mb_strlen($name) > 50) {
        $error = 'Please enter your name (maximum 50 characters).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Your password must be 8 to 72 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } else {
        try {
            $st = db()->prepare('INSERT INTO customers (name, email, password_hash) VALUES (?, ?, ?)');
            $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);               // new session ID after login
            $_SESSION['customer_id'] = (int)db()->lastInsertId();
            header('Location: home.php');
            exit;
        } catch (PDOException $e) {
            $error = 'That email is already registered. Try logging in.';
        }
    }
}

page_header('Create account');
?>
    <div class="big-icon">🎁</div>
    <h1>Join Rewards</h1>
    <p class="msg">Create an account to collect points from your boxes.</p>

    <?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>

    <form method="POST" class="form">
      <?= csrf_field() ?>
      <label for="name">Your name</label>
      <input type="text" id="name" name="name" required maxlength="50" value="<?= h($name) ?>" autocomplete="name">

      <label for="email">Email</label>
      <input type="email" id="email" name="email" required maxlength="100" value="<?= h($email) ?>" autocomplete="email">

      <label for="password">Password (at least 8 characters)</label>
      <input type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">

      <label for="confirm">Repeat password</label>
      <input type="password" id="confirm" name="confirm" required minlength="8" maxlength="72" autocomplete="new-password">

      <button type="submit" class="btn">Create account</button>
    </form>
    <p class="switch">Already have an account? <a href="login.php">Log in</a></p>
<?php page_footer();
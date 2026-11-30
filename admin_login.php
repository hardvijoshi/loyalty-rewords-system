<?php
require __DIR__ . '/admin_auth.php';

if (admin_logged_in()) {
    header('Location: admin_batches.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = (string)($_POST['username'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    $adminUser = (string)env('ADMIN_USERNAME', '');
    $adminPass = (string)env('ADMIN_PASSWORD', '');

    if ($adminUser === '' || $adminPass === '') {
        $error = 'Admin login is not set up. Add ADMIN_USERNAME and ADMIN_PASSWORD to .env.';
    } else {
        $userOk = hash_equals($adminUser, $user);      // compare both, so timing gives nothing away
        $passOk = hash_equals($adminPass, $pass);
        if ($userOk && $passOk) {
            session_regenerate_id(true);
            $_SESSION['is_admin'] = true;
            header('Location: admin_batches.php');
            exit;
        }
        $error = 'Wrong username or password.';
    }
}

page_header('Owner login');
?>
    <div class="big-icon">🏭</div>
    <h1>Owner login</h1>
    <p class="msg">Manage codes, rewards and claims.</p>

    <?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>

    <form method="POST" class="form">
      <?= csrf_field() ?>
      <label for="username">Username</label>
      <input type="text" id="username" name="username" required autocomplete="username">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">
      <button type="submit" class="btn">Log in</button>
    </form>
<?php page_footer();
<?php
require __DIR__ . '/bootstrap.php';
$me = require_login();

page_header('My rewards');
?>
    <div class="big-icon">⭐</div>
    <h1>Hello, <?= h($me['name']) ?>!</h1>
    <p class="msg">Your points balance</p>
    <div class="points"><?= (int)$me['points'] ?></div>

    <div class="actions">
      <a class="btn" href="redeem.php">Enter a code</a>
      <a class="btn secondary" href="rewards.php">Rewards</a>
      <form method="POST" action="logout.php">
        <?= csrf_field() ?>
        <button type="submit" class="btn secondary">Log out</button>
      </form>
    </div>
<?php page_footer();
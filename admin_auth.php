<?php
require_once __DIR__ . '/bootstrap.php';

function admin_logged_in(): bool {
    return !empty($_SESSION['is_admin']);
}

function require_admin(): void {
    if (!admin_logged_in()) {
        header('Location: admin_login.php');
        exit;
    }
}

function admin_nav(): void { ?>
    <div class="topbar">
      <div class="navlinks">
        <strong>Owner dashboard</strong>
        <a href="admin_batches.php">Batches</a>
        <a href="admin_rewards.php">Rewards</a>
      </div>
      <form method="POST" action="admin_logout.php" class="inline">
        <?= csrf_field() ?>
        <button type="submit" class="btn-small secondary">Log out</button>
      </form>
    </div>
<?php }
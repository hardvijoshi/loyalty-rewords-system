<?php
require __DIR__ . '/bootstrap.php';
$me = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $rewardId = filter_var($_POST['reward_id'] ?? '', FILTER_VALIDATE_INT);
    $msg = ['err', 'Could not claim that reward.'];

    if ($rewardId !== false) {
        $pdo  = db();
        $open = false;
        try {
            $pdo->exec('BEGIN IMMEDIATE');           // only one claim is processed at a time
            $open = true;

            $st = $pdo->prepare('SELECT name, points_cost FROM rewards WHERE id = ? AND is_active = 1 AND stock > 0');
            $st->execute([$rewardId]);
            $reward = $st->fetch();

            if (!$reward) {
                $msg = ['err', 'That reward is not available.'];
            } else {
                // Take the points only if the balance is high enough, in the same step
                $pay = $pdo->prepare('UPDATE customers SET points = points - ? WHERE id = ? AND points >= ?');
                $pay->execute([$reward['points_cost'], $me['id'], $reward['points_cost']]);

                if ($pay->rowCount() !== 1) {
                    $msg = ['err', 'You do not have enough points for this reward.'];
                } else {
                    $pdo->prepare('UPDATE rewards SET stock = stock - 1 WHERE id = ?')->execute([$rewardId]);
                    $pdo->prepare('INSERT INTO claims (customer_id, reward_id, points_spent) VALUES (?, ?, ?)')
                        ->execute([$me['id'], $rewardId, $reward['points_cost']]);
                    $pdo->exec('COMMIT');
                    $open = false;
                    $msg = ['ok', 'Claimed: ' . $reward['name'] . '. The factory will arrange delivery.'];
                }
            }
            if ($open) {
                $pdo->exec('ROLLBACK');              // nothing was changed
                $open = false;
            }
        } catch (Throwable $e) {
            if ($open) {
                $pdo->exec('ROLLBACK');
            }
            $msg = ['err', 'Something went wrong. Please try again.'];
        }
    }
    $_SESSION['reward_msg'] = $msg;
    header('Location: rewards.php');                 // a refresh cannot claim twice
    exit;
}

$msg = $_SESSION['reward_msg'] ?? null;
unset($_SESSION['reward_msg']);
$me = current_customer();

$rewards = db()->query('SELECT * FROM rewards WHERE is_active = 1 ORDER BY points_cost')->fetchAll();
$st = db()->prepare('SELECT c.*, r.name FROM claims c JOIN rewards r ON r.id = c.reward_id
                     WHERE c.customer_id = ? ORDER BY c.id DESC');
$st->execute([$me['id']]);
$claims = $st->fetchAll();

page_header('Rewards', true);
?>
    <div class="head">
      <h1>Rewards</h1>
      <span class="count"><?= (int)$me['points'] ?> points</span>
    </div>

    <?php if ($msg): ?><div class="<?= $msg[0] === 'ok' ? 'success' : 'alert' ?>"><?= h($msg[1]) ?></div><?php endif; ?>

    <div class="reward-grid">
      <?php foreach ($rewards as $r): ?>
        <div class="reward-card">
          <h3><?= h($r['name']) ?></h3>
          <div class="cost"><?= (int)$r['points_cost'] ?> points</div>
          <div class="stock"><?= $r['stock'] > 0 ? (int)$r['stock'] . ' left' : 'Out of stock' ?></div>
          <form method="POST" onsubmit="return confirm('Spend <?= (int)$r['points_cost'] ?> points on this reward?');">
            <?= csrf_field() ?>
            <input type="hidden" name="reward_id" value="<?= (int)$r['id'] ?>">
            <button type="submit" class="btn" <?= ($r['stock'] < 1 || $me['points'] < $r['points_cost']) ? 'disabled' : '' ?>>Claim</button>
          </form>
        </div>
      <?php endforeach; ?>
      <?php if (!$rewards): ?><p class="msg">No rewards are available yet.</p><?php endif; ?>
    </div>

    <h2>My claims</h2>
    <div class="table-wrap">
      <table class="data">
        <tr><th>Reward</th><th>Points spent</th><th>Status</th><th>Date</th></tr>
        <?php foreach ($claims as $c): ?>
        <tr>
          <td><?= h($c['name']) ?></td>
          <td><?= (int)$c['points_spent'] ?></td>
          <td><span class="badge <?= h($c['status']) ?>"><?= h($c['status']) ?></span></td>
          <td><?= h($c['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$claims): ?><tr><td colspan="4">You have not claimed anything yet.</td></tr><?php endif; ?>
      </table>
    </div>

    <div class="footer-links">
      <a class="btn secondary" href="redeem.php">Enter a code</a>
      <a class="btn secondary" href="home.php">Back to my points</a>
    </div>
<?php page_footer();
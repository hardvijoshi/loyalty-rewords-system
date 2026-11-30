<?php
require __DIR__ . '/admin_auth.php';
require_admin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $range  = ['options' => ['min_range' => 0, 'max_range' => 100000]];

    if ($action === 'create') {
        $name  = trim($_POST['name'] ?? '');
        $cost  = filter_var($_POST['points_cost'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT, $range);

        if ($name === '' || mb_strlen($name) > 80) {
            $error = 'Enter a reward name (maximum 80 characters).';
        } elseif ($cost === false) {
            $error = 'Points cost must be a whole number from 1 to 100000.';
        } elseif ($stock === false) {
            $error = 'Stock must be a whole number from 0 to 100000.';
        } else {
            db()->prepare('INSERT INTO rewards (name, points_cost, stock) VALUES (?, ?, ?)')
                ->execute([$name, $cost, $stock]);
            $_SESSION['flash'] = 'Reward added.';
            header('Location: admin_rewards.php');
            exit;
        }
    } elseif ($action === 'stock') {
        $id    = filter_var($_POST['reward_id'] ?? '', FILTER_VALIDATE_INT);
        $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT, $range);
        if ($id !== false && $stock !== false) {
            db()->prepare('UPDATE rewards SET stock = ? WHERE id = ?')->execute([$stock, $id]);
            $_SESSION['flash'] = 'Stock updated.';
        }
        header('Location: admin_rewards.php');
        exit;
    } elseif ($action === 'toggle') {
        $id = filter_var($_POST['reward_id'] ?? '', FILTER_VALIDATE_INT);
        if ($id !== false) {
            db()->prepare('UPDATE rewards SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
            $_SESSION['flash'] = 'Reward updated.';
        }
        header('Location: admin_rewards.php');
        exit;
    }
}

$rewards = db()->query('SELECT * FROM rewards ORDER BY id DESC')->fetchAll();
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

page_header('Rewards', true);
admin_nav();
?>
    <h1>Rewards catalog</h1>
    <?php if ($flash): ?><div class="success"><?= h($flash) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>

    <form method="POST" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="create-grid">
        <div><label for="name">Reward</label>
          <input type="text" id="name" name="name" required maxlength="80" placeholder="Example: Free box"></div>
        <div><label for="points_cost">Points cost</label>
          <input type="number" id="points_cost" name="points_cost" required min="1" value="30"></div>
        <div><label for="stock">In stock</label>
          <input type="number" id="stock" name="stock" required min="0" value="10"></div>
        <button type="submit" class="btn">Add reward</button>
      </div>
    </form>

    <div class="table-wrap">
      <table class="data">
        <tr><th>#</th><th>Reward</th><th>Points</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($rewards as $r): ?>
        <tr>
          <td><?= (int)$r['id'] ?></td>
          <td><?= h($r['name']) ?></td>
          <td><?= (int)$r['points_cost'] ?></td>
          <td>
            <form method="POST" class="inline"><?= csrf_field() ?>
              <input type="hidden" name="action" value="stock">
              <input type="hidden" name="reward_id" value="<?= (int)$r['id'] ?>">
              <input type="number" name="stock" min="0" value="<?= (int)$r['stock'] ?>" class="stock-input">
              <button type="submit" class="btn-small secondary">Save</button>
            </form>
          </td>
          <td><span class="badge <?= $r['is_active'] ? 'active' : 'void' ?>"><?= $r['is_active'] ? 'shown' : 'hidden' ?></span></td>
          <td>
            <form method="POST" class="inline"><?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="reward_id" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="btn-small danger"><?= $r['is_active'] ? 'Hide' : 'Show' ?></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rewards): ?><tr><td colspan="6">No rewards yet. Add the first one above.</td></tr><?php endif; ?>
      </table>
    </div>
<?php page_footer();
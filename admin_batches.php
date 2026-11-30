<?php
require __DIR__ . '/admin_auth.php';
require __DIR__ . '/codes.php';
require_admin();

$error  = '';
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $product = trim($_POST['product_name'] ?? '');
        $range   = ['options' => ['min_range' => 1, 'max_range' => 1000]];
        $points  = filter_var($_POST['points_value'] ?? '', FILTER_VALIDATE_INT, $range);
        $count   = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT, $range);

        if ($product === '' || mb_strlen($product) > 80) {
            $error = 'Enter a product name (maximum 80 characters).';
        } elseif ($points === false) {
            $error = 'Points per box must be a whole number from 1 to 1000.';
        } elseif ($count === false) {
            $error = 'Number of codes must be a whole number from 1 to 1000.';
        } else {
            try {
                $result = create_batch($product, $points, $count);
            } catch (Throwable $e) {
                $error = 'Could not create the batch: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'activate' || $action === 'void') {
        $id = filter_var($_POST['batch_id'] ?? '', FILTER_VALIDATE_INT);
        if ($id !== false) {
            if ($action === 'activate') {
                $st = db()->prepare("UPDATE batches SET status = 'active', expires_at = datetime('now', '+12 months')
                                     WHERE id = ? AND status = 'created'");
            } else {
                $st = db()->prepare("UPDATE batches SET status = 'void' WHERE id = ? AND status IN ('created', 'active')");
            }
            $st->execute([$id]);
            $_SESSION['flash'] = $st->rowCount() === 1
                ? "Batch #$id is now " . ($action === 'activate' ? 'active (valid for 12 months).' : 'void.')
                : "Batch #$id could not be changed.";
        }
        header('Location: admin_batches.php');
        exit;
    }
}

// ---------- Page shown right after creating a batch (the only time codes are visible) ----------
if ($result) {
    page_header('New batch', true);
    admin_nav();
    ?>
    <h1>Batch #<?= (int)$result['batch_id'] ?> created</h1>
    <div class="notice">Save these codes now. For security they are not stored and cannot be shown again.
      The batch stays "created" and its codes do not work until you activate it.</div>
    <button type="button" id="dl" class="btn">Download CSV for printing</button>
    <div class="codes-box">
      <?php foreach ($result['codes'] as $c): ?><span><?= h($c) ?></span><?php endforeach; ?>
    </div>
    <a class="btn secondary" href="admin_batches.php">Back to batches</a>
    <script>
      const codes = <?= json_encode($result['codes'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      document.getElementById('dl').addEventListener('click', () => {
        const blob = new Blob(['code\n' + codes.join('\n') + '\n'], { type: 'text/csv' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'batch-<?= (int)$result['batch_id'] ?>-codes.csv';
        a.click();
      });
    </script>
    <?php
    page_footer();
    exit;
}

// ---------- Batch list ----------
$batches = db()->query("SELECT b.*, COUNT(c.id) AS total, COALESCE(SUM(c.status = 'used'), 0) AS used
                        FROM batches b LEFT JOIN codes c ON c.batch_id = b.id
                        GROUP BY b.id ORDER BY b.id DESC")->fetchAll();
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

page_header('Batches', true);
admin_nav();
?>
    <h1>Code batches</h1>

    <?php if ($flash): ?><div class="success"><?= h($flash) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>

    <form method="POST" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="create-grid">
        <div><label for="product_name">Product</label>
          <input type="text" id="product_name" name="product_name" required maxlength="80" placeholder="Example: Choco Crunch 500 g"></div>
        <div><label for="points_value">Points per box</label>
          <input type="number" id="points_value" name="points_value" required min="1" max="1000" value="10"></div>
        <div><label for="quantity">Number of codes</label>
          <input type="number" id="quantity" name="quantity" required min="1" max="1000" value="50"></div>
        <button type="submit" class="btn">Generate</button>
      </div>
    </form>

    <div class="table-wrap">
      <table class="data">
        <tr><th>#</th><th>Product</th><th>Points</th><th>Used / total</th><th>Status</th><th>Expires</th><th>Created</th><th>Actions</th></tr>
        <?php foreach ($batches as $b): ?>
        <tr>
          <td><?= (int)$b['id'] ?></td>
          <td><?= h($b['product_name']) ?></td>
          <td><?= (int)$b['points_value'] ?></td>
          <td><?= (int)$b['used'] ?> / <?= (int)$b['total'] ?></td>
          <td><span class="badge <?= h($b['status']) ?>"><?= h($b['status']) ?></span></td>
          <td><?= h($b['expires_at'] ?? '-') ?></td>
          <td><?= h($b['created_at']) ?></td>
          <td>
            <?php if ($b['status'] === 'created'): ?>
              <form method="POST" class="inline"><?= csrf_field() ?>
                <input type="hidden" name="action" value="activate"><input type="hidden" name="batch_id" value="<?= (int)$b['id'] ?>">
                <button type="submit" class="btn-small">Activate</button></form>
            <?php endif; ?>
            <?php if ($b['status'] !== 'void'): ?>
              <form method="POST" class="inline" onsubmit="return confirm('Void this whole batch? Its codes will stop working.');"><?= csrf_field() ?>
                <input type="hidden" name="action" value="void"><input type="hidden" name="batch_id" value="<?= (int)$b['id'] ?>">
                <button type="submit" class="btn-small danger">Void</button></form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$batches): ?><tr><td colspan="8">No batches yet. Create the first one above.</td></tr><?php endif; ?>
      </table>
    </div>
<?php page_footer();

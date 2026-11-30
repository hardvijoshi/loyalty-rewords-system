<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/codes.php';
$me = require_login();

const MAX_FAILURES   = 5;    // wrong codes allowed...
const WINDOW_MINUTES = 15;   // ...within this many minutes

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// Returns the number of minutes the visitor is blocked for, or 0 if allowed.
function lockout_minutes(int $customerId, string $ip): int {
    $st = db()->prepare(
        "SELECT created_at FROM attempts
         WHERE success = 0 AND (customer_id = ? OR ip_address = ?)
           AND created_at > datetime('now', '-" . WINDOW_MINUTES . " minutes')
         ORDER BY created_at DESC LIMIT " . MAX_FAILURES
    );
    $st->execute([$customerId, $ip]);
    $rows = $st->fetchAll();
    if (count($rows) < MAX_FAILURES) {
        return 0;
    }
    // The block ends when the oldest of these failures leaves the 15-minute window
    $oldest = strtotime($rows[MAX_FAILURES - 1]['created_at'] . ' UTC');
    $left   = $oldest + WINDOW_MINUTES * 60 - time();
    return max(1, (int)ceil($left / 60));
}

function log_attempt(?int $customerId, string $ip, int $success): void {
    db()->prepare('INSERT INTO attempts (customer_id, ip_address, success) VALUES (?, ?, ?)')
        ->execute([$customerId, $ip, $success]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $blocked = lockout_minutes((int)$me['id'], $ip);
    if ($blocked > 0) {
        $_SESSION['redeem_msg'] = ['err', "Too many wrong codes. Please try again in about $blocked minute(s)."];
    } else {
        $code = normalize_code((string)($_POST['code'] ?? ''));
        $good = strlen($code) === CODE_LENGTH && strspn($code, CODE_ALPHABET) === CODE_LENGTH;

        if (!$good) {
            log_attempt((int)$me['id'], $ip, 0);       // a badly formed code counts as a failed try
            $_SESSION['redeem_msg'] = ['err', 'That code is not valid, or it has already been used.'];
        } else {
            $hash = hash_code($code);
            $pdo  = db();
            $pdo->exec('BEGIN IMMEDIATE');              // only one writer at a time
            try {
                // One step: check everything AND mark the code used. Only one request can ever win.
                $st = $pdo->prepare(
                    "UPDATE codes SET status = 'used', used_by = ?, used_at = datetime('now')
                     WHERE code_hash = ? AND status = 'unused'
                       AND batch_id IN (SELECT id FROM batches
                                        WHERE status = 'active'
                                          AND (expires_at IS NULL OR expires_at > datetime('now')))"
                );
                $st->execute([$me['id'], $hash]);

                if ($st->rowCount() === 1) {
                    $q = $pdo->prepare('SELECT b.points_value, b.product_name FROM codes c
                                        JOIN batches b ON b.id = c.batch_id WHERE c.code_hash = ?');
                    $q->execute([$hash]);
                    $batch = $q->fetch();

                    $pdo->prepare('UPDATE customers SET points = points + ? WHERE id = ?')
                        ->execute([$batch['points_value'], $me['id']]);
                    log_attempt((int)$me['id'], $ip, 1);
                    $pdo->exec('COMMIT');
                    $_SESSION['redeem_msg'] = ['ok', 'Code accepted! You earned ' . (int)$batch['points_value']
                        . ' points for ' . $batch['product_name'] . '.'];
                } else {
                    log_attempt((int)$me['id'], $ip, 0);
                    $pdo->exec('COMMIT');
                    // One message for every failure reason, so nobody learns whether a code exists
                    $_SESSION['redeem_msg'] = ['err', 'That code is not valid, or it has already been used.'];
                }
            } catch (Throwable $e) {
                $pdo->exec('ROLLBACK');
                $_SESSION['redeem_msg'] = ['err', 'Something went wrong. Please try again.'];
            }
        }
    }
    header('Location: redeem.php');                     // stops a refresh from sending the code twice
    exit;
}

$msg = $_SESSION['redeem_msg'] ?? null;
unset($_SESSION['redeem_msg']);
$me = current_customer();                                // fresh points balance

page_header('Enter a code');
?>
    <div class="big-icon">📦</div>
    <h1>Enter your code</h1>
    <p class="msg">Find the code inside your box and type it below.</p>
    <p class="msg small">Your balance: <strong><?= (int)$me['points'] ?> points</strong></p>

    <?php if ($msg): ?>
      <div class="<?= $msg[0] === 'ok' ? 'success' : 'alert' ?>"><?= h($msg[1]) ?></div>
    <?php endif; ?>

    <form method="POST" class="form" autocomplete="off">
      <?= csrf_field() ?>
      <label for="code">Code</label>
      <input type="text" id="code" name="code" class="code-input" required maxlength="20"
             placeholder="XXXX-XXXX-XXXX" autocapitalize="characters" spellcheck="false">
      <button type="submit" class="btn">Add points</button>
    </form>
    <a class="btn secondary" href="home.php">Back to my points</a>
<?php page_footer();
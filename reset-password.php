<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    http_response_code(400);
    exit('This password reset link is invalid.');
}

$pdo = db();
$tokenHash = hash('sha256', $token);
$stmt = $pdo->prepare(
    'SELECT id, user_id FROM password_resets
     WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > NOW()
     LIMIT 1'
);
$stmt->execute(['token_hash' => $tokenHash]);
$reset = $stmt->fetch();

if (!$reset) {
    http_response_code(400);
    exit('This password reset link is invalid or has expired. Request a new link.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $pdo->beginTransaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
                ->execute(['hash' => $hash, 'id' => $reset['user_id']]);
            $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL')
                ->execute(['uid' => $reset['user_id']]);
            $pdo->commit();
            echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Password updated</title>'
               . '<body style="font-family:Arial;padding:40px"><h2>Password updated successfully.</h2>'
               . '<p><a href="login.html">Log in with your new password</a></p></body></html>';
            exit;
        } catch (Throwable $ex) {
            $pdo->rollBack();
            error_log('Budget Wise reset-password error: ' . $ex->getMessage());
            $error = 'Could not update your password. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset Password - Budget Wise PH</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f7f6;margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;box-sizing:border-box}
.card{background:#fff;padding:30px;border-radius:12px;max-width:420px;width:100%;box-shadow:0 5px 20px #0002}
h1{color:#164e42}label{display:block;margin:16px 0 7px}input{width:100%;padding:12px;border:1px solid #ccc;border-radius:6px;box-sizing:border-box}
button{width:100%;padding:13px;margin-top:20px;background:#059669;color:#fff;border:0;border-radius:6px;font-weight:bold}
.error{color:#b91c1c}
</style>
</head>
<body><main class="card">
<h1>Set a new password</h1>
<?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<form method="post" action="reset-password.php">
<input type="hidden" name="token" value="<?= e($token) ?>">
<label for="password">New password</label>
<input id="password" name="password" type="password" minlength="8" required>
<label for="confirm_password">Confirm new password</label>
<input id="confirm_password" name="confirm_password" type="password" minlength="8" required>
<button type="submit">Update Password</button>
</form>
</main></body></html>
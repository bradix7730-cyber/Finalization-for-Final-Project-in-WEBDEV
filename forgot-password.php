<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('forgortpassword.html');
}

$email = strtolower(trim((string)($_POST['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit('Please enter a valid email address.');
}

try {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, fullname, email FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    // Always show the same response to avoid revealing whether an email is registered.
    if ($user) {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = (new DateTimeImmutable('+1 hour'))->format('Y-m-d H:i:s');

        $pdo->prepare(
            'UPDATE password_resets SET used_at = NOW()
             WHERE user_id = :user_id AND used_at IS NULL'
        )->execute(['user_id' => $user['id']]);

        $save = $pdo->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)'
        );
        $save->execute([
            'user_id' => $user['id'],
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);

        $resetUrl = rtrim(APP_BASE_URL, '/') . '/reset-password.php?token=' . urlencode($rawToken);
        $subject = 'Budget Wise PH password reset';
        $message = "Hello {$user['fullname']},\n\n"
            . "Use the link below to reset your Budget Wise PH password. "
            . "This link expires in one hour and can only be used once.\n\n"
            . $resetUrl . "\n\nIf you did not request this, you can ignore this email.";
        $headers = "From: " . MAIL_FROM . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n";

        if (!mail($user['email'], $subject, $message, $headers)) {
            error_log('Budget Wise password reset email could not be sent. Configure SMTP/mail on the server.');
        }
    }

    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>Password reset request</title><body style="font-family:Arial;padding:40px;background:#f4f7f6">'
       . '<h2>Check your email</h2><p>If the address is registered, a password reset link will be sent.</p>'
       . '<p><a href="login.html">Back to Login</a></p></body></html>';
} catch (Throwable $ex) {
    error_log('Budget Wise forgot-password error: ' . $ex->getMessage());
    http_response_code(500);
    exit('We could not process the request right now. Please try again later.');
}
<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.html');
}

$email = strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    http_response_code(400);
    exit('Enter a valid email address and password.');
}

try {
    $stmt = db()->prepare(
        'SELECT id, fullname, email, username, password_hash
         FROM users WHERE email = :email LIMIT 1'
    );
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        exit('Incorrect email or password. Please try again.');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['fullname'];
    $_SESSION['user_email'] = $user['email'];

    redirect('dashboard.html');
} catch (PDOException $ex) {
    error_log('Budget Wise login error: ' . $ex->getMessage());
    http_response_code(500);
    exit('Login is temporarily unavailable. Check the database connection.');
}
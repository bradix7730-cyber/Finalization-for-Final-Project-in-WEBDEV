<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('register.html');
}

$fullname = trim((string)($_POST['fullname'] ?? ''));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$confirm = (string)($_POST['confirm_password'] ?? '');

if ($fullname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !preg_match('/^[A-Za-z0-9_.-]{4,60}$/', $username)
    || strlen($password) < 8 || $password !== $confirm) {
    http_response_code(400);
    exit('Invalid registration details. Go back and check your name, email, username, and password (minimum 8 characters).');
}

try {
    $pdo = db();
    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
    $check->execute(['email' => $email, 'username' => $username]);

    if ($check->fetch()) {
        http_response_code(409);
        exit('That email address or username is already registered. Please use another one or log in.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare(
        'INSERT INTO users (fullname, email, username, password_hash)
         VALUES (:fullname, :email, :username, :password_hash)'
    );
    $insert->execute([
        'fullname' => $fullname,
        'email' => $email,
        'username' => $username,
        'password_hash' => $hash,
    ]);

    redirect('login.html?registered=1');
} catch (PDOException $ex) {
    error_log('Budget Wise registration error: ' . $ex->getMessage());
    http_response_code(500);
    exit('Registration could not be completed. Check the database setup, then try again.');
}
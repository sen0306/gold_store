<?php
// Opened from the link in the activation email, so it sends the user to the login page
// with the result, instead of showing JSON.
require __DIR__ . '/../config/db.php';

$login = '../frontend/login.php?activation=';
$code = $_GET['code'] ?? '';

if (strlen($code) !== 64) {
    header('Location: ' . $login . 'invalid');
    exit;
}

$stmt = $pdo->prepare('update user set is_active = now(), activation_string = null where activation_string = ? and is_active is null and is_delete is null');
$stmt->execute([$code]);

header('Location: ' . $login . ($stmt->rowCount() === 0 ? 'invalid' : 'success'));

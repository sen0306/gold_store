<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail(405, 'Method not allowed');
}

$input = json_decode(file_get_contents('php://input'), true);
$email = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');

$sql = 'select u.UID, u.password_hash, u.is_active, r.role_name, p.tier_id, p.branch_id
        from user u
        join user_profile p on p.uid = u.UID
        join role r on r.role_key = p.role_key
        where u.email = ? and u.is_delete is null';
$stmt = $pdo->prepare($sql);
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    fail(401, 'Invalid email or password');
}

// Checked only after the right password, so this message tells nobody which emails exist
if ($user['is_active'] === null) {
    fail(403, 'Please activate your account first. Check your email, or Register again with the same email and click "Send it again".');
}

session_regenerate_id(true);
$_SESSION['uid'] = $user['UID'];
$_SESSION['role'] = $user['role_name'];
$_SESSION['tier_id'] = $user['tier_id'] !== null ? (int) $user['tier_id'] : null;
$_SESSION['branch_id'] = $user['branch_id'];

echo json_encode([
    'message' => 'Login successful',
    'role' => $user['role_name'],
    'branch_id' => $user['branch_id'],
]);

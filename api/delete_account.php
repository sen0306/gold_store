<?php
// A customer closes their own account. Needs their password.
// Soft delete: is_delete is set to now(), like deleted staff. login.php refuses
// deleted users, so the account can no longer be used.
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
require_role($pdo, 'Customer');

$input = json_decode(file_get_contents('php://input'), true);
$password = (string) ($input['password'] ?? '');

// 422 (wrong input), not 403: the pages treat 403 as "wrong role" and leave the page
if (!password_ok($pdo, $_SESSION['uid'], $password)) {
    fail(422, 'Password is wrong');
}

$stmt = $pdo->prepare('update user set is_delete = now() where UID = ? and is_delete is null');
$stmt->execute([$_SESSION['uid']]);

// Log them out here. Their other devices are logged out on their next request (refresh_session).
end_session();

echo json_encode(['message' => 'Account deleted']);

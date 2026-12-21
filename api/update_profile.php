<?php
// A customer edits their own name, phone and (optionally) password.
// The email is never read from the request, so it cannot be changed here.
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
require_role($pdo, 'Customer');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}

$name = trim((string) ($input['name'] ?? ''));
$phone = trim((string) ($input['phone_number'] ?? ''));
$newPassword = (string) ($input['new_password'] ?? '');
$currentPassword = (string) ($input['current_password'] ?? '');

if ($name === '' || strlen($name) > 255) {
    fail(422, 'Name is required');
}
if (!phone_ok($phone)) {
    fail(422, 'Phone number must be 10 or 11 digits');
}

// Changing the password needs the current one, so someone at an unattended
// logged-in computer cannot take over the account.
// 422 (wrong input), not 403: the pages treat 403 as "wrong role" and leave the page.
if ($newPassword !== '') {
    if (strlen($newPassword) < 8) {
        fail(422, 'New password must be at least 8 characters');
    }
    if (!password_ok($pdo, $_SESSION['uid'], $currentPassword)) {
        fail(422, 'Current password is wrong');
    }
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('update user_profile set name = ?, phone_number = ? where uid = ?');
    $stmt->execute([$name, $phone, $_SESSION['uid']]);

    if ($newPassword !== '') {
        $stmt = $pdo->prepare('update user set password_hash = ? where UID = ?');
        $stmt->execute([password_hash($newPassword, PASSWORD_BCRYPT), $_SESSION['uid']]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    fail(500, 'Could not update your profile');
}

echo json_encode(['message' => $newPassword !== '' ? 'Profile and password updated' : 'Profile updated']);

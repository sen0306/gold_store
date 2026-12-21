<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}

$uid = trim((string) ($input['uid'] ?? ''));
$name = trim((string) ($input['name'] ?? ''));
$phone = trim((string) ($input['phone_number'] ?? ''));
$branchId = trim((string) ($input['branch_id'] ?? ''));
$staffCode = trim((string) ($input['staff_code'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($uid === '' || $name === '' || $branchId === '' || $staffCode === '' || strlen($staffCode) > 10) {
    fail(422, 'uid, name, branch_id and staff_code are required');
}
if ($phone !== '' && !phone_ok($phone)) {
    fail(422, 'Phone number must be 10 or 11 digits');
}
if ($password !== '' && strlen($password) < 8) {
    fail(422, 'Password must be at least 8 characters');
}

$stmt = $pdo->prepare("select 1 from user_profile p
                       join user u on u.UID = p.uid
                       join role r on r.role_key = p.role_key
                       where p.uid = ? and r.role_name = 'Staff' and u.is_delete is null");
$stmt->execute([$uid]);
if (!$stmt->fetchColumn()) {
    fail(404, 'Staff not found');
}

$stmt = $pdo->prepare('select 1 from branch where branch_id = ? and is_active = 1 and is_delete = 0');
$stmt->execute([$branchId]);
if (!$stmt->fetchColumn()) {
    fail(422, 'Branch not found');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('update user_profile set name = ?, phone_number = ?, branch_id = ?, staff_code = ? where uid = ?');
    $stmt->execute([$name, $phone !== '' ? $phone : null, $branchId, $staffCode, $uid]);

    if ($password !== '') {
        $stmt = $pdo->prepare('update user set password_hash = ? where UID = ?');
        $stmt->execute([password_hash($password, PASSWORD_BCRYPT), $uid]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    if ($e->getCode() === '23000') {
        fail(409, 'Staff code already used');
    }
    fail(500, 'Could not update staff');
}

echo json_encode(['message' => 'Staff updated']);
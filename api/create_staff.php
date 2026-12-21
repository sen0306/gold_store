<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}

$email = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');
$name = trim((string) ($input['name'] ?? ''));
$phone = trim((string) ($input['phone_number'] ?? ''));
$branchId = trim((string) ($input['branch_id'] ?? ''));
$staffCode = trim((string) ($input['staff_code'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || $name === ''
    || $branchId === '' || $staffCode === '' || strlen($staffCode) > 10) {
    fail(422, 'Email, name, password (min 8), branch_id and staff_code (max 10) are required');
}
// The phone is optional for staff, but if given it follows the same rule as everywhere else
if ($phone !== '' && !phone_ok($phone)) {
    fail(422, 'Phone number must be 10 or 11 digits');
}

$stmt = $pdo->prepare('select 1 from branch where branch_id = ? and is_active = 1 and is_delete = 0');
$stmt->execute([$branchId]);
if (!$stmt->fetchColumn()) {
    fail(422, 'Branch not found');
}

$uid = 'UID_' . strtoupper(substr(hash('sha256', $email), 0, 10));
$hash = password_hash($password, PASSWORD_BCRYPT);
$roleKey = $pdo->query("select role_key from role where role_name = 'Staff'")->fetchColumn();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('insert into user (email, password_hash, UID, is_active) values (?, ?, ?, now())');
    $stmt->execute([$email, $hash, $uid]);

    $stmt = $pdo->prepare('insert into user_profile (uid, name, phone_number, branch_id, staff_code, role_key) values (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$uid, $name, $phone !== '' ? $phone : null, $branchId, $staffCode, $roleKey]);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    if ($e->getCode() === '23000') {
        fail(409, 'Email or staff code already used');
    }
    fail(500, 'Could not create staff');
}

echo json_encode(['message' => 'Staff created', 'uid' => $uid, 'branch_id' => $branchId]);

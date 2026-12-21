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
if ($uid === '') {
    fail(422, 'uid is required');
}

$stmt = $pdo->prepare("update user u
                       join user_profile p on p.uid = u.UID
                       join role r on r.role_key = p.role_key
                       set u.is_delete = now()
                       where u.UID = ? and r.role_name = 'Staff' and u.is_delete is null");
$stmt->execute([$uid]);

if ($stmt->rowCount() === 0) {
    fail(404, 'Staff not found');
}

echo json_encode(['message' => 'Staff deleted']);
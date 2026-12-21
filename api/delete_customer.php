<?php
// Admin deletes a customer.
//   {"uid": "...", "permanent": false}  soft delete: set is_delete = now(), login.php then refuses them
//   {"uid": "...", "permanent": true}   remove an already deleted customer and their rows for good (cannot be undone)
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}

$uid = trim((string) ($input['uid'] ?? ''));
$permanent = ($input['permanent'] ?? false) === true;
if ($uid === '') {
    fail(422, 'uid is required');
}

// Only customers can be deleted here, never staff or admins
$stmt = $pdo->prepare("select u.is_delete
                       from user u
                       join user_profile p on p.uid = u.UID
                       join role r on r.role_key = p.role_key
                       where u.UID = ? and r.role_name = 'Customer'");
$stmt->execute([$uid]);
$customer = $stmt->fetch();
if (!$customer) {
    fail(404, 'Customer not found');
}

if (!$permanent) {
    if ($customer['is_delete'] !== null) {
        fail(409, 'Customer is already deleted');
    }
    $pdo->prepare('update user set is_delete = now() where UID = ?')->execute([$uid]);
    echo json_encode(['message' => 'Customer deleted']);
    exit;
}

// Permanent delete only for a customer who was deleted normally first,
// so one misclick on an active customer cannot erase them for good
if ($customer['is_delete'] === null) {
    fail(409, 'Delete the customer normally first, then delete permanently');
}

// Every foreign key to user is RESTRICT, so child rows go first.
// One transaction: either everything is removed or nothing is.
try {
    $pdo->beginTransaction();
    $pdo->prepare('delete from subscribe where UID = ?')->execute([$uid]);
    $pdo->prepare('delete from user_profile where uid = ?')->execute([$uid]);
    $pdo->prepare('delete from user where UID = ?')->execute([$uid]);
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    // A table we did not clear (e.g. history) still points at this user
    fail(409, 'Customer still has linked records and cannot be removed');
}

echo json_encode(['message' => 'Customer permanently deleted']);

<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
require_role($pdo);   // any logged-in user

$stmt = $pdo->prepare('select p.name, p.phone_number, u.email, b.branch_name, t.tier_name, bn.discount_percent
                       from user_profile p
                       join user u on u.UID = p.uid
                       left join branch b on b.branch_id = p.branch_id
                       left join tier t on t.tier_id = p.tier_id
                       left join benefit bn on bn.tier_id = p.tier_id
                       where p.uid = ?');
$stmt->execute([$_SESSION['uid']]);
$me = $stmt->fetch() ?: ['name' => '', 'phone_number' => null, 'email' => '', 'branch_name' => null, 'tier_name' => null, 'discount_percent' => null];

echo json_encode([
    'name' => $me['name'],
    'role' => $_SESSION['role'],
    'branch' => $me['branch_name'],
    'email' => $me['email'],
    'phone' => $me['phone_number'],
    'tier' => $me['tier_name'],
    'discount_percent' => $me['discount_percent'] !== null ? (float) $me['discount_percent'] : null,
]);
<?php
// All customers, including soft-deleted ones (is_delete is set), so the admin
// can see them and choose to delete them permanently.
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$sql = "select p.uid, p.name, u.email, p.phone_number, t.tier_name, u.is_active, u.is_delete
        from user_profile p
        join user u on u.UID = p.uid
        join role r on r.role_key = p.role_key
        left join tier t on t.tier_id = p.tier_id
        where r.role_name = 'Customer'
        order by u.is_delete is not null, p.name";

echo json_encode(['customers' => $pdo->query($sql)->fetchAll()], JSON_PRETTY_PRINT);

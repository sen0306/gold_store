<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$sql = "select p.uid, p.name, u.email, p.phone_number, p.branch_id, b.branch_name, p.staff_code
        from user_profile p
        join user u on u.UID = p.uid
        join role r on r.role_key = p.role_key
        left join branch b on b.branch_id = p.branch_id
        where r.role_name = 'Staff' and u.is_delete is null
        order by p.name";
$staff = $pdo->query($sql)->fetchAll();

$branches = $pdo->query('select branch_id, branch_name from branch where is_active = 1 and is_delete = 0 order by id')->fetchAll();

echo json_encode(['staff' => $staff, 'branches' => $branches], JSON_PRETTY_PRINT);
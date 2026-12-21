<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$raw = file_get_contents('php://input');
$input = $raw === '' ? [] : json_decode($raw, true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}

$branch = trim((string) ($input['branch'] ?? ''));

$sql = 'select h.published_at, b.branch_name, pu.purity_name, h.markup_percent, h.buy_rate, h.sell_rate, p.name as published_by
        from history h
        join branch b on b.branch_id = h.branch_id
        join purity pu on pu.purity_id = h.purity_id
        left join user_profile p on p.uid = h.UID';
$params = [];

if ($branch !== '') {
    $sql .= ' where h.branch_id = ?';
    $params[] = $branch;
}

$sql .= ' order by h.published_at desc, h.history_id desc limit 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll();

$branches = $pdo->query('select branch_id, branch_name from branch where is_active = 1 and is_delete = 0 order by id')->fetchAll();

echo json_encode(['history' => $history, 'branches' => $branches], JSON_PRETTY_PRINT);
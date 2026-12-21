<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/pricing.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$purities = $pdo->query('select purity_id, purity_name, karat, purity_percent, is_active from purity order by karat desc')->fetchAll();

echo json_encode(['purities' => $purities, 'max' => MAX_PURITIES], JSON_PRETTY_PRINT);

<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/pricing.php';
require __DIR__ . '/../config/products.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}
$id = filter_var($input['purity_id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false) {
    fail(422, 'purity_id is required');
}
[$name, $karat, $percent] = read_purity($input);

$stmt = $pdo->prepare('select 1 from purity where purity_id = ?');
$stmt->execute([$id]);
if (!$stmt->fetchColumn()) {
    fail(404, 'Purity not found');
}

$stmt = $pdo->prepare('select 1 from purity where purity_name = ? and purity_id <> ?');
$stmt->execute([$name, $id]);
if ($stmt->fetchColumn()) {
    fail(409, 'Purity name already used');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('update purity set purity_name = ?, karat = ?, purity_percent = ? where purity_id = ?');
    $stmt->execute([$name, $karat, $percent, $id]);

    // Each SKU ends with the purity name (SKU-COIN-1G-999), so rebuild this purity's SKUs.
    // Same transaction: the new name and the new SKUs are saved together or not at all.
    $products = $pdo->prepare('select product_code, product_type, weight from product where purity_id = ?');
    $products->execute([$id]);
    $setSku = $pdo->prepare('update product set product_sku = ? where product_code = ?');
    foreach ($products->fetchAll() as $p) {
        $setSku->execute([product_sku($p['product_type'], (float) $p['weight'], $name), $p['product_code']]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    if ($e->getCode() === '23000') {
        fail(409, 'Purity name already used, or a product already has one of the new SKUs');
    }
    fail(500, 'Could not update purity');
}

echo json_encode(['message' => 'Purity updated']);

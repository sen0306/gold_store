<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/products.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}
$code = filter_var($input['product_code'] ?? null, FILTER_VALIDATE_INT);
if ($code === false) {
    fail(422, 'product_code is required');
}
[$type, $name, $weight, $purityId, $sku] = read_product($pdo, $input);

$stmt = $pdo->prepare('select 1 from product where product_code = ?');
$stmt->execute([$code]);
if (!$stmt->fetchColumn()) {
    fail(404, 'Product not found');
}

try {
    // The SKU is rebuilt too, so it always matches the type, weight and purity
    $stmt = $pdo->prepare('update product set product_type = ?, product_name = ?, weight = ?, purity_id = ?, product_sku = ? where product_code = ?');
    $stmt->execute([$type, $name, $weight, $purityId, $sku, $code]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        fail(409, 'Another product already has this type, weight and purity');
    }
    fail(500, 'Could not update product');
}

echo json_encode(['message' => 'Product updated', 'sku' => $sku]);

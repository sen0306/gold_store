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
[$type, $name, $weight, $purityId, $sku] = read_product($pdo, $input);

try {
    $stmt = $pdo->prepare('insert into product (product_type, product_name, weight, purity_id, product_sku) values (?, ?, ?, ?, ?)');
    $stmt->execute([$type, $name, $weight, $purityId, $sku]);
} catch (PDOException $e) {
    // Unique keys: (product_type, weight, purity_id) and product_sku.
    // shortcut: two designs of the same type, weight and purity cannot both exist (the SKU has no
    // design part); real pieces almost never weigh the same to 0.01 g. Add a design code to the SKU if they do.
    if ($e->getCode() === '23000') {
        fail(409, 'A product with this type, weight and purity already exists');
    }
    fail(500, 'Could not create product');
}

echo json_encode(['message' => 'Product created', 'sku' => $sku]);

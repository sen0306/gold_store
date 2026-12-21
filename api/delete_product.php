<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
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

// Hard delete: no other table points at product (carts live in the browser's localStorage)
$stmt = $pdo->prepare('delete from product where product_code = ?');
$stmt->execute([$code]);

if ($stmt->rowCount() === 0) {
    fail(404, 'Product not found');
}

echo json_encode(['message' => 'Product deleted']);

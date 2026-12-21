<?php
// Switches a purity on or off. Purities are never deleted: products, prices and history point at them.
// Off = left out of the calculator, publish, shop and TV. Manage Products and History still show it.
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/pricing.php';   // MAX_PURITIES
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}
$id = filter_var($input['purity_id'] ?? null, FILTER_VALIDATE_INT);
$on = $input['is_active'] ?? null;
if ($id === false || !is_bool($on)) {
    fail(422, 'purity_id and is_active (true or false) are required');
}

try {
    $pdo->beginTransaction();

    // Locks every purity row (same lock as create_purity.php), so two admins cannot both switch on the 9th
    $states = $pdo->query('select purity_id, is_active from purity for update')->fetchAll(PDO::FETCH_KEY_PAIR);
    if (!isset($states[$id])) {
        $pdo->rollBack();
        fail(404, 'Purity not found');
    }
    if ($on && !$states[$id] && array_sum($states) >= MAX_PURITIES) {
        $pdo->rollBack();
        fail(409, 'At most ' . MAX_PURITIES . ' purities can be on. Switch one off first.');
    }

    $stmt = $pdo->prepare('update purity set is_active = ? where purity_id = ?');
    $stmt->execute([(int) $on, $id]);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    fail(500, 'Could not switch the purity');
}

echo json_encode(['message' => $on ? 'Purity switched on' : 'Purity switched off']);

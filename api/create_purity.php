<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/pricing.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}
[$name, $karat, $percent] = read_purity($input);

try {
    $pdo->beginTransaction();

    // "for update" locks the rows, so two admins saving at once cannot both slip past the limit.
    // Only switched-on purities count: there is no delete, so counting all of them would block new ones forever.
    $count = (int) $pdo->query('select count(*) from purity where is_active = 1 for update')->fetchColumn();
    if ($count >= MAX_PURITIES) {
        $pdo->rollBack();
        fail(409, 'At most ' . MAX_PURITIES . ' purities can be on. Switch one off first.');
    }

    $stmt = $pdo->prepare('select 1 from purity where purity_name = ?');
    $stmt->execute([$name]);
    if ($stmt->fetchColumn()) {
        $pdo->rollBack();
        fail(409, 'Purity name already used');
    }

    $stmt = $pdo->prepare('insert into purity (purity_name, karat, purity_percent) values (?, ?, ?)');
    $stmt->execute([$name, $karat, $percent]);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    fail(500, 'Could not create purity');
}

echo json_encode(['message' => 'Purity created']);

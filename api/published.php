<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/pricing.php';
require __DIR__ . '/../config/products.php';  // PRODUCT_TYPES, product_order_sql()
header('Content-Type: application/json');
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail(405, 'Method not allowed');
}
// Guests may read prices too (the shop is public); they get no tier discount.
// For a logged-in user, role, branch and tier are read again (a deleted user becomes a guest).
refresh_session($pdo);
$role = $_SESSION['role'] ?? null;

// Staff: own branch only. Everyone else: branch from the JSON body, default HQ.
if ($role === 'Staff') {
    $code = $_SESSION['branch_id'];
} else {
    $raw = file_get_contents('php://input');
    $input = $raw === '' ? [] : json_decode($raw, true);
    if (!is_array($input)) {
        fail(400, 'Invalid JSON');
    }
    $code = trim((string) ($input['branch'] ?? ''));
    if ($code === '') {
        $code = $pdo->query("select b.branch_id from branch b join branch_type t on t.type_id = b.type_id where t.type_name = 'HQ' limit 1")->fetchColumn();
    }
}

$stmt = $pdo->prepare('select branch_id, branch_name from branch where branch_id = ? and is_active = 1 and is_delete = 0');
$stmt->execute([$code]);
$branch = $stmt->fetch();
if (!$branch) {
    fail(404, 'Branch not found');
}

// Only prices published in the last VALID_HOURS hours, the same rule as the TV screens (subscribe.php)
$stmt = $pdo->prepare('select pu.purity_name, pu.karat, p.buy_rate, p.sell_rate, p.published_at
                       from publish p
                       join purity pu on pu.purity_id = p.purity_id
                       where p.branch_id = ? and pu.is_active = 1 and p.published_at > now() - interval ' . VALID_HOURS . ' hour
                       order by pu.karat desc');
$stmt->execute([$code]);
$rows = $stmt->fetchAll();
if (!$rows) {
    fail(404, 'No current prices for this branch');
}

// Tier discount: customers only, on the sell rate only
$discount = 0.0;
if ($role === 'Customer' && $_SESSION['tier_id'] !== null) {
    $stmt = $pdo->prepare('select discount_percent from benefit where tier_id = ?');
    $stmt->execute([$_SESSION['tier_id']]);
    $discount = (float) ($stmt->fetchColumn() ?: 0);
}

$rates = [];
$latest = '';
foreach ($rows as $r) {
    $rates[] = [
        'purity' => $r['purity_name'],
        'karat' => (int) $r['karat'],
        'buy_rate' => (float) $r['buy_rate'],
        // never below the buy rate (see member_rate in config/pricing.php)
        'sell_rate' => member_rate((float) $r['sell_rate'], (float) $r['buy_rate'], $discount),
    ];
    if ($r['published_at'] > $latest) {
        $latest = $r['published_at'];
    }
}

// Products priced at the published sell rate (after any tier discount) times weight
$sellByPurity = array_column($rates, 'sell_rate', 'purity');
$products = [];
foreach ($pdo->query('select p.product_code, p.product_type, p.product_name, p.weight, p.product_sku, pu.purity_name, pu.karat
                      from product p join purity pu on pu.purity_id = p.purity_id
                      order by ' . product_order_sql($pdo)) as $p) {
    if (!isset($sellByPurity[$p['purity_name']])) {
        continue; // purity switched off, or nothing published for it: no price
    }
    $products[] = [
        'code' => (int) $p['product_code'],
        'type' => $p['product_type'],
        'type_name' => PRODUCT_TYPES[$p['product_type']] ?? $p['product_type'],
        'name' => $p['product_name'],
        'weight_g' => (float) $p['weight'],
        'purity' => $p['purity_name'],
        'karat' => (int) $p['karat'],
        'sku' => $p['product_sku'],
        'price' => round($sellByPurity[$p['purity_name']] * (float) $p['weight'], 2),
    ];
}

echo json_encode([
    'branch' => $branch['branch_name'],
    'published_at' => $latest,
    'discount_percent' => $discount,
    'rates' => $rates,
    'products' => $products,
], JSON_PRETTY_PRINT);

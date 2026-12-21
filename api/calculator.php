<?php
// The rate table on the calculator page. Nothing is saved here: publish.php (Admin only) saves.
// Admin: every active branch, and may try a spot price, markups and buy discounts.
// Staff: their own branch only, read-only, from the latest saved spot and the branch's saved
// markup and buy discount. These are SUGGESTED rates: customers pay what HQ published (TV page).
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/pricing.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin', 'Staff');
$isAdmin = $_SESSION['role'] === 'Admin';

$raw = file_get_contents('php://input');
$input = $raw === '' ? [] : json_decode($raw, true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}
if (!$isAdmin) {
    $input = []; // staff only see the saved numbers, so anything they send is ignored
}

// Spot: from the request if given (the admin trying a new number), otherwise the latest saved one
if (isset($input['spot_price'])) {
    $spot = $input['spot_price'];
    if (!is_numeric($spot) || $spot <= 0 || $spot >= 100000000) {
        fail(422, 'Spot price must be positive number');
    }
    $spot = (float) $spot;
    $source = 'request';
} else {
    $latest = $pdo->query('select spot_price from spot_price order by id desc limit 1')->fetchColumn();
    if ($latest === false) {
        fail(404, $isAdmin ? 'No spot price yet. Type one and click Recalculate.' : 'No rates yet: the admin has not entered a spot price.');
    }
    $spot = (float) $latest;
    $source = 'latest saved';
}

// Staff: own branch only (refresh_session() in require_role keeps branch_id up to date). Admin: every active branch.
$sql = 'select branch_id, branch_name, markup_percent, buy_discount_percent from branch where is_active = 1 and is_delete = 0';
if ($isAdmin) {
    $branches = $pdo->query($sql . ' order by id')->fetchAll();
} else {
    $stmt = $pdo->prepare($sql . ' and branch_id = ?');
    $stmt->execute([$_SESSION['branch_id']]);
    $branches = $stmt->fetchAll();
}
$purities = $pdo->query('select purity_name, karat, purity_percent from purity where is_active = 1 order by karat desc')->fetchAll();

// A markup and a buy discount per branch to try in this calculation (nothing is saved here)
$try = ['markups' => [], 'discounts' => []];
foreach (['markups' => 'Markup', 'discounts' => 'Buy discount'] as $key => $label) {
    if (!isset($input[$key])) {
        continue;
    }
    if (!is_array($input[$key])) {
        fail(422, "$key must be an object");
    }
    foreach ($input[$key] as $branchId => $m) {
        if (!is_numeric($m) || $m < 0 || $m > 100) {
            fail(422, "$label must be between 0 and 100");
        }
        $try[$key][(string) $branchId] = round((float) $m, 2);
    }
}

$locations = [];
foreach ($branches as $b) {
    $markup = $try['markups'][$b['branch_id']] ?? round((float) $b['markup_percent'], 2);
    $discount = $try['discounts'][$b['branch_id']] ?? round((float) $b['buy_discount_percent'], 2);
    $rates = [];
    foreach ($purities as $p) {
        $rates[] = [
            'purity' => $p['purity_name'],
            'buy_rate' => buy_rate($spot, (float) $p['purity_percent'], $discount),
            'sell_rate' => sell_rate($spot, (float) $p['purity_percent'], $markup),
        ];
    }
    $locations[] = [
        'branch_id' => $b['branch_id'],
        'branch' => $b['branch_name'],
        'markup_percent' => $markup,
        'buy_discount_percent' => $discount,
        'rates' => $rates,
    ];
}

echo json_encode([
    'spot_price' => $spot,
    'spot_source' => $source,
    'locations' => $locations,
], JSON_PRETTY_PRINT);

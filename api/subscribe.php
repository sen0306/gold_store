<?php
// A branch subscribes to the prices HQ published for it.
// Published prices are valid for 24 hours. After that the branch sees "Pending HQ update".
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/pricing.php';   // VALID_HOURS
header('Content-Type: application/json');
require_role($pdo, 'Admin', 'Staff');

// Staff: own branch only. Admin: branch from the JSON body, default HQ.
if ($_SESSION['role'] === 'Staff') {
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

// The time from MySQL, so PHP and MySQL time zones cannot disagree
$now = $pdo->query('select now()')->fetchColumn();

// 1. Published prices for this branch that are still valid (less than 24 hours old)
$stmt = $pdo->prepare('select publish_id, purity_id, buy_rate, sell_rate, published_at
                       from publish
                       where branch_id = ? and published_at > ? - interval ' . VALID_HOURS . ' hour');
$stmt->execute([$code, $now]);
$valid = $stmt->fetchAll();

// 2. Save them as a new subscription, but only if the branch does not have them yet
if ($valid) {
    // Lock this branch's row first: two screens refreshing at the same moment then take
    // turns, and the second one sees the first one's rows instead of saving them twice
    $pdo->beginTransaction();
    $pdo->prepare('select 1 from branch where branch_id = ? for update')->execute([$code]);

    $have = $pdo->prepare('select 1 from subscribe where branch_id = ? and publish_id = ? and published_at = ? limit 1');
    $isNew = false;
    foreach ($valid as $v) {
        $have->execute([$code, $v['publish_id'], $v['published_at']]);
        if (!$have->fetchColumn()) {
            $isNew = true;
            break;
        }
    }

    if ($isNew) {
        $insert = $pdo->prepare('insert into subscribe (branch_id, purity_id, publish_id, buy_rate, sell_rate, published_at, subscribed_at, UID)
                                 values (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($valid as $v) {
            $insert->execute([$code, $v['purity_id'], $v['publish_id'], $v['buy_rate'], $v['sell_rate'], $v['published_at'], $now, $_SESSION['uid']]);
        }
    }
    $pdo->commit();
}

// 3. The branch's prices: the latest subscription, if it is still within 24 hours
$stmt = $pdo->prepare('select pu.purity_name, s.buy_rate, s.sell_rate, s.published_at, s.subscribed_at
                       from subscribe s
                       join purity pu on pu.purity_id = s.purity_id
                       where s.branch_id = ?
                         and pu.is_active = 1
                         and s.subscribed_at = (select max(subscribed_at) from subscribe where branch_id = ?)
                         and s.published_at > ? - interval ' . VALID_HOURS . ' hour
                       order by pu.karat desc');
$stmt->execute([$code, $code, $now]);
$rows = $stmt->fetchAll();

if (!$rows) {
    echo json_encode([
        'branch' => $branch['branch_name'],
        'status' => 'pending',
        'message' => 'Pending HQ update',
        'rates' => [],
    ], JSON_PRETTY_PRINT);
    exit;
}

// The prices run out 24 hours after the oldest one was published
$oldest = min(array_column($rows, 'published_at'));
$expires = date('Y-m-d H:i:s', strtotime($oldest) + VALID_HOURS * 3600);

$rates = [];
foreach ($rows as $r) {
    $rates[] = [
        'purity' => $r['purity_name'],
        'buy_rate' => (float) $r['buy_rate'],
        'sell_rate' => (float) $r['sell_rate'],
    ];
}

echo json_encode([
    'branch' => $branch['branch_name'],
    'status' => 'live',
    'published_at' => max(array_column($rows, 'published_at')),
    'subscribed_at' => $rows[0]['subscribed_at'],
    'expires_at' => $expires,
    'rates' => $rates,
], JSON_PRETTY_PRINT);

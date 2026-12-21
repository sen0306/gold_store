<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
require_role($pdo, 'Admin');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    fail(400, 'Invalid JSON');
}

// Optional: save the spot used, so every published price has a record
$spot = $input['spot_price'] ?? null;
if ($spot !== null && (!is_numeric($spot) || $spot <= 0 || $spot >= 100000000)) {
    fail(422, 'spot_price must be a positive number');
}

$branches = array_column($pdo->query('select branch_id from branch where is_active = 1 and is_delete = 0')->fetchAll(), 'branch_id');
$purityIds = [];
foreach ($pdo->query('select purity_id, purity_name from purity where is_active = 1') as $row) {
    $purityIds[(string) $row['purity_name']] = (int) $row['purity_id'];
}

// Check everything before saving anything
$locations = $input['locations'] ?? null;
if (!is_array($locations)) {
    fail(422, 'locations is required');
}

$rows = [];
$markups = [];
foreach ($locations as $loc) {
    if (!is_array($loc)) {
        fail(422, 'Invalid location');
    }
    $branchId = (string) ($loc['branch_id'] ?? '');
    if (!in_array($branchId, $branches, true)) {
        fail(422, "Unknown branch: $branchId");
    }

    $markup = $loc['markup_percent'] ?? null;
    if (!is_numeric($markup) || $markup < 0 || $markup > 100) {
        fail(422, "Markup must be between 0 and 100 ($branchId)");
    }
    $markup = round((float) $markup, 2);

    $discount = $loc['buy_discount_percent'] ?? null;
    if (!is_numeric($discount) || $discount < 0 || $discount > 100) {
        fail(422, "Buy discount must be between 0 and 100 ($branchId)");
    }
    $markups[$branchId] = [$markup, round((float) $discount, 2)];

    $rates = $loc['rates'] ?? [];
    if (!is_array($rates)) {
        fail(422, "Invalid rates for $branchId");
    }
    foreach ($rates as $r) {
        $purity = (string) ($r['purity'] ?? '');
        $buy = $r['buy_rate'] ?? null;
        $sell = $r['sell_rate'] ?? null;
        if (!isset($purityIds[$purity])) {
            fail(422, "Unknown or switched-off purity: $purity");
        }
        if (!is_numeric($buy) || !is_numeric($sell) || $buy <= 0 || $sell >= 100000000) {
            fail(422, "Invalid rates for $branchId $purity");
        }
        if ($buy >= $sell) {
            fail(422, "Buy rate must be lower than sell rate ($branchId $purity)");
        }
        $rows[] = [$branchId, $purityIds[$purity], round((float) $buy, 2), round((float) $sell, 2), $markup];
    }
}
if (count($rows) === 0) {
    fail(422, 'Nothing to publish');
}

try {
    $pdo->beginTransaction();

    if ($spot !== null) {
        $stmt = $pdo->prepare('insert into spot_price (spot_price, created_by) values (?, ?)');
        $stmt->execute([round((float) $spot, 2), $_SESSION['uid']]);
    }

    // Save the markup and buy discount of every branch that is being published
    $saveMarkup = $pdo->prepare('update branch set markup_percent = ?, buy_discount_percent = ? where branch_id = ?');
    foreach ($markups as $branchId => [$markup, $discount]) {
        $saveMarkup->execute([$markup, $discount, (string) $branchId]);
    }

    $find = $pdo->prepare('select publish_id, published_at, UID, buy_rate, sell_rate, markup_percent from publish where branch_id = ? and purity_id = ? for update');
    $archive = $pdo->prepare('insert into history (publish_id, UID, buy_rate, sell_rate, markup_percent, branch_id, published_at, purity_id) values (?, ?, ?, ?, ?, ?, ?, ?)');
    $update = $pdo->prepare('update publish set UID = ?, buy_rate = ?, sell_rate = ?, markup_percent = ?, published_at = now() where publish_id = ?');
    $refresh = $pdo->prepare('update publish set UID = ?, published_at = now() where publish_id = ?');
    $insert = $pdo->prepare('insert into publish (UID, buy_rate, sell_rate, markup_percent, branch_id, purity_id) values (?, ?, ?, ?, ?, ?)');

    $changed = 0;
    foreach ($rows as [$branchId, $purityId, $buy, $sell, $markup]) {
        $find->execute([$branchId, $purityId]);
        $old = $find->fetch();

        if ($old) {
            if ((float) $old['buy_rate'] === $buy && (float) $old['sell_rate'] === $sell && (float) $old['markup_percent'] === $markup) {
                // Same rates and markup: no history row, but restart the 24-hour validity
                $refresh->execute([$_SESSION['uid'], $old['publish_id']]);
                continue;
            }
            $archive->execute([$old['publish_id'], $old['UID'], $old['buy_rate'], $old['sell_rate'], $old['markup_percent'], $branchId, $old['published_at'], $purityId]);
            $update->execute([$_SESSION['uid'], $buy, $sell, $markup, $old['publish_id']]);
        } else {
            $insert->execute([$_SESSION['uid'], $buy, $sell, $markup, $branchId, $purityId]);
        }
        $changed++;
    }

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    fail(500, 'Publish failed');
}

echo json_encode(['message' => 'Published', 'rows_sent' => count($rows), 'rows_changed' => $changed]);
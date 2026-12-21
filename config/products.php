<?php
// Shared by create_product.php, update_product.php, product_list.php, published.php and
// update_purity.php (which rebuilds SKUs when a purity is renamed). Needs fail() from auth.php.
// Tested by tests/pricing_test.php.

// Every product type: key saved in product.product_type => name shown on the pages.
// The shop lists products in this order (jewellery first, then coins and bars).
// The admin dropdown and the shop filters are built from this list, so a new type only needs
// a line here (shop.js draws a picture per type; a type it does not know gets the coin picture).
const PRODUCT_TYPES = [
    'necklace' => 'Necklace',
    'pendant' => 'Pendant',
    'bracelet' => 'Bracelet',
    'bangle' => 'Bangle',
    'ring' => 'Ring',
    'earrings' => 'Earrings',
    'anklet' => 'Anklet',
    'coin' => 'Gold Coin',
    'bar' => 'Gold Bar',
];

// Checks the fields sent by the Manage Products page.
// Returns [type, name, weight, purity_id, sku] or stops with a 422.
function read_product(PDO $pdo, array $input): array {
    $type = (string) ($input['product_type'] ?? '');
    $name = trim((string) ($input['product_name'] ?? ''));
    $weight = filter_var($input['weight'] ?? null, FILTER_VALIDATE_FLOAT);
    $purityId = filter_var($input['purity_id'] ?? null, FILTER_VALIDATE_INT);

    if (!array_key_exists($type, PRODUCT_TYPES)) {
        fail(422, 'Unknown product type');
    }
    // The design name the shop shows, e.g. "Rope Chain" (column is varchar(60))
    if ($name === '' || mb_strlen($name) > 60) {
        fail(422, 'Name is required (max 60 characters)');
    }
    // At least 0.01: anything smaller is rounded to 0 g below, and a 0 g product costs RM0
    if ($weight === false || $weight < 0.01 || $weight > 99999999) {
        fail(422, 'Weight must be a number of grams, at least 0.01');
    }
    $weight = round($weight, 2); // the column is decimal(10,2)

    $stmt = $pdo->prepare('select purity_name from purity where purity_id = ?');
    $stmt->execute([$purityId === false ? 0 : $purityId]);
    $purityName = $stmt->fetchColumn();
    if ($purityName === false) {
        fail(422, 'Purity not found');
    }

    return [$type, $name, $weight, $purityId, product_sku($type, $weight, $purityName)];
}

// Same pattern as seed.sql: SKU-COIN-1G-999, SKU-BAR-1KG-999, SKU-RING-3.12G-916
function product_sku(string $type, float $weight, string $purityName): string {
    $label = $weight >= 1000 ? ($weight / 1000) . 'KG' : $weight . 'G';
    return 'SKU-' . strtoupper($type) . '-' . $label . '-' . $purityName;
}

// ORDER BY for queries that alias product as p and purity as pu:
// type in PRODUCT_TYPES order, then highest purity first, then lightest first
function product_order_sql(PDO $pdo): string {
    $types = implode(', ', array_map([$pdo, 'quote'], array_keys(PRODUCT_TYPES)));
    return "field(p.product_type, $types), pu.karat desc, p.weight";
}

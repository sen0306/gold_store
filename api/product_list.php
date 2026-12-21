<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/pricing.php';   // VALID_HOURS
require __DIR__ . '/../config/products.php';  // PRODUCT_TYPES, product_order_sql()
header('Content-Type: application/json');
require_role($pdo, 'Admin');

// The shop (published.php) only shows products whose purity is switched on (purity_on)
// and has an HQ rate published in the last VALID_HOURS hours (in_shop)
$sql = "select p.product_code, p.product_type, p.product_name, p.weight, p.product_sku, p.purity_id, pu.purity_name,
               pu.is_active as purity_on,
               exists(select 1 from publish x
                      join branch b on b.branch_id = x.branch_id
                      join branch_type t on t.type_id = b.type_id
                      where t.type_name = 'HQ' and x.purity_id = p.purity_id
                        and x.published_at > now() - interval " . VALID_HOURS . " hour) as in_shop
        from product p
        join purity pu on pu.purity_id = p.purity_id
        order by " . product_order_sql($pdo);
$products = $pdo->query($sql)->fetchAll();

// Off purities too: a product of an off purity can still be edited
$purities = $pdo->query('select purity_id, purity_name, karat, is_active from purity order by karat desc')->fetchAll();

// types: fills the Type dropdown and names each row's type
echo json_encode(['products' => $products, 'purities' => $purities, 'types' => PRODUCT_TYPES], JSON_PRETTY_PRINT);

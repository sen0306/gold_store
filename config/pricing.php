<?php
// Rates per gram. Both percents come from the branch (buy_discount_percent, markup_percent).

function buy_rate(float $spot, float $purityPercent, float $discountPercent): float {
    return round($spot * $purityPercent / 100 * (1 - $discountPercent / 100), 2);
}

function sell_rate(float $spot, float $purityPercent, float $markupPercent): float {
    return round($spot * $purityPercent / 100 * (1 + $markupPercent / 100), 2);
}

// A member's price per gram: the tier discount comes off the sell rate, but never below
// the buy rate, or a member could buy from us and sell straight back at a profit.
function member_rate(float $sellRate, float $buyRate, float $discountPercent): float {
    return max(round($sellRate * (1 - $discountPercent / 100), 2), $buyRate);
}

// A published price is valid for this many hours (TV screens and the shop)
const VALID_HOURS = 24;

const MAX_PURITIES = 8;

// Checks the purity fields sent by the admin page. Returns [name, karat, percent] or stops with a 422.
// The percent is never sent: it is worked out from the karat, the same way the seed data was (22K = 91.67%).
function read_purity(array $input): array {
    $name = trim((string) ($input['purity_name'] ?? ''));
    $karat = filter_var($input['karat'] ?? null, FILTER_VALIDATE_INT);

    if ($name === '' || strlen($name) > 10) {
        fail(422, 'Purity name is required (max 10 characters)');
    }
    if ($karat === false || $karat < 1 || $karat > 24) {
        fail(422, 'Karat must be a whole number from 1 to 24');
    }

    return [$name, $karat, round($karat / 24 * 100, 2)];
}

<?php
// ============================================================
//  config/Prices.php
//  Loads plan prices from the database so admin changes
//  immediately reflect on pricing.php and register.php.
//  Falls back to hardcoded defaults if table is empty.
// ============================================================

function getPrices($db): array {
    $defaults = [
        'starter'    => ['monthly'=>1499,  'halfyearly'=>7999,  'yearly'=>14999],
        'pro'        => ['monthly'=>3999,  'halfyearly'=>21999, 'yearly'=>39999],
        'enterprise' => ['monthly'=>7999,  'halfyearly'=>43999, 'yearly'=>79999],
    ];

    $result = $db->query("SELECT plan, billing_cycle, price FROM plan_prices");
    if (!$result || $result->num_rows === 0) return $defaults;

    $prices = $defaults;
    while ($row = $result->fetch_assoc()) {
        $prices[$row['plan']][$row['billing_cycle']] = (float)$row['price'];
    }
    return $prices;
}
?>

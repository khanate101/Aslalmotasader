<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/helpers.php';

function expect_true(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$percent = trip_pricing([
    'price' => 200,
    'discount_type' => 'percent',
    'discount_value' => 20,
]);
expect_true($percent['discount_active'] === true, 'A valid percentage discount should be active.');
expect_true($percent['final_price'] === 160.0, 'Percentage discount final price is incorrect.');
expect_true($percent['discount_amount'] === 40.0, 'Percentage discount amount is incorrect.');

$fixed = trip_pricing([
    'price' => 100,
    'discount_type' => 'fixed',
    'discount_value' => 15,
]);
expect_true($fixed['discount_active'] === true, 'A valid fixed discount should be active.');
expect_true($fixed['final_price'] === 85.0, 'Fixed discount final price is incorrect.');

$expired = trip_pricing([
    'price' => 100,
    'discount_type' => 'percent',
    'discount_value' => 10,
    'discount_end_at' => date('Y-m-d H:i:s', time() - 3600),
]);
expect_true($expired['discount_active'] === false, 'An expired discount must not be active.');
expect_true($expired['final_price'] === 100.0, 'An expired discount must preserve the original price.');

$invalid = trip_pricing([
    'price' => 100,
    'discount_type' => 'percent',
    'discount_value' => 101,
]);
expect_true($invalid['discount_active'] === false, 'A percentage above 100 must be rejected.');

echo "Pricing smoke tests passed.\n";

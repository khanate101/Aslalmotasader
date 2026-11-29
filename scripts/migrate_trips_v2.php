<?php
declare(strict_types=1);

/**
 * Safe, additive migration for trip classification, images and optional discounts.
 * Run from the project root: php scripts/migrate_trips_v2.php
 * Existing trip and booking rows are preserved.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$pdo = Database::connection();
$columns = [
    'image_path' => "ALTER TABLE trips ADD COLUMN image_path VARCHAR(255) NULL AFTER vehicle_description",
    'trip_class' => "ALTER TABLE trips ADD COLUMN trip_class ENUM('regular','vip') NOT NULL DEFAULT 'regular' AFTER image_path",
    'discount_type' => "ALTER TABLE trips ADD COLUMN discount_type ENUM('percent','fixed') NULL AFTER price",
    'discount_value' => "ALTER TABLE trips ADD COLUMN discount_value DECIMAL(12,2) NULL AFTER discount_type",
    'discount_start_at' => "ALTER TABLE trips ADD COLUMN discount_start_at DATETIME NULL AFTER discount_value",
    'discount_end_at' => "ALTER TABLE trips ADD COLUMN discount_end_at DATETIME NULL AFTER discount_start_at",
];

$existing = $pdo->prepare(
    'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
);
$existing->execute(['trips']);
$known = array_fill_keys($existing->fetchAll(PDO::FETCH_COLUMN), true);

foreach ($columns as $name => $sql) {
    if (isset($known[$name])) {
        echo "SKIP {$name}: already exists\n";
        continue;
    }
    $pdo->exec($sql);
    echo "ADDED {$name}\n";
}

$existing->execute(['bookings']);
$bookingColumns = array_fill_keys($existing->fetchAll(PDO::FETCH_COLUMN), true);
$bookingAdditions = [
    'unit_price' => "ALTER TABLE bookings ADD COLUMN unit_price DECIMAL(12,2) NULL AFTER trip_id",
    'discount_amount' => "ALTER TABLE bookings ADD COLUMN discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER unit_price",
    'total_price' => "ALTER TABLE bookings ADD COLUMN total_price DECIMAL(12,2) NULL AFTER discount_amount",
    'currency' => "ALTER TABLE bookings ADD COLUMN currency CHAR(3) NULL AFTER total_price",
];
foreach ($bookingAdditions as $name => $sql) {
    if (isset($bookingColumns[$name])) {
        echo "SKIP bookings.{$name}: already exists\\n";
        continue;
    }
    $pdo->exec($sql);
    echo "ADDED bookings.{$name}\\n";
}

echo "Migration completed. Existing trips and bookings were not deleted or rewritten.\n";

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

echo "Migration completed. Existing trips and bookings were not deleted or rewritten.\n";

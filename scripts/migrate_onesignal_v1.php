<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line only.\n");
}

$pdo = Database::connection();
$pdo->exec("CREATE TABLE IF NOT EXISTS push_subscriptions (
    subscription_id VARCHAR(80) NOT NULL PRIMARY KEY,
    customer_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_push_customer (customer_id),
    INDEX idx_push_user (user_id),
    CONSTRAINT fk_push_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    CONSTRAINT fk_push_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

echo "OneSignal migration completed. Existing customers, users, bookings, and notifications were not modified.\n";

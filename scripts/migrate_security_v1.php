<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::connection();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS auth_login_attempts (
        bucket_key CHAR(64) NOT NULL PRIMARY KEY,
        attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        window_started_at DATETIME NOT NULL,
        locked_until DATETIME NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_auth_login_updated (updated_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

// Remove only expired throttle metadata; customer, booking and account records are untouched.
$pdo->exec("DELETE FROM auth_login_attempts WHERE updated_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");

echo "Security migration completed. Existing application data was not modified.\n";

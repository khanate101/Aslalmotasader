<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$user = Auth::requireLogin();
if (!Auth::can('bookings.manage')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Forbidden']);
    exit;
}

$input = json_decode((string)file_get_contents('php://input'), true);
$subscriptionId = is_array($input) ? trim((string)($input['subscription_id'] ?? '')) : '';
if (!preg_match('/^[A-Za-z0-9-]{20,80}$/', $subscriptionId)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Invalid subscription id']);
    exit;
}

$pdo = Database::connection();
$q = $pdo->prepare("INSERT INTO push_subscriptions(subscription_id, user_id, customer_id)
    VALUES(?, ?, NULL)
    ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), customer_id = NULL");
$q->execute([$subscriptionId, (int)$user['id']]);

echo json_encode(['ok' => true]);

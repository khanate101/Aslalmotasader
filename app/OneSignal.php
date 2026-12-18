<?php
declare(strict_types=1);

/**
 * Server-side OneSignal Web Push delivery.
 * The REST API key must remain in the server environment (.env), never in browser code.
 */
final class OneSignalPush
{
    private static function send(array $subscriptionIds, string $title, string $message, string $url = '/'): void
    {
        $appId = trim((string)(getenv('ONESIGNAL_APP_ID') ?: ''));
        $apiKey = trim((string)(getenv('ONESIGNAL_REST_API_KEY') ?: ''));
        $ids = array_values(array_unique(array_filter($subscriptionIds, static fn($id) => is_string($id) && preg_match('/^[A-Za-z0-9-]{20,80}$/', $id))));
        if ($appId === '' || $apiKey === '' || !$ids || !function_exists('curl_init')) {
            return;
        }

        $payload = [
            'app_id' => $appId,
            'include_subscription_ids' => $ids,
            'headings' => ['ar' => $title, 'en' => $title],
            'contents' => ['ar' => $message, 'en' => $message],
            'url' => self::safeUrl($url),
        ];
        $ch = curl_init('https://api.onesignal.com/notifications?c=push');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json; charset=utf-8',
                'Authorization: Key ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        $response = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false || $status < 200 || $status >= 300) {
            error_log('OneSignal push failed; HTTP ' . $status . '; ' . (curl_error($ch) ?: (string)$response));
        }
        curl_close($ch);
    }

    private static function safeUrl(string $url): string
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            $base = rtrim((string)(getenv('APP_URL') ?: 'https://aslalmotasader.wuaze.com'), '/');
            return $base . $url;
        }
        return filter_var($url, FILTER_VALIDATE_URL) && str_starts_with($url, 'https://') ? $url : rtrim((string)(getenv('APP_URL') ?: 'https://aslalmotasader.wuaze.com'), '/') . '/';
    }

    public static function notifyBookingStaff(PDO $pdo, string $title, string $message, string $url = '/admin/bookings.php'): void
    {
        $sql = "SELECT DISTINCT ps.subscription_id
                FROM push_subscriptions ps
                JOIN users u ON u.id = ps.user_id AND u.status = 'active'
                JOIN role_permissions rp ON rp.role_id = u.role_id
                JOIN permissions p ON p.id = rp.permission_id AND p.permission_key = 'bookings.manage'
                WHERE ps.user_id IS NOT NULL";
        try {
            self::send($pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN), $title, $message, $url);
        } catch (Throwable $e) {
            error_log('OneSignal staff lookup failed: ' . $e->getMessage());
        }
    }

    public static function notifyCustomer(PDO $pdo, int $customerId, string $title, string $message, string $url = '/'): void
    {
        try {
            $q = $pdo->prepare('SELECT subscription_id FROM push_subscriptions WHERE customer_id = ? AND subscription_id IS NOT NULL');
            $q->execute([$customerId]);
            self::send($q->fetchAll(PDO::FETCH_COLUMN), $title, $message, $url);
        } catch (Throwable $e) {
            error_log('OneSignal customer lookup failed: ' . $e->getMessage());
        }
    }
}

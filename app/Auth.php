<?php
declare(strict_types=1);

final class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * Revalidate the session against current account, company and branch state.
     * This prevents disabled staff or suspended companies from using stale sessions.
     */
    public static function requireLogin(): array
    {
        $sessionUser = self::user();
        $userId = (int)($sessionUser['id'] ?? 0);
        if ($userId < 1) {
            self::logout();
            redirect('/admin/login.php');
        }

        $q = Database::connection()->prepare(
            "SELECT u.id,u.name,u.username,u.role_id,u.company_id,u.branch_id,
                    r.role_key,co.status AS company_status,br.status AS branch_status
             FROM users u
             JOIN roles r ON r.id=u.role_id
             LEFT JOIN companies co ON co.id=u.company_id
             LEFT JOIN branches br ON br.id=u.branch_id
             WHERE u.id=? AND u.status='active'
             LIMIT 1"
        );
        $q->execute([$userId]);
        $current = $q->fetch();
        if (!$current) {
            self::logout();
            redirect('/admin/login.php?disabled=1');
        }

        $companyIsInactive = !empty($current['company_id'])
            && ($current['company_status'] ?? null) !== 'active';
        $branchIsInactive = !empty($current['branch_id'])
            && ($current['branch_status'] ?? null) !== 'active';

        if ($companyIsInactive || $branchIsInactive) {
            self::logout();
            redirect('/admin/login.php?disabled=1');
        }

        $_SESSION['user'] = [
            'id' => (int)$current['id'],
            'name' => $current['name'],
            'username' => $current['username'],
            'role_id' => (int)$current['role_id'],
            'company_id' => $current['company_id'] !== null ? (int)$current['company_id'] : null,
            'branch_id' => $current['branch_id'] !== null ? (int)$current['branch_id'] : null,
            'role' => $current['role_key'],
        ];

        return $_SESSION['user'];
    }

    public static function can(string $permission): bool
    {
        $u = self::user();
        if (!$u) {
            return false;
        }
        if (($u['role'] ?? '') === 'super_admin') {
            return true;
        }

        $q = Database::connection()->prepare(
            'SELECT 1 FROM role_permissions rp
             JOIN permissions p ON p.id=rp.permission_id
             WHERE rp.role_id=? AND p.permission_key=? LIMIT 1'
        );
        $q->execute([(int)$u['role_id'], $permission]);
        return (bool)$q->fetchColumn();
    }

    public static function requirePermission(string $permission): void
    {
        self::requireLogin();
        if (!self::can($permission)) {
            http_response_code(403);
            exit('ليس لديك صلاحية لتنفيذ هذا الإجراء.');
        }
    }

    /**
     * Database-backed throttling by both normalized account and source IP.
     * Requires scripts/migrate_security_v1.php before enabling production login.
     */
    public static function login(string $username, string $password): bool
    {
        $pdo = Database::connection();
        $normalizedUsername = strtolower(trim($username));
        $remoteAddress = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $accountBucket = hash('sha256', 'account:' . $normalizedUsername);
        $ipBucket = hash('sha256', 'ip:' . $remoteAddress);
        $bucketKeys = array_values(array_unique([$accountBucket, $ipBucket]));

        $pdo->beginTransaction();
        try {
            $insert = $pdo->prepare(
                'INSERT IGNORE INTO auth_login_attempts (bucket_key, attempts, window_started_at)
                 VALUES (?, 0, NOW())'
            );
            foreach ($bucketKeys as $bucketKey) {
                $insert->execute([$bucketKey]);
            }

            $placeholders = implode(',', array_fill(0, count($bucketKeys), '?'));
            $lock = $pdo->prepare(
                "SELECT bucket_key, attempts, window_started_at, locked_until,
                        (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked,
                        (window_started_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)) AS window_expired
                 FROM auth_login_attempts
                 WHERE bucket_key IN ($placeholders)
                 ORDER BY bucket_key
                 FOR UPDATE"
            );
            $lock->execute($bucketKeys);
            $buckets = $lock->fetchAll();

            foreach ($buckets as $bucket) {
                if ((int)$bucket['is_locked'] === 1) {
                    $pdo->commit();
                    return false;
                }
            }

            $q = $pdo->prepare(
                "SELECT u.id,u.name,u.username,u.password_hash,u.role_id,u.company_id,u.branch_id,r.role_key
                 FROM users u
                 JOIN roles r ON r.id=u.role_id
                 LEFT JOIN companies co ON co.id=u.company_id
                 LEFT JOIN branches br ON br.id=u.branch_id
                 WHERE u.username=? AND u.status='active'
                   AND (u.company_id IS NULL OR co.status='active')
                   AND (u.branch_id IS NULL OR br.status='active')
                 LIMIT 1"
            );
            $q->execute([trim($username)]);
            $user = $q->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                foreach ($buckets as $bucket) {
                    $windowExpired = (int)$bucket['window_expired'] === 1;
                    $attempts = ($windowExpired ? 0 : (int)$bucket['attempts']) + 1;
                    $update = $pdo->prepare(
                        'UPDATE auth_login_attempts
                         SET attempts=?,
                             window_started_at=IF(?, NOW(), window_started_at),
                             locked_until=IF(?, DATE_ADD(NOW(), INTERVAL 15 MINUTE), NULL)
                         WHERE bucket_key=?'
                    );
                    $update->execute([
                        $attempts,
                        $windowExpired ? 1 : 0,
                        $attempts >= 8 ? 1 : 0,
                        $bucket['bucket_key'],
                    ]);
                }
                $pdo->commit();
                return false;
            }

            $pdo->prepare('DELETE FROM auth_login_attempts WHERE bucket_key=?')->execute([$accountBucket]);
            $pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([$user['id']]);
            $pdo->commit();

            session_regenerate_id(true);
            unset($_SESSION['_csrf']);
            unset($user['password_hash']);
            $user['id'] = (int)$user['id'];
            $user['role_id'] = (int)$user['role_id'];
            $user['company_id'] = $user['company_id'] !== null ? (int)$user['company_id'] : null;
            $user['branch_id'] = $user['branch_id'] !== null ? (int)$user['branch_id'] : null;
            $user['role'] = $user['role_key'];
            unset($user['role_key']);
            $_SESSION['user'] = $user;
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?? '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool)($params['secure'] ?? false),
                'httponly' => (bool)($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}

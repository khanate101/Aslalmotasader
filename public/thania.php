<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$error = '';
$created = false;
$closed = false;

try {
    $pdo = Database::connection();
    $countAdmins = static function () use ($pdo): int {
        return (int)$pdo->query(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.role_key = 'super_admin'"
        )->fetchColumn();
    };

    if ($countAdmins() > 0) {
        http_response_code(410);
        $closed = true;
    } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        Security::verifyCsrf();
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $username)) {
            $error = 'اسم المستخدم يجب أن يكون من 3 إلى 100 حرف، ويقبل الحروف الإنجليزية والأرقام والنقطة والشرطة.';
        } elseif (strlen($password) < 12) {
            $error = 'كلمة المرور يجب ألا تقل عن 12 حرفاً.';
        } else {
            $lock = (int)$pdo->query("SELECT GET_LOCK('aslalmotasader_initial_admin', 10)")->fetchColumn();
            if ($lock !== 1) {
                throw new RuntimeException('تعذر بدء عملية الإنشاء. حاول مرة أخرى.');
            }
            try {
                $pdo->beginTransaction();
                if ($countAdmins() > 0) {
                    throw new RuntimeException('تم إنشاء المدير العام بالفعل.');
                }
                $roleId = $pdo->query("SELECT id FROM roles WHERE role_key = 'super_admin' LIMIT 1")->fetchColumn();
                if (!$roleId) {
                    throw new RuntimeException('دور المدير العام غير موجود. تحقق من استيراد قاعدة البيانات.');
                }
                $insert = $pdo->prepare(
                    "INSERT INTO users (role_id, name, username, password_hash, status) VALUES (?, ?, ?, ?, 'active')"
                );
                $insert->execute([
                    (int)$roleId,
                    $username,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                ]);
                $pdo->commit();
                $created = true;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            } finally {
                $pdo->query("SELECT RELEASE_LOCK('aslalmotasader_initial_admin')");
            }
        }
    }
} catch (Throwable $e) {
    $error = $config['debug'] ? $e->getMessage() : 'تعذر إنشاء الحساب. تحقق من اتصال قاعدة البيانات وجداول المستخدمين والأدوار.';
}

?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إنشاء المدير العام | أصل المتصدر</title>
<link rel="stylesheet" href="/assets/css/app.css">
<style>
body{min-height:100vh;display:grid;place-items:center;background:#f3f6f9;font-family:inherit}
.admin-setup{width:min(440px,calc(100% - 28px));background:#fff;padding:28px;border:1px solid #e2e8ef;border-radius:16px;box-shadow:0 18px 55px #10263f12}
.admin-setup h1{font-size:23px;color:#10263f;margin:22px 0 8px}
.admin-setup label{display:grid;gap:7px;margin:15px 0;font-size:14px}
.admin-setup input{width:100%;padding:12px;border:1px solid #d9e1e9;border-radius:8px;box-sizing:border-box}
.admin-setup button{width:100%;margin-top:14px}
.notice{background:#fff8e8;color:#78581b;padding:12px;border-radius:9px;font-size:13px;line-height:1.8}
.error{background:#fff0f0;color:#9b2424;padding:12px;border-radius:9px;line-height:1.8}
.success{background:#edf8f0;color:#176b39;padding:14px;border-radius:9px;line-height:1.8}
</style>
</head>
<body>
<main class="admin-setup">
<a class="brand" href="/"><span class="brand-mark">م</span><b>أصل المتصدر</b></a>
<?php if ($created): ?>
<h1>تم إنشاء المدير العام</h1>
<p class="success">تم إنشاء الحساب بنجاح ومنحه صلاحيات مدير النظام الرئيسي. أُغلقت عملية الإنشاء تلقائياً.</p>
<p class="notice">احذف الملف <b>public/thania.php</b> من الاستضافة الآن، ثم انتقل إلى تسجيل الدخول.</p>
<a class="btn btn-primary full" href="/admin/login.php">الانتقال إلى تسجيل الدخول</a>
<?php elseif ($closed): ?>
<h1>إنشاء المدير مغلق</h1>
<p class="notice">يوجد مدير عام بالفعل. لا يمكن إنشاء مدير آخر من هذه الصفحة.</p>
<a class="btn btn-primary full" href="/admin/login.php">الذهاب إلى تسجيل الدخول</a>
<?php else: ?>
<h1>إنشاء المدير العام</h1>
<p class="muted">هذه الصفحة متاحة لإنشاء أول مدير عام فقط، وتُغلق تلقائياً بعد نجاح الإنشاء.</p>
<p class="notice">تنبيه: لا تشارك رابط هذه الصفحة قبل إنشاء حسابك. بعد إنشاء المدير احذف الملف من الاستضافة.</p>
<?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<form method="post" autocomplete="off">
<input type="hidden" name="_csrf" value="<?= e(Security::csrf()) ?>">
<label>اسم المستخدم<input name="username" required minlength="3" maxlength="100" pattern="[A-Za-z0-9_.-]{3,100}" autocomplete="username"></label>
<label>كلمة المرور<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
<button class="btn btn-primary" type="submit">إنشاء المدير العام</button>
</form>
<?php endif; ?>
</main>
</body>
</html>

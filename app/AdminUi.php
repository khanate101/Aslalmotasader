<?php
declare(strict_types=1);

function admin_page_start(string $title, array $user): void
{
    global $config;
    $brandName = $config['name'] ?? 'أصل المتصدر';
    $brandLogo = $config['logo'] ?? '';

    echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
        . e($title) . ' | ' . e($brandName)
        . '</title><link rel="stylesheet" href="/assets/css/app.css?v=20261218"><style>body{background:#f5f7fa}.admin-wrap{max-width:1200px;margin:auto;padding:22px}.admin-nav{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0 22px}.admin-nav a,.admin-link{padding:9px 12px;border:1px solid #dce3eb;border-radius:8px;background:#fff;color:#18324d;font-size:13px}.panel{background:#fff;border:1px solid #e4e9ef;border-radius:12px;padding:18px;margin:16px 0;overflow:auto}.form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.form-grid label{display:grid;gap:6px;font-size:13px}.form-grid input,.form-grid select,.form-grid textarea{width:100%;padding:10px;border:1px solid #d8e0e8;border-radius:8px;background:#fff}.form-grid textarea{min-height:75px}.form-grid .wide{grid-column:1/-1}table{width:100%;border-collapse:collapse;white-space:nowrap}th,td{text-align:right;padding:10px;border-bottom:1px solid #edf0f3;font-size:13px}th{color:#66778a}.inline{display:inline-flex;gap:6px;align-items:center}.inline select{padding:6px;border:1px solid #d8e0e8;border-radius:6px}.btn-sm{padding:7px 10px;border:0;border-radius:7px;background:#173652;color:white;cursor:pointer}.muted{color:#718092}.notice{padding:10px 13px;border-radius:8px;background:#edf5fb;color:#18324d}.danger{background:#fff0f0;color:#9b2424}@media(max-width:700px){.form-grid{grid-template-columns:1fr}.admin-wrap{padding:14px}}</style></head><body><header class="site-header"><a class="brand" href="/admin/index.php"><span class="brand-mark">';
    if ($brandLogo !== '') {
        echo '<img src="' . e($brandLogo) . '" alt="شعار المنصة" style="width:100%;height:100%;object-fit:contain;border-radius:inherit">';
    } else {
        echo 'م';
    }
    echo '</span><b>' . e($brandName) . ' · الإدارة</b></a><a href="/admin/index.php">لوحة التحكم</a></header><main class="admin-wrap"><h1>'
        . e($title) . '</h1><p class="muted">مرحباً ' . e($user['name'] ?? '') . '</p><nav class="admin-nav">';

    $adminLinks = [
        ['الرئيسية', '/admin/index.php', 'dashboard.view'],
        ['الرحلات', '/admin/trips.php', 'trips.manage'],
        ['الحجوزات', '/admin/bookings.php', 'bookings.manage'],
        ['الشركات', '/admin/companies.php', 'companies.manage'],
        ['برامج العمرة', '/admin/catalog.php?type=umrah', 'umrah.manage'],
        ['الخدمات', '/admin/catalog.php?type=service', 'services.manage'],
        ['طلبات العمرة', '/admin/requests.php?type=umrah', 'umrah.manage'],
        ['طلبات التأشيرات', '/admin/requests.php?type=service', 'services.manage'],
        ['الفروع', '/admin/branches.php', 'companies.manage'],
        ['المدن', '/admin/cities.php', 'companies.manage'],
        ['الموظفون', '/admin/users.php', 'users.manage'],
        ['التقارير', '/admin/reports.php', 'reports.view'],
        ['العملاء', '/admin/customers.php', 'customers.view'],
        ['الإعدادات', '/admin/settings.php', 'settings.manage'],
    ];
    foreach ($adminLinks as [$label, $url, $permission]) {
        if (Auth::can($permission)) {
            echo '<a href="' . e($url) . '">' . e($label) . '</a>';
        }
    }
    if (($user['role'] ?? '') === 'super_admin') {
        echo '<a href="/admin/roles.php">الأدوار والصلاحيات</a>';
    }
    if (Auth::can('settings.manage')) {
        echo '<a href="/admin/activity.php">سجل النشاط</a>';
    }
    echo '<form method="post" action="/admin/index.php" class="inline"><input type="hidden" name="_csrf" value="'
        . e(Security::csrf())
        . '"><button class="admin-link" type="submit" name="logout" value="1">تسجيل الخروج</button></form></nav>';
}

function admin_page_end(): void
{
    echo '</main></body></html>';
}

function admin_log(PDO $pdo, array $user, string $action, string $type, int $entity, string $description): void
{
    $q = $pdo->prepare('INSERT INTO activity_logs(user_id,action_key,entity_type,entity_id,description,ip_address) VALUES(?,?,?,?,?,?)');
    $q->execute([(int)$user['id'], $action, $type, $entity, $description, $_SERVER['REMOTE_ADDR'] ?? null]);
}

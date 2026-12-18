<?php
declare(strict_types=1);

function admin_page_start(string $title, array $user): void
{
    global $config;
    $brandName = $config['name'] ?? 'أصل المتصدر';
    $brandLogo = $config['logo'] ?? '';

    echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
        . e($title) . ' | ' . e($brandName)
        . '</title><link rel="stylesheet" href="/assets/css/app.css?v=20261218-3"><style>
:root{--admin-navy:#10263f;--admin-gold:#c7a45b}
body{background:#f4f7fa;overflow-x:hidden}
.admin-wrap{width:min(1240px,100%);margin:auto;padding:clamp(14px,2.5vw,30px)}
.admin-wrap h1{font-size:clamp(22px,3vw,30px);line-height:1.4;color:var(--admin-navy);margin:16px 0 8px}
.admin-nav{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0 22px}
.admin-nav a,.admin-link{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:8px 12px;border:1px solid #dce3eb;border-radius:9px;background:#fff;color:#18324d;font-size:13px;white-space:nowrap}
.admin-nav a:hover,.admin-link:hover{border-color:var(--admin-gold);background:#fbf8f0}
.panel{background:#fff;border:1px solid #e4e9ef;border-radius:15px;padding:clamp(14px,2vw,22px);margin:16px 0;overflow-x:auto;box-shadow:0 6px 22px rgba(16,38,63,.035);min-width:0}
.panel h2{font-size:19px;color:var(--admin-navy);margin:0 0 15px}
.form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.form-grid label{display:grid;gap:6px;min-width:0;font-size:13px;font-weight:600;color:#425367}
.form-grid input,.form-grid select,.form-grid textarea{width:100%;min-width:0;min-height:46px;padding:10px 12px;border:1px solid #d8e0e8;border-radius:9px;background:#fff;font:inherit}
.form-grid textarea{min-height:100px}.form-grid .wide{grid-column:1/-1}
table{width:100%;border-collapse:collapse;white-space:nowrap}
th,td{text-align:right;padding:12px 11px;border-bottom:1px solid #edf0f3;font-size:13px;vertical-align:middle}
th{color:#526477;background:#f7f9fb;font-weight:800}
tbody tr:last-child td{border-bottom:0}
.inline{display:inline-flex;gap:6px;align-items:center;flex-wrap:wrap}
.inline select{padding:7px;border:1px solid #d8e0e8;border-radius:8px;min-height:40px}
.btn-sm{min-height:40px;padding:8px 12px;border:0;border-radius:8px;background:#173652;color:white;cursor:pointer}
.muted{color:#718092}.notice{padding:12px 14px;border-radius:10px;background:#edf5fb;color:#18324d}.danger{background:#fff0f0;color:#9b2424}
.admin-wrap .btn{min-height:44px}
@media(max-width:900px){.form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.admin-nav{gap:7px}}
@media(max-width:700px){
 .admin-wrap{padding:14px 12px 28px}
 .admin-wrap h1{font-size:23px;margin:13px 2px 8px}
 .admin-nav{flex-wrap:nowrap;overflow-x:auto;overflow-y:hidden;padding:3px 1px 9px;margin:10px 0 16px;scrollbar-width:thin;-webkit-overflow-scrolling:touch}
 .admin-nav a,.admin-link{flex:0 0 auto;min-height:42px;font-size:12px;padding:9px 12px}
 .admin-nav form{flex:0 0 auto}
 .panel{padding:14px 12px;margin:13px 0;border-radius:13px;overflow:visible}
 .panel h2{font-size:18px}
 .form-grid{grid-template-columns:1fr;gap:11px}
 .form-grid .wide{grid-column:auto}
 .form-grid label{font-size:13px}
 .form-grid input,.form-grid select,.form-grid textarea{font-size:16px;min-height:47px}
 .panel table{display:block;width:100%;white-space:normal}
 .panel table thead{display:none}
 .panel table tbody{display:grid;gap:10px;width:100%}
 .panel table tbody tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 10px;padding:8px 10px;border:1px solid #e8edf2;border-radius:11px;background:#fff;min-width:0}
 .panel table tbody tr:hover{background:#fff}
 .panel table tbody td{display:flex;flex-direction:column;align-items:flex-start;gap:4px;min-width:0;padding:8px 3px;border:0;white-space:normal;overflow-wrap:anywhere;font-size:12px}
 .panel table tbody td:before{content:attr(data-label);color:#7b8998;font-size:10px;font-weight:800}
 .panel table tbody td[colspan]{grid-column:1/-1;display:block;text-align:center}
 .panel table tbody td[colspan]:before{content:none}
 .panel table tbody td .inline{width:100%}
 .panel table tbody td .inline select{flex:1;min-width:0}
 .panel table tbody td .btn,.panel table tbody td button{min-height:42px}
}
@media(max-width:380px){.admin-wrap{padding-inline:10px}.panel table tbody tr{grid-template-columns:1fr 1fr;gap:0 7px}.panel table tbody td{font-size:11px}}
</style></head><body><header class="site-header"><a class="brand" href="/admin/index.php"><span class="brand-mark">';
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
    echo '</main><script>document.querySelectorAll(".panel table").forEach(function(table){var heads=Array.from(table.querySelectorAll("thead th")).map(function(th){return th.textContent.trim();});table.querySelectorAll("tbody tr").forEach(function(row){Array.from(row.children).forEach(function(cell,index){if(cell.tagName==="TD"&&heads[index]&&!cell.hasAttribute("colspan")){cell.setAttribute("data-label",heads[index]);}});});});</script></body></html>';
}

function admin_log(PDO $pdo, array $user, string $action, string $type, int $entity, string $description): void
{
    $q = $pdo->prepare('INSERT INTO activity_logs(user_id,action_key,entity_type,entity_id,description,ip_address) VALUES(?,?,?,?,?,?)');
    $q->execute([(int)$user['id'], $action, $type, $entity, $description, $_SERVER['REMOTE_ADDR'] ?? null]);
}

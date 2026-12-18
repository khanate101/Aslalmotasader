<?php
declare(strict_types=1);require dirname(__DIR__,2).'/app/bootstrap.php';$user=Auth::requireLogin();if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['logout'])){Security::verifyCsrf();Auth::logout();redirect('/admin/login.php');}
try{$pdo=Database::connection();$stats=[];
if(($user['role']??'')==='company_manager'){$cid=(int)($user['company_id']??0);$queries=['bookings'=>['SELECT COUNT(*) FROM bookings b JOIN trips t ON t.id=b.trip_id WHERE t.company_id=?',[$cid]],'new_bookings'=>["SELECT COUNT(*) FROM bookings b JOIN trips t ON t.id=b.trip_id WHERE t.company_id=? AND b.status='new'",[$cid]],'confirmed'=>["SELECT COUNT(*) FROM bookings b JOIN trips t ON t.id=b.trip_id WHERE t.company_id=? AND b.status='confirmed'",[$cid]],'trips'=>['SELECT COUNT(*) FROM trips WHERE company_id=?',[$cid]],'customers'=>['SELECT COUNT(DISTINCT b.customer_id) FROM bookings b JOIN trips t ON t.id=b.trip_id WHERE t.company_id=?',[$cid]]];foreach($queries as $key=>$item){$q=$pdo->prepare($item[0]);$q->execute($item[1]);$stats[$key]=$q->fetchColumn();}$stats['companies']=1;$stats['umrah']=$stats['services']='—';$q=$pdo->prepare('SELECT b.reference_code,b.status,b.passengers_count,b.created_at,c.full_name FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN trips t ON t.id=b.trip_id WHERE t.company_id=? ORDER BY b.id DESC LIMIT 8');$q->execute([$cid]);$latest=$q->fetchAll();}
else{$stats=['bookings'=>$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn(),'new_bookings'=>$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='new'")->fetchColumn(),'confirmed'=>$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='confirmed'")->fetchColumn(),'trips'=>$pdo->query('SELECT COUNT(*) FROM trips')->fetchColumn(),'companies'=>$pdo->query("SELECT COUNT(*) FROM companies WHERE status='active'")->fetchColumn(),'customers'=>$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),'umrah'=>$pdo->query('SELECT COUNT(*) FROM umrah_requests')->fetchColumn(),'services'=>$pdo->query('SELECT COUNT(*) FROM service_requests')->fetchColumn()];$latest=$pdo->query('SELECT b.reference_code,b.status,b.passengers_count,b.created_at,c.full_name FROM bookings b JOIN customers c ON c.id=b.customer_id ORDER BY b.id DESC LIMIT 8')->fetchAll();}
}catch(Throwable $e){$stats=[];$latest=[];$error=$config['debug']?$e->getMessage():'تعذر تحميل بيانات لوحة التحكم.';}
$links=[['الرئيسية','/admin/index.php','dashboard.view'],['الرحلات','/admin/trips.php','trips.manage'],['الحجوزات','/admin/bookings.php','bookings.manage'],['الإشعارات','/admin/notifications.php','bookings.manage'],['الشركات','/admin/companies.php','companies.manage'],['برامج العمرة','/admin/catalog.php?type=umrah','umrah.manage'],['الخدمات','/admin/catalog.php?type=service','services.manage'],['طلبات العمرة والخدمات','/admin/requests.php','umrah.manage'],['الفروع','/admin/branches.php','companies.manage'],['المدن','/admin/cities.php','companies.manage'],['الموظفون','/admin/users.php','users.manage'],['التقارير','/admin/reports.php','reports.view'],['العملاء','/admin/customers.php','customers.view'],['الأدوار والصلاحيات','/admin/roles.php','settings.manage'],['سجل النشاط','/admin/activity.php','settings.manage'],['الإعدادات','/admin/settings.php','settings.manage']];
?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>لوحة التحكم | أصل المتصدر</title><link rel="stylesheet" href="/assets/css/app.css"><style>.admin-shell{display:grid;grid-template-columns:260px minmax(0,1fr);min-height:100vh;background:#f3f6fa}
.sidebar{position:sticky;top:0;align-self:start;height:100vh;overflow-y:auto;background:linear-gradient(180deg,#10263f,#173b5a);color:#dbe4ed;padding:26px 18px;box-shadow:4px 0 22px rgba(16,38,63,.08)}
.sidebar .brand{display:flex;align-items:center;gap:11px;padding:5px 7px 22px;border-bottom:1px solid rgba(255,255,255,.12)}
.sidebar .brand b{color:#fff;font-size:18px}.sidebar .brand small{display:block;color:#b9c8d6;font-size:11px}
.side-links{display:grid;gap:7px;margin-top:22px}
.side-links a{display:flex;align-items:center;min-height:44px;padding:10px 13px;border-radius:10px;font-size:14px;font-weight:600;color:#dbe4ed;transition:background .18s,color .18s}
.side-links a:hover,.side-links a.active{background:rgba(255,255,255,.13);color:#fff}
.logout-form{margin:12px 0 0;padding-top:12px;border-top:1px solid rgba(255,255,255,.12)}
.logout-form button{width:100%;min-height:44px;padding:10px 13px;border:0;border-radius:10px;background:transparent;color:#dbe4ed;text-align:right;font:inherit;font-size:14px;font-weight:600;cursor:pointer}
.logout-form button:hover{background:rgba(255,255,255,.13);color:#fff}
.admin-main{padding:clamp(22px,3vw,40px);min-width:0;background:#f3f6fa}
.admin-top{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:28px;padding:22px 24px;background:#fff;border:1px solid #e7edf3;border-radius:16px;box-shadow:0 5px 18px rgba(16,38,63,.04)}
.admin-top h1{margin:5px 0 0;color:#10263f;font-size:clamp(23px,2.2vw,30px);line-height:1.4}
.admin-top .eyebrow{font-size:12px;color:#a48646;font-weight:800}
.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.stat{position:relative;min-width:0;min-height:118px;display:flex;flex-direction:column;justify-content:space-between;gap:12px;background:#fff;border:1px solid #e5eaf0;border-radius:15px;padding:20px;box-shadow:0 5px 18px rgba(16,38,63,.035);overflow:hidden}
.stat:before{content:"";position:absolute;inset:0 0 0 auto;width:4px;background:#c7a45b}
.stat small{color:#68798b;font-size:13px;font-weight:600;line-height:1.6}
.stat strong{display:block;font-size:32px;line-height:1.15;color:#10263f;font-weight:800;font-variant-numeric:tabular-nums}
.panel{margin-top:22px;padding:22px;background:#fff;border:1px solid #e5eaf0;border-radius:16px;box-shadow:0 5px 18px rgba(16,38,63,.035);min-width:0}
.panel h2{margin:0 0 16px;color:#10263f;font-size:20px}
.panel table{width:100%;border-collapse:collapse;white-space:nowrap}
.panel th,.panel td{text-align:right;padding:14px 13px;border-bottom:1px solid #edf0f3;font-size:13px}
.panel th{background:#f7f9fb;color:#526477;font-weight:800}
.panel tbody tr:last-child td{border-bottom:0}.panel tbody tr:hover{background:#fbfcfd}
.admin-main .btn{min-height:44px;padding-inline:18px}
@media(max-width:1100px){.admin-shell{grid-template-columns:220px minmax(0,1fr)}.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.admin-main{padding:22px}}
@media(max-width:760px){
.admin-shell{display:flex;flex-direction:column;min-height:100vh}
.sidebar{position:relative;top:auto;align-self:stretch;height:auto;overflow:visible;padding:13px 14px 12px;border-radius:0 0 16px 16px;box-shadow:0 5px 20px rgba(16,38,63,.12)}
.sidebar .brand{padding:2px 4px 12px;gap:10px}.sidebar .brand b{font-size:17px}.sidebar .brand small{font-size:11px}
.side-links{display:flex;align-items:center;gap:8px;margin-top:12px;padding:0 0 5px;overflow-x:auto;overflow-y:hidden;white-space:nowrap;scrollbar-width:thin;scrollbar-color:#71879a transparent;-webkit-overflow-scrolling:touch}
.side-links a{flex:0 0 auto;min-height:42px;padding:9px 13px;border:1px solid rgba(255,255,255,.12);border-radius:10px;font-size:13px}
.logout-form{flex:0 0 auto;margin:0;padding:0;border:0}.logout-form button{width:auto;min-height:42px;padding:9px 13px;border:1px solid rgba(255,255,255,.12);border-radius:10px;font-size:13px;white-space:nowrap}
.admin-main{width:100%;padding:17px 14px 28px}
.admin-top{align-items:stretch;flex-direction:row;gap:12px;margin-bottom:16px;padding:17px;border-radius:14px}
.admin-top h1{font-size:22px}.admin-top .btn{align-self:center;flex:0 0 auto;padding:9px 12px;font-size:12px}
.stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}
.stat{min-height:106px;padding:15px 14px;border-radius:13px;gap:8px}.stat small{font-size:12px}.stat strong{font-size:28px}
.panel{margin-top:16px;padding:16px 13px;border-radius:14px;overflow:visible}
.panel h2{font-size:18px;margin-bottom:12px}
.panel table,.panel tbody{display:block;width:100%}.panel thead{display:none}
.panel tbody tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 12px;padding:10px 0;border-bottom:1px solid #e9eef3}
.panel tbody tr:last-child{border-bottom:0}
.panel td{display:flex;flex-direction:column;gap:3px;min-width:0;padding:8px 4px;border:0;white-space:normal;overflow-wrap:anywhere;font-size:12px}
.panel td:before{color:#7a8998;font-size:10px;font-weight:700}
.panel td:nth-child(1):before{content:"رقم الطلب"}.panel td:nth-child(2):before{content:"العميل"}.panel td:nth-child(3):before{content:"المسافرون"}.panel td:nth-child(4):before{content:"الحالة"}.panel td:nth-child(5):before{content:"تاريخ الطلب"}
.panel td[colspan]{grid-column:1/-1;display:block;text-align:center;padding:18px 5px}.panel td[colspan]:before{content:none}
}
@media(max-width:390px){
.admin-main{padding-inline:11px}.admin-top{padding:14px;gap:8px}.admin-top h1{font-size:19px}.admin-top .btn{font-size:11px;padding:8px 9px}
.stats{gap:8px}.stat{min-height:98px;padding:13px 11px}.stat small{font-size:11px}.stat strong{font-size:25px}.panel tbody tr{grid-template-columns:1fr 1fr}
}</style></head><body><div class="admin-shell"><aside class="sidebar"><a class="brand" href="/"><span class="brand-mark">م</span><span><b>أصل المتصدر</b><small>الإدارة المركزية</small></span></a><nav class="side-links"><?php foreach($links as [$label,$url,$permission]):if(Auth::can($permission)):?><a href="<?=e($url)?>"><?=e($label)?></a><?php endif;endforeach;?><form method="post" action="/admin/index.php" class="logout-form"><input type="hidden" name="_csrf" value="<?=e(Security::csrf())?>"><button type="submit" name="logout" value="1">تسجيل الخروج</button></form></nav></aside><main class="admin-main"><div class="admin-top"><div><span class="eyebrow">مساحة العمل</span><h1>مرحباً، <?=e($user['name'])?></h1></div><a class="btn btn-outline" href="/">عرض الموقع</a></div><?php if(isset($error)):?><p class="notice"><?=e($error)?></p><?php endif;?><div class="stats"><?php foreach(['bookings'=>'إجمالي الحجوزات','new_bookings'=>'حجوزات جديدة','confirmed'=>'حجوزات مؤكدة','trips'=>'الرحلات','companies'=>'شركات النقل','customers'=>'العملاء','umrah'=>'طلبات العمرة','services'=>'طلبات الخدمات'] as $key=>$label):?><div class="stat"><small><?=e($label)?></small><strong><?=e($stats[$key]??'—')?></strong></div><?php endforeach;?></div><section class="panel"><h2>أحدث الحجوزات</h2><table><thead><tr><th>رقم الطلب</th><th>العميل</th><th>المسافرون</th><th>الحالة</th><th>تاريخ الطلب</th></tr></thead><tbody><?php foreach($latest as $row):?><tr><td><?=e($row['reference_code'])?></td><td><?=e($row['full_name'])?></td><td><?=(int)$row['passengers_count']?></td><td><?=e($row['status'])?></td><td><?=e($row['created_at'])?></td></tr><?php endforeach;?><?php if(!$latest):?><tr><td colspan="5">لا توجد حجوزات حتى الآن.</td></tr><?php endif;?></tbody></table></section></main></div><script>window.ASL_ONESIGNAL_STAFF_ID=<?=json_encode((string)$user['id'])?>;</script><script src="/assets/js/onesignal.js?v=20261218-2" defer></script></body></html>
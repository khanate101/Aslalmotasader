<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$pdo = Database::connection();
$companies = $pdo->query("SELECT id,name,description,logo_path FROM companies WHERE status='active' ORDER BY name")->fetchAll();
$brandName = $config['name'];
$brandLogo = $config['logo'] ?? '';
?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="تعرف على شركات النقل الشريكة في منصة أصل المتصدر واستعرض رحلاتها المتاحة.">
<title>شركات النقل | <?=e($brandName)?></title>
<link rel="stylesheet" href="/assets/css/app.css?v=20261219">
<style>
.page-intro{background:linear-gradient(115deg,#10263f,#1e4b6a);color:#fff;padding:clamp(35px,6vw,68px) clamp(18px,7vw,100px)}
.page-intro h1{font-size:clamp(27px,4vw,42px);margin:8px 0}.page-intro p{color:#d7e1e9;max-width:680px;margin:0}
.directory{max-width:1250px;margin:auto;padding:clamp(30px,5vw,60px) clamp(15px,4vw,35px)}
.company-directory{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}
.company-profile{display:flex;flex-direction:column;min-width:0;padding:22px;border:1px solid var(--line);border-radius:17px;background:#fff;box-shadow:0 7px 22px #10263f0a;transition:.2s}
.company-profile:hover{transform:translateY(-3px);box-shadow:0 15px 32px #10263f16;border-color:#d8c28e}
.company-profile-head{display:flex;align-items:center;gap:15px;min-width:0}
.company-profile-logo{width:76px;height:76px;flex:0 0 76px;display:grid;place-items:center;border:1px solid var(--line);border-radius:15px;background:#f7f9fb;overflow:hidden}
.company-profile-logo img{width:100%;height:100%;object-fit:contain;padding:8px}
.company-profile h2{font-size:18px;margin:0;color:var(--navy);overflow-wrap:anywhere}
.company-profile p{color:var(--muted);font-size:13px;line-height:1.9;min-height:48px}
.company-profile .btn{margin-top:auto}
.page-category-nav{display:flex;flex-wrap:wrap;gap:10px;padding:16px clamp(15px,5vw,70px);border-bottom:1px solid var(--line);background:#fff}
.page-category-nav a{padding:8px 13px;border:1px solid var(--line);border-radius:30px;font-size:12px;color:var(--navy)}
.page-category-nav a:hover{border-color:var(--gold);background:#fbf8f0}
@media(max-width:850px){.company-directory{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.company-directory{grid-template-columns:1fr}.company-profile{padding:17px}.company-profile-logo{width:62px;height:62px;flex-basis:62px}}
</style>
</head>
<body>
<header class="site-header">
<a class="brand" href="/"><span class="brand-mark"><?php if($brandLogo):?><img src="<?=e($brandLogo)?>" alt="شعار <?=e($brandName)?>"><?php else:?>م<?php endif;?></span><span><b><?=e($brandName)?></b><small>للسفر والنقل والخدمات السياحية</small></span></a>
<nav class="main-nav"><a href="/">الرئيسية</a><a href="/offers.php">العروض</a><a href="/trips.php">الرحلات</a><a href="/umrah.php">العمرة</a><a href="/services.php">التأشيرات والزيارات</a><a href="/companies.php">شركات النقل</a></nav>
</header>
<section class="page-intro"><span class="eyebrow">شركاؤنا في الطريق</span><h1>شركات النقل</h1><p>تعرّف على شركات النقل الشريكة واستعرض الرحلات المتاحة لكل شركة، واختر ما يناسب وجهتك وموعد سفرك.</p></section>
<nav class="page-category-nav" aria-label="أقسام الموقع"><a href="/">الرئيسية</a><a href="/offers.php">العروض</a><a href="/trips.php?class=vip">رحلات VIP</a><a href="/trips.php">كل الرحلات</a><a href="/umrah.php">العمرة</a><a href="/services.php">التأشيرات والزيارات</a></nav>
<main class="directory">
<div class="section-heading"><div><span class="eyebrow">شركاء موثوقون</span><h2>الشركات المتاحة</h2><p class="muted">عدد الشركات: <?=count($companies)?></p></div></div>
<?php if(!$companies):?><div class="empty-state">لا توجد شركات نقل منشورة حالياً.</div><?php else:?><div class="company-directory">
<?php foreach($companies as $company):?><article class="company-profile">
<div class="company-profile-head"><span class="company-profile-logo"><?php if(!empty($company['logo_path'])):?><img src="<?=e($company['logo_path'])?>" alt="شعار <?=e($company['name'])?>" loading="lazy"><?php else:?><span class="company-symbol">✦</span><?php endif;?></span><h2><?=e($company['name'])?></h2></div>
<p><?=e($company['description']?:'شركة نقل شريكة في منصة أصل المتصدر.')?></p>
<a class="btn btn-primary full" href="/trips.php?company=<?=(int)$company['id']?>">استعراض رحلات الشركة</a>
</article><?php endforeach;?>
</div><?php endif;?>
</main>
<footer><span>© <?=date('Y')?> <?=e($brandName)?></span><a href="https://wa.me/<?=e($config['whatsapp'])?>">واتساب الاستقبال</a></footer>
</body></html>
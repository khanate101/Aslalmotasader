<?php
declare(strict_types=1);

/*
 * Standalone, resilient admin sign-in screen.
 * Keep a shutdown fallback so a bootstrap-time fatal error does not become
 * an unexplained blank page. Details go only to the server PHP error log.
 */
ob_start();
$loginBootstrapped = false;
register_shutdown_function(static function () use (&$loginBootstrapped): void {
    $last = error_get_last();
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    if ($loginBootstrapped || !$last || !in_array($last['type'], $fatalTypes, true)) {
        return;
    }
    error_log('[admin-login] Fatal error: ' . ($last['message'] ?? 'unknown')
        . ' in ' . ($last['file'] ?? 'unknown') . ':' . ($last['line'] ?? 0));
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
    echo '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>تعذر فتح صفحة الدخول</title><body style="margin:0;background:#f3f6fa;font-family:Tahoma,Arial,sans-serif;color:#172b46;display:grid;min-height:100vh;place-items:center"><main style="max-width:440px;margin:24px;padding:30px;background:#fff;border:1px solid #e3e9f0;border-radius:20px;text-align:center;box-shadow:0 18px 55px #10243b12"><div style="font-size:38px;color:#c28a32">!</div><h2>تعذر تحميل بوابة الإدارة</h2><p style="line-height:1.9;color:#65748a">حدث خطأ تقني أثناء تجهيز صفحة الدخول. لم يتم حذف أو تغيير أي بيانات. يرجى إعادة المحاولة بعد قليل.</p><a href="/admin/login.php" style="display:inline-block;padding:12px 22px;border-radius:10px;background:#102b4e;color:#fff;text-decoration:none">إعادة المحاولة</a></main></body></html>';
});

try {
    require dirname(__DIR__, 2) . '/app/bootstrap.php';
    $loginBootstrapped = true;
    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (Auth::check()) {
        redirect('/admin/index.php');
    }

    $error = '';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        try {
            Security::verifyCsrf();
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            if ($username !== '' && $password !== '' && Auth::login($username, $password)) {
                redirect('/admin/index.php');
            }
            $error = 'اسم المستخدم أو كلمة المرور غير صحيحة، أو أن الحساب موقوف مؤقتاً.';
        } catch (Throwable $exception) {
            error_log('[admin-login] Sign-in failed: ' . $exception->getMessage());
            $error = 'تعذر إكمال تسجيل الدخول حالياً. يرجى المحاولة لاحقاً.';
        }
    }

    $csrfToken = Security::csrf();
    $escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
} catch (Throwable $exception) {
    error_log('[admin-login] Bootstrap failed: ' . $exception->getMessage());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(503);
    $error = 'تعذر الاتصال بخدمة تسجيل الدخول حالياً. يرجى المحاولة لاحقاً.';
    $csrfToken = '';
    $escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#102b4e">
<meta name="robots" content="noindex,nofollow">
<title>تسجيل دخول الإدارة | أصل المتصدر</title>
<style>
:root{color-scheme:light;--navy:#102b4e;--navy2:#183d67;--gold:#c99a48;--ink:#172b46;--muted:#718096;--line:#e3e9f0;--paper:#fff;--bg:#f3f6fa}
*{box-sizing:border-box}html,body{margin:0;min-height:100%;font-family:"IBM Plex Sans Arabic",Tahoma,Arial,sans-serif}
body{min-height:100vh;background:var(--bg);color:var(--ink);display:grid;grid-template-columns:minmax(0,1fr) minmax(360px,520px);direction:rtl}
.visual{position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;padding:clamp(28px,5vw,68px);color:#fff;background:radial-gradient(ellipse at 18% 18%,#31577d 0,transparent 38%),linear-gradient(145deg,#0b203a,#163c65 62%,#102b4e)}
.visual:before,.visual:after{content:"";position:absolute;border:1px solid #ffffff18;border-radius:50%;width:560px;height:560px;left:-210px;bottom:-260px}
.visual:after{width:390px;height:390px;left:-125px;bottom:-175px}
.brand{display:flex;align-items:center;gap:13px;position:relative;z-index:1}.mark{width:48px;height:48px;border-radius:15px;display:grid;place-items:center;background:linear-gradient(145deg,#e4bd73,#b98535);color:#102b4e;font-size:25px;font-weight:900;box-shadow:0 8px 25px #0002}.brand-name{font-size:19px;font-weight:800;letter-spacing:.1px}.brand-sub{font-size:12px;color:#d4deea;margin-top:3px}
.visual-copy{position:relative;z-index:1;max-width:490px;margin-block:auto;padding-block:70px}.eyebrow{color:#e5c58d;font-size:13px;font-weight:700;letter-spacing:.4px}.visual h1{font-size:clamp(30px,4.2vw,50px);line-height:1.45;margin:14px 0}.visual h1 span{color:#e5c58d}.visual-copy p{font-size:16px;line-height:2;color:#d4dfeb;max-width:440px}.visual-foot{position:relative;z-index:1;color:#b9c8d8;font-size:12px}
.panel{display:grid;place-items:center;padding:28px;background:var(--paper)}.form-wrap{width:min(100%,390px)}.mobile-brand{display:none}.heading{margin-bottom:30px}.heading .eyebrow{color:#a87930}.heading h2{font-size:29px;margin:10px 0 7px;color:var(--navy)}.heading p{margin:0;color:var(--muted);font-size:14px;line-height:1.9}
.alert{display:flex;gap:10px;align-items:flex-start;padding:13px 14px;border:1px solid #f0caca;background:#fff5f5;color:#9d3434;border-radius:12px;font-size:13px;line-height:1.8;margin:0 0 18px}.alert-icon{font-weight:900}
.field{display:block;margin:18px 0}.field-label{display:block;font-size:13px;font-weight:700;margin-bottom:9px;color:#263c56}.input-wrap{position:relative}.field input{display:block;width:100%;height:52px;border:1px solid #dce4ed;border-radius:11px;padding:0 15px;background:#fbfcfe;color:var(--ink);font:inherit;font-size:15px;outline:none;transition:border-color .2s,box-shadow .2s}.field input:focus{border-color:#b98a42;box-shadow:0 0 0 4px #c99a481c;background:#fff}.field input::placeholder{color:#a4afbd}.password-input{padding-left:66px!important}.toggle-pass{position:absolute;left:8px;top:7px;height:38px;border:0;background:transparent;color:#65758a;font:inherit;font-size:12px;padding:0 9px;cursor:pointer}
.submit{width:100%;height:53px;border:0;border-radius:11px;margin-top:9px;background:linear-gradient(100deg,#102b4e,#1b4775);color:white;font:inherit;font-size:15px;font-weight:800;cursor:pointer;box-shadow:0 9px 20px #102b4e20;transition:transform .15s,filter .15s}.submit:hover{filter:brightness(1.08);transform:translateY(-1px)}.submit:focus-visible,.toggle-pass:focus-visible{outline:3px solid #c99a48;outline-offset:3px}
.security{display:flex;justify-content:center;align-items:center;gap:7px;margin-top:22px;color:#8995a5;font-size:11px}.security svg{width:15px;height:15px}
.back{display:block;text-align:center;margin-top:22px;color:#61758e;text-decoration:none;font-size:13px}.back:hover{color:var(--navy)}
@media(max-width:760px){body{display:block;background:var(--bg)}.visual{display:none}.panel{min-height:100vh;padding:30px 22px;align-content:center;background:linear-gradient(180deg,#f3f6fa 0,#fff 42%)}.form-wrap{width:min(100%,410px)}.mobile-brand{display:flex;margin-bottom:42px}.mobile-brand .brand-name{color:var(--navy)}.mobile-brand .brand-sub{color:#7b899b}.heading h2{font-size:27px}.heading{margin-bottom:26px}}
@media(prefers-reduced-motion:reduce){*{transition:none!important}}
</style>
</head>
<body>
<aside class="visual" aria-label="أصل المتصدر">
  <div class="brand"><span class="mark">م</span><div><div class="brand-name">أصل المتصدر</div><div class="brand-sub">للسفر والنقل والخدمات السياحية</div></div></div>
  <div class="visual-copy"><span class="eyebrow">بوابة الإدارة والتحكم</span><h1>إدارة رحلاتك<br><span>تبدأ من هنا.</span></h1><p>مساحة عمل موحّدة لإدارة الرحلات والحجوزات والشركات وخدمات المسافرين، بكل سهولة وأمان.</p></div>
  <div class="visual-foot">© <?= date('Y') ?> أصل المتصدر — جميع الحقوق محفوظة</div>
</aside>
<main class="panel">
  <section class="form-wrap">
    <div class="brand mobile-brand"><span class="mark">م</span><div><div class="brand-name">أصل المتصدر</div><div class="brand-sub">بوابة الإدارة</div></div></div>
    <header class="heading"><span class="eyebrow">مرحباً بعودتك</span><h2>تسجيل الدخول</h2><p>أدخل بيانات حسابك الإداري للوصول إلى لوحة التحكم.</p></header>
    <?php if ($error !== ''): ?><div class="alert" role="alert"><span class="alert-icon">!</span><span><?= $escape($error) ?></span></div><?php endif; ?>
    <form method="post" action="/admin/login.php" autocomplete="on">
      <?php if ($csrfToken !== ''): ?><input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>"><?php endif; ?>
      <label class="field"><span class="field-label">اسم المستخدم</span><input type="text" name="username" value="<?= $escape($_POST['username'] ?? '') ?>" placeholder="أدخل اسم المستخدم" autocomplete="username" autocapitalize="none" spellcheck="false" required></label>
      <label class="field"><span class="field-label">كلمة المرور</span><div class="input-wrap"><input class="password-input" id="login-password" type="password" name="password" placeholder="أدخل كلمة المرور" autocomplete="current-password" required><button class="toggle-pass" type="button" id="toggle-password" aria-controls="login-password" aria-pressed="false">إظهار</button></div></label>
      <button class="submit" type="submit">دخول إلى لوحة التحكم</button>
    </form>
    <div class="security"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 4.5 6v5.5c0 4.5 3.2 7.8 7.5 9.5 4.3-1.7 7.5-5 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/></svg><span>اتصال آمن — بيانات الدخول محمية</span></div>
    <a class="back" href="/">العودة إلى الموقع الرئيسي</a>
  </section>
</main>
<script>
(function(){
  var button=document.getElementById('toggle-password');
  var field=document.getElementById('login-password');
  if(!button||!field)return;
  button.addEventListener('click',function(){
    var reveal=field.type==='password';
    field.type=reveal?'text':'password';
    button.textContent=reveal?'إخفاء':'إظهار';
    button.setAttribute('aria-pressed',reveal?'true':'false');
  });
})();
</script>
</body>
</html>

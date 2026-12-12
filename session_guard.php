<?php
require_once __DIR__ . '/tab_bootstrap.php';
$lang = $_SESSION['lang'] ?? 'en';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <script>window.CAFE_SID = <?= json_encode(function_exists('cafe_sid') ? cafe_sid() : session_id()) ?>;</script>
    <script src="tab_sync.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Session Mismatch</title>
    <link rel="stylesheet" href="restaurant.css">
</head>
<body class="page-auth">
    <div class="auth-page" style="display:flex; align-items:center; justify-content:center; min-height:100vh;">
        <div class="auth-card" style="max-width:400px;">
            <div class="form signinform" style="padding:40px;">
                <h3>⚠️ Session Mismatch</h3>
                <p class="muted"><?= $lang === 'ar' ? 'تم تسجيل الدخول بحساب آخر في تبويب مختلف داخل نفس المتصفح. لتجنب خلط البيانات، هذا التبويب يحتاج تسجيل دخول من جديد.' : 'Another account was logged in from a different tab in the same browser. To prevent mixed data, this tab needs to log in again.' ?></p>
                <p style="margin-top:14px;"><a href="index.php" id="reloginLink" style="color:#b5522f; font-weight:700;"><?= $lang === 'ar' ? 'تسجيل الدخول في هذا التبويب' : 'Log in again in this tab' ?></a></p>
            </div>
        </div>
    </div>
    <script>
        // Clear this tab's binding so the next login can bind cleanly.
        sessionStorage.removeItem('cafe_session_instance');
        sessionStorage.removeItem('cafe_tab_sid');
    </script>
</body>
</html>
<?php exit; ?>

<?php
// بنأكد إن الـ session مش شغالة قبل ما نبدأها
// عشان نتجنب خطأ إعادة تشغيل الـ session أكتر من مرة
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/tab_bootstrap.php'; // بدء الـ session لو مش شغال
}
?>
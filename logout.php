<?php
require_once __DIR__ . '/tab_bootstrap.php'; // بدء الـ session علشان نقدر نمسحها

// تدمير كل بيانات المستخدم داخل الـ session (تسجيل خروج)
session_destroy();

// تحويل المستخدم لصفحة تسجيل الدخول بعد الخروج
header("Location: " . cafe_url("index.php"));
exit; // إيقاف تنفيذ أي كود بعد التحويل
?>
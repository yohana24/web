<?php
require_once __DIR__ . '/tab_bootstrap.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: " . cafe_url("index.php"));
    exit;
}

$session_instance = $_SESSION['session_instance'] ?? '';
include 'auth_check.php';
include 'lang.php';
include 'helpers.php';

$isAr = ($lang === 'ar');

// Strings the JavaScript needs (so it works in both languages)
$jsKeys = [
    'staff_order_no','staff_table_no','staff_takeaway','staff_created_by','staff_total',
    'staff_confirm_btn','staff_done','staff_no_orders','staff_load_error','staff_update_error',
    'staff_no_details','staff_wa_hello','staff_wa_order','staff_wa_details','staff_wa_ready',
    'staff_wa_thanks','st_pending','st_preparing','st_ready','st_completed'
];
$jsStrings = [];
foreach ($jsKeys as $k) {
    $jsStrings[$k] = t($k);
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $isAr ? 'rtl' : 'ltr' ?>">
<head>
    <script>window.CAFE_SID = <?= json_encode(function_exists('cafe_sid') ? cafe_sid() : session_id()) ?>;</script>
    <script src="tab_sync.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= t('staff_title') ?> · Alibaba</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.1/fonts/remixicon.min.css" rel="stylesheet">

    <link rel="stylesheet" href="restaurant.css">
</head>
<body class="page-staff">

    <header class="site-header">
        <a class="brand" href="home.php">Alibaba<span>.</span></a>

        <nav class="site-nav" id="navLinks">
            <a href="staff_orders.php" class="active"><?= t('staff_title') ?></a>
        </nav>

        <div class="header-actions">
            <span class="table-chip">
                <i class="ri-user-star-line"></i>
                <?= e($_SESSION['user_name'] ?? 'Staff') ?>
            </span>
            <a class="logout-link" href="logout.php"><?= t('logout') ?></a>
            <button type="button" class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false" aria-controls="navLinks">
                <i class="ri-menu-line"></i>
            </button>
        </div>
    </header>

    <main class="staff-page">

        <div class="page-head">
            <div>
                <p class="eyebrow">Staff</p>
                <h1><?= t('staff_title') ?></h1>
                <p class="muted">Live orders — this page refreshes automatically every few seconds.</p>
            </div>

            <span class="table-chip">
                <i class="ri-refresh-line"></i>
                Auto-refresh on
            </span>
        </div>

        <div id="ordersContainer" class="staff-grid">
            <p class="empty-state"><?= t('loading') ?></p>
        </div>

    </main>

    <script>
        const STAFF_T = <?= json_encode($jsStrings, JSON_UNESCAPED_UNICODE) ?>;
        const STAFF_LANG = <?= json_encode($lang) ?>;
    </script>
    <script defer src="staff_orders.js"></script>
</body>
</html>

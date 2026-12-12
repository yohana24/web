<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'db.php';
include 'auth_check.php';
include 'lang.php';
include 'helpers.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . cafe_url("index.php"));
    exit();
}

$session_instance = $_SESSION['session_instance'] ?? '';

$placed = trim((string)($_GET['placed'] ?? ''));
$role   = $_SESSION['role'] ?? 'user';
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <script>window.CAFE_SID = <?= json_encode(function_exists('cafe_sid') ? cafe_sid() : session_id()) ?>;</script>
    <script src="tab_sync.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= t('my_orders_title') ?> · Alibaba</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.1/fonts/remixicon.min.css" rel="stylesheet">

    <link rel="stylesheet" href="restaurant.css">
</head>
<body class="page-orders">

    <header class="site-header">
        <a class="brand" href="home.php">Alibaba<span>.</span></a>

        <nav class="site-nav" id="navLinks">
            <a href="home.php"><?= t('home') ?></a>
            <a href="products.php"><?= t('menu') ?></a>
            <a href="about.php"><?= t('about') ?></a>
            <a href="Contact Us.php"><?= t('contact') ?></a>
            <a href="my_orders.php" class="active"><?= t('my_orders') ?></a>
        </nav>

        <div class="header-actions">
            <a class="cart-btn" href="products.php">
                <i class="ri-shopping-bag-3-line"></i>
                <span><?= t('menu') ?></span>
            </a>
            <a class="logout-link" href="logout.php"><?= t('logout') ?></a>
            <button type="button" class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false" aria-controls="navLinks">
                <i class="ri-menu-line"></i>
            </button>
        </div>
    </header>

    <main class="orders-page">

        <div class="page-head">
            <div>
                <p class="eyebrow"><?= t('hero_eyebrow') ?></p>
                <h1><?= t('my_orders_title') ?></h1>
                <p class="muted">Every order you place is saved here — refresh the page and it will still be waiting for you.</p>
            </div>

            <a class="back-link" href="products.php">
                <i class="ri-arrow-left-line"></i>
                <?= t('back_to_menu') ?>
            </a>
        </div>

        <?php if ($placed !== ''): ?>
            <div class="placed-banner" id="placedBanner">
                <i class="ri-checkbox-circle-fill"></i>
                <span><?= t('placed_success') ?> · <strong>#<?= e($placed) ?></strong></span>
                <button type="button" aria-label="<?= t('close') ?>" onclick="document.getElementById('placedBanner').remove()">
                    <i class="ri-close-line"></i>
                </button>
            </div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat-card">
                <span class="stat-label"><?= t('orders_stat_total') ?></span>
                <span class="stat-value" id="statTotal">0</span>
            </div>
            <div class="stat-card">
                <span class="stat-label"><?= t('orders_stat_active') ?></span>
                <span class="stat-value" id="statActive">0</span>
            </div>
            <div class="stat-card">
                <span class="stat-label"><?= t('orders_stat_spent') ?></span>
                <span class="stat-value"><span id="statSpent">0</span> <small>EGP</small></span>
            </div>
        </div>

        <div id="ordersContainer" class="orders-grid">
            <p class="empty-state"><?= t('loading') ?></p>
        </div>

        <?php if ($role === 'admin'): ?>
            <p class="muted" style="margin-top:28px">
                <a class="back-link" href="admin_dashboard.php"><i class="ri-dashboard-line"></i> <?= t('admin_dashboard') ?></a>
            </p>
        <?php elseif ($role === 'staff'): ?>
            <p class="muted" style="margin-top:28px">
                <a class="back-link" href="staff_orders.php"><i class="ri-restaurant-2-line"></i> <?= t('staff_title') ?></a>
            </p>
        <?php endif; ?>

    </main>

    <!-- Popup notification -->
    <div id="order-popup" hidden></div>

    <script>
        window.CAFE_PLACED = <?= json_encode($placed, JSON_UNESCAPED_UNICODE) ?>;
        window.CAFE_LANG = <?= json_encode($lang) ?>;
    </script>
    <script defer src="my_orders.js"></script>
</body>
</html>

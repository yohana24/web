<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'lang.php';
include 'helpers.php';

$isLoggedIn = isset($_SESSION['user_id']);

$session_instance = $_SESSION['session_instance'] ?? '';
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <script>window.CAFE_SID = <?= json_encode(function_exists('cafe_sid') ? cafe_sid() : session_id()) ?>;</script>
    <script src="tab_sync.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= t('about_title') ?> · Alibaba</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.1/fonts/remixicon.min.css" rel="stylesheet">

    <link rel="stylesheet" href="restaurant.css">
</head>
<body class="page-about">

    <header class="site-header">
        <a class="brand" href="home.php">Alibaba<span>.</span></a>

        <nav class="site-nav" id="navLinks">
            <a href="home.php"><?= t('home') ?></a>
            <a href="products.php"><?= t('menu') ?></a>
            <a href="about.php" class="active"><?= t('about') ?></a>
            <a href="Contact Us.php"><?= t('contact') ?></a>
            <?php if ($isLoggedIn): ?>
                <a href="my_orders.php"><?= t('my_orders') ?></a>
            <?php endif; ?>
        </nav>

        <div class="header-actions">
            <?php if ($isLoggedIn): ?>
                <a class="cart-btn" href="products.php">
                    <i class="ri-shopping-bag-3-line"></i>
                    <span><?= t('order_now') ?></span>
                </a>
                <a class="logout-link" href="logout.php"><?= t('logout') ?></a>
            <?php else: ?>
                <a class="cart-btn" href="index.php">
                    <i class="ri-login-box-line"></i>
                    <span><?= t('login') ?></span>
                </a>
            <?php endif; ?>

            <button type="button" class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false" aria-controls="navLinks">
                <i class="ri-menu-line"></i>
            </button>
        </div>
    </header>

    <main class="editorial">

        <div class="about-card">
            <p class="eyebrow"><?= t('hero_eyebrow') ?></p>

            <h1><?= t('about_us') ?></h1>

            <p class="lede">
                <?= t('about_intro_1') ?>
            </p>

            <h3><i class="ri-restaurant-line"></i> <?= t('who_we_are') ?></h3>
            <p><?= t('about_intro_2') ?></p>

            <div class="about-split">
                <div>
                    <h3><i class="ri-focus-3-line"></i> <?= t('our_vision') ?></h3>
                    <p><?= t('vision_text') ?></p>
                </div>

                <div class="about-quote">
                    <i class="ri-double-quotes-l"></i>
                    <p>Good food is the foundation of genuine happiness.</p>
                </div>
            </div>

            <h3><i class="ri-team-line"></i> <?= t('our_team') ?></h3>
            <p><?= t('team_text') ?></p>

            <div class="team-list">
                <span>Abdelrhman Fawzy</span>
                <span>Ahmed Mohamed Krawyia</span>
                <span>Mohamed Alaa</span>
                <span>Omar Sherif El-Tabarany</span>
                <span>Rana Seddawy</span>
                <span>Salma Salama</span>
                <span>Yehia Mohamed Atout</span>
                <span>Yohana Ashraf Fayez</span>
            </div>

            <a href="products.php" class="btn btn-primary">
                <?= t('back_menu') ?>
                <i class="ri-arrow-right-line"></i>
            </a>
        </div>

    </main>

    <script>
        (function(){
            const toggle = document.getElementById('navToggle');
            const links  = document.getElementById('navLinks');
            if (!toggle || !links) return;

            const setOpen = (open) => {
                links.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', open);
                const icon = toggle.firstElementChild;
                if (icon) icon.className = open ? 'ri-close-line' : 'ri-menu-line';
            };

            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                setOpen(!links.classList.contains('open'));
            });
            document.addEventListener('click', (e) => {
                if (!links.contains(e.target)) setOpen(false);
            });
            window.addEventListener('resize', () => {
                if (window.innerWidth > 900) setOpen(false);
            });
        })();
    </script>

</body>
</html>

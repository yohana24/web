<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'lang.php';
include 'db.php';
include 'helpers.php';

$isLoggedIn = isset($_SESSION['user_id']);

$session_instance = $_SESSION['session_instance'] ?? '';

// A few popular dishes for the landing page
$popular = [];
$res = $conn->query("
    SELECT product_id, name, description, price, image
    FROM products
    WHERE stock_quantity > 0
    ORDER BY product_id DESC
    LIMIT 4
");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $popular[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <script>window.CAFE_SID = <?= json_encode(function_exists('cafe_sid') ? cafe_sid() : session_id()) ?>;</script>
    <script src="tab_sync.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= t('title') ?> · Cafeteria</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.1/fonts/remixicon.min.css" rel="stylesheet">

    <link rel="stylesheet" href="restaurant.css">
</head>
<body class="page-home">

    <header class="site-header">
        <a class="brand" href="home.php">Alibaba<span>.</span></a>

        <nav class="site-nav" id="navLinks">
            <a href="home.php" class="active"><?= t('home') ?></a>
            <a href="products.php"><?= t('menu') ?></a>
            <a href="about.php"><?= t('about') ?></a>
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

    <main class="home-page">

        <!-- HERO -->
        <section class="home-hero">
            <div>
                <p class="eyebrow"><?= t('hero_eyebrow') ?></p>
                <h1><?= t('hero_title') ?></h1>
                <p><?= t('hero_text') ?></p>

                <div class="hero-actions">
                    <a class="btn btn-primary" href="products.php">
                        <?= t('browse_menu') ?>
                        <i class="ri-arrow-right-line"></i>
                    </a>
                    <?php if ($isLoggedIn): ?>
                        <a class="btn btn-ghost" href="my_orders.php"><?= t('my_orders') ?></a>
                    <?php else: ?>
                        <a class="btn btn-ghost" href="index.php"><?= t('sign_in_order') ?></a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="hero-collage" aria-hidden="true">
                <img src="images/<?= rawurlencode('burger.png') ?>" alt="">
                <img src="images/<?= rawurlencode('potato.png') ?>" alt="">
                <img src="images/<?= rawurlencode('Mango Juice (Fresh).png') ?>" alt="">
            </div>
        </section>

        <!-- FEATURES -->
        <section class="home-strip">
            <div class="feature">
                <i class="ri-timer-flash-line"></i>
                <h3><?= t('feature_fast_title') ?></h3>
                <p><?= t('feature_fast_text') ?></p>
            </div>
            <div class="feature">
                <i class="ri-leaf-line"></i>
                <h3><?= t('feature_fresh_title') ?></h3>
                <p><?= t('feature_fresh_text') ?></p>
            </div>
            <div class="feature">
                <i class="ri-table-line"></i>
                <h3><?= t('feature_table_title') ?></h3>
                <p><?= t('feature_table_text') ?></p>
            </div>
        </section>

        <!-- POPULAR -->
        <?php if (count($popular) > 0): ?>
            <section>
                <div class="section-head">
                    <h2><?= t('popular_title') ?></h2>
                    <a href="products.php"><?= t('view_all') ?> <i class="ri-arrow-right-up-line"></i></a>
                </div>

                <div class="popular-grid">
                    <?php foreach ($popular as $p): ?>
                        <a class="popular-card" href="products.php">
                            <div class="popular-media">
                                <img src="<?= e(product_image_src($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
                            </div>
                            <div class="popular-body">
                                <h3><?= e($p['name']) ?></h3>
                                <p><?= e($p['description'] ?: 'A cafeteria favourite.') ?></p>
                                <span class="price"><?= money($p['price']) ?> <small>EGP</small></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- HOW IT WORKS -->
        <section class="how-section">
            <div class="section-head">
                <h2><?= t('how_title') ?></h2>
            </div>

            <div class="how-grid">
                <div class="step-card">
                    <span class="step-number">01</span>
                    <h3><?= t('how_1') ?></h3>
                    <p><?= t('how_1_text') ?></p>
                </div>
                <div class="step-card">
                    <span class="step-number">02</span>
                    <h3><?= t('how_2') ?></h3>
                    <p><?= t('how_2_text') ?></p>
                </div>
                <div class="step-card">
                    <span class="step-number">03</span>
                    <h3><?= t('how_3') ?></h3>
                    <p><?= t('how_3_text') ?></p>
                </div>
            </div>
        </section>

        <footer class="site-footer">
            <div>
                <span class="brand">Alibaba<span>.</span></span>
                <p class="muted"><?= t('hero_text') ?></p>
            </div>
            <div class="footer-links">
                <a href="products.php"><?= t('menu') ?></a>
                <a href="about.php"><?= t('about') ?></a>
                <a href="Contact Us.php"><?= t('contact') ?></a>
                <a href="my_orders.php"><?= t('my_orders') ?></a>
            </div>
        </footer>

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

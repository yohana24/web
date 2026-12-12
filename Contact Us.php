<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'auth_check.php';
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

    <title><?= t('contact_title') ?> · Alibaba</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.1/fonts/remixicon.min.css" rel="stylesheet">

    <link rel="stylesheet" href="restaurant.css">
</head>
<body class="page-contact">

    <header class="site-header">
        <a class="brand" href="home.php">Alibaba<span>.</span></a>

        <nav class="site-nav" id="navLinks">
            <a href="home.php"><?= t('home') ?></a>
            <a href="products.php"><?= t('menu') ?></a>
            <a href="about.php"><?= t('about') ?></a>
            <a href="Contact Us.php" class="active"><?= t('contact') ?></a>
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

    <main class="contact-page">

        <section class="contact-intro">
            <p class="eyebrow"><?= t('contact_title') ?></p>
            <h1>Let's talk food.</h1>
            <p><?= t('contact_intro') ?></p>

            <ul class="contact-info">
                <li>
                    <i class="ri-time-line"></i>
                    <div>
                        <span><?= t('opening_hours') ?></span>
                        <strong><?= t('opening_hours_value') ?></strong>
                    </div>
                </li>
                <li>
                    <i class="ri-map-pin-2-line"></i>
                    <div>
                        <span><?= t('find_us') ?></span>
                        <strong><?= t('find_us_value') ?></strong>
                    </div>
                </li>
                <li>
                    <i class="ri-mail-line"></i>
                    <div>
                        <span><?= t('email_us') ?></span>
                        <strong>hello@alibaba-cafeteria.com</strong>
                    </div>
                </li>
            </ul>

            <div class="social-row">
                <a href="#" aria-label="Facebook"><i class="ri-facebook-circle-fill"></i></a>
                <a href="#" aria-label="Twitter"><i class="ri-twitter-x-fill"></i></a>
                <a href="#" aria-label="Instagram"><i class="ri-instagram-line"></i></a>
            </div>
        </section>

        <form id="contactForm" class="contact-form" novalidate>
            <h2><?= t('send') ?> <?= t('message_placeholder') ?></h2>

            <div class="name-group">
                <input type="text" id="firstName" name="firstName"
                    placeholder="<?= t('first_name') ?>" maxlength="50" required>

                <input type="text" id="lastName" name="lastName"
                    placeholder="<?= t('last_name') ?>" maxlength="50">
            </div>

            <input type="email" id="email" name="email"
                placeholder="<?= t('email') ?>" maxlength="100" required>

            <label for="message"><?= t('message_here') ?></label>

            <textarea id="message" name="message"
                placeholder="<?= t('message_placeholder') ?>" maxlength="2000" required></textarea>

            <input type="submit" value="<?= t('send') ?>" id="button">

            <a href="products.php" class="btn btn-ghost">
                <i class="ri-arrow-left-line"></i>
                <?= t('back_menu') ?>
            </a>
        </form>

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

        document.getElementById('contactForm').addEventListener('submit', function(e){
            e.preventDefault();

            const form = this;
            const button = document.getElementById('button');
            if (button) button.disabled = true;

            fetch('contact_submit.php', {
                method: 'POST',
                body: new FormData(form)
            })
            .then(async res => {
                const text = await res.text();
                try { return JSON.parse(text); }
                catch (err) { return { success: false }; }
            })
            .then(data => {
                if (data.success) {
                    alert(<?= json_encode(t('sent_success')) ?>);
                    form.reset();
                } else {
                    alert(data.message || <?= json_encode(t('sent_error')) ?>);
                }
            })
            .catch(() => {
                alert(<?= json_encode(t('sent_error')) ?>);
            })
            .finally(() => {
                if (button) button.disabled = false;
            });
        });
    </script>

</body>
</html>

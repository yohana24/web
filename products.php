<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'db.php';
include 'auth_check.php';
include 'lang.php';
include 'helpers.php';

// التأكد إن المستخدم عامل تسجيل دخول
if (!isset($_SESSION['user_id'])) {
    header("Location: " . cafe_url("index.php"));
    exit();
}

// التحقق من نسخة الجلسة (لمنع تداخل التبويبات)
$session_instance = $_SESSION['session_instance'] ?? '';

$user_id  = (int)$_SESSION['user_id'];
$table_id = (int)($_SESSION['table_id'] ?? 0);

// الطاولات المتاحة للاختيار من المنيو (من غير QR)
$tables = [];
$tRes = $conn->query("SELECT table_id, table_number FROM tables ORDER BY table_number");
while ($t = $tRes->fetch_assoc()) {
    $tables[] = $t;
}

$currentTableNumber = null;
if ($table_id > 0) {
    foreach ($tables as $t) {
        if ((int)$t['table_id'] === $table_id) {
            $currentTableNumber = (int)$t['table_number'];
            break;
        }
    }
}

// المنتجات مع التقييمات المتوسطة
$user_id_for_rating = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$products = [];
$pRes = $conn->query("
    SELECT p.*,
           COALESCE(AVG(pr.rating), 0) AS avg_rating,
           COUNT(pr.rating_id) AS rating_count,
           MAX(CASE WHEN pr.user_id = $user_id_for_rating THEN pr.rating END) AS user_rating
    FROM products p
    LEFT JOIN product_ratings pr ON pr.product_id = p.product_id
    GROUP BY p.product_id
    ORDER BY p.category_id, p.name
");
while ($p = $pRes->fetch_assoc()) {
    $products[] = $p;
}

$flavorsByProduct = [];
$fRes = $conn->query("SELECT * FROM product_flavors ORDER BY flavor_id");
while ($f = $fRes->fetch_assoc()) {
    $flavorsByProduct[(int)$f['product_id']][] = $f;
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <script>window.CAFE_SID = <?= json_encode(function_exists('cafe_sid') ? cafe_sid() : session_id()) ?>;</script>
    <script src="tab_sync.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= t('menu') ?> · Alibaba</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.1/fonts/remixicon.min.css" rel="stylesheet">

    <link rel="stylesheet" href="restaurant.css">
</head>
<body class="page-menu">

    <header class="site-header">
        <a class="brand" href="home.php">Alibaba<span>.</span></a>

        <nav class="site-nav" id="navLinks">
            <a href="home.php"><?= t('home') ?></a>
            <a href="products.php" class="active"><?= t('menu') ?></a>
            <a href="about.php"><?= t('about') ?></a>
            <a href="Contact Us.php"><?= t('contact') ?></a>
            <a href="my_orders.php"><?= t('my_orders') ?></a>
        </nav>

        <div class="header-actions">
            <button type="button" class="cart-btn" onclick="toggleCart()" aria-label="<?= t('cart') ?>">
                <i class="ri-shopping-bag-3-line"></i>
                <span id="cartCount">0</span>
            </button>
            <a class="logout-link" href="logout.php"><?= t('logout') ?></a>
            <button type="button" class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false" aria-controls="navLinks">
                <i class="ri-menu-line"></i>
            </button>
        </div>
    </header>

    <main class="menu-page">

        <section class="menu-hero">
            <div>
                <p class="eyebrow">Alibaba Cafeteria</p>
                <h1>Fresh food, made for your table.</h1>
                <p class="muted">Pick your favourites, add a note, and we will take it from there.</p>
            </div>

            <?php if ($currentTableNumber !== null): ?>
                <span class="table-chip"><i class="ri-map-pin-2-line"></i> Table #<?= $currentTableNumber ?></span>
            <?php endif; ?>
        </section>

        <div class="menu-toolbar">
            <div class="search">
                <i class="ri-search-line"></i>
                <input type="text" class="search_input" placeholder="<?= t('search') ?>">
            </div>
            <p class="toolbar-note"><?= count($products) ?> items · freshly prepared</p>
        </div>

        <div class="product-grid search-results">
            <?php if (count($products) === 0): ?>
                <p class="empty-state">No products yet.</p>
            <?php endif; ?>

            <?php foreach ($products as $p):
                $pid = (int)$p['product_id'];
                $inStock = (int)$p['stock_quantity'] > 0;
                $img = product_image_src($p['image']);
                $flavors = $flavorsByProduct[$pid] ?? [];
            ?>
                <article class="card-container"
                    data-name="<?= e($p['name']) ?>"
                    data-price="<?= (float)$p['price'] ?>"
                    data-default-image="<?= e($img) ?>"
                    data-default-price="<?= (float)$p['price'] ?>">

                    <div class="product-media">
                        <img src="<?= e($img) ?>"
                             alt="<?= e($p['name']) ?>"
                             class="potato"
                             loading="lazy"
                             decoding="async">
                        <?php if (!$inStock): ?>
                            <span class="badge badge-soldout"><?= t('out_of_stock') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="product-body">
                        <div class="product-head">
                            <h2 data-original-name="<?= e($p['name']) ?>"><?= e($p['name']) ?></h2>
                            <div class="price"><span class="price-value"><?= money($p['price']) ?></span> <small>EGP</small></div>
                        </div>

                        <div class="product-rating">
                            <div class="stars" data-product-id="<?= $pid ?>" data-user-rating="<?= (float)($p['user_rating'] ?? 0) ?>">
                                <?php
                                $avgRating = (float)($p['avg_rating'] ?? 0);
                                $ratingCount = (int)($p['rating_count'] ?? 0);
                                $fullStars = (int)floor($avgRating);
                                $hasHalf = ($avgRating - $fullStars) >= 0.5;
                                for ($s = 1; $s <= 5; $s++):
                                    if ($s <= $fullStars):
                                        echo '<i class="ri-star-fill star star-filled"></i>';
                                    elseif ($hasHalf && $s === $fullStars + 1):
                                        echo '<i class="ri-star-half-fill star star-half"></i>';
                                    else:
                                        echo '<i class="ri-star-line star star-empty"></i>';
                                    endif;
                                endfor;
                                ?>
                            </div>
                            <span class="rating-text"><?= number_format($avgRating, 1) ?> <small>(<?= $ratingCount ?> <?= t('ratings') ?>)</small></span>
                        </div>

                        <?php if ($user_id_for_rating > 0): ?>
                            <div class="user-rating-select" data-product-id="<?= $pid ?>">
                                <span class="rating-label"><?= t('rate_this_product') ?>:</span>
                                <div class="user-stars" data-product-id="<?= $pid ?>" data-current-rating="<?= (float)($p['user_rating'] ?? 0) ?>">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <i class="ri-star-line star user-star" data-rating="<?= $s ?>" data-product-id="<?= $pid ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <span class="user-rating-msg" id="rating-msg-<?= $pid ?>"></span>
                            </div>
                        <?php endif; ?>

                        <p class="product-desc"><?= e($p['description'] ?: 'A cafeteria favourite.') ?></p>

                        <?php if (count($flavors) > 0): ?>
                            <div class="flavor-container">
                                <select class="flavor-select" data-product-id="<?= $pid ?>">
                                    <option value=""><?= t('choose_flavor') ?></option>
                                    <?php foreach ($flavors as $flavor): ?>
                                        <option
                                            value="<?= (int)$flavor['flavor_id'] ?>"
                                            data-name="<?= e($flavor['flavor_name']) ?>"
                                            data-image="<?= e(product_image_src($flavor['image'])) ?>"
                                            data-price="<?= (float)$flavor['price'] ?>">
                                            <?= e($flavor['flavor_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <?php if ($inStock): ?>
                            <button class="add-to-cart"
                                data-id="<?= $pid ?>"
                                data-name="<?= e($p['name']) ?>"
                                data-price="<?= (float)$p['price'] ?>">
                                <span><?= t('add_to_cart') ?></span>
                                <i class="ri-add-line"></i>
                            </button>
                        <?php else: ?>
                            <button class="add-to-cart disabled-stock" disabled>
                                <span><?= t('out_of_stock') ?></span>
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

    </main>

    <!-- ===== Cart drawer ===== -->
    <div class="cart-overlay" id="cartOverlay" onclick="closeCart()"></div>

    <aside class="cart-popup" id="cartPopup" aria-label="<?= t('cart') ?>">
        <div class="cart-head">
            <div>
                <p class="eyebrow">Your order</p>
                <h3><?= t('cart') ?></h3>
            </div>
            <button type="button" class="icon-btn" onclick="closeCart()" aria-label="<?= t('close') ?>">
                <i class="ri-close-line"></i>
            </button>
        </div>

        <div class="table-picker">
            <label for="tableSelect">Dine-in table</label>
            <select id="tableSelect">
                <option value="">Choose a table</option>
                <?php foreach ($tables as $t): ?>
                    <option value="<?= (int)$t['table_id'] ?>" <?= ((int)$t['table_id'] === $table_id ? 'selected' : '') ?>>
                        Table #<?= (int)$t['table_number'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="hint">Or use Takeaway below.</p>
        </div>

        <ul id="cartItems" class="cart-items"></ul>
        <p class="cart-empty" id="cartEmpty">Your cart is empty.</p>

        <div class="cart-total">
            <span><?= t('total') ?></span>
            <strong><span id="totalPrice">0</span> EGP</strong>
        </div>

        <div class="cart-actions">
            <button type="button" class="btn btn-ghost clear-btn" onclick="clearCart()"><?= t('clear') ?></button>
            <button type="button" class="btn btn-primary confirm-btn" id="confirmTableBtn" onclick="confirmOrder(false)">
                <?= t('confirm_order_table') ?>
            </button>
            <button type="button" class="btn btn-secondary takeaway-btn" id="confirmTakeawayBtn" onclick="confirmOrder(true)">
                <?= t('takeaway_order') ?>
            </button>
        </div>
    </aside>

    <div id="lastOrderBanner" class="toast-banner" hidden></div>

    <script>
        window.CAFE_USER_ID = <?= $user_id ?>;
        window.CAFE_TABLE_ID = <?= $table_id ?>;
        window.CAFE_LANG = <?= json_encode($lang) ?>;
    </script>
    <script src="products.js"></script>
</body>
</html>

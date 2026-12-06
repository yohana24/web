<?php
session_set_cookie_params([
    'lifetime' => 86400,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
require_once __DIR__ . '/tab_bootstrap.php';
include 'lang.php';
include 'db.php';
include 'helpers.php';

// Fresh tab instance used by JS to bind this tab to the login it performs.
$tab_instance = bin2hex(random_bytes(16));

// لو المستخدم جاي من QR: نتأكد إن الطاولة موجودة قبل ما نحفظها
if(isset($_GET['table_id'])){
    $tid = (int)$_GET['table_id'];
    $tCheck = $conn->prepare("SELECT table_id FROM tables WHERE table_id=?");
    $tCheck->bind_param("i", $tid);
    $tCheck->execute();
    $tCheck->store_result();
    if($tCheck->num_rows === 1){
        $_SESSION['table_id'] = $tid;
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

    <title><?= t('login_title') ?> · Alibaba</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.1/fonts/remixicon.min.css" rel="stylesheet">

    <link rel="stylesheet" href="restaurant.css">
</head>
<body class="page-auth slide-ready">

    <div class="auth-page">

        <!-- Language Selector -->
        <div class="auth-lang">
            <label for="langSelect"><?= t('language') ?? 'Language:' ?></label>
            <select id="langSelect" name="lang">
                <option value="en" <?= ($lang === 'en' ? 'selected' : '') ?>><?= t('english') ?? 'English' ?></option>
                <option value="ar" <?= ($lang === 'ar' ? 'selected' : '') ?>><?= t('arabic') ?? 'العربية' ?></option>
            </select>
        </div>

        <!-- Centered Brand Title -->
        <header class="auth-brand">
            <div class="brand-box">
                <a class="brand" href="home.php">Alibaba<span>.</span></a>
                <p class="tagline"><?= t('welcome_back') ?? 'Welcome back to Alibaba.' ?></p>
            </div>
        </header>

        <!-- Auth Card -->
        <div class="auth-card">
            <div class="auth-divider"></div>

            <!-- SIGN IN SLIDE -->
            <div class="auth-slide signin-slide active" id="slide-signin">
                <div class="form signinform">
                    <form id="loginForm">
                        <h3><?= t('signin_header') ?></h3>
                        <p class="muted"><?= t('welcome_back') ?? 'Welcome back to Alibaba.' ?></p>

                        <div class="input-group">
                            <i class="ri-mail-line input-icon"></i>
                            <input type="email" name="email" placeholder="<?= t('email') ?>" required>
                        </div>

                        <div class="input-group">
                            <i class="ri-lock-line input-icon"></i>
                            <input type="password" name="password" placeholder="<?= t('password') ?>" required>
                        </div>

                        <div id="loginError" class="error"></div>

                        <button type="submit" class="btn-submit"><?= t('login_btn') ?></button>

                        <div class="auth-inline-actions">
                            <p class="muted auth-inline-label"><?= $lang === 'ar' ? 'أو' : 'Or' ?></p>
                            <div class="auth-tabs auth-tabs-inline">
                                <button type="button" class="auth-tab signinBtn active" aria-pressed="true" data-tab="signin">
                                    <i class="ri-login-box-line"></i> <?= t('signin_btn') ?>
                                </button>
                                <button type="button" class="auth-tab signupBtn" aria-pressed="false" data-tab="signup">
                                    <i class="ri-user-add-line"></i> <?= t('signup_btn') ?>
                                </button>
                                <button type="button" class="auth-tab guestBtn" aria-pressed="false" data-tab="guest">
                                    <i class="ri-user-line"></i> <?= t('guest_login') ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- SIGN UP SLIDE -->
            <div class="auth-slide signup-slide" id="slide-signup">
                <div class="form signupform">
                    <form id="signupForm">
                        <h3><?= t('signup_header') ?></h3>
                        <p class="muted"><?= t('join_us') ?? 'Join Alibaba today.' ?></p>

                        <div class="input-group">
                            <i class="ri-user-line input-icon"></i>
                            <input type="text" name="username" placeholder="<?= t('username') ?>" required>
                        </div>

                        <div class="input-group">
                            <i class="ri-mail-line input-icon"></i>
                            <input type="email" name="email" placeholder="<?= t('email') ?>" required>
                        </div>

                        <div class="input-group">
                            <i class="ri-lock-line input-icon"></i>
                            <input type="password" name="password" placeholder="<?= t('password') ?>" required>
                        </div>

                        <div class="input-group">
                            <i class="ri-lock-line input-icon"></i>
                            <input type="password" name="confirm_password" placeholder="<?= t('confirm_password') ?>" required>
                        </div>

                        <div class="input-group">
                            <i class="ri-phone-line input-icon"></i>
                            <input type="text" name="phone" placeholder="<?= t('phone') ?>" required>
                        </div>

                        <div class="input-group">
                            <i class="ri-genderless-line input-icon"></i>
                            <select name="gender" required>
                                <option value=""><?= t('choose_gender') ?? 'Choose gender' ?></option>
                                <option value="male"><?= t('male') ?></option>
                                <option value="female"><?= t('female') ?></option>
                            </select>
                        </div>

                        <div class="input-group">
                            <i class="ri-calendar-line input-icon"></i>
                            <input type="number" name="age" placeholder="<?= t('age') ?>" required>
                        </div>

                        <div class="input-group">
                            <i class="ri-building-4-line input-icon"></i>
                            <select id="institute" name="institute" required>
                                <option value=""><?= t('choose_institute') ?? 'Choose institute' ?></option>
                                <option value="commerce"><?= t('commerce') ?? 'Commerce' ?></option>
                                <option value="engineering"><?= t('engineering') ?? 'Engineering' ?></option>
                            </select>
                        </div>

                        <div class="input-group" id="departmentGroup" style="display:none;">
                            <i class="ri-briefcase-line input-icon"></i>
                            <select id="department" name="department">
                                <option value="electronics"><?= t('electronics') ?? 'Electronics' ?></option>
                                <option value="architecture"><?= t('architecture') ?? 'Architecture' ?></option>
                                <option value="civil"><?= t('civil') ?? 'Civil' ?></option>
                            </select>
                        </div>

                        <div id="signupError" class="error"></div>

                        <button type="submit" class="btn-submit"><?= t('signup_btn_submit') ?></button>

                        <div class="auth-inline-actions">
                            <p class="muted auth-inline-label"><?= $lang === 'ar' ? 'أو' : 'Or' ?></p>
                            <div class="auth-tabs auth-tabs-inline">
                                <button type="button" class="auth-tab signinBtn" aria-pressed="false" data-tab="signin">
                                    <i class="ri-login-box-line"></i> <?= t('signin_btn') ?>
                                </button>
                                <button type="button" class="auth-tab signupBtn active" aria-pressed="true" data-tab="signup">
                                    <i class="ri-user-add-line"></i> <?= t('signup_btn') ?>
                                </button>
                                <button type="button" class="auth-tab guestBtn" aria-pressed="false" data-tab="guest">
                                    <i class="ri-user-line"></i> <?= t('guest_login') ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- GUEST LOGIN SLIDE -->
            <div class="auth-slide guest-slide" id="slide-guest">
                <div class="form guestform">
                    <form id="guestForm">
                        <h3><?= t('guest_title') ?></h3>
                        <p class="muted"><?= t('guest_desc') ?></p>
                        <div class="input-group">
                            <i class="ri-user-line input-icon"></i>
                            <input type="text" name="guest_name" placeholder="<?= t('guest_name_placeholder') ?>" value="Guest Customer" required>
                        </div>
                        <div id="guestError" class="error"></div>
                        <button type="submit" class="btn-submit"><?= t('enter_as_guest') ?></button>

                        <div class="auth-inline-actions">
                            <p class="muted auth-inline-label"><?= $lang === 'ar' ? 'أو' : 'Or' ?></p>
                            <div class="auth-tabs auth-tabs-inline">
                                <button type="button" class="auth-tab signinBtn" aria-pressed="false" data-tab="signin">
                                    <i class="ri-login-box-line"></i> <?= t('signin_btn') ?>
                                </button>
                                <button type="button" class="auth-tab signupBtn" aria-pressed="false" data-tab="signup">
                                    <i class="ri-user-add-line"></i> <?= t('signup_btn') ?>
                                </button>
                                <button type="button" class="auth-tab guestBtn active" aria-pressed="true" data-tab="guest">
                                    <i class="ri-user-line"></i> <?= t('guest_login') ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>

<!-- حفظ table / tab session binding -->
<script>
<?php if(isset($_SESSION['table_id'])): ?>
    sessionStorage.setItem('table_id', "<?php echo $_SESSION['table_id']; ?>");
<?php endif; ?>
    // Keep the same tab instance across pages in this tab.
    // Only create one if this tab doesn't have it yet (first visit / after session_guard cleared it).
    if (!sessionStorage.getItem('cafe_session_instance')) {
        sessionStorage.setItem('cafe_session_instance', '<?= $tab_instance ?>');
    }
</script>

<!-- Language Selector -->
<script>
    const langSelect = document.getElementById('langSelect');
    if (langSelect) {
        langSelect.addEventListener('change', function() {
            const lang = this.value;
            fetch('set_lang.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'lang=' + encodeURIComponent(lang)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            })
            .catch(err => console.error('Language error:', err));
        });
    }
</script>

<script src="login.js"></script>

</body>
</html>

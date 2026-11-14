<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff'){
    header("Location: index.php");
    exit;
}

include 'db.php';
include 'auth_check.php';
include 'lang.php';

$isAr = ($lang === 'ar');

// strings the JavaScript needs (so it works in both languages)
$jsKeys = [
    'staff_order_no','staff_table_no','staff_takeaway','staff_created_by','staff_total',
    'staff_confirm_btn','staff_done','staff_no_orders','staff_load_error','staff_update_error',
    'staff_no_details','staff_wa_hello','staff_wa_order','staff_wa_details','staff_wa_ready',
    'staff_wa_thanks','st_pending','st_preparing','st_ready','st_completed'
];
$jsStrings = [];
foreach($jsKeys as $k){ $jsStrings[$k] = t($k); }
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $isAr ? 'rtl' : 'ltr'; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo t('staff_title'); ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="staff_orders.css">
</head>
<body>

<!-- scroll to top -->
<div id="progress">
      <span id="progress-value">&#x1F815;</span>
</div>

<!-- ===== Top bar with logout ===== -->
<div class="staff-topbar">
    <span class="staff-user">
        👤 <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>
    </span>
    <a href="logout.php" class="logout-btn"><?php echo t('logout'); ?></a>
</div>

<h2>📋 <?php echo t('staff_title'); ?></h2>
<div id="ordersContainer"></div>

<script>
const STAFF_T = <?php echo json_encode($jsStrings, JSON_UNESCAPED_UNICODE); ?>;
const STAFF_LANG = <?php echo json_encode($lang); ?>;
</script>
<script defer src="staff_orders.js"></script>

</body>
</html>

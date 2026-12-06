<?php
require_once __DIR__ . '/tab_bootstrap.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . cafe_url("index.php"));
    exit;
}

$session_instance = $_SESSION['session_instance'] ?? '';
include 'auth_check.php';
include 'lang.php';
include 'helpers.php';

unset($_SESSION['table_id']);
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <script>window.CAFE_SID = <?= json_encode(function_exists('cafe_sid') ? cafe_sid() : session_id()) ?>;</script>
    <script src="tab_sync.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= t('admin_dashboard') ?> · Alibaba</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.1/fonts/remixicon.min.css" rel="stylesheet">

    <link rel="stylesheet" href="restaurant.css">
</head>
<body class="admin-body">

<div class="wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <h2>Alibaba<span>.</span></h2>

        <a href="#" class="active" data-tab="analytics"><i class="ri-bar-chart-box-line"></i> <?= t('analytics') ?></a>
        <a href="#" data-tab="orders"><i class="ri-receipt-line"></i> <?= t('orders') ?></a>
        <a href="#" data-tab="tables"><i class="ri-table-line"></i> <?= t('tables') ?></a>
        <a href="#" data-tab="products"><i class="ri-restaurant-2-line"></i> <?= t('products') ?></a>
        <a href="#" data-tab="users"><i class="ri-group-line"></i> <?= t('users') ?></a>
        <a href="#" data-tab="reports"><i class="ri-message-3-line"></i> <?= t('messages') ?></a>
    </aside>

    <!-- MAIN AREA -->
    <div class="main-area">

        <div class="topbar">
            <span><?= t('admin') ?> · <?= e($_SESSION['user_name'] ?? '') ?></span>
            <a href="logout.php" class="logout-btn"><?= t('logout') ?></a>
        </div>

        <div class="main-content">

            <div id="orders" class="tab-content active"></div>
            <div id="tables" class="tab-content"></div>
            <div id="products" class="tab-content"></div>
            <div id="users" class="tab-content"></div>
            <div id="reports" class="tab-content"></div>

            <!-- ANALYTICS -->
            <div id="analytics" class="tab-content">

                <iframe
                    src="https://app.powerbi.com/view?r=eyJrIjoiM2NkMTNjY2UtMzFlOC00YjYxLTliYzgtNWEzZDlkN2VmODU2IiwidCI6IjI1Y2UwMjYxLWJiZDYtNDljZC1hMWUyLTU0MjYwODg2ZDE1OSJ9"
                    width="100%"
                    height="600"
                    style="border:none;border-radius:18px;"
                    loading="lazy">
                </iframe>

                <div class="export-box">
                    <label for="from_date"><?= t('from') ?>:</label>
                    <input type="date" id="from_date">

                    <label for="to_date"><?= t('to') ?>:</label>
                    <input type="date" id="to_date">

                    <button type="button" class="btn btn-primary" onclick="exportExcel()"><?= t('export_excel') ?></button>
                    <button type="button" class="btn btn-secondary" onclick="exportPDF()"><?= t('export_pdf') ?></button>
                </div>

                <div class="backup-box">
                    <h3><?= t('backup_system') ?></h3>

                    <button type="button" onclick="window.open('backup.php?type=daily')"><?= t('daily_backup') ?></button>
                    <button type="button" onclick="window.open('backup.php?type=monthly')"><?= t('monthly_backup') ?></button>
                    <button type="button" onclick="window.open('backup.php?type=yearly')"><?= t('yearly_backup') ?></button>
                </div>

            </div>

        </div>
    </div>
</div>

<!-- ================= MODALS ================= -->

<!-- USER MODAL -->
<div id="userModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeUserModal()">&times;</span>

    <h3 id="userModalTitle"><?= t('add_user') ?></h3>

    <form id="userForm">
      <input type="hidden" id="user_id" name="user_id">

      <label for="user_name"><?= t('name') ?></label>
      <input type="text" id="user_name" name="name" required>

      <label for="user_email"><?= t('email') ?></label>
      <input type="email" id="user_email" name="email" required>

      <label for="user_password"><?= t('password') ?></label>
      <input type="password" id="user_password" name="password">

      <label for="user_role"><?= t('role') ?></label>
      <select id="user_role" name="role">
        <option value="admin">Admin</option>
        <option value="staff">Staff</option>
        <option value="customer">Customer</option>
      </select>

      <button type="submit"><?= t('save') ?></button>
    </form>
  </div>
</div>

<!-- TABLE MODAL -->
<div id="tableModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeTableModal()">&times;</span>

    <h3 id="tableModalTitle"><?= t('add_table') ?></h3>

    <form id="tableForm">
      <input type="hidden" id="table_id" name="table_id">

      <label for="table_number"><?= t('table_number') ?></label>
      <input type="number" id="table_number" name="table_number" min="1" required>

      <label for="table_status"><?= t('status') ?></label>
      <select id="table_status" name="status">
        <option value="available"><?= t('available') ?></option>
        <option value="occupied"><?= t('occupied') ?></option>
      </select>

      <button type="submit"><?= t('save') ?></button>
    </form>
  </div>
</div>

<!-- PRODUCT MODAL -->
<div id="productModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeProductModal()">&times;</span>

    <h3 id="productModalTitle"><?= t('add_product') ?></h3>

    <form id="productForm" enctype="multipart/form-data">
      <input type="hidden" id="product_id" name="product_id">

      <label for="product_name"><?= t('name') ?></label>
      <input type="text" id="product_name" name="name" required>

      <label for="product_price"><?= t('price') ?></label>
      <input type="number" id="product_price" name="price" step="0.01" min="0" required>

      <label for="product_description"><?= t('description') ?></label>
      <input type="text" id="product_description" name="description">

      <label for="product_stock"><?= t('stock_quantity') ?></label>
      <input type="number" id="product_stock" name="stock_quantity" min="0">

      <label for="product_category"><?= t('category_id') ?></label>
      <input type="number" id="product_category" name="category_id" min="0">

      <label for="product_image"><?= t('image') ?></label>
      <input type="file" id="product_image" name="image" accept="image/png,image/jpeg,image/gif,image/webp">
      <p class="hint">Leave empty to keep the current image. Max 5MB.</p>

      <button type="submit"><?= t('save') ?></button>
    </form>
  </div>
</div>

<!-- FLAVOR MODAL -->
<div id="flavorModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeFlavorModal()">&times;</span>

    <h3 id="flavorModalTitle"><?= t('flavors') ?></h3>

    <form id="flavorForm" enctype="multipart/form-data">

      <input type="hidden" id="flavor_id" name="flavor_id">
      <input type="hidden" id="flavor_product_id" name="product_id">

      <label for="flavor_name"><?= t('flavor_name') ?></label>
      <input type="text" id="flavor_name" name="flavor_name" required>

      <label for="flavor_price"><?= t('price') ?></label>
      <input type="number" id="flavor_price" name="price" step="0.01" min="0" required>

      <label for="flavor_stock_quantity"><?= t('stock') ?></label>
      <input type="number" id="flavor_stock_quantity" name="stock_quantity" min="0" required>

      <label for="flavor_image"><?= t('image') ?></label>
      <input type="file" id="flavor_image" name="image" accept="image/png,image/jpeg,image/gif,image/webp">

      <button type="submit"><?= t('save') ?></button>
    </form>

    <div id="flavorsList"></div>
    <div id="flavorDropdownContainer"></div>

  </div>
</div>

<!-- SCRIPTS -->
<script>
    let LANG = <?= json_encode($lang) ?>;
</script>

<script src="admin_dashboard.js"></script>
</body>
</html>

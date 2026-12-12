<<<<<<< HEAD

<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/guard.php';

require_role(['admin']);

$from = safe_date($_GET['from'] ?? null);
$to   = safe_date($_GET['to'] ?? null);

// Check whether the users table has a phone column
$phoneCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
$hasPhone = $phoneCheck && $phoneCheck->num_rows > 0;

$phoneSelect = $hasPhone ? "u.phone" : "''";

$where = [];

if ($from) {
    $where[] = "DATE(o.created_at) >= '$from'";
}

if ($to) {
    $where[] = "DATE(o.created_at) <= '$to'";
}

$sql = "
SELECT
    o.order_id,
    o.order_number,
    o.total_amount,
    o.status,
    o.created_at,

    u.name AS customer_name,
    $phoneSelect AS customer_phone,

    CASE
        WHEN o.table_id IS NULL OR o.table_id = 0 THEN 'Takeaway'
        ELSE COALESCE(CAST(t.table_number AS CHAR), '')
    END AS table_name,

    p.name AS product_name,
    oi.quantity,
    oi.price AS item_price,
    oi.subtotal AS item_subtotal,
    oi.note AS item_note

FROM orders o

LEFT JOIN users u
    ON o.user_id = u.user_id

LEFT JOIN tables t
    ON o.table_id = t.table_id

LEFT JOIN order_items oi
    ON o.order_id = oi.order_id

LEFT JOIN products p
    ON oi.product_id = p.product_id
";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY o.created_at DESC, o.order_id DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Export error: " . $conn->error);
}

function excelCell($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=full_orders_report.xls");

echo "\xEF\xBB\xBF";

?>

<html>
<head>
<meta charset="UTF-8">
</head>

<body>

<h2>Full Orders Report</h2>

<table border="1">
<thead>
<tr>
    <th>Order ID</th>
    <th>Order Number</th>
    <th>Customer Name</th>
    <th>Customer Phone</th>
    <th>Table / Type</th>
    <th>Order Date</th>
    <th>Order Status</th>
    <th>Order Total</th>
    <th>Product</th>
    <th>Quantity</th>
    <th>Unit Price</th>
    <th>Item Subtotal</th>
    <th>Notes / Flavor</th>
</tr>
</thead>

<tbody>

<?php while ($row = $result->fetch_assoc()): ?>

<tr>
    <td><?= excelCell($row['order_id']) ?></td>
    <td><?= excelCell($row['order_number']) ?></td>
    <td><?= excelCell($row['customer_name']) ?></td>
    <td><?= excelCell($row['customer_phone']) ?></td>
    <td><?= excelCell($row['table_name']) ?></td>
    <td><?= excelCell($row['created_at']) ?></td>
    <td><?= excelCell($row['status']) ?></td>
    <td><?= excelCell($row['total_amount']) ?></td>
    <td><?= excelCell($row['product_name'] ?? 'No items') ?></td>
    <td><?= excelCell($row['quantity']) ?></td>
    <td><?= excelCell($row['item_price']) ?></td>
    <td><?= excelCell($row['item_subtotal']) ?></td>
    <td><?= excelCell($row['item_note']) ?></td>
</tr>

<?php endwhile; ?>

</tbody>
</table>

</body>
</html>

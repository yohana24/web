<<<<<<< HEAD

<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/guard.php';

require_role(['admin']);

$from = safe_date($_GET['from'] ?? null);
$to   = safe_date($_GET['to'] ?? null);

// Check phone column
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
    die("Database error: " . $conn->error);
}

function pdfCell($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$html = '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">

<style>

@page {
    margin: 20px;
}

body {
    font-family: DejaVu Sans, sans-serif;
    font-size: 8px;
}

h2 {
    text-align: center;
    margin-bottom: 15px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background-color: #eeeeee;
    font-weight: bold;
}

th, td {
    border: 1px solid #555;
    padding: 5px;
    text-align: center;
}

</style>
</head>

<body>

<h2>Full Orders Report</h2>

<table>

<thead>
<tr>
    <th>Order ID</th>
    <th>Order Number</th>
    <th>Customer</th>
    <th>Phone</th>
    <th>Table</th>
    <th>Date</th>
    <th>Status</th>
    <th>Total</th>
    <th>Product</th>
    <th>Qty</th>
    <th>Price</th>
    <th>Subtotal</th>
    <th>Notes</th>
</tr>
</thead>

<tbody>
';

while ($row = $result->fetch_assoc()) {

    $html .= '
    <tr>
        <td>' . pdfCell($row['order_id']) . '</td>
        <td>' . pdfCell($row['order_number']) . '</td>
        <td>' . pdfCell($row['customer_name']) . '</td>
        <td>' . pdfCell($row['customer_phone']) . '</td>
        <td>' . pdfCell($row['table_name']) . '</td>
        <td>' . pdfCell($row['created_at']) . '</td>
        <td>' . pdfCell($row['status']) . '</td>
        <td>' . pdfCell($row['total_amount']) . '</td>
        <td>' . pdfCell($row['product_name'] ?? 'No items') . '</td>
        <td>' . pdfCell($row['quantity']) . '</td>
        <td>' . pdfCell($row['item_price']) . '</td>
        <td>' . pdfCell($row['item_subtotal']) . '</td>
        <td>' . pdfCell($row['item_note']) . '</td>
    </tr>
    ';
}

$html .= '
</tbody>
</table>

</body>
</html>
';

$dompdf = new \Dompdf\Dompdf();

$dompdf->loadHtml($html, 'UTF-8');

$dompdf->setPaper('A4', 'landscape');

$dompdf->render();

$dompdf->stream('full_orders_report.pdf', [
    'Attachment' => true
]);

exit;

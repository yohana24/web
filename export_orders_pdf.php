<?php
require 'vendor/autoload.php';
include 'db.php';
include 'guard.php';
require_role(['admin']);

use Dompdf\Dompdf;

$from = safe_date($_GET['from'] ?? null);
$to = safe_date($_GET['to'] ?? null);

$where = "1=1";

if($from && $to){
    $where = "DATE(created_at) BETWEEN '$from' AND '$to'";
}
elseif($from){
    $where = "DATE(created_at) >= '$from'";
}
elseif($to){
    $where = "DATE(created_at) <= '$to'";
}

$sql = "SELECT order_number, total_amount, status, created_at
        FROM orders
        WHERE $where
        ORDER BY created_at DESC";

$result = $conn->query($sql);

$html = "
<h2 style='text-align:center;'>Orders Report</h2>
<table border='1' width='100%' cellpadding='8'>
<tr>
<th>Order Number</th>
<th>Total</th>
<th>Status</th>
<th>Date</th>
</tr>
";

while($row = $result->fetch_assoc()){
    $html .= "
    <tr>
        <td>".htmlspecialchars((string)$row['order_number'], ENT_QUOTES, 'UTF-8')."</td>
        <td>".htmlspecialchars((string)$row['total_amount'], ENT_QUOTES, 'UTF-8')."</td>
        <td>".htmlspecialchars((string)$row['status'], ENT_QUOTES, 'UTF-8')."</td>
        <td>".htmlspecialchars((string)$row['created_at'], ENT_QUOTES, 'UTF-8')."</td>
    </tr>";
}

$html .= "</table>";

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("orders_report.pdf", ["Attachment" => true]);
?>
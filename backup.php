<?php
include 'db.php';
include 'guard.php';
require_role(['admin']);

// whitelist عشان ما يتحقنش حاجة في اسم الملف أو الـ header
$type = $_GET['type'] ?? 'daily';
$filters = [
    'daily'   => "DATE(created_at) = CURDATE()",
    'monthly' => "MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())",
    'yearly'  => "YEAR(created_at) = YEAR(CURDATE())",
    'all'     => "1=1",
];
if(!array_key_exists($type, $filters)){
    $type = 'daily';
}
$where = $filters[$type];

$sql = "SELECT * FROM orders WHERE $where";
$result = $conn->query($sql);

$filename = "backup_" . $type . "_" . date("Y-m-d_H-i-s") . ".sql";

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename='.$filename);

echo "-- Backup File\n";
echo "-- Type: $type\n";
echo "-- Date: ".date("Y-m-d H:i:s")."\n\n";

while($row = $result->fetch_assoc()){

    echo "INSERT INTO orders (order_number, total_amount, status, created_at) VALUES (";

    echo "'".$conn->real_escape_string($row['order_number'])."',";
    echo "'".$conn->real_escape_string($row['total_amount'])."',";
    echo "'".$conn->real_escape_string($row['status'])."',";
    echo "'".$conn->real_escape_string($row['created_at'])."');\n";
}
?>
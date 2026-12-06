<?php
require_once dirname(__DIR__) . '/tab_bootstrap.php';
include '../db.php';
include '../guard.php';
require_role(['admin','staff']);
header('Content-Type: application/json');

// produkt id لازم يكون رقم صحيح، وبنستخدم prepared statement ضد الـ SQL injection
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

if ($product_id <= 0) {
    http_response_code(400);
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM product_flavors WHERE product_id = ? ORDER BY flavor_id");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while($row = $result->fetch_assoc()){
    $data[] = $row;
}

echo json_encode($data);
?>

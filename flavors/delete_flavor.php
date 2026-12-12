<?php
require_once dirname(__DIR__) . '/tab_bootstrap.php';
include '../db.php';
include '../guard.php';
require_role(['admin']);
header('Content-Type: application/json');

$id = (int)($_POST['flavor_id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success'=>false, 'message'=>'Invalid flavor id']);
    exit;
}

// اسم الجدول الحقيقي في الـ schema هو product_flavors مش flavors
$stmt = $conn->prepare("DELETE FROM product_flavors WHERE flavor_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

echo json_encode(['success'=>true]);
?>

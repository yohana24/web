<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'db.php';
include 'guard.php';
require_role(['staff','admin']);
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$order_id = (int)($data['order_id'] ?? 0);
$requested = (string)($data['status'] ?? 'Completed');

$allowed = ['Pending','Preparing','Ready','Completed'];
if(!in_array($requested, $allowed, true)){
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'Invalid status']);
    exit;
}

if($order_id <= 0){
    echo json_encode(['success'=>false]);
    exit;
}

$getOrder = $conn->prepare("SELECT user_id, order_number, status FROM orders WHERE order_id=?");
$getOrder->bind_param("i", $order_id);
$getOrder->execute();
$result = $getOrder->get_result();
$order = $result->fetch_assoc();

if(!$order){
    echo json_encode(['success'=>false,'message'=>'Order not found']);
    exit;
}

if($order['status'] === $requested || $order['status'] === 'Completed'){
    echo json_encode(['success'=>true]);
    exit;
}

$stmt = $conn->prepare("UPDATE orders SET status=? WHERE order_id=?");
$stmt->bind_param("si", $requested, $order_id);
$stmt->execute();

$message = $requested === 'Completed'
    ? 'Order completed! Order Number: ' . $order['order_number']
    : 'Order status: ' . $requested . ' - Order Number: ' . $order['order_number'];

$notif = $conn->prepare("INSERT INTO notifications (user_id, order_id, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
$notif->bind_param("iis", $order['user_id'], $order_id, $message);
$notif->execute();

echo json_encode(['success'=>true]);
?>

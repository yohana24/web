<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'db.php';
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])){
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$order_id = (int)($data['order_id'] ?? 0);
$user_id  = (int)$_SESSION['user_id'];

if($order_id <= 0){
    echo json_encode(['success'=>false,'message'=>'Invalid order']);
    exit;
}

// ===== التأكد إن الأوردر موجود وخاص بالمستخدم =====
$orderStmt = $conn->prepare("SELECT * FROM orders WHERE order_id=? AND user_id=?");
$orderStmt->bind_param("ii", $order_id, $user_id);
$orderStmt->execute();
$order = $orderStmt->get_result()->fetch_assoc();

if(!$order){
    http_response_code(404);
    echo json_encode(['success'=>false,'message'=>'Order not found']);
    exit;
}

$conn->begin_transaction();

try {
    $order_number = 'ORD_' . date('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(4));
    $total = 0.0;
    $table_id = (int)($order['table_id'] ?? 0);

    $newOrder = $conn->prepare("INSERT INTO orders (user_id, table_id, order_number, total_amount, status, created_at) VALUES (?, ?, ?, ?, 'Pending', NOW())");
    $newOrder->bind_param("iisd", $user_id, $table_id, $order_number, $total);
    $newOrder->execute();
    $new_order_id = $conn->insert_id;

    // ===== نسخ المنتجات من الأوردر القديم =====
    $items = $conn->prepare("SELECT product_id, quantity, price, note FROM order_items WHERE order_id=?");
    $items->bind_param("i", $order_id);
    $items->execute();
    $itemsResult = $items->get_result();

    $insertItem = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, subtotal, note) VALUES (?,?,?,?,?,?)");
    $updateStock = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ? AND stock_quantity >= ?");
    $checkProduct = $conn->prepare("SELECT product_id FROM products WHERE product_id = ?");

    while($item = $itemsResult->fetch_assoc()){
        $product_id = (int)$item['product_id'];
        $qty = (int)$item['quantity'];

        $checkProduct->bind_param("i", $product_id);
        $checkProduct->execute();
        $checkProduct->store_result();
        if($checkProduct->num_rows === 0 || $qty <= 0){
            throw new Exception('One of the old products is no longer available');
        }

        $price = (float)$item['price'];
        $subtotal = $price * $qty;
        $total += $subtotal;
        $note = (string)($item['note'] ?? '');

        $insertItem->bind_param("iiidds", $new_order_id, $product_id, $qty, $price, $subtotal, $note);
        $insertItem->execute();

        $updateStock->bind_param("iii", $qty, $product_id, $qty);
        $updateStock->execute();
        if($updateStock->affected_rows !== 1){
            throw new Exception('Product ran out of stock');
        }
    }

    $updateTotal = $conn->prepare("UPDATE orders SET total_amount=? WHERE order_id=?");
    $updateTotal->bind_param("di", $total, $new_order_id);
    $updateTotal->execute();

    $message = 'Order placed! Order Number: ' . $order_number;
    $notif = $conn->prepare("INSERT INTO notifications (user_id, order_id, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
    $notif->bind_param("iis", $user_id, $new_order_id, $message);
    $notif->execute();

    $conn->commit();
    echo json_encode(['success'=>true,'order_number'=>$order_number]);
} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
?>

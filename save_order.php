<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'db.php';
header('Content-Type: application/json');

$user_id = (int)($_SESSION['user_id'] ?? 0);
if(!$user_id){
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if(!is_array($input)){ $input = []; }

$cart = $input['cart'] ?? [];
$takeaway = !empty($input['takeaway']);

// الطاولة ممكن تيجي من QR (session) أو من اختيار المستخدم في صفحة المنيو.
$requestedTable = (int)($input['table_id'] ?? 0);
$table_id = $takeaway ? 0 : ($requestedTable > 0 ? $requestedTable : (int)($_SESSION['table_id'] ?? 0));

if(!$takeaway && $table_id <= 0){
    echo json_encode(['success'=>false,'message'=>'Please choose a table or use Takeaway']);
    exit;
}

// التأكد إن الطاولة موجودة فعلاً في الداتابيز
if($table_id > 0){
    $tCheck = $conn->prepare("SELECT table_id FROM tables WHERE table_id = ?");
    $tCheck->bind_param("i", $table_id);
    $tCheck->execute();
    $tCheck->store_result();
    if($tCheck->num_rows === 0){
        echo json_encode(['success'=>false,'message'=>'Invalid table, please choose another table']);
        exit;
    }
    // نحفظ اختيار الطاولة عشان يفضل مع المستخدم لو عمل Refresh.
    $_SESSION['table_id'] = $table_id;
} else {
    unset($_SESSION['table_id']);
}

if(!is_array($cart) || count($cart) === 0){
    echo json_encode(['success'=>false,'message'=>'Cart empty']);
    exit;
}

// ===== تحضير العناصر: السعر والاسم من الداتابيز مش من المتصفح =====
$items = [];
$total = 0.0;
$productStmt = $conn->prepare("SELECT name, price, stock_quantity FROM products WHERE product_id = ?");

foreach($cart as $item){
    $product_id = (int)($item['product_id'] ?? 0);
    $flavor_id  = (int)($item['flavor_id'] ?? 0);
    $qty = (int)($item['quantity'] ?? 0);

    if($product_id <= 0 || $qty <= 0 || $qty > 99){
        echo json_encode(['success'=>false,'message'=>'Invalid quantity for one of the items']);
        exit;
    }

    $productStmt->bind_param("i", $product_id);
    $productStmt->execute();
    $res = $productStmt->get_result();
    $product = $res->fetch_assoc();

    if(!$product){
        echo json_encode(['success'=>false,'message'=>'Product not found: '.$product_id]);
        exit;
    }
    if((int)$product['stock_quantity'] < $qty){
        echo json_encode(['success'=>false,'message'=>'Product '.$product['name'].' out of stock']);
        exit;
    }

    $price = (float)$product['price'];

    // النكهة مش ليها عمود في الـ schema؛ بنحفظها في note عشان ما تضيعش،
    // وسعرها بيتجيب من جدول product_flavors على السيرفر مش من المتصفح.
    $note = trim((string)($item['note'] ?? ''));
    if($flavor_id > 0){
        $flavorStmt = $conn->prepare("SELECT flavor_name, price, stock_quantity FROM product_flavors WHERE flavor_id = ? AND product_id = ?");
        $flavorStmt->bind_param("ii", $flavor_id, $product_id);
        $flavorStmt->execute();
        $flavor = $flavorStmt->get_result()->fetch_assoc();

        if(!$flavor){
            echo json_encode(['success'=>false,'message'=>'Invalid flavor for product '.$product['name']]);
            exit;
        }
        if((int)$flavor['stock_quantity'] < $qty){
            echo json_encode(['success'=>false,'message'=>'Flavor '.$flavor['flavor_name'].' out of stock']);
            exit;
        }

        $price = (float)$flavor['price'];
        $note = $note === ''
            ? ('Flavor: '.$flavor['flavor_name'])
            : ($note.' | Flavor: '.$flavor['flavor_name']);
    } elseif(!empty($item['flavor'])){
        $note = $note === '' ? ('Flavor: '.mb_substr(trim((string)$item['flavor']), 0, 50)) : $note;
    }

    $subtotal = $price * $qty;
    $total += $subtotal;

    $items[] = [
        'product_id' => $product_id,
        'flavor_id'  => $flavor_id,
        'quantity'   => $qty,
        'price'      => $price,
        'subtotal'   => $subtotal,
        'note'       => $note,
    ];
}

date_default_timezone_set('Africa/Cairo');
$order_number = 'ORD_' . date('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(4));

// ===== كل العمليات في transaction عشان المخزون ما يبوظش لو حصل خطأ =====
$conn->begin_transaction();

try {
    $stmt = $conn->prepare("INSERT INTO orders (user_id, table_id, order_number, total_amount, status, created_at) VALUES (?, ?, ?, ?, 'Pending', NOW())");
    $stmt->bind_param("iisd", $user_id, $table_id, $order_number, $total);
    $stmt->execute();
    $order_id = $conn->insert_id;

    $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, subtotal, note) VALUES (?,?,?,?,?,?)");
    $stockStmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ? AND stock_quantity >= ?");
    $flavorStockStmt = $conn->prepare("UPDATE product_flavors SET stock_quantity = stock_quantity - ? WHERE flavor_id = ? AND product_id = ? AND stock_quantity >= ?");

    foreach($items as $item){
        $itemStmt->bind_param("iiidds", $order_id, $item['product_id'], $item['quantity'], $item['price'], $item['subtotal'], $item['note']);
        $itemStmt->execute();

        $stockStmt->bind_param("iii", $item['quantity'], $item['product_id'], $item['quantity']);
        $stockStmt->execute();
        if($stockStmt->affected_rows !== 1){
            throw new Exception('Product ran out of stock');
        }

        if($item['flavor_id'] > 0){
            $flavorStockStmt->bind_param("iiii", $item['quantity'], $item['flavor_id'], $item['product_id'], $item['quantity']);
            $flavorStockStmt->execute();
            if($flavorStockStmt->affected_rows !== 1){
                throw new Exception('Flavor ran out of stock');
            }
        }
    }

    // إشعار عند إنشاء الطلب
    $message = 'Order placed! Order Number: ' . $order_number;
    $notif = $conn->prepare("INSERT INTO notifications (user_id, order_id, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
    $notif->bind_param("iis", $user_id, $order_id, $message);
    $notif->execute();

    $conn->commit();
    echo json_encode([
        'success' => true,
        'order_id' => (int)$order_id,
        'order_number' => $order_number,
        'table_id' => (int)$table_id,
        'takeaway' => (bool)$takeaway,
    ]);
} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
?>

<?php
require_once dirname(__DIR__) . '/tab_bootstrap.php';
include '../db.php';
include '../guard.php';
require_role(['admin']);
header('Content-Type: application/json');

// استلام البيانات (بنقبل الاسمين القديم والجديد عشان الفورمين ما يتكسروش)
$flavor_id   = isset($_POST['flavor_id']) ? (int)$_POST['flavor_id'] : 0;
$product_id  = (int)($_POST['product_id'] ?? 0);
$name        = trim((string)($_POST['flavor_name'] ?? ''));
$price       = (float)($_POST['price'] ?? $_POST['flavor_price'] ?? 0);
$stock       = (int)($_POST['stock_quantity'] ?? $_POST['flavor_stock_quantity'] ?? 0);

if ($product_id <= 0 || $name === '' || $price < 0 || $stock < 0) {
    http_response_code(400);
    echo json_encode(['success'=>false, 'message'=>'Invalid flavor data']);
    exit;
}
if (mb_strlen($name) > 50) {
    http_response_code(400);
    echo json_encode(['success'=>false, 'message'=>'Flavor name is too long (max 50 characters)']);
    exit;
}

// التأكد إن المنتج موجود قبل الإضافة (external key)
$check = $conn->prepare("SELECT product_id FROM products WHERE product_id = ?");
$check->bind_param("i", $product_id);
$check->execute();
$check->store_result();
if ($check->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['success'=>false, 'message'=>'Product not found']);
    exit;
}

// رفع صورة النكهة مع التحقق من النوع والحجم
$image = '';
if (!empty($_FILES['image']['name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $original = $_FILES['image']['name'];
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if (!in_array($ext, $allowed, true)) {
        echo json_encode(['success'=>false, 'message'=>'Only jpg, png, gif and webp images are allowed']);
        exit;
    }
    if ($_FILES['image']['size'] > $maxSize) {
        echo json_encode(['success'=>false, 'message'=>'Image is too large (max 5MB)']);
        exit;
    }

    $allowedMime = ['image/jpeg','image/png','image/gif','image/webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    if (!in_array($finfo->file($_FILES['image']['tmp_name']), $allowedMime, true)) {
        echo json_encode(['success'=>false, 'message'=>'The uploaded file is not a valid image']);
        exit;
    }

    $image = 'flavor_' . $product_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $image)) {
        $image = '';
    } else {
        // نخزن المسار كامل عشان الصورة تتعرض من uploads مش images
        $image = 'uploads/' . $image;
    }
}

if ($flavor_id > 0) {
    // تعديل نكهة موجودة بدل ما نعمل Duplicate
    if ($image !== '') {
        $stmt = $conn->prepare("UPDATE product_flavors SET product_id=?, flavor_name=?, image=?, price=?, stock_quantity=? WHERE flavor_id=?");
        $stmt->bind_param("issdii", $product_id, $name, $image, $price, $stock, $flavor_id);
    } else {
        $stmt = $conn->prepare("UPDATE product_flavors SET product_id=?, flavor_name=?, price=?, stock_quantity=? WHERE flavor_id=?");
        $stmt->bind_param("isdii", $product_id, $name, $price, $stock, $flavor_id);
    }
} else {
    if ($image === '') {
        $image = 'default.png';
    }
    $stmt = $conn->prepare("INSERT INTO product_flavors (product_id, flavor_name, image, price, stock_quantity) VALUES (?,?,?,?,?)");
    $stmt->bind_param("isdi", $product_id, $name, $image, $price, $stock);
}

if ($stmt->execute()) {
    echo json_encode(['success'=>true, 'message'=> $flavor_id > 0 ? 'Flavor updated successfully' : 'Flavor saved successfully']);
} else {
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>$stmt->error]);
}
?>

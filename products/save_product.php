<?php
require_once dirname(__DIR__) . '/tab_bootstrap.php';
include '../db.php';
header('Content-Type: application/json');

// ===== التأكد إن المستخدم Admin فقط =====
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    http_response_code(403);
    echo json_encode(['success'=>false, 'message'=>'Access denied']);
    exit;
}

$id       = (int)($_POST['product_id'] ?? 0);
$name     = trim((string)($_POST['name'] ?? ''));
$desc     = trim((string)($_POST['description'] ?? ''));
$price    = $_POST['price'] ?? '';
$stock    = (int)($_POST['stock_quantity'] ?? 0);
$category = trim((string)($_POST['category_id'] ?? ''));

// ===== التحقق من البيانات =====
if($name === '' || !is_numeric($price) || (float)$price < 0){
    echo json_encode(['success'=>false, 'message'=>'Please enter a valid name and price']);
    exit;
}
if($stock < 0){
    echo json_encode(['success'=>false, 'message'=>'Stock cannot be negative']);
    exit;
}
$price = (float)$price;

// ===== التحقق من القسم (اختياري) =====
$categoryId = null;
if($category !== ''){
    $categoryId = (int)$category;
    $catCheck = $conn->prepare("SELECT category_id FROM categories WHERE category_id=?");
    $catCheck->bind_param("i", $categoryId);
    $catCheck->execute();
    $catCheck->store_result();
    if($catCheck->num_rows === 0){
        echo json_encode(['success'=>false, 'message'=>'Category not found']);
        exit;
    }
}

// ===== رفع الصورة بأمان =====
$imagePath = '';
if(isset($_FILES['image']) && is_array($_FILES['image'])
   && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK){

    $allowedExt  = ['jpg','jpeg','png','gif','webp'];
    $allowedMime = ['image/jpeg','image/png','image/gif','image/webp'];
    $maxSize     = 5 * 1024 * 1024;

    $original = $_FILES['image']['name'];
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

    if(!in_array($ext, $allowedExt, true)){
        echo json_encode(['success'=>false, 'message'=>'Only jpg, png, gif and webp images are allowed']);
        exit;
    }
    if($_FILES['image']['size'] > $maxSize){
        echo json_encode(['success'=>false, 'message'=>'Image is too large (max 5MB)']);
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES['image']['tmp_name']);
    if(!in_array($mime, $allowedMime, true)){
        echo json_encode(['success'=>false, 'message'=>'The uploaded file is not a valid image']);
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/';
    if(!is_dir($uploadDir)){
        mkdir($uploadDir, 0755, true);
    }

    $safeName = 'product_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if(!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $safeName)){
        echo json_encode(['success'=>false, 'message'=>'Could not save the image']);
        exit;
    }

    $imagePath = 'uploads/' . $safeName;
}

// ===== تعديل منتج =====
if($id > 0){

    if($imagePath !== ''){
        $stmt = $conn->prepare("
            UPDATE products
            SET name=?, description=?, price=?, stock_quantity=?, category_id=?, image=?
            WHERE product_id=?
        ");
        $stmt->bind_param("ssdiisi", $name, $desc, $price, $stock, $categoryId, $imagePath, $id);
    } else {
        $stmt = $conn->prepare("
            UPDATE products
            SET name=?, description=?, price=?, stock_quantity=?, category_id=?
            WHERE product_id=?
        ");
        $stmt->bind_param("ssdiii", $name, $desc, $price, $stock, $categoryId, $id);
    }

    if(!$stmt->execute()){
        http_response_code(500);
        echo json_encode(['success'=>false, 'message'=>'Could not update product']);
        exit;
    }

    echo json_encode(['success'=>true, 'message'=>'Product updated successfully']);
    exit;
}

// ===== إضافة منتج جديد =====
if($imagePath === ''){ $imagePath = 'default.png'; }

$stmt = $conn->prepare("
    INSERT INTO products(name,description,price,stock_quantity,category_id,image)
    VALUES(?,?,?,?,?,?)
");
$stmt->bind_param("ssdiss", $name, $desc, $price, $stock, $categoryId, $imagePath);

if(!$stmt->execute()){
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>'Could not add product']);
    exit;
}

echo json_encode(['success'=>true, 'message'=>'Product added successfully']);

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

$id     = (int)($_POST['table_id'] ?? 0);
$number = (int)($_POST['table_number'] ?? 0);
$status = trim((string)($_POST['status'] ?? ''));

// ===== التحقق من البيانات =====
if($number <= 0 || !in_array($status, ['available','occupied'], true)){
    echo json_encode(['success'=>false, 'message'=>'Please enter a valid table number and status']);
    exit;
}

// ===== منع تكرار رقم الطاولة =====
$check = $conn->prepare("SELECT table_id FROM tables WHERE table_number=? AND table_id<>?");
$check->bind_param("ii", $number, $id);
$check->execute();
$check->store_result();
if($check->num_rows > 0){
    echo json_encode(['success'=>false, 'message'=>'Table number already exists']);
    exit;
}

// ===== تعديل طاولة =====
if($id > 0){
    $stmt = $conn->prepare("UPDATE tables SET table_number=?, status=? WHERE table_id=?");
    $stmt->bind_param("isi", $number, $status, $id);

    if(!$stmt->execute()){
        http_response_code(500);
        echo json_encode(['success'=>false, 'message'=>'Could not update table']);
        exit;
    }

    echo json_encode(['success'=>true, 'message'=>'Table updated']);
    exit;
}

// ===== إضافة طاولة جديدة =====
$stmt = $conn->prepare("INSERT INTO tables(table_number,status) VALUES(?,?)");
$stmt->bind_param("is", $number, $status);

if(!$stmt->execute()){
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>'Could not add table']);
    exit;
}

echo json_encode(['success'=>true, 'message'=>'Table added']);

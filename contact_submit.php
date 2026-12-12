<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'db.php';
header('Content-Type: application/json');

// التأكد إن الطلب جاي بطريقة POST
if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    http_response_code(405);
    echo json_encode(['success'=>false, 'message'=>'Method not allowed']);
    exit;
}

$first   = trim((string)($_POST['firstName'] ?? ''));
$last    = trim((string)($_POST['lastName'] ?? ''));
$email   = trim((string)($_POST['email'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

// التحقق من البيانات
if($first === '' || $email === '' || $message === ''){
    http_response_code(400);
    echo json_encode(['success'=>false, 'message'=>'Please fill all required fields']);
    exit;
}
if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    http_response_code(400);
    echo json_encode(['success'=>false, 'message'=>'Please enter a valid email']);
    exit;
}
if(mb_strlen($first) > 50 || mb_strlen($last) > 50 || mb_strlen($email) > 100 || mb_strlen($message) > 2000){
    http_response_code(400);
    echo json_encode(['success'=>false, 'message'=>'One of the fields is too long']);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO contact_messages (first_name, last_name, email, message)
    VALUES (?, ?, ?, ?)
");
$stmt->bind_param("ssss", $first, $last, $email, $message);

if(!$stmt->execute()){
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>'Could not send your message']);
    exit;
}

echo json_encode(['success' => true]);

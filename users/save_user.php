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

$user_id  = (int)($_POST['user_id'] ?? 0);
$name     = trim((string)($_POST['name'] ?? ''));
$email    = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$role     = trim((string)($_POST['role'] ?? ''));

// ===== التحقق من البيانات =====
if($name === '' || $email === '' || $role === ''){
    echo json_encode(['success'=>false, 'message'=>'Please fill all fields']);
    exit;
}
if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    echo json_encode(['success'=>false, 'message'=>'Please enter a valid email']);
    exit;
}
if(!in_array($role, ['admin','staff','customer'], true)){
    echo json_encode(['success'=>false, 'message'=>'Invalid role']);
    exit;
}

// ===== منع تكرار الإيميل (مع استثناء المستخدم الحالي عند التعديل) =====
$check = $conn->prepare("SELECT user_id FROM users WHERE email=? AND user_id<>?");
$check->bind_param("si", $email, $user_id);
$check->execute();
$check->store_result();
if($check->num_rows > 0){
    echo json_encode(['success'=>false, 'message'=>'Email already registered']);
    exit;
}

// ===== تعديل مستخدم موجود =====
if($user_id > 0){

    $current = $conn->prepare("SELECT role FROM users WHERE user_id=?");
    $current->bind_param("i", $user_id);
    $current->execute();
    $currentRow = $current->get_result()->fetch_assoc();

    if(!$currentRow){
        echo json_encode(['success'=>false, 'message'=>'User not found']);
        exit;
    }

    // منع تعطيل آخر Admin في النظام
    if($currentRow['role'] === 'admin' && $role !== 'admin'){
        $admins = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='admin'")->fetch_assoc();
        if((int)$admins['c'] <= 1){
            echo json_encode(['success'=>false, 'message'=>'You cannot remove the last admin']);
            exit;
        }
    }

    if($password !== '' && $password !== '********'){
        if(strlen($password) < 6){
            echo json_encode(['success'=>false, 'message'=>'Password must be at least 6 characters']);
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=?, password=? WHERE user_id=?");
        $stmt->bind_param("ssssi", $name, $email, $role, $hash, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=? WHERE user_id=?");
        $stmt->bind_param("sssi", $name, $email, $role, $user_id);
    }

    if(!$stmt->execute()){
        http_response_code(500);
        echo json_encode(['success'=>false, 'message'=>'Could not update user']);
        exit;
    }

    echo json_encode(['success'=>true, 'message'=>'User updated']);
    exit;
}

// ===== إضافة مستخدم جديد =====
if(strlen($password) < 6){
    echo json_encode(['success'=>false, 'message'=>'Password must be at least 6 characters']);
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)");
$stmt->bind_param("ssss", $name, $email, $hash, $role);

if(!$stmt->execute()){
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>'Could not add user']);
    exit;
}

echo json_encode(['success'=>true, 'message'=>'User added']);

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

$id = (int)($_POST['user_id'] ?? 0);

if($id <= 0){
    echo json_encode(['success'=>false, 'message'=>'Invalid ID']);
    exit;
}

// منع الأدمن من حذف نفسه
if($id === (int)$_SESSION['user_id']){
    echo json_encode(['success'=>false, 'message'=>'You cannot delete your own account']);
    exit;
}

// منع حذف آخر Admin
$row = $conn->prepare("SELECT role FROM users WHERE user_id=?");
$row->bind_param("i", $id);
$row->execute();
$target = $row->get_result()->fetch_assoc();

if(!$target){
    echo json_encode(['success'=>false, 'message'=>'User not found']);
    exit;
}

if($target['role'] === 'admin'){
    $admins = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='admin'")->fetch_assoc();
    if((int)$admins['c'] <= 1){
        echo json_encode(['success'=>false, 'message'=>'You cannot delete the last admin']);
        exit;
    }
}

$stmt = $conn->prepare("DELETE FROM users WHERE user_id=?");
$stmt->bind_param("i", $id);

if(!$stmt->execute()){
    // لو المستخدم عنده أوردرات، الـ foreign key هيمنع الحذف
    echo json_encode([
        'success'=>false,
        'message'=>'This user has orders and cannot be deleted'
    ]);
    exit;
}

echo json_encode(['success'=>true, 'message'=>'User deleted']);

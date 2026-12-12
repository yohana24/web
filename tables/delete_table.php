<?php
require_once dirname(__DIR__) . '/tab_bootstrap.php'; 
// تشغيل السيشن عشان نعرف المستخدم وصلاحياته

include '../db.php'; 
// الاتصال بقاعدة البيانات

// ===== التأكد إن المستخدم Admin فقط =====
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    echo json_encode([
        'success'=>false,
        'message'=>'Access denied'
    ]);
    // منع أي حد غير admin من تنفيذ الحذف
    exit;
}

// ===== جلب id الخاص بالطاولة المراد حذفها =====
$id = $_POST['table_id'] ?? '';

// ===== التأكد إن الـ ID موجود =====
if($id){

    // ===== منع حذف طاولة مرتبطة بأوردرات =====
    $used = $conn->prepare("SELECT COUNT(*) AS c FROM orders WHERE table_id=?");
    $used->bind_param("i", $id);
    $used->execute();
    $usedCount = $used->get_result()->fetch_assoc();
    if((int)($usedCount['c'] ?? 0) > 0){
        echo json_encode([
            'success'=>false,
            'message'=>'This table is used by orders and cannot be deleted'
        ]);
        exit;
    }

    // ===== حذف الطاولة من قاعدة البيانات =====
    $stmt = $conn->prepare("DELETE FROM tables WHERE table_id=?");

    // ربط الـ id بالاستعلام
    $stmt->bind_param("i", $id);

    // تنفيذ عملية الحذف
    if(!$stmt->execute()){
        echo json_encode([
            'success'=>false,
            'message'=>'This table is used by orders and cannot be deleted'
        ]);
        exit;
    }

    // رد نجاح العملية
    echo json_encode([
        'success'=>true,
        'message'=>'Table deleted'
    ]);

} else {

    // لو مفيش ID جاي
    echo json_encode([
        'success'=>false,
        'message'=>'Invalid ID'
    ]);
}
?>
<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'db.php';
header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    http_response_code(403);
    echo json_encode(['success'=>false, 'message'=>'Not logged in']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = (int)($input['id'] ?? 0);

if ($id > 0) {
    // لازم نقيّد بالـ user_id عشان مستخدم ما يقدرش يقرأ إشعارات غيره
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
}

echo json_encode(['success' => true]);
?>

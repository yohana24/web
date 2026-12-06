<?php
require_once __DIR__ . '/tab_bootstrap.php';
include 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$product_id = (int)($input['product_id'] ?? 0);
$rating     = (int)($input['rating'] ?? 0);

if ($product_id <= 0 || $rating < 1 || $rating > 5) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid product or rating']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Verify product exists
$check = $conn->prepare("SELECT product_id FROM products WHERE product_id = ?");
$check->bind_param("i", $product_id);
$check->execute();
$check->store_result();
if ($check->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit;
}

// Insert or update rating (user can only rate once per product)
$stmt = $conn->prepare("
    INSERT INTO product_ratings (product_id, user_id, rating)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE rating = VALUES(rating), created_at = CURRENT_TIMESTAMP
");
$stmt->bind_param("iii", $product_id, $user_id, $rating);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not save rating']);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Rating saved successfully',
    'product_id' => $product_id,
    'rating' => $rating
]);

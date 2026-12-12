<?php
// Shared access guard.  Usage:  require_role(['admin']);  or  require_role(['staff','admin']);
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/tab_bootstrap.php';
}

function require_role(array $roles) {
    $role = $_SESSION['role'] ?? null;
    if (!isset($_SESSION['user_id']) || !in_array($role, $roles, true)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Forbidden']);
        exit;
    }
}

// Accept only YYYY-MM-DD dates (prevents SQL injection through the date filters)
function safe_date($value) {
    return (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) ? $value : null;
}

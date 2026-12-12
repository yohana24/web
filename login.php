<?php
ini_set('session.gc_maxlifetime', 86400); // 24 ساعة
session_set_cookie_params([
    'lifetime' => 86400,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/tab_bootstrap.php';
}

include 'auth_check.php';
include 'db.php';
header('Content-Type: application/json');

// ==== QR scan فقط ====
if(isset($_GET['table_id']) && empty($_POST)){
    $_SESSION['table_id'] = intval($_GET['table_id']);
    header("Location: " . cafe_url("index.php"));
    exit;
}

// ==== Guest Login ====
if(isset($_POST['guest_name'])){
    $guestName = trim((string)($_POST['guest_name'] ?? ''));
    if($guestName === ''){
        $guestName = 'Guest';
    }
    $guestName = mb_substr($guestName, 0, 100);

    $tabInstance = trim((string)($_POST['session_instance'] ?? ''));
    if ($tabInstance === '' || strlen($tabInstance) > 128) {
        $tabInstance = bin2hex(random_bytes(16));
    }

    // Create a real customer record so guest can place orders (orders.user_id has FK to users).
    $guestEmail = 'guest_' . bin2hex(random_bytes(8)) . '@guest.local';
    $guestPass  = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $guestRole  = 'customer';
    $guestPhone = null;
    $guestGender = null;
    $guestAge = null;
    $guestInstitute = null;
    $guestDept = null;

    $stmtG = $conn->prepare("INSERT INTO users (name,email,password,phone,gender,age,institute,department,role) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmtG->bind_param("sssssisss", $guestName, $guestEmail, $guestPass, $guestPhone, $guestGender, $guestAge, $guestInstitute, $guestDept, $guestRole);

    if (!$stmtG->execute()) {
        echo json_encode(['success'=>false, 'message'=>'Could not start guest session']);
        exit;
    }

    $newSid = trim((string)($_POST['new_sid'] ?? ''));
    if ($newSid !== '' && preg_match('/^[A-Za-z0-9_-]{16,64}$/', $newSid)) {
        $data = $_SESSION;
        session_write_close();
        session_id($newSid);
        session_start();
        $_SESSION = array_merge($data, $_SESSION);
    }
    if (empty($TAB_SID_FROM_REQUEST)) { session_regenerate_id(true); }
    $_SESSION['user_id'] = (int)$stmtG->insert_id;
    $_SESSION['user_name'] = $guestName;
    $_SESSION['role'] = 'guest'; // UI role (limited)
    $_SESSION['is_guest'] = true;
    $_SESSION['session_instance'] = $tabInstance;
    $_SESSION['login_attempts'] = [];
    
    echo json_encode(['success'=>true, 'role'=>'guest']);
    exit;
}

// ===== نجيب البيانات =====
$email = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');

// ===== لو فاضي =====
if($email === '' || $password === ''){
    echo json_encode(['success'=>false, 'message'=>"Please fill all fields"]);
    exit;
}

// ===== حماية بسيطة من محاولات الدخول المتكررة =====
$now = time();
$_SESSION['login_attempts'] = array_values(array_filter(
    $_SESSION['login_attempts'] ?? [],
    fn($t) => ($now - (int)$t) < 300
));
if(count($_SESSION['login_attempts']) >= 5){
    http_response_code(429);
    echo json_encode(['success'=>false, 'message'=>"Too many attempts. Please try again in a few minutes."]);
    exit;
}

// ===== SQL =====
$stmt = $conn->prepare("SELECT user_id, name, password, role FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

// ===== لو لقى المستخدم =====
if($result->num_rows == 1){

    $user = $result->fetch_assoc();

    // ===== تحقق الباسورد =====
    if(password_verify($password, $user['password'])){

        $role = strtolower(trim($user['role']));

        // تحويل customer إلى user عشان النظام كله يفهمه
        if($role === 'customer'){
            $role = 'user';
        }

        // حماية من session fixation
                // Prevent session fixation
        if (empty($TAB_SID_FROM_REQUEST)) { session_regenerate_id(true); }

        $newSid = trim((string)($_POST['new_sid'] ?? ''));
        if ($newSid !== '' && preg_match('/^[A-Za-z0-9_-]{16,64}$/', $newSid)) {
            $data = $_SESSION;
            session_write_close();
            session_id($newSid);
            session_start();
            $_SESSION = array_merge($data, $_SESSION);
        }

        $tabInstance = trim((string)($_POST['session_instance'] ?? ''));
        if ($tabInstance === '' || strlen($tabInstance) > 128) {
            $tabInstance = bin2hex(random_bytes(16));
        }

        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role'] = $role;
        $_SESSION['is_guest'] = false;
        $_SESSION['session_instance'] = $tabInstance;
        $_SESSION['login_attempts'] = [];

        echo json_encode([
            'success' => true,
            'role' => $role
        ]);

    } else {
        $_SESSION['login_attempts'][] = $now;
        echo json_encode(['success'=>false, 'message'=>"Invalid email or password"]);
    }

} else {
    $_SESSION['login_attempts'][] = $now;
    echo json_encode(['success'=>false, 'message'=>"Invalid email or password"]);
}

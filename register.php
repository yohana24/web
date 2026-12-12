<?php
session_set_cookie_params([
    'lifetime' => 86400,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
require_once __DIR__ . '/tab_bootstrap.php';

include 'db.php';
header('Content-Type: application/json');

// ============================
// بنجيب البيانات من الفورم
// ============================
$name       = trim((string)($_POST['username'] ?? ''));
$email      = trim((string)($_POST['email'] ?? ''));
$password   = (string)($_POST['password'] ?? '');
$confirm    = (string)($_POST['confirm_password'] ?? '');
$phone      = trim((string)($_POST['phone'] ?? ''));
$gender     = trim((string)($_POST['gender'] ?? ''));
$age        = (int)($_POST['age'] ?? 0);
$institute  = trim((string)($_POST['institute'] ?? ''));
$department = trim((string)($_POST['department'] ?? ''));

// ============================
// التأكد إن الخانات مش فاضية
// ============================
if ($name === '' || $email === '' || $password === '' || $confirm === ''
    || $phone === '' || $gender === '' || $age <= 0 || $institute === '') {
    echo json_encode(['success'=>false, 'message'=>"Please fill all fields"]);
    exit();
}

// ============================
// التحقق من صحة البيانات
// ============================
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success'=>false, 'message'=>"Please enter a valid email"]);
    exit();
}
if (mb_strlen($name) > 100) {
    echo json_encode(['success'=>false, 'message'=>"Name is too long"]);
    exit();
}
if ($age < 1 || $age > 120) {
    echo json_encode(['success'=>false, 'message'=>"Please enter a valid age"]);
    exit();
}
if (!in_array($gender, ['male','female'], true)) {
    echo json_encode(['success'=>false, 'message'=>"Please choose a valid gender"]);
    exit();
}
if (!in_array($institute, ['commerce','engineering'], true)) {
    echo json_encode(['success'=>false, 'message'=>"Please choose a valid institute"]);
    exit();
}
if ($password !== $confirm) {
    echo json_encode(['success'=>false, 'message'=>"Passwords do not match"]);
    exit();
}
if (strlen($password) < 6) {
    echo json_encode(['success'=>false, 'message'=>"Password must be at least 6 characters"]);
    exit();
}

// رقم مصري مقبول: 010/011/012/015 + 8 أرقام، أو صيغة +20
if (!preg_match('/^(?:\+20|0)?1[0125]\d{8}$/', $phone)) {
    echo json_encode(['success'=>false, 'message'=>"Please enter a valid Egyptian phone number"]);
    exit();
}

// ============================
// تشفير الباس قبل التخزين
// ============================
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// ============================
// التأكد إن الايميل مش مسجل قبل كده
// ============================
$stmt = $conn->prepare("SELECT user_id FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo json_encode(['success'=>false, 'message'=>"Email already registered"]);
    exit();
}

// ============================
// لو كل حاجة تمام، نسجل المستخدم
// ============================
$role = 'customer';
if ($institute !== 'engineering') {
    $department = '';
}

$stmt2 = $conn->prepare("
    INSERT INTO users (name,email,password,phone,gender,age,institute,department,role)
    VALUES (?,?,?,?,?,?,?,?,?)
");
$stmt2->bind_param(
    "sssssisss",
    $name,
    $email,
    $hashed_password,
    $phone,
    $gender,
    $age,
    $institute,
    $department,
    $role
);

if ($stmt2->execute()) {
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

    $_SESSION['user_id']   = (int)$stmt2->insert_id;
    $_SESSION['user_name'] = $name;
    $_SESSION['role']      = $role;
    $_SESSION['is_guest']  = false;
    $_SESSION['session_instance'] = $tabInstance;

    echo json_encode(['success'=>true, 'role'=>$role]);
} else {
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>"Could not create the account"]);
}

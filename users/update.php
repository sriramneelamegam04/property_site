<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// ✅ Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(["success" => false, "msg" => "Method not allowed. Use POST."]);
    exit;
}

// 🔒 Authenticate user via JWT
$user = get_authenticated_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(["success" => false, "msg" => "Invalid or missing token"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true) ?? [];

// ✅ Determine which user_id to update
$targetId = ($user['role'] === 'admin' && isset($data['user_id'])) ? intval($data['user_id']) : intval($user['user_id']);

// ✅ Validate required fields
if (empty($data['name']) || empty($data['email']) || empty($data['phone'])) {
    echo json_encode(["success" => false, "msg" => "Name, email, and phone are required"]);
    exit;
}

$name  = strtolower(trim($data['name']));
$email = strtolower(trim($data['email']));
$phone = trim($data['phone']);

// ✅ Validate email and phone
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["success" => false, "msg" => "Invalid email"]);
    exit;
}
if (!preg_match("/^\+?[0-9]{7,20}$/", $phone)) {
    echo json_encode(["success" => false, "msg" => "Invalid phone"]);
    exit;
}

// ✅ Check for duplicates
$stmt = $conn->prepare("SELECT user_id FROM users WHERE (email=? OR phone=?) AND user_id!=?");
$stmt->bind_param("ssi", $email, $phone, $targetId);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(["success" => false, "msg" => "Email or phone already exists"]);
    exit;
}
$stmt->close();

// ✅ Handle password change if requested
$updatePassword = false;
$newPasswordHash = null;

if (!empty($data['current_password']) && !empty($data['new_password'])) {
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id=?");
    $stmt->bind_param("i", $targetId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        echo json_encode(["success" => false, "msg" => "User not found"]);
        exit;
    }
    $row = $res->fetch_assoc();
    $stmt->close();

    if (!password_verify($data['current_password'], $row['password'])) {
        echo json_encode(["success" => false, "msg" => "Current password is incorrect"]);
        exit;
    }

    // Validate new password strength
    $newPass = $data['new_password'];
    if (!preg_match("/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&]).{8,}$/", $newPass)) {
        echo json_encode(["success" => false, "msg" => "New password must be ≥8 chars, include letter, number, and special char"]);
        exit;
    }

    $newPasswordHash = password_hash($newPass, PASSWORD_BCRYPT);
    $updatePassword = true;
}

// ✅ Update database
if ($updatePassword) {
    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, password=? WHERE user_id=?");
    $stmt->bind_param("ssssi", $name, $email, $phone, $newPasswordHash, $targetId);
} else {
    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=? WHERE user_id=?");
    $stmt->bind_param("sssi", $name, $email, $phone, $targetId);
}

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "msg" => $updatePassword ? "User and password updated" : "User updated",
        "updated_user_id" => $targetId
    ]);
} else {
    echo json_encode(["success" => false, "msg" => $conn->error]);
}

$stmt->close();
$conn->close();

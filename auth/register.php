<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// 🔒 Method validation → Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "msg" => "Method Not Allowed. Use POST."
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

// 🛠 Required fields check
if (
    empty($data['name']) ||
    empty($data['email']) ||
    empty($data['password']) ||
    empty($data['phone'])
) {
    echo json_encode(["success" => false, "msg" => "All fields are required"]);
    exit;
}

// 🧹 Sanitize inputs (phone retains + and digits)
$name = strtolower(trim($conn->real_escape_string($data['name'])));
$email = strtolower(trim($conn->real_escape_string($data['email'])));
$phone = trim($conn->real_escape_string($data['phone']));
$passwordPlain = trim($data['password']);

// 📧 Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["success" => false, "msg" => "Invalid email format"]);
    exit;
}

// 🔑 Password strength check
if (!preg_match(
    "/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&])[A-Za-z\d@$!%*#?&]{8,}$/",
    $passwordPlain
)) {
    echo json_encode([
        "success" => false,
        "msg" => "Password must be at least 8 characters long and include 1 letter, 1 number, and 1 special character"
    ]);
    exit;
}

// 🔒 Hash password
$password = password_hash($passwordPlain, PASSWORD_BCRYPT);

// 📱 Phone validation
if (!preg_match("/^\+?[0-9]{7,20}$/", $phone)) {
    echo json_encode(["success" => false, "msg" => "Invalid phone number format"]);
    exit;
}

// 🔎 Duplicate check for email/phone
$check = $conn->query("SELECT * FROM users WHERE email='$email' OR phone='$phone'");
if ($check->num_rows > 0) {
    echo json_encode(["success" => false, "msg" => "Email or phone already exists"]);
    exit;
}

// 🛡 Determine role → first user becomes admin
$role = "user";
$checkAdmin = $conn->query("SELECT * FROM users WHERE role='admin' LIMIT 1");
if ($checkAdmin->num_rows == 0) {
    $role = "admin";
}

// 📝 Insert user
$sql = "INSERT INTO users (name,email,password,phone,role)
        VALUES ('$name','$email','$password','$phone','$role')";

if ($conn->query($sql)) {
    echo json_encode([
        "success" => true,
        "msg" => "User registered successfully",
        "user_id" => $conn->insert_id,
        "role" => $role
    ]);
} else {
    echo json_encode(["success" => false, "msg" => $conn->error]);
}

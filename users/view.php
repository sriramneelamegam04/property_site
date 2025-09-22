<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// ✅ Enforce GET method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(["success" => false, "msg" => "Method not allowed. Use GET."]);
    exit;
}

// 🔒 Authenticate using JWT
$user = get_authenticated_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(["success" => false, "msg" => "Invalid or missing token"]);
    exit;
}

// ✅ Determine which user_id to fetch
$targetId = ($user['role'] === 'admin' && isset($_GET['id'])) ? intval($_GET['id']) : intval($user['user_id']);

// ✅ Fetch target user info
$stmt = $conn->prepare("SELECT user_id, name, email, phone, role, created_at FROM users WHERE user_id=?");
$stmt->bind_param("i", $targetId);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode(["success" => false, "msg" => "User not found"]);
    exit;
}

// ✅ Return user data
echo json_encode([
    "success" => true,
    "viewed_by" => $user['role'], // optional: show who viewed
    "user" => $res->fetch_assoc()
]);

$stmt->close();
$conn->close();

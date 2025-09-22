<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// Allow only POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "msg" => "Method not allowed. Use POST."
    ]);
    exit;
}

// Optional auth (guest allowed)
$user = get_authenticated_user();

// Get request body
$data = json_decode(file_get_contents("php://input"), true);
if (!$data || !isset($data['property_id'])) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false,
        "msg" => "Missing property_id"
    ]);
    exit;
}

$property_id = intval($data['property_id']);
$user_id = $user ? intval($user['user_id']) : "NULL";

// Insert into DB
$sql = "INSERT INTO property_views (user_id, property_id) VALUES ($user_id, $property_id)";
if ($conn->query($sql)) {
    echo json_encode(["success" => true, "msg" => "View recorded"]);
} else {
    http_response_code(500); // Internal Server Error
    echo json_encode(["success" => false, "msg" => "DB error: ".$conn->error]);
}
?>

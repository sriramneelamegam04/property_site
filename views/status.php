<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// ✅ Allow only GET method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "msg" => "Method not allowed. Use GET."
    ]);
    exit;
}

// ✅ Auth check (only admin)
$user = get_authenticated_user();
if (!$user || $user['role'] !== 'admin') {
    http_response_code(403); // Forbidden
    echo json_encode([
        "success" => false,
        "msg" => "Access denied"
    ]);
    exit;
}

// ✅ Query top 10 viewed properties (with id + name + views)
$sql = "SELECT v.property_id,
               p.property_name,
               COUNT(v.view_id) AS total_views
        FROM property_views v
        JOIN properties p ON v.property_id = p.property_id
        GROUP BY v.property_id, p.property_name
        ORDER BY total_views DESC
        LIMIT 10";

$res = $conn->query($sql);

if (!$res) {
    http_response_code(500); // Internal Server Error
    echo json_encode([
        "success" => false,
        "msg" => "DB error: " . $conn->error
    ]);
    exit;
}

$data = [];
while ($row = $res->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    "success" => true,
    "data" => $data
]);
?>

<?php
header("Content-Type: application/json");
require '../config/db.php';
require '../config/jwt.php';

// ✅ Method check
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["success"=>false,"msg"=>"Method Not Allowed. Use GET"]);
    exit;
}

// ✅ Authentication
$user = get_authenticated_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(["success"=>false,"msg"=>"Unauthorized"]);
    exit;
}

// 🔑 Ownership rule
$user_id = $user['user_id'];
$is_admin = ($user['role'] === 'admin');

// ✅ If admin, allow optional `user_id` filter
if ($is_admin && isset($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']);
}

// ✅ Fetch properties
$sql = "SELECT property_id, category_id, type_id, property_name, property_address, 
               description, ownership_details, amenities, latitude, longitude, 
               beds, baths, sqft, acres, parking, year_built, price, 
               property_thumbnail, gallery_imgs, property_documents, created_at 
        FROM properties 
        WHERE user_id=? 
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$properties = [];
while ($row = $result->fetch_assoc()) {
    // Decode JSON fields
    if (!empty($row['gallery_imgs'])) {
        $row['gallery_imgs'] = json_decode($row['gallery_imgs'], true);
    }
    if (!empty($row['property_documents'])) {
        $row['property_documents'] = json_decode($row['property_documents'], true);
    }
    if (!empty($row['amenities'])) {
        $row['amenities'] = json_decode($row['amenities'], true);
    }
    $properties[] = $row;
}

echo json_encode([
    "success" => true,
    "count" => count($properties),
    "properties" => $properties
]);

$stmt->close();
$conn->close();

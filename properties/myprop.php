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

// ✅ Fetch properties (include new room fields)
$sql = "SELECT property_id, category_id, type_id, property_name, property_address, 
               description, ownership_details, amenities, latitude, longitude, 
               beds, baths, sqft, acres, parking, year_built, price, 
               property_thumbnail, gallery_imgs, property_documents, created_at,
               living_room1,living_room2,
               kitchen1,kitchen2,
               bedroom1,bedroom2,
               bathroom1,bathroom2,
               pooja_hall1,pooja_hall2
        FROM properties 
        WHERE user_id=? 
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$properties = [];
while ($row = $result->fetch_assoc()) {
    // 📝 Decode JSON fields
    $row['gallery_imgs']       = !empty($row['gallery_imgs']) ? json_decode($row['gallery_imgs'], true) : [];
    $row['property_documents'] = !empty($row['property_documents']) ? json_decode($row['property_documents'], true) : [];
    $row['amenities']          = !empty($row['amenities']) ? json_decode($row['amenities'], true) : [];

    // 🔹 Group room images
    $row['rooms'] = [
        "living_room" => array_values(array_filter([$row['living_room1'], $row['living_room2']])),
        "kitchen"     => array_values(array_filter([$row['kitchen1'], $row['kitchen2']])),
        "bedroom"     => array_values(array_filter([$row['bedroom1'], $row['bedroom2']])),
        "bathroom"    => array_values(array_filter([$row['bathroom1'], $row['bathroom2']])),
        "pooja_hall"  => array_values(array_filter([$row['pooja_hall1'], $row['pooja_hall2']]))
    ];

    // 🔹 Clean raw room columns
    unset(
        $row['living_room1'],$row['living_room2'],
        $row['kitchen1'],$row['kitchen2'],
        $row['bedroom1'],$row['bedroom2'],
        $row['bathroom1'],$row['bathroom2'],
        $row['pooja_hall1'],$row['pooja_hall2']
    );

    // 🔹 Add thumbnail alias
    $row['thumbnail_url'] = $row['property_thumbnail'];

    $properties[] = $row;
}

echo json_encode([
    "success" => true,
    "count" => count($properties),
    "properties" => $properties
]);

$stmt->close();
$conn->close();

<?php
header("Content-Type: application/json");
require '../config/db.php'; // centralized DB config

// ✅ Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "msg" => "Method not allowed. Use GET."
    ]);
    exit;
}

if ($conn->connect_error) {
    echo json_encode(["success" => false, "msg" => $conn->connect_error]);
    exit;
}

// 🔎 Required param
if (!isset($_GET['property_id']) || !is_numeric($_GET['property_id'])) {
    echo json_encode(["success" => false, "msg" => "Missing or invalid property_id"]);
    exit;
}
$property_id = intval($_GET['property_id']);

// 📌 Query with joins
$sql = "SELECT p.*, 
               c.category_name, 
               t.type_name, 
               u.name AS owner_name 
        FROM properties p
        LEFT JOIN property_categories c ON p.category_id = c.category_id
        LEFT JOIN property_types t ON p.type_id = t.type_id
        LEFT JOIN users u ON p.user_id = u.user_id
        WHERE p.property_id = ? 
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $property_id);
$stmt->execute();
$res = $stmt->get_result();
$property = $res->fetch_assoc();
$stmt->close();

if (!$property) {
    echo json_encode(["success" => false, "msg" => "Property not found"]);
    $conn->close();
    exit;
}

// 📝 Decode JSON fields safely
$property['gallery_imgs']       = json_decode($property['gallery_imgs'], true) ?: [];
$property['property_documents'] = json_decode($property['property_documents'], true) ?: [];
$property['amenities']          = json_decode($property['amenities'], true) ?: [];

// Add thumbnail URL alias
$property['thumbnail_url'] = $property['property_thumbnail'];

// ✅ Group room images
$property['rooms'] = [
    "living_room" => array_values(array_filter([$property['living_room1'], $property['living_room2']])),
    "kitchen"     => array_values(array_filter([$property['kitchen1'], $property['kitchen2']])),
    "bedroom"     => array_values(array_filter([$property['bedroom1'], $property['bedroom2']])),
    "bathroom"    => array_values(array_filter([$property['bathroom1'], $property['bathroom2']])),
    "pooja_hall"  => array_values(array_filter([$property['pooja_hall1'], $property['pooja_hall2']]))
];

// ✅ Optional: remove raw columns if you don’t want them in response
unset(
    $property['living_room1'],$property['living_room2'],
    $property['kitchen1'],$property['kitchen2'],
    $property['bedroom1'],$property['bedroom2'],
    $property['bathroom1'],$property['bathroom2'],
    $property['pooja_hall1'],$property['pooja_hall2']
);

// ✅ Final response
echo json_encode([
    "success"  => true,
    "property" => $property
]);

$conn->close();

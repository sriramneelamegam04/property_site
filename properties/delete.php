<?php
header("Content-Type: application/json");

require '../config/db.php';
require '../config/jwt.php';

// ✅ Only allow DELETE requests
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(["success" => false, "msg" => "Method not allowed. Use DELETE."]);
    exit;
}

// 🔒 Authenticate user
$user = get_authenticated_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(["success" => false, "msg" => "Unauthorized"]);
    exit;
}

// ✅ Read JSON input
$input = json_decode(file_get_contents("php://input"), true);
$property_id = $input['property_id'] ?? null;

if (!$property_id || !is_numeric($property_id)) {
    echo json_encode(["success" => false, "msg" => "Missing or invalid property_id"]);
    exit;
}
$property_id = intval($property_id);

// ✅ Fetch property
$stmt = $conn->prepare("SELECT * FROM properties WHERE property_id=?");
$stmt->bind_param("i", $property_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    echo json_encode(["success" => false, "msg" => "Property not found"]);
    exit;
}

// 🔑 Ownership check
if ($user['role'] !== 'admin' && $row['user_id'] != $user['user_id']) {
    echo json_encode(["success" => false, "msg" => "Not allowed to delete this property"]);
    exit;
}

// ✅ Delete DB row
$delStmt = $conn->prepare("DELETE FROM properties WHERE property_id=?");
$delStmt->bind_param("i", $property_id);

if ($delStmt->execute()) {
    // ✅ Delete associated files (ignore errors)
    if (!empty($row['property_thumbnail']) && file_exists($row['property_thumbnail'])) {
        @unlink($row['property_thumbnail']);
    }

    $gallery = json_decode($row['gallery_imgs'], true) ?: [];
    foreach ($gallery as $f) {
        if ($f && file_exists($f)) @unlink($f);
    }

    $docs = json_decode($row['property_documents'], true) ?: [];
    foreach ($docs as $f) {
        if ($f && file_exists($f)) @unlink($f);
    }

    echo json_encode([
        "success" => true,
        "msg" => "Property deleted successfully",
        "property_id" => $property_id
    ]);
} else {
    echo json_encode([
        "success" => false,
        "msg" => "Delete failed: " . $delStmt->error
    ]);
}

$delStmt->close();
$conn->close();

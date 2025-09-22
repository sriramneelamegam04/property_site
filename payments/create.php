<?php
header("Content-Type: application/json");

require '../config/db.php';
require '../config/jwt.php';
require '../config/keys.php';
require '../vendor/autoload.php';

use Razorpay\Api\Api;

// ✅ Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "msg" => "Method Not Allowed. Use POST."]);
    exit;
}

// 🔒 Authenticate user
$user = get_authenticated_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(["success" => false, "msg" => "Unauthorized"]);
    exit;
}

// ✅ Read JSON body if sent
if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    $data = json_decode(file_get_contents("php://input"), true);
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $_POST[$key] = $value;
        }
    }
}

// ✅ Validate input
if (!isset($_POST['plan_id']) || empty($_POST['plan_id'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "msg" => "Missing plan_id"]);
    exit;
}

$plan_id = intval($_POST['plan_id']);

// 🗄 Fetch plan details
$planStmt = $conn->prepare("SELECT price, duration_days FROM plans WHERE plan_id=? LIMIT 1");
$planStmt->bind_param("i", $plan_id);
$planStmt->execute();
$res = $planStmt->get_result();
if ($res->num_rows === 0) {
    echo json_encode(["success" => false, "msg" => "Invalid plan"]);
    exit;
}
$planData = $res->fetch_assoc();
$planStmt->close();

// 🏦 Create Razorpay order
try {
    $api = new Api("", "");

    $orderData = [
        'receipt'         => 'order_rcptid_' . time(),
        'amount'          => $planData['price'] * 100, // paise
        'currency'        => 'INR',
        'payment_capture' => 1
    ];

    $order = $api->order->create($orderData);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "msg"     => "Razorpay order creation failed",
        "error"   => $e->getMessage()
    ]);
    exit;
}

// 🗄 Insert subscription (payment_status = pending)
$stmt = $conn->prepare("
    INSERT INTO subscriptions 
    (user_id, plan_id, status, amount, order_id, payment_status) 
    VALUES (?, ?, 'pending', ?, ?, 'pending')
");

$price   = (float)$planData['price'];
$orderId = (string)$order['id'];

$stmt->bind_param("iids", $user['user_id'], $plan_id, $price, $orderId);
$stmt->execute();
$sub_id = $stmt->insert_id;
$stmt->close();

// ✅ Response to frontend
echo json_encode([
    "success"  => true,
    "order_id" => $orderId,
    "amount"   => $price,
    "currency" => "INR",
    "sub_id"   => $sub_id
]);

<?php
require 'db.php';
header('Content-Type: application/json');

// get raw post data
$input = json_decode(file_get_contents('php://input'), true);

$orderId = intval($input['order_id'] ?? 0);
$status  = $input['status'] ?? '';
$sellerId = intval($input['seller_id'] ?? 0);

if (!$orderId || !$status || !$sellerId) {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit;
}

// check if order exists for this seller
$check = $conn->query("SELECT id, delivery_type FROM orders WHERE id = $orderId AND seller_id = $sellerId");
if ($check->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Order not found']);
    exit;
}

$order = $check->fetch_assoc();
$type = $order['delivery_type'];
// determine which column to update based on delivery type
$col = ($type === 'express') ? 'express_status' : 'regular_status';

// security: only allow specific statuses via this api
if (!in_array($status, ['packed', 'handed_over'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
    exit;
}

// update db
$stmt = $conn->prepare("UPDATE orders SET $col = ? WHERE id = ?");
$stmt->bind_param("si", $status, $orderId);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'DB Error']);
}
?>
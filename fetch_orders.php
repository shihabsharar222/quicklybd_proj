<?php
require 'db.php';
header('Content-Type: application/json');

$seller_id = isset($_GET['seller_id']) ? intval($_GET['seller_id']) : 0;
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

if ($seller_id === 0) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT o.*, p.product_name, p.images, u.fullname AS customer_name 
        FROM orders o
        LEFT JOIN sellers_post p ON o.product_id = p.id
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.seller_id = ?";

$params = [$seller_id];
$types = "i";

// apply search (order id or product name)
if (!empty($search)) {
    $sql .= " AND (o.id LIKE ? OR p.product_name LIKE ?)";
    $likeParam = "%" . $search . "%";
    $params[] = $likeParam;
    $params[] = $likeParam;
    $types .= "ss";
}

// apply status filter
if (!empty($status)) {
    $sql .= " AND o.order_status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY o.order_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

echo json_encode($orders);
$stmt->close();
$conn->close();
?>
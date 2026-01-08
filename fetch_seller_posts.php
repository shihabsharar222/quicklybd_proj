<?php
require "db.php";
header("Content-Type: application/json");

$seller_id = intval($_GET['seller_id'] ?? 0);
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

if (!$seller_id) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT * FROM sellers_post WHERE seller_id = ? AND is_deleted = 0";
$params = [$seller_id];
$types = "i";

// apply search filter
if (!empty($search)) {
    $sql .= " AND product_name LIKE ?";
    $params[] = "%" . $search . "%";
    $types .= "s";
}

// apply status or stock filter
if (!empty($status)) {
    if ($status === 'out_of_stock') {
        $sql .= " AND quantity = 0";
    } elseif ($status === 'low_stock') {
        // filter for low stock less than 3
        $sql .= "AND quantity > 0 AND quantity < 3"; 
    } else {
        // standard approval status (pending, approved, rejected)
        $sql .= " AND approval_status = ?";
        $params[] = $status;
        $types .= "s";
    }
}

// order by newest first
$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$posts = [];
while ($row = $result->fetch_assoc()) {
    $posts[] = $row;
}

echo json_encode($posts);

$stmt->close();
$conn->close();
?>
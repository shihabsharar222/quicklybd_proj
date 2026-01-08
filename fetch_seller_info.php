<?php
header('Content-Type: application/json');
session_start();
include 'db.php'; 

if (!isset($_GET['seller_id'])) {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
    exit;
}

$seller_id = $_GET['seller_id'];

// prepare statement to prevent sql injection
$sql = "SELECT shop_name, address, city, division FROM sellers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode(['success' => true, 'data' => $row]);
} else {
    echo json_encode(['success' => false, 'message' => 'Seller not found']);
}

$stmt->close();
$conn->close();
?>
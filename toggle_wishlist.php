<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$productId = isset($data['product_id']) ? intval($data['product_id']) : 0;
$userId = $_SESSION['user_id'];

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit;
}

// check if already in wishlist
$check = $conn->query("SELECT id FROM wishlist WHERE user_id = $userId AND product_id = $productId");

if ($check->num_rows > 0) {
    // remove
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $userId, $productId);
    $stmt->execute();
    echo json_encode(['success' => true, 'action' => 'removed', 'message' => 'Removed from Wishlist']);
} else {
    // add
    $stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $userId, $productId);
    $stmt->execute();
    echo json_encode(['success' => true, 'action' => 'added', 'message' => 'Added to Wishlist']);
}
?>
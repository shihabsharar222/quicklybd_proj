<?php
require 'db.php';
header("Content-Type: text/plain");

// get inputs
$post_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$seller_id = isset($_POST['seller_id']) ? intval($_POST['seller_id']) : 0;

// validate
if ($post_id <= 0 || $seller_id <= 0) {
    echo "Error: Invalid Post ID or Seller ID.";
    exit;
}

// check existing request
$check = $conn->query("SELECT id FROM delete_requests WHERE post_id = $post_id AND status = 'pending'");
if ($check->num_rows > 0) {
    echo "A delete request is already pending for this product.";
    exit;
}

// security check
$ownerCheck = $conn->prepare("SELECT id FROM sellers_post WHERE id = ? AND seller_id = ?");
$ownerCheck->bind_param("ii", $post_id, $seller_id);
$ownerCheck->execute();
if ($ownerCheck->get_result()->num_rows === 0) {
    echo "Error: You do not have permission to delete this product.";
    exit;
}

// insert 
$stmt = $conn->prepare("INSERT INTO delete_requests (post_id, seller_id, status) VALUES (?, ?, 'pending')");
$stmt->bind_param('ii', $post_id, $seller_id);

if ($stmt->execute()) {
    echo "Delete request sent to admin.";
} else {
    echo "Error: " . $conn->error;
}

$stmt->close();
$conn->close();
?>
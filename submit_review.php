<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to review.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['user_id'];
    $orderId = intval($_POST['order_id']);
    $productId = intval($_POST['product_id']);
    $rating = intval($_POST['rating']);
    $reviewText = trim($_POST['review_text']);

    // validate rating
    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Invalid rating.']);
        exit;
    }

    // check if order belongs to user and is delivered
    $checkOrder = $conn->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ? AND order_status = 'delivered'");
    $checkOrder->bind_param("ii", $orderId, $userId);
    $checkOrder->execute();
    if ($checkOrder->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid order or not delivered yet.']);
        exit;
    }

    // check if already reviewed
    $checkReview = $conn->prepare("SELECT id FROM product_reviews WHERE order_id = ?");
    $checkReview->bind_param("i", $orderId);
    $checkReview->execute();
    if ($checkReview->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'You have already reviewed this product for this order.']);
        exit;
    }

    // insert review
    $insert = $conn->prepare("INSERT INTO product_reviews (product_id, user_id, order_id, rating, review_text) VALUES (?, ?, ?, ?, ?)");
    $insert->bind_param("iiiis", $productId, $userId, $orderId, $rating, $reviewText);

    if ($insert->execute()) {
        // instantly update products table rating and new average from all reviews
        $updateRating = $conn->prepare("
            UPDATE products 
            SET rating = (
                SELECT AVG(rating) 
                FROM product_reviews 
                WHERE product_id = ?
            ) 
            WHERE post_id = ?
        ");
        
        $updateRating->bind_param("ii", $productId, $productId);
        $updateRating->execute();

        echo json_encode(['success' => true, 'message' => 'Review submitted successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error.']);
    }
}
?>
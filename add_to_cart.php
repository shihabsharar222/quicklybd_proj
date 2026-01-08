<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
  echo json_encode(['success' => false, 'message' => 'Please login first']);
  exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = $_SESSION['user_id'];
$productId = intval($data['productId']);
$qty = intval($data['qty']);
$color = trim($data['color']);
$size = trim($data['size']);

// check if already in cart (same color & size)
$check = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id=? AND product_id=? AND color=? AND size=?");
$check->bind_param('iiss', $userId, $productId, $color, $size);
$check->execute();
$res = $check->get_result()->fetch_assoc();

$finalCartId = 0;

if ($res) {
  // update quantity
  $newQty = $res['quantity'] + $qty;
  $upd = $conn->prepare("UPDATE cart SET quantity=? WHERE id=?");
  $upd->bind_param('ii', $newQty, $res['id']);
  $upd->execute();
  
  $finalCartId = $res['id']; // use existing id
  echo json_encode([
      'success' => true, 
      'message' => 'Quantity updated', 
      'cart_id' => $finalCartId
  ]);
} else {
  // insert new
  $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, color, size, quantity) VALUES (?,?,?,?,?)");
  $stmt->bind_param('iissi', $userId, $productId, $color, $size, $qty);
  
  if($stmt->execute()){
      $finalCartId = $stmt->insert_id; // get new id
      echo json_encode([
          'success' => true, 
          'message' => 'Added to cart', 
          'cart_id' => $finalCartId
      ]);
  } else {
      echo json_encode(['success' => false, 'message' => 'Database Error']);
  }
}
?>
<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$id = intval($_GET['id'] ?? 0);
$qty = intval($_GET['qty'] ?? 1);
$userId = $_SESSION['user_id'];

$stmt = $conn->prepare("UPDATE cart SET quantity=? WHERE id=? AND user_id=?");
$stmt->bind_param('iii', $qty, $id, $userId);
$stmt->execute();

echo json_encode(['success' => true]);
?>

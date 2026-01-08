<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
  echo json_encode(['success'=>false,'message'=>'Login first']);
  exit;
}

$id = intval($_GET['id']);
$conn->query("DELETE FROM cart WHERE id=$id AND user_id={$_SESSION['user_id']}");
echo json_encode(['success'=>true,'message'=>'Item removed']);

<?php
require "db.php";
header("Content-Type: application/json");

$id = intval($_GET['id'] ?? 0);
if (!$id) {
  echo json_encode(["error" => "Missing post ID."]);
  exit;
}

$q = $conn->prepare("SELECT * FROM sellers_post WHERE id = ?");
$q->bind_param("i", $id);
$q->execute();
$res = $q->get_result()->fetch_assoc();
echo json_encode($res ?: []);
$q->close();
$conn->close();
?>

<?php
require "db.php";
$id = intval($_POST['id'] ?? 0);
if ($id <= 0) { echo json_encode(['success' => false]); exit; }

$stmt = $conn->prepare("DELETE FROM sellers_post WHERE id=?");
$stmt->bind_param("i", $id);
$ok = $stmt->execute();
echo json_encode(['success' => $ok]);
$stmt->close();
$conn->close();
?>

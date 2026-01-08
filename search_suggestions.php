<?php
header('Content-Type: application/json; charset=utf-8');
require 'db.php';

$q = trim($_GET['q'] ?? '');
if ($q === '') { echo json_encode([]); exit; }

// try full-text first, then fallback to like
$sql = "
  SELECT id, product_name, images, categories
  FROM sellers_post
  WHERE delete_requested = 0
  AND approval_status = 'approved'
  AND is_deleted = 0
  AND (
      MATCH(product_name, categories) AGAINST(? IN BOOLEAN MODE)
      OR product_name LIKE CONCAT('%', ?, '%')
      OR categories LIKE CONCAT('%', ?, '%')
  )
  ORDER BY created_at DESC
  LIMIT 6
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $q, $q, $q);
$stmt->execute();
$res = $stmt->get_result();

$suggestions = [];
while ($r = $res->fetch_assoc()) {
  $img = 'placeholder.png';
  $decoded = json_decode($r['images'], true);
  if (is_array($decoded) && count($decoded) > 0) $img = $decoded[0];

  $suggestions[] = [
    'id' => (int)$r['id'],
    'title' => $r['product_name'],
    'image' => $img,
    'category' => $r['categories']
  ];
}

echo json_encode($suggestions);
$conn->close();
?>

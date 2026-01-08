<?php
require 'db.php';

$term = trim($_GET['term'] ?? '');
if ($term === '') {
  echo '<p>Start typing to search products...</p>';
  exit;
}

$like = "%" . $term . "%";
$stmt = $conn->prepare("
  SELECT * FROM sellers_post 
  WHERE id = ? OR seller_id = ? OR product_name LIKE ? 
  ORDER BY id DESC LIMIT 50
");
$stmt->bind_param("iis", $term, $term, $like);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
  echo '<table style="width:100%; border-collapse:collapse;">
          <tr>
            <th>ID</th>
            <th>Seller ID</th>
            <th>Product Name</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>';
  while ($row = $result->fetch_assoc()) {
    $deletedClass = $row['is_deleted'] == 1 ? 'style="background-color:#ffe8e8;color:#888;"' : '';
    echo "<tr $deletedClass>
            <td>{$row['id']}</td>
            <td>{$row['seller_id']}</td>
            <td>".htmlspecialchars($row['product_name'])."</td>
            <td>".($row['is_deleted'] ? 'Deleted' : 'Active')."</td>
            <td>
              <button class='view-btn' onclick='showPopup(".json_encode($row).")'>View</button>";
    if ($row['is_deleted']) {
      echo "<button class='view-btn' onclick=\"if(confirm('Restore this product?')) window.location='manage_admins.php?restore_id={$row['id']}'\">Restore</button>";
    } else {
      echo "<button class='delete-btn' onclick=\"if(confirm('Archive this product?')) window.location='manage_admins.php?delete_id={$row['id']}'\">Delete</button>";
    }
    echo "</td></tr>";
  }
  echo '</table>';
} else {
  echo '<p>No products found.</p>';
}
?>

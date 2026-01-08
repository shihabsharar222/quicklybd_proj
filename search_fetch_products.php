<?php
header('Content-Type: application/json; charset=utf-8');
require 'db.php';
date_default_timezone_set('Asia/Dhaka'); 

$query = trim($_GET['query'] ?? '');
$sort = $_GET['sort'] ?? 'relevance';
$category = trim($_GET['category'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$limit = max(1, intval($_GET['limit'] ?? 12));
$offset = ($page - 1) * $limit;

// helper: get admin discount
function getAdminDiscount($conn, $postId) {
    $now = date('Y-m-d H:i:s');
    $sql = "SELECT promo.admin_discount_percent 
            FROM promotion_items pi
            JOIN promotions promo ON pi.promotion_id = promo.id
            WHERE pi.post_id = $postId 
              AND '$now' >= promo.start_date 
              AND '$now' <= promo.end_date
            ORDER BY promo.admin_discount_percent DESC LIMIT 1";
            
    $res = $conn->query($sql);
    if ($res && $row = $res->fetch_assoc()) {
        return intval($row['admin_discount_percent']);
    }
    return 0;
}

$whereClauses = ["sp.is_deleted = 0", "sp.delete_requested = 0", "sp.approval_status = 'approved'", "sp.quantity > 0"];
$params = [];
$types = "";

// category filter
if ($category !== '') {
  $cleanCategory = strtolower(trim($category));
  $whereClauses[] = "REPLACE(LOWER(sp.categories), ' ', '') LIKE ?";
  $params[] = "%" . str_replace(' ', '', $cleanCategory) . "%";
  $types .= 's';
}

// search query
$hasQuery = ($query !== '');
if ($hasQuery) {
  $cleanQuery = strtolower(trim($query));
  $whereClauses[] = "(LOWER(sp.product_name) LIKE ? OR LOWER(sp.categories) LIKE ?)";
  $params[] = "%" . $cleanQuery . "%";
  $params[] = "%" . $cleanQuery . "%";
  $types .= 'ss';
}

// build where
$where = "";
if (count($whereClauses) > 0) {
  $where = "WHERE " . implode(" AND ", $whereClauses);
}

// order by logic
$orderBy = "ORDER BY sp.created_at DESC";

if ($sort === 'price_asc') {
  // sort by base price for simplicity 
  $orderBy = "ORDER BY sp.product_price ASC";
} elseif ($sort === 'price_desc') {
  $orderBy = "ORDER BY sp.product_price DESC";
} elseif ($sort === 'newest') {
  $orderBy = "ORDER BY sp.created_at DESC";
} else { // relevance
  if ($hasQuery) {
    $orderBy = "ORDER BY 
      (LOWER(sp.product_name) LIKE ?) DESC, 
      (LOWER(sp.categories) LIKE ?) DESC, 
      sp.created_at DESC";
    $params[] = "%" . strtolower($query) . "%";
    $params[] = "%" . strtolower($query) . "%";
    $types .= 'ss';
  } elseif ($category !== '') {
    $orderBy = "ORDER BY 
      (LOWER(sp.categories) = ?) DESC,
      (LOWER(sp.categories) LIKE ?) DESC,
      sp.created_at DESC";
    $params[] = strtolower($category);
    $params[] = "%" . strtolower($category) . "%";
    $types .= 'ss';
  }
}

// main products query
$sql = "SELECT SQL_CALC_FOUND_ROWS 
            sp.id, sp.product_name, sp.product_price, sp.discount_percent, sp.images, sp.categories,
            p.rating, p.sold
        FROM sellers_post sp
        LEFT JOIN products p ON sp.id = p.post_id
        $where
        $orderBy
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($sql);
if ($stmt === false) {
  echo json_encode(['products'=>[], 'total'=>0, 'limit'=>$limit, 'categories'=>[], 'recommended'=>[]]);
  exit;
}

$bind_names = [];
$bind_names[] = $types;
for ($i = 0; $i < count($params); $i++) {
  $bind_names[] = &$params[$i];
}
call_user_func_array([$stmt, 'bind_param'], $bind_names);

$stmt->execute();
$res = $stmt->get_result();

$products = [];
$cats = [];
while ($r = $res->fetch_assoc()) {
  $img = 'img/default.jpg';
  $decoded = json_decode($r['images'], true);
  if (is_array($decoded) && count($decoded) > 0) $img = $decoded[0];

  // calculate price
  $price = floatval($r['product_price']);
  $sellerDisc = intval($r['discount_percent']);
  $adminDisc = getAdminDiscount($conn, $r['id']);
  
  // compound calculation
  $priceAfterSeller = $price - ($price * $sellerDisc / 100);
  $finalPrice = $priceAfterSeller - ($priceAfterSeller * $adminDisc / 100);

  $products[] = [
    'id' => (int)$r['id'],
    'title' => $r['product_name'],
    'price' => $price, // original price
    'final_price' => round($finalPrice, 2), // the real price to show
    'total_discount_display' => $sellerDisc + $adminDisc, // badge %
    'discount_percent' => (float)$r['discount_percent'], // keep raw just in case
    'image' => $img,
    'categories' => $r['categories'],
    'rating' => (float)($r['rating'] ?? 0), 
    'sold' => (int)($r['sold'] ?? 0)
  ];

  foreach (explode(',', $r['categories']) as $c) {
    $c = trim($c);
    if ($c !== '') $cats[] = $c;
  }
}
$stmt->close();

$totalRow = $conn->query("SELECT FOUND_ROWS() AS total");
$total = 0;
if ($totalRow) {
  $total = (int)($totalRow->fetch_assoc()['total'] ?? 0);
}

$cats = array_values(array_unique($cats));

// recommended products logic
$recPage = isset($_GET['recommended_page']) ? intval($_GET['recommended_page']) : 1;
$recLimit = 8; 
$recOffset = ($recPage - 1) * $recLimit;

// if ajax load for recommended, execute this logic
$recommended = [];
if (isset($_GET['recommended_page']) || isset($_GET['recommended_load'])) {
    
    $recSql = "SELECT sp.id, sp.product_name, sp.product_price, sp.discount_percent, sp.images, p.rating, p.sold
               FROM sellers_post sp
               LEFT JOIN products p ON sp.id = p.post_id
               WHERE sp.delete_requested=0 AND sp.is_deleted=0 AND sp.approval_status = 'approved' AND sp.quantity > 0";

    if ($category !== '') {
        $recSql .= " AND LOWER(sp.categories) LIKE '%" . $conn->real_escape_string(strtolower($category)) . "%' ";
    }
    
    $recSql .= " ORDER BY RAND() LIMIT $recOffset, $recLimit";

    $resRec = $conn->query($recSql);
    if ($resRec) {
        while ($r = $resRec->fetch_assoc()) {
            $img = 'img/default.jpg';
            $decoded = json_decode($r['images'], true);
            if (is_array($decoded) && count($decoded) > 0) $img = $decoded[0];
            
            // calculate price for recommended
            $price = floatval($r['product_price']);
            $sellerDisc = intval($r['discount_percent']);
            $adminDisc = getAdminDiscount($conn, $r['id']);
            
            $priceAfterSeller = $price - ($price * $sellerDisc / 100);
            $finalPrice = $priceAfterSeller - ($priceAfterSeller * $adminDisc / 100);
            
            $recommended[] = [
                'id' => (int)$r['id'],
                'title' => $r['product_name'],
                'price' => $price,
                'final_price' => round($finalPrice, 2),
                'total_discount_display' => $sellerDisc + $adminDisc,
                'discount_percent' => (float)$r['discount_percent'],
                'image' => $img,
                'rating' => (float)($r['rating'] ?? 0),
                'sold' => (int)($r['sold'] ?? 0)
            ];
        }
    }
}

echo json_encode([
  'products' => $products,
  'total' => $total,
  'limit' => $limit,
  'categories' => $cats,
  'recommended' => $recommended
]);

$conn->close();
?>
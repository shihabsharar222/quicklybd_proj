<?php
header('Content-Type: application/json');
require 'db.php';

// get current time for validating active promotions
date_default_timezone_set('Asia/Dhaka');
$now = date('Y-m-d H:i:s');

$sql = "
  SELECT 
    sp.id,
    sp.product_name AS title,
    sp.product_price AS price,
    sp.discount_percent AS seller_discount,
    sp.images,
    sp.categories,
    COALESCE(ROUND(p.rating, 1), 0.0) AS rating,
    COALESCE(p.sold, 0) AS sold,
    
    -- Subquery: Check active promotion and get the SPECIFIC discount for this item
    (SELECT pi.discount_percent
     FROM promotion_items pi
     JOIN promotions promo ON pi.promotion_id = promo.id
     WHERE pi.post_id = sp.id 
       AND '$now' BETWEEN promo.start_date AND promo.end_date
     ORDER BY pi.id DESC LIMIT 1
    ) AS admin_discount

  FROM sellers_post sp
  LEFT JOIN products p ON sp.id = p.post_id
  WHERE sp.delete_requested = 0 
    AND sp.approval_status = 'approved'
    AND sp.is_deleted = 0
    AND sp.quantity > 0
";

$result = $conn->query($sql);
$products = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // utf-8 clean
        $row = array_map(function($value) {
            return is_string($value) ? mb_convert_encoding($value, 'UTF-8', 'auto') : $value;
        }, $row);

        // image handling
        $images = json_decode($row['images'], true);
        $row['image'] = (!empty($images) && isset($images[0])) ? $images[0] : 'img/default.jpg';

        // calculate final price
        $price = floatval($row['price']);
        $s_disc = intval($row['seller_discount']); 
        $a_disc = intval($row['admin_discount'] ?? 0);

        // apply seller discount
        $priceAfterSeller = $price - ($price * ($s_disc / 100));

        // apply admin discount on top of that
        $finalPrice = $priceAfterSeller - ($priceAfterSeller * ($a_disc / 100));

        $row['product_price'] = $price; // original base
        $row['final_price'] = round($finalPrice, 2);
        
        // visual flag for ui
        $row['on_sale'] = ($a_disc > 0);
        $row['admin_discount'] = $a_disc; 
        $row['total_discount_display'] = $s_disc + $a_disc; 

        $products[] = $row;
    }
}

shuffle($products);
echo json_encode($products, JSON_UNESCAPED_UNICODE);
?>
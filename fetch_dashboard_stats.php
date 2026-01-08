<?php
require 'db.php';
header('Content-Type: application/json');

$seller_id = isset($_GET['seller_id']) ? intval($_GET['seller_id']) : 0;

if ($seller_id === 0) {
    echo json_encode(['error' => 'No seller ID']);
    exit;
}

// sales & earnings time based 
$sql_sales = "
    SELECT 
    
        COUNT(CASE WHEN order_status = 'pending' THEN 1 END) as orders_pending,
        
        -- ALL TIME
        COUNT(CASE WHEN order_status = 'delivered' THEN 1 END) as sold_all,
        SUM(CASE WHEN order_status = 'delivered' THEN total_price ELSE 0 END) as earn_all,
        
        -- THIS MONTH
        COUNT(CASE WHEN order_status = 'delivered' AND MONTH(order_date) = MONTH(CURRENT_DATE()) AND YEAR(order_date) = YEAR(CURRENT_DATE()) THEN 1 END) as sold_month,
        SUM(CASE WHEN order_status = 'delivered' AND MONTH(order_date) = MONTH(CURRENT_DATE()) AND YEAR(order_date) = YEAR(CURRENT_DATE()) THEN total_price ELSE 0 END) as earn_month,

        -- LAST 7 DAYS
        COUNT(CASE WHEN order_status = 'delivered' AND order_date >= DATE(NOW()) - INTERVAL 7 DAY THEN 1 END) as sold_7days,
        SUM(CASE WHEN order_status = 'delivered' AND order_date >= DATE(NOW()) - INTERVAL 7 DAY THEN total_price ELSE 0 END) as earn_7days,

        -- TODAY
        COUNT(CASE WHEN order_status = 'delivered' AND DATE(order_date) = CURRENT_DATE() THEN 1 END) as sold_today,
        SUM(CASE WHEN order_status = 'delivered' AND DATE(order_date) = CURRENT_DATE() THEN total_price ELSE 0 END) as earn_today

    FROM orders 
    WHERE seller_id = ?
";

$stmt = $conn->prepare($sql_sales);
$stmt->bind_param('i', $seller_id);
$stmt->execute();
$sales_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// apply 80% cut to earnings
foreach ($sales_data as $key => $val) {
    if (strpos($key, 'earn_') === 0) {
        $sales_data[$key] = floatval($val) * 0.80;
    }
}

// posts stats status based
$sql_posts = "
    SELECT 
        COUNT(*) as posts_all,
        COUNT(CASE WHEN approval_status = 'approved' THEN 1 END) as posts_approved,
        COUNT(CASE WHEN approval_status = 'rejected' OR approval_status = 'denied' THEN 1 END) as posts_rejected,
        COUNT(CASE WHEN approval_status = 'pending' THEN 1 END) as posts_pending
    FROM sellers_post 
    WHERE seller_id = ? AND is_deleted = 0
";
$stmt = $conn->prepare($sql_posts);
$stmt->bind_param('i', $seller_id);
$stmt->execute();
$posts_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// stock stats
$sql_stock = "
    SELECT 
        COUNT(CASE WHEN quantity = 0 THEN 1 END) as stock_out,
        COUNT(CASE WHEN quantity < 3 AND quantity > 0 THEN 1 END) as stock_low
    FROM sellers_post 
    WHERE seller_id = ? AND is_deleted = 0 AND approval_status = 'approved'
";
$stmt = $conn->prepare($sql_stock);
$stmt->bind_param('i', $seller_id);
$stmt->execute();
$stock_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// combine all data
$response = array_merge($sales_data, $posts_data, $stock_data);

echo json_encode($response);
$conn->close();
?>
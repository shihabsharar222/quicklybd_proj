<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: userlogin.php");
    exit;
}

$userId = $_SESSION['user_id'];
$selected = $_POST['selected'] ?? [];
$deliveryPreferences = $_POST['delivery_type'] ?? [];

// capture manual form data
$pAddress = trim($_POST['address']);
$pCity = trim($_POST['city']);
$pDiv = trim($_POST['division']);
$pContact = trim($_POST['contact']);

// combine into one string for the database
$fullAddress = "$pAddress, $pCity, $pDiv (Contact: $pContact)";

if (empty($selected)) die('No items selected.');

$ids = implode(',', array_map('intval', $selected));

// fetch items
$sql = "
    SELECT c.*, 
           p.product_price, p.discount_percent, p.seller_id, p.express_delivery,
           s.city as seller_city
    FROM cart c 
    JOIN sellers_post p ON c.product_id = p.id
    JOIN sellers s ON p.seller_id = s.id
    WHERE c.user_id = $userId AND c.id IN ($ids)
";
$items = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

if (empty($items)) die("Error data.");

$orderCode = 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());

$conn->begin_transaction();

try {
    $stmt = $conn->prepare("
        INSERT INTO orders 
        (order_code, user_id, product_id, seller_id, quantity, color, size, total_price, delivery_address, order_status, delivery_type)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
    ");

    foreach ($items as $it) {
        $sellerId = $it['seller_id'];
        
        // get user choice
        $userChoice = $deliveryPreferences[$sellerId] ?? 'regular';
        
        // double check eligibility (security)
        $isExpressEligible = ($it['express_delivery'] == 1 && 
                              strcasecmp(trim($it['seller_city']), $pCity) === 0);
        
        // force regular if not eligible
        if ($userChoice === 'express' && !$isExpressEligible) {
            $userChoice = 'regular';
        }

        $deliveryType = $userChoice;

        // calc price
        $price = floatval($it['product_price']);
        $disc = intval($it['discount_percent']);
        $final = $disc > 0 ? $price * (1 - $disc / 100) : $price;
        $total = $final * $it['quantity'];

        $stmt->bind_param(
            "siiiissdss", 
            $orderCode, $userId, $it['product_id'], $sellerId, 
            $it['quantity'], $it['color'], $it['size'], $total, 
            $fullAddress, $deliveryType
        );
        $stmt->execute();
        
        $newOrderId = $conn->insert_id;
        $otp = rand(100000, 999999);

        // set status
        if ($deliveryType === 'express') {
            $conn->query("UPDATE orders SET delivery_otp = '$otp', express_status = 'pending' WHERE id = $newOrderId");
        } else {
            $conn->query("UPDATE orders SET delivery_otp = '$otp', regular_status = 'pending' WHERE id = $newOrderId");
        }

        // update stock
        $conn->query("UPDATE sellers_post SET quantity = quantity - {$it['quantity']} WHERE id = {$it['product_id']}");
        $conn->query("UPDATE products SET sold = sold + {$it['quantity']} WHERE post_id = {$it['product_id']}");
    }

    $conn->query("DELETE FROM cart WHERE id IN ($ids) AND user_id = $userId");
    $conn->commit();
    
    echo "<script>window.location='order_success.php';</script>";

} catch (Exception $e) {
    $conn->rollback();
    echo "Failed: " . $e->getMessage();
}
?>
<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: userlogin.php");
  exit;
}

$userId = $_SESSION['user_id'];

// find the latest order code for this user
$lastOrderQuery = $conn->query("SELECT order_code, order_date FROM orders WHERE user_id = $userId ORDER BY id DESC LIMIT 1");
$lastOrder = $lastOrderQuery->fetch_assoc();

if (!$lastOrder) {
  echo "<script>alert('No recent order found.'); window.location='index.php';</script>";
  exit;
}

$orderCode = $conn->real_escape_string($lastOrder['order_code']);
$orderDate = new DateTime($lastOrder['order_date']);

// fetch all items belonging to this specific order code
$sql = "
  SELECT o.*, p.product_name, p.images, s.shop_name
  FROM orders o
  JOIN sellers_post p ON o.product_id = p.id
  JOIN sellers s ON p.seller_id = s.id
  WHERE o.order_code = '$orderCode' AND o.user_id = $userId
  ORDER BY s.shop_name
";

$result = $conn->query($sql);
$items = $result->fetch_all(MYSQLI_ASSOC);

// calculate totals (dynamic shipping)
$subtotal = 0;
$shippingFee = 0;
$processedSellers = []; // to ensure we only charge shipping once per seller

foreach ($items as $item) {
  $subtotal += floatval($item['total_price']);
  
  // check if already calculated shipping for this seller in this order
  if (!in_array($item['seller_id'], $processedSellers)) {
      // check the delivery type saved in the order
      if ($item['delivery_type'] === 'express') {
          $shippingFee += 60;
      } else {
          $shippingFee += 80;
      }
      $processedSellers[] = $item['seller_id'];
  }
}

$grandTotal = $subtotal + $shippingFee;

// get user name only (address comes from order now)
$userRow = $conn->query("SELECT fullname FROM users WHERE id=$userId")->fetch_assoc();
$userName = $userRow['fullname'];

// get the specific delivery address used for this order (from the first item)
$orderAddress = $items[0]['delivery_address'] ?? 'Address not found';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order Success</title>
  <link rel="icon" type="image/png" href="img/only-logo.png">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: #f5f6f8;
      margin: 0;
      padding: 0;
      margin-top: 140px;
    }

    .container {
      max-width: 800px;
      margin: 60px auto;
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
      padding: 40px;
      text-align: center;
    }

    .success-icon {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      background: #4BB543;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 40px;
      margin: 0 auto 20px;
      box-shadow: 0 4px 10px rgba(75, 181, 67, 0.3);
    }

    h2 { color: #333; margin-bottom: 5px; }
    p.subtitle { color: #666; margin-top: 0; }

    .order-box {
      margin-top: 30px;
      text-align: left;
      background: #f9fafb;
      padding: 25px;
      border-radius: 12px;
      border: 1px solid #eee;
    }

    .order-header {
      border-bottom: 2px solid #eee;
      padding-bottom: 15px;
      margin-bottom: 15px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .order-header h3 { margin: 0; color: #333; }
    .order-date { font-size: 13px; color: #888; }

    .item-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
      font-size: 14px;
      color: #555;
    }

    .item-name {
      font-weight: 500;
      color: #333;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .item-qty {
      background: #eee;
      padding: 2px 8px;
      border-radius: 4px;
      font-size: 12px;
    }

    .item-price { font-weight: 600; }
    
    .delivery-badge {
        font-size: 10px; 
        padding: 2px 6px; 
        border-radius: 4px; 
        margin-left: 5px;
        text-transform: uppercase;
        font-weight: bold;
    }
    .badge-express { background: #e1f5fe; color: #0288d1; }
    .badge-regular { background: #eee; color: #666; }

    .summary-block {
      margin-top: 20px;
      padding-top: 15px;
      border-top: 1px solid #ddd;
    }

    .summary-row {
      display: flex;
      justify-content: space-between;
      margin: 5px 0;
      font-size: 14px;
      color: #666;
    }

    .summary-row.total {
      font-size: 18px;
      font-weight: 700;
      color: #333;
      margin-top: 10px;
      padding-top: 10px;
      border-top: 1px dotted #ccc;
    }

    .address {
      background: #f1f2f4;
      padding: 20px;
      border-radius: 10px;
      margin-top: 20px;
      text-align: left;
    }

    .address h4 { margin-top: 0; margin-bottom: 10px; color: #444; }

    .btn {
      display: inline-block;
      background: #222;
      color: white;
      padding: 14px 30px;
      border-radius: 30px;
      text-decoration: none;
      margin-top: 30px;
      transition: background 0.2s, transform 0.2s;
      font-weight: 600;
    }

    .btn:hover { background: #000; transform: translateY(-2px); }
  </style>
</head>

<body>

  <div class="container">
    <div class="success-icon">✔</div>
    <h2>Order Placed Successfully!</h2>
    <p class="subtitle">Thank you for shopping with us. Your order is confirmed.</p>

    <div class="order-box">
      <div class="order-header">
        <div>
          <h3>Order #<?= htmlspecialchars($orderCode) ?></h3>
          <span class="order-date"><?= $orderDate->format('F d, Y h:i A') ?></span>
        </div>
        <div style="background:#d4edda; color:#155724; padding:5px 10px; border-radius:15px; font-size:12px; font-weight:600;">
          Pending
        </div>
      </div>

      <?php foreach ($items as $item):
        $imgs = json_decode($item['images'], true);
        $img = isset($imgs[0]) ? htmlspecialchars($imgs[0]) : 'img/default.jpg';
        $isExpress = ($item['delivery_type'] === 'express');
      ?>
        <div class="item-row">
          <div class="item-name">
            <img src="<?= $img ?>" style="width:40px; height:40px; border-radius:5px; object-fit:cover;">
            <div>
              <?= htmlspecialchars($item['product_name']) ?>
              <?php if($isExpress): ?>
                 <span class="delivery-badge badge-express"><i class="fas fa-bolt"></i> Express</span>
              <?php else: ?>
                 <span class="delivery-badge badge-regular">Regular</span>
              <?php endif; ?>

              <div style="font-size:11px; color:#888;">
                <?= htmlspecialchars($item['shop_name']) ?> • <?= htmlspecialchars($item['color']) ?>
              </div>
            </div>
          </div>
          <div>
            <span class="item-qty">x<?= $item['quantity'] ?></span>
            <span class="item-price">৳<?= number_format($item['total_price'], 2) ?></span>
          </div>
        </div>
      <?php endforeach; ?>

      <div class="summary-block">
        <div class="summary-row">
          <span>Subtotal</span>
          <span>৳<?= number_format($subtotal, 2) ?></span>
        </div>
        <div class="summary-row">
          <span>Shipping Fee (<?= count($processedSellers) ?> Shops)</span>
          <span>৳<?= number_format($shippingFee, 2) ?></span>
        </div>
        <div class="summary-row total">
          <span>Total Paid</span>
          <span style="color:#e63946;">৳<?= number_format($grandTotal, 2) ?></span>
        </div>
      </div>
    </div>

    <div class="address">
      <h4>📍 Delivery Address</h4>
      <p style="margin:0; color:#555; line-height: 1.6;">
        <strong><?= htmlspecialchars($userName) ?></strong><br>
        
        <?= nl2br(htmlspecialchars($orderAddress)) ?>
      </p>
    </div>

    <a href="my_orders.php" class="btn">View Order Status</a>
  </div>

</body>
</html>
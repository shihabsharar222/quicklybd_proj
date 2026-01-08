<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: userlogin.php");
    exit;
}

$userId = intval($_SESSION['user_id']);
$selected = $_POST['selected'] ?? [];

if (empty($selected)) {
    echo "<script>alert('No products selected!'); window.location='cart.php';</script>";
    exit;
}

$ids = implode(',', array_map('intval', $selected));

// fetch user data
$userQuery = $conn->query("SELECT fullname, address, city, division, contact FROM users WHERE id=$userId");
$customerInfo = $userQuery->fetch_assoc();
$userCity = trim($customerInfo['city'] ?? '');
$userDiv = trim($customerInfo['division'] ?? '');

// fetch cart items with seller info
$sql = "
  SELECT c.*, 
         p.product_name, p.product_price, p.discount_percent, p.images, p.express_delivery, p.quantity as stock,
         s.shop_name, s.id as seller_id, s.city as seller_city, s.division as seller_division
  FROM cart c
  JOIN sellers_post p ON c.product_id = p.id
  JOIN sellers s ON p.seller_id = s.id
  WHERE c.user_id = $userId AND c.id IN ($ids)
";
$items = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// group by seller id
$grouped = [];
$subtotal = 0;

foreach ($items as $it) {
    if ($it['quantity'] > $it['stock']) {
        echo "<script>alert('Insufficient stock: " . addslashes($it['product_name']) . "'); window.location='cart.php';</script>";
        exit;
    }

    $disc = intval($it['discount_percent']);
    $price = floatval($it['product_price']);
    $final = $disc > 0 ? $price * (1 - $disc / 100) : $price;
    $lineTotal = $final * $it['quantity'];
    $subtotal += $lineTotal;

    $it['line_total'] = $lineTotal;
    
    $sellerId = $it['seller_id'];
    if (!isset($grouped[$sellerId])) {
        // eligibility logic
        $isMatch = (strcasecmp(trim($it['seller_city']), $userCity) === 0 && 
                    strcasecmp(trim($it['seller_division']), $userDiv) === 0);
        
        $grouped[$sellerId] = [
            'shop_name' => $it['shop_name'],
            'seller_city' => $it['seller_city'],
            'can_express' => ($it['express_delivery'] == 1 && $isMatch),
            'items' => []
        ];
    }
    $grouped[$sellerId]['items'][] = $it;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Checkout</title>
  <link rel="icon" type="image/png" href="img/only-logo.png">
  <link rel="stylesheet" href="checkout.css?v=<?php echo time(); ?>">
</head>

<body>
<?php include 'navbar.php'; ?>

  <form action="place_order.php" method="POST" id="checkoutForm" class="container">
    
    <?php foreach ($selected as $id): ?>
        <input type="hidden" name="selected[]" value="<?= $id ?>">
    <?php endforeach; ?>

    <div class="left">
      <h2>🧾 Checkout</h2>
      
      <div class="address-section" style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 25px; border:1px solid #e1e1e1;">
        <h4 style="margin-top:0; color:#333;"><i class="fas fa-map-marker-alt"></i> Delivery Address</h4>
        
        <div class="form-group">
            <label>Detailed Address (House, Road, Area)</label>
            <textarea name="address" class="form-control" rows="2" required placeholder="e.g. House 12, Road 5, Block B..."><?= htmlspecialchars($customerInfo['address']) ?></textarea>
        </div>
        
        <div style="display: flex; gap: 15px;">
            <div class="form-group" style="flex:1;">
                <label>City</label>
                <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($userCity) ?>" readonly style="background:#e9ecef; cursor:not-allowed;" title="Update profile to change city">
            </div>
            <div class="form-group" style="flex:1;">
                <label>Division</label>
                <input type="text" name="division" class="form-control" value="<?= htmlspecialchars($userDiv) ?>" readonly style="background:#e9ecef; cursor:not-allowed;">
            </div>
        </div>
        <div class="form-group">
            <label>Contact Number</label>
            <input type="text" name="contact" class="form-control" value="<?= htmlspecialchars($customerInfo['contact']) ?>" required>
        </div>
      </div>

      <?php foreach ($grouped as $sellerId => $group): ?>
        <div class="shop-block" style="margin-bottom: 30px;">
          <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 15px;">
              🏬 <?= htmlspecialchars($group['shop_name']) ?>
          </h4>
          
          <?php foreach ($group['items'] as $it): 
            $imgs = json_decode($it['images'], true);
            $img = isset($imgs[0]) ? htmlspecialchars($imgs[0]) : 'img/default.jpg';
          ?>
            <div class="product">
              <img src="<?= $img ?>" alt="">
              <div style="flex:1">
                <div style="font-weight:500;"><?= htmlspecialchars($it['product_name']) ?></div>
                <div style="font-size:12px; color:#777;">Qty: <?= $it['quantity'] ?> | Color: <?= $it['color'] ?></div>
              </div>
              <div style="font-weight:600;">৳<?= number_format($it['line_total'], 2) ?></div>
            </div>
          <?php endforeach; ?>

          <div class="delivery-options">
              <label style="font-weight:600; font-size:14px; margin-bottom:8px; display:block;">Choose Delivery Method:</label>
              
              <?php if ($group['can_express']): ?>
                  <label class="radio-label">
                      <div>
                          <input type="radio" name="delivery_type[<?= $sellerId ?>]" value="express" checked onchange="updateTotal()">
                          <span><i class="fas fa-bolt" style="color:#f1c40f;"></i> Express Delivery (Within 24hrs)</span>
                      </div>
                      <span style="font-weight:bold;">৳60</span>
                  </label>
                  
                  <label class="radio-label">
                      <div>
                          <input type="radio" name="delivery_type[<?= $sellerId ?>]" value="regular" onchange="updateTotal()">
                          <span><i class="fas fa-truck" style="color:#636e72;"></i> Regular Delivery (2-4 Days)</span>
                      </div>
                      <span style="font-weight:bold;">৳80</span>
                  </label>
              <?php else: ?>
                  <label class="radio-label">
                      <div>
                          <input type="radio" name="delivery_type[<?= $sellerId ?>]" value="regular" checked onclick="return false;">
                          <span><i class="fas fa-truck"></i> Regular Delivery</span>
                          <?php if (trim($group['seller_city']) !== $userCity): ?>
                            <span class="loc-mismatch"><i class="fas fa-info-circle"></i> Express unavailable (Seller is in <?= htmlspecialchars($group['seller_city']) ?>)</span>
                          <?php endif; ?>
                      </div>
                      <span style="font-weight:bold;">৳80</span>
                  </label>
              <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="right">
      <h3>Order Summary</h3>
      <div class="summary-row"><span>Subtotal</span><span>৳<?= number_format($subtotal, 2) ?></span></div>
      <div class="summary-row"><span>Shipping Fee</span><span>৳<span id="shippingFeeDisplay">0.00</span></span></div>
      <hr>
      <div class="summary-row" style="font-size:18px;"><strong>Total</strong><strong>৳<span id="grandTotalDisplay">0.00</span></strong></div>

      <button type="submit" class="confirm-btn">✅ Confirm Order</button>
    </div>
  </form>

  <script>
    const subtotal = <?= $subtotal ?>;

    function updateTotal() {
        let shippingTotal = 0;
        
        // count all selected radio buttons
        const radios = document.querySelectorAll('input[name^="delivery_type"]:checked');
        
        radios.forEach(radio => {
            if (radio.value === 'express') {
                shippingTotal += 60;
            } else {
                shippingTotal += 80;
            }
        });

        document.getElementById('shippingFeeDisplay').innerText = shippingTotal.toFixed(2);
        document.getElementById('grandTotalDisplay').innerText = (subtotal + shippingTotal).toFixed(2);
    }

    // run once on load to set initial state
    window.addEventListener('load', updateTotal);
  </script>
</body>

</html>
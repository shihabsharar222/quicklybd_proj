<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: userlogin.php");
    exit;
}
$userId = $_SESSION['user_id'];

// fetch user location for logic
$user = $conn->query("SELECT city, division FROM users WHERE id = $userId")->fetch_assoc();
$userCity = trim($user['city'] ?? '');
$userDiv = trim($user['division'] ?? '');

// fetch cart items
$sql = "
  SELECT c.*, 
         p.product_name, p.product_price, p.discount_percent, p.images, p.express_delivery, 
         p.quantity as current_stock,
         s.shop_name, s.id as seller_id, s.city as seller_city, s.division as seller_division
  FROM cart c
  JOIN sellers_post p ON c.product_id = p.id
  JOIN sellers s ON p.seller_id = s.id
  WHERE c.user_id = ?
  ORDER BY s.shop_name
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $userId);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// group items
$grouped = [];

foreach ($items as $it) {
    $isExpressEligible = ($it['express_delivery'] == 1);
    $isLocationMatch = (
        strcasecmp(trim($it['seller_city']), $userCity) === 0 &&
        strcasecmp(trim($it['seller_division']), $userDiv) === 0
    );

    if ($isExpressEligible && $isLocationMatch) {
        $type = 'express';
        $groupKey = $it['seller_id'] . '_express';
        $groupTitle = $it['shop_name'] . ' (⚡ Express)';
        $shippingCost = 60;
    } else {
        $type = 'regular';
        $groupKey = $it['seller_id'] . '_regular';
        $groupTitle = $it['shop_name'] . ' (Regular)';
        $shippingCost = 80;
    }

    $it['delivery_type'] = $type;
    $it['failed_express'] = ($isExpressEligible && !$isLocationMatch);

    if (!isset($grouped[$groupKey])) {
        $grouped[$groupKey] = [
            'title' => $groupTitle,
            'type' => $type,
            'cost' => $shippingCost,
            'seller_id' => $it['seller_id'],
            'items' => []
        ];
    }

    $grouped[$groupKey]['items'][] = $it;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Cart</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="cart.css?v=<?php echo time(); ?>">
</head>

<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="cart-section">
            <form id="cartForm" action="checkout.php" method="POST">
                <div style="display:flex;align-items:center;justify-content:space-between; margin-bottom:10px;">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <input type="checkbox" id="selectAllMain" style="transform:scale(1.2);">
                        <label for="selectAllMain" style="font-weight:600; cursor:pointer;">Select All Items</label>
                    </div>

                    <div onclick="deleteSelected()" class="batch-delete-btn">
                        <i class="fas fa-trash-alt"></i> Delete Selected
                    </div>
                </div>

                <?php if (empty($grouped)): ?>
                    <p style="text-align:center; padding:40px; color:#888;">Your cart is empty.</p>
                <?php else: ?>

                    <?php foreach ($grouped as $groupKey => $group):
                        $safeKey = htmlspecialchars($groupKey);
                        $isExpress = ($group['type'] === 'express');
                    ?>
                        <div class="shop-group">
                            <div class="shop-header">
                                <input type="checkbox" class="shop-select-all" data-group-key="<?= $safeKey ?>">

                                <h3>
                                    <i class="fas fa-store" style="color:<?= $isExpress ? '#00b894' : '#2a9d8f' ?>;"></i>
                                    <?= htmlspecialchars($group['title']) ?>
                                </h3>
                                <input type="hidden" id="cost-<?= $safeKey ?>" value="<?= $group['cost'] ?>">
                            </div>

                            <?php foreach ($group['items'] as $it):
                                $imgs = json_decode($it['images'], true);
                                $img = isset($imgs[0]) ? htmlspecialchars($imgs[0]) : 'img/default.jpg';
                                $disc = intval($it['discount_percent']);
                                $price = floatval($it['product_price']);
                                $final = $disc > 0 ? $price * (1 - $disc / 100) : $price;

                                // stock logic
                                $currentStock = intval($it['current_stock']);
                                $isOutOfStock = ($currentStock <= 0);
                                $isLowStock = ($currentStock > 0 && $currentStock <= 3);
                            ?>
                                <div class="cart-item <?= $isOutOfStock ? 'item-disabled' : '' ?>">
                                    <input type="checkbox" class="item-check" name="selected[]"
                                        value="<?= $it['id'] ?>"
                                        data-group-key="<?= $safeKey ?>"
                                        <?= $isOutOfStock ? 'disabled' : '' ?>>

                                    <img src="<?= $img ?>" alt="">

                                    <div class="info">
                                        <h4><?= htmlspecialchars($it['product_name']) ?></h4>
                                        <p style="font-size:12px; color:#888;">Color: <?= htmlspecialchars($it['color']) ?> | Size: <?= htmlspecialchars($it['size']) ?></p>

                                        <?php if ($isOutOfStock): ?>
                                            <div class="stock-badge stock-out">OUT OF STOCK</div>
                                        <?php elseif ($isLowStock): ?>
                                            <div class="stock-badge stock-low">LOW STOCK: Only <?= $currentStock ?> left!</div>
                                        <?php endif; ?>

                                        <?php if ($it['failed_express']): ?>
                                            <div class="loc-warning">Regular delivery (Location mismatch)</div>
                                        <?php endif; ?>

                                        <div style="display:flex; align-items:center; justify-content:space-between; margin-top:8px;">
                                            <div class="price-area">
                                                <span class="price">৳<span class="price-val"><?= number_format($final, 2, '.', '') ?></span></span>
                                                <?php if ($disc > 0): ?><span class="old-price">৳<?= number_format($price, 2) ?></span><?php endif; ?>
                                            </div>

                                            <div class="qty-box">
                                                <button type="button" onclick="updateQty(<?= $it['id'] ?>,-1)" <?= $isOutOfStock ? 'disabled' : '' ?>>−</button>
                                                <input type="text" class="qty-input" value="<?= $it['quantity'] ?>" readonly>
                                                <button type="button" onclick="updateQty(<?= $it['id'] ?>,1)" <?= $isOutOfStock ? 'disabled' : '' ?>>+</button>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="button" class="delete-btn" onclick="deleteItem(<?= $it['id'] ?>)" title="Remove Item">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <button type="submit" class="checkout-btn" id="checkoutBtn">Proceed to Checkout</button>
            </form>
        </div>

        <div class="summary-section">
            <h3>Order Summary</h3>
            <div class="summary-row"><span>Subtotal (<span id="itemCount">0</span> items)</span><span>৳<span id="subtotal">0.00</span></span></div>
            <div class="summary-row"><span>Shipping Fee</span><span>৳<span id="shippingFee">0.00</span></span></div>
            <div class="shipping-note" id="shippingNote" style="font-size:11px; color:#888; text-align:right; font-style:italic;"></div>
            <div class="summary-row total"><span>Total</span><span>৳<span id="total">0.00</span></span></div>
        </div>
    </div>

    <script>
        const selectAllMain = document.getElementById('selectAllMain');
        const shopSelects = document.querySelectorAll('.shop-select-all');
        const itemChecks = document.querySelectorAll('.item-check:not([disabled])'); // only grab active checkboxes
        const subtotalEl = document.getElementById('subtotal');
        const shippingEl = document.getElementById('shippingFee');
        const totalEl = document.getElementById('total');
        const itemCountEl = document.getElementById('itemCount');
        const shippingNote = document.getElementById('shippingNote');
        const checkoutBtn = document.getElementById('checkoutBtn');

        // main select all (ignores disabled)
        selectAllMain.addEventListener('change', (e) => {
            const isChecked = e.target.checked;
            shopSelects.forEach(cb => cb.checked = isChecked);
            document.querySelectorAll('.item-check:not([disabled])').forEach(cb => {
                cb.checked = isChecked;
            });
            updateSummary();
        });

        // group select all
        shopSelects.forEach(shopCb => {
            shopCb.addEventListener('change', (e) => {
                const groupKey = e.target.getAttribute('data-group-key');
                const isChecked = e.target.checked;
                document.querySelectorAll(`.item-check[data-group-key="${groupKey}"]:not([disabled])`).forEach(itemCb => {
                    itemCb.checked = isChecked;
                });
                updateMainSelectAllState();
                updateSummary();
            });
        });

        // individual items
        itemChecks.forEach(cb => {
            cb.addEventListener('change', () => {
                const groupKey = cb.getAttribute('data-group-key');
                const shopCb = document.querySelector(`.shop-select-all[data-group-key="${groupKey}"]`);
                const allInGroup = document.querySelectorAll(`.item-check[data-group-key="${groupKey}"]:not([disabled])`);
                const allInGroupChecked = document.querySelectorAll(`.item-check[data-group-key="${groupKey}"]:checked`);
                shopCb.checked = (allInGroup.length > 0 && allInGroup.length === allInGroupChecked.length);
                updateMainSelectAllState();
                updateSummary();
            });
        });

        function updateMainSelectAllState() {
            const allActive = document.querySelectorAll('.item-check:not([disabled])').length;
            const allChecked = document.querySelectorAll('.item-check:checked').length;
            selectAllMain.checked = (allActive > 0 && allActive === allChecked);
        }

        function updateSummary() {
            let subtotal = 0;
            let count = 0;
            let shippingTotal = 0;
            let activeGroups = new Set();

            document.querySelectorAll('.cart-item').forEach(item => {
                const chk = item.querySelector('.item-check');
                if (chk.disabled || !chk.checked) return;

                const price = parseFloat(item.querySelector('.price-val').innerText);
                const qty = parseInt(item.querySelector('.qty-input').value);
                const groupKey = chk.getAttribute('data-group-key');

                subtotal += (price * qty);
                count += qty;
                activeGroups.add(groupKey);
            });

            let expressCount = 0;
            let regularCount = 0;

            activeGroups.forEach(key => {
                const costInput = document.getElementById('cost-' + key);
                const cost = parseFloat(costInput.value);
                shippingTotal += cost;
                if (cost === 60) expressCount++;
                else regularCount++;
            });

            subtotalEl.innerText = subtotal.toFixed(2);
            shippingEl.innerText = shippingTotal.toFixed(2);
            totalEl.innerText = (subtotal + shippingTotal).toFixed(2);
            itemCountEl.innerText = count;

            let notes = [];
            if (expressCount > 0) notes.push(`${expressCount} Express (৳${expressCount * 60})`);
            if (regularCount > 0) notes.push(`${regularCount} Regular (৳${regularCount * 80})`);
            shippingNote.innerText = notes.length ? notes.join(' + ') : '';

            checkoutBtn.disabled = (count === 0);
            checkoutBtn.style.opacity = (count === 0) ? '0.5' : '1';
        }

        function updateQty(id, delta) {
            const btn = event.target;
            if (btn.disabled) return;
            const input = btn.parentElement.querySelector('input');
            let qty = parseInt(input.value) + delta;
            if (qty < 1) qty = 1;
            input.value = qty;
            updateSummary();
            fetch(`update_cart_qty.php?id=${id}&qty=${qty}`).then(res => res.json()).then(() => {
                if (typeof loadCartCount === 'function') loadCartCount();
            });
        }

        function deleteSelected() {
            const selected = [...document.querySelectorAll('.item-check:checked')].map(c => c.value);
            if (selected.length === 0) return alert('No items selected');
            if (!confirm('Delete selected items?')) return;
            fetch('delete_cart_item.php?ids=' + selected.join(',')).then(res => res.json()).then(d => {
                location.reload();
            });
        }

        function deleteItem(id) {
            if (!confirm('Remove this item?')) return;
            fetch('delete_cart_item.php?id=' + id).then(res => res.json()).then(d => {
                location.reload();
            });
        }

        updateSummary();
    </script>
    <?php include 'scroll-button.php'; ?>
</body>

</html>
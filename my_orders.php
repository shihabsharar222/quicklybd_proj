<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: userlogin.php");
    exit;
}

$userId = $_SESSION['user_id'];

// fetch orders & delivery_type
$sql = "
  SELECT o.*, p.product_name, p.images, pr.id AS review_id, s.shop_name
  FROM orders o
  LEFT JOIN sellers_post p ON o.product_id = p.id
  LEFT JOIN sellers s ON p.seller_id = s.id
  LEFT JOIN product_reviews pr ON o.id = pr.order_id
  WHERE o.user_id = $userId
  ORDER BY o.order_date DESC, o.id DESC
";

$result = $conn->query($sql);
$orderBatches = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $batchKey = !empty($row['order_code']) ? $row['order_code'] : $row['order_date'];

        if (!isset($orderBatches[$batchKey])) {
            $orderBatches[$batchKey] = [
                'timestamp' => $row['order_date'],
                'order_code' => $row['order_code'],
                'items' => [],
                'product_total' => 0,
                'shipping_groups' => [] 
            ];
        }

        $orderBatches[$batchKey]['items'][] = $row;
        $orderBatches[$batchKey]['product_total'] += $row['total_price'];

        // shop_name & delivery_type to identify unique shipments
        $shopName = $row['shop_name'] ?? 'Unknown';
        $type = $row['delivery_type'] ?? 'regular';
        $uniqueKey = $shopName . '_' . $type;

        $cost = ($type === 'express') ? 60 : 80;
        $orderBatches[$batchKey]['shipping_groups'][$uniqueKey] = $cost;
    }
}

// sort items within batches (express first)
foreach ($orderBatches as &$batch) {
    usort($batch['items'], function ($a, $b) {
        $aIsExpress = ($a['delivery_type'] === 'express');
        $bIsExpress = ($b['delivery_type'] === 'express');

        if ($aIsExpress && !$bIsExpress) return -1;
        if (!$aIsExpress && $bIsExpress) return 1;
        return 0;
    });
}
unset($batch);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>My Orders</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f2f3f7;
            margin-top: 85px;
            padding: 0;
            overflow-x: hidden;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 15px;
        }

        .container h2 {
            text-align: center;
            margin-bottom: 20px;
        }


        .order-batch {
            background: #fff;
            border-radius: 12px;
            margin-bottom: 30px;
            border: 1px solid #e1e1e1;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .batch-header {
            background: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
        }

        .order-item {
            display: flex;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.2s;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-item:hover {
            background: #fafafa;
        }

        .item-link-wrapper {
            display: flex;
            align-items: center;
            flex: 1;
            text-decoration: none;
            color: inherit;
        }

        .item-img {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            border: 1px solid #ddd;
            object-fit: cover;
            margin-right: 20px;
        }

        .item-details {
            flex: 1;
        }

        .type-badge {
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
            font-weight: 700;
            margin-left: 6px;
            vertical-align: middle;
        }

        .type-express {
            background: #e6fffa;
            color: #00b894;
            border: 1px solid #b2f2bb;
        }

        .type-regular {
            background: #f8f9fa;
            color: #888;
            border: 1px solid #ddd;
        }

        .status-badge {
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 10px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-delivered {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .btn-review {
            background-color: #fff;
            color: #e63946;
            border: 1px solid #e63946;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            margin-left: auto;
            transition: 0.2s;
        }

        .btn-review:hover {
            background: #e63946;
            color: white;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 25px;
            border-radius: 12px;
            width: 90%;
            max-width: 450px;
            text-align: center;
            position: relative;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .close {
            position: absolute;
            right: 20px;
            top: 15px;
            font-size: 24px;
            cursor: pointer;
            color: #aaa;
        }

        .close:hover {
            color: #333;
        }

        .star-rating {
            direction: rtl;
            display: inline-flex;
            font-size: 32px;
            gap: 5px;
            margin: 15px 0;
        }

        .star-rating input {
            display: none;
        }

        .star-rating label {
            color: #ddd;
            cursor: pointer;
            transition: color 0.2s;
        }

        .star-rating input:checked~label,
        .star-rating label:hover,
        .star-rating label:hover~label {
            color: #ffc107;
        }

        textarea {
            width: 100%;
            height: 100px;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ddd;
            font-family: inherit;
            margin-bottom: 15px;
            box-sizing: border-box;
        }

        .submit-btn {
            background: #222;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            width: 100%;
            font-size: 16px;
            cursor: pointer;
            font-weight: 500;
        }

        .submit-btn:hover {
            background: #000;
        }
    </style>
</head>

<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <h2>My Orders</h2>
        <?php if (empty($orderBatches)): ?>
            <div style="text-align:center; padding:40px; color:#777;">
                <i class="fas fa-box-open" style="font-size:40px; margin-bottom:10px;"></i>
                <p>No orders yet.</p>
            </div>
        <?php else: ?>
            <?php foreach ($orderBatches as $batch):
                $dateObj = new DateTime($batch['timestamp']);
                $shippingFee = array_sum($batch['shipping_groups']);
                $grandTotal = $batch['product_total'] + $shippingFee;
            ?>
                <div class="order-batch">
                    <div class="batch-header">
                        <div>
                            <span style="font-weight:600; color:#333;"><?= $dateObj->format('M d, Y') ?></span>
                            <span style="color:#777; margin-left:5px;"><?= $dateObj->format('h:i A') ?></span>
                            <span style="background:#eee; padding:2px 6px; border-radius:4px; font-size:12px; margin-left:10px;">#<?= $batch['order_code'] ?></span>
                        </div>
                        <div style="text-align:right;">
                            <strong>Total: ৳<?= number_format($grandTotal, 2) ?></strong>
                            <div style="font-size:11px; color:#888;">(Includes ৳<?= $shippingFee ?> shipping)</div>
                        </div>
                    </div>

                    <?php foreach ($batch['items'] as $item):
                        $imgs = json_decode($item['images'], true);
                        $img = isset($imgs[0]) ? htmlspecialchars($imgs[0]) : 'img/default.jpg';
                        $isExpress = ($item['delivery_type'] === 'express');
                    ?>
                        <div class="order-item">
                            <!-- wrapped in anchor tag -->
                            <a href="productpage.php?id=<?= $item['product_id'] ?>" class="item-link-wrapper">
                                <img src="<?= $img ?>" class="item-img">
                                <div class="item-details">
                                    <div style="font-weight:600; font-size:16px; margin-bottom:4px;">
                                        <?= htmlspecialchars($item['product_name']) ?>
                                        <?php if ($isExpress): ?>
                                            <span class="type-badge type-express">⚡ Express</span>
                                        <?php else: ?>
                                            <span class="type-badge type-regular">Regular</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size:13px; color:#555; margin-bottom:4px;">
                                        Shop: <?= htmlspecialchars($item['shop_name']) ?> | Qty: <?= $item['quantity'] ?>
                                    </div>
                                    <div style="font-weight:500; color:#2a9d8f;">৳<?= number_format($item['total_price'], 2) ?></div>
                                </div>
                            </a>

                            <div style="text-align:right; display:flex; flex-direction:column; align-items:flex-end; gap:8px; margin-left:20px;">
                                <span class="status-badge status-<?= strtolower($item['order_status']) ?>">
                                    <?= ucfirst($item['order_status']) ?>
                                </span>

                                <?php if (strtolower($item['order_status']) === 'delivered'): ?>
                                    <?php if (!$item['review_id']): ?>
                                        <button class="btn-review" onclick="openModal(<?= $item['id'] ?>, <?= $item['product_id'] ?>)">Write Review</button>
                                    <?php else: ?>
                                        <span style="font-size:12px; color:green;"><i class="fas fa-check"></i> Reviewed</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- review modal -->
    <div id="reviewModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3 style="margin-top:0;">Rate Product</h3>
            <form id="reviewForm">
                <input type="hidden" name="order_id" id="modalOrderId">
                <input type="hidden" name="product_id" id="modalProductId">
                <div class="star-rating">
                    <input type="radio" id="star5" name="rating" value="5" required /><label for="star5" title="5 stars">★</label>
                    <input type="radio" id="star4" name="rating" value="4" /><label for="star4" title="4 stars">★</label>
                    <input type="radio" id="star3" name="rating" value="3" /><label for="star3" title="3 stars">★</label>
                    <input type="radio" id="star2" name="rating" value="2" /><label for="star2" title="2 stars">★</label>
                    <input type="radio" id="star1" name="rating" value="1" /><label for="star1" title="1 star">★</label>
                </div>
                <textarea name="review_text" placeholder="Share your experience with this product..."></textarea>
                <button type="submit" class="submit-btn">Submit Review</button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('reviewModal');
        const reviewForm = document.getElementById('reviewForm');

        function openModal(oId, pId) {
            document.getElementById('modalOrderId').value = oId;
            document.getElementById('modalProductId').value = pId;
            reviewForm.reset();
            modal.style.display = "block";
        }

        function closeModal() {
            modal.style.display = "none";
        }
        window.onclick = function(e) {
            if (e.target == modal) closeModal();
        }
        reviewForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const fd = new FormData(this);
            const btn = this.querySelector('.submit-btn');
            btn.disabled = true;
            btn.innerText = "Submitting...";
            fetch('submit_review.php', {
                    method: 'POST',
                    body: fd
                })
                .then(r => r.json())
                .then(d => {
                    alert(d.message);
                    if (d.success) location.reload();
                })
                .catch(e => {
                    console.error(e);
                    btn.disabled = false;
                    btn.innerText = "Submit Review";
                });
        });
    </script>

    <?php include 'scroll-button.php'; ?>
</body>

</html>
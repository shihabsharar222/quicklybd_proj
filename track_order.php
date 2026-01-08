<?php
session_start();
require 'db.php';

date_default_timezone_set('Asia/Dhaka');

if (!isset($_SESSION['user_id'])) {
    header("Location: userlogin.php");
    exit;
}

$userId = $_SESSION['user_id'];

// lazy evaluation (auto refund/fail logic)
$conn->query("UPDATE orders SET express_status = 'failed_attempt' 
              WHERE delivery_type = 'express' 
              AND express_status NOT IN ('delivered', 'failed_attempt', 'refund_processing')
              AND order_date < (NOW() - INTERVAL 3 HOUR)");

$conn->query("UPDATE orders SET express_status = 'refund_processing' 
              WHERE delivery_type = 'express' 
              AND express_status = 'failed_attempt'
              AND order_date < (NOW() - INTERVAL 27 HOUR)");

// filter & sort logic
$filter = $_GET['filter'] ?? 'all';
$sort = $_GET['sort'] ?? 'newest';

// base query parts
$whereClauses = ["o.user_id = ?"];
$params = [$userId];
$types = "i";

// apply status filters (Unified for Regular & Express)
if ($filter !== 'all') {
    switch ($filter) {
        case 'pending':
            // Checks both express and regular pending statuses
            $whereClauses[] = "(o.express_status = 'pending' OR o.regular_status = 'pending')";
            break;
        case 'picked':
            $whereClauses[] = "(o.express_status = 'picked' OR o.regular_status = 'picked')";
            break;
        case 'out_for_delivery':
            $whereClauses[] = "(o.express_status = 'out_for_delivery' OR o.regular_status = 'out_for_delivery' OR o.express_status = 'arrived' OR o.regular_status = 'arrived')";
            break;
        case 'delivered':
            $whereClauses[] = "(o.express_status = 'delivered' OR o.regular_status = 'delivered' OR o.order_status = 'delivered')";
            break;
        case 'failed':
            $whereClauses[] = "(o.express_status = 'failed_attempt' OR o.order_status = 'failed')";
            break;
        case 'refund':
            $whereClauses[] = "o.express_status = 'refund_processing'";
            break;
    }
}

// apply sort
$orderDirection = ($sort === 'oldest') ? "ASC" : "DESC";

// build final sql
$whereSql = implode(" AND ", $whereClauses);
$sql = "SELECT o.*, sp.product_name, sp.images,
        TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(o.order_date, INTERVAL 3 HOUR)) as remaining_seconds
        FROM orders o
        JOIN sellers_post sp ON o.product_id = sp.id
        WHERE $whereSql
        ORDER BY o.order_date $orderDirection";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$allOrders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// grouping logic
$batches = [];

foreach ($allOrders as $order) {
    $batchKey = !empty($order['order_code']) ? $order['order_code'] : $order['order_date'];

    if (!isset($batches[$batchKey])) {
        $batches[$batchKey] = [
            'order_code' => $order['order_code'],
            'order_date' => $order['order_date'],
            'delivery_groups' => []
        ];
    }

    $type = $order['delivery_type'];

    if (!isset($batches[$batchKey]['delivery_groups'][$type])) {
        $batches[$batchKey]['delivery_groups'][$type] = [
            'type' => $type,
            'status_info' => $order,
            'items' => []
        ];
    }

    $batches[$batchKey]['delivery_groups'][$type]['items'][] = $order;
}

function resolveImage($arr)
{
    $j = json_decode($arr, true);
    return $j[0] ?? 'img/default.jpg';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Orders</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="animations.css?v=<?php echo time(); ?>">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin-top: 85px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        .filter-form {
            background: white;
            padding: 15px 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-group {
            flex: 1;
            min-width: 140px;
        }

        .filter-group label {
            font-size: 12px;
            font-weight: 600;
            color: #666;
            margin-bottom: 4px;
            display: block;
        }

        .filter-select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: 'Poppins';
            font-size: 14px;
            color: #333;
            outline: none;
            cursor: pointer;
        }

        .filter-select:focus {
            border-color: #2196F3;
        }

        .filter-btn {
            background: #2196F3;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            height: 42px;
            align-self: flex-end;
            transition: 0.2s;
        }

        .filter-btn:hover {
            background: #1976D2;
        }

        .batch-container {
            background: #fff;
            border-radius: 12px;
            margin-bottom: 30px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .batch-header {
            background: #eee;
            padding: 12px 25px;
            font-size: 14px;
            font-weight: 600;
            color: #444;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e0e0e0;
        }

        .delivery-group {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
        }

        .delivery-group:last-child {
            border-bottom: none;
        }

        .group-meta {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .group-title {
            font-size: 18px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .items-list {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .item-tile {
            width: 80px;
            text-align: center;
        }

        .item-tile img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .item-name {
            font-size: 11px;
            margin-top: 4px;
            color: #555;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .timer-box {
            font-size: 14px;
            color: #d32f2f;
            font-weight: bold;
            background: #fff0f0;
            padding: 4px 8px;
            border-radius: 6px;
            border: 1px solid #ffcccc;
            display: inline-block;
        }

        .otp-display {
            font-size: 14px;
            color: #fff;
            font-weight: bold;
            background: #2196F3;
            padding: 4px 8px;
            border-radius: 6px;
            display: inline-block;
            margin-right: 5px;
        }

        .status-text {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
            font-weight: 500;
        }

        .date-badge {
            font-size: 13px;
            color: #2e7d32;
            margin-bottom: 5px;
            display: block;
            font-weight: 600;
            background: #e8f5e9;
            padding: 4px 8px;
            border-radius: 4px;
            border: 1px solid #c8e6c9;
        }
    </style>
</head>

<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <h2>Track Your Orders</h2>

        <form class="filter-form" method="GET">
            <div class="filter-group">
                <label>Filter by Status</label>
                <select name="filter" class="filter-select">
                    <option value="all" <?= $filter == 'all' ? 'selected' : '' ?>>All Orders</option>
                    <option value="pending" <?= $filter == 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="picked" <?= $filter == 'picked' ? 'selected' : '' ?>>Picked / Packed</option>
                    <option value="out_for_delivery" <?= $filter == 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                    <option value="delivered" <?= $filter == 'delivered' ? 'selected' : '' ?>>Delivered</option>
                    <option value="failed" <?= $filter == 'failed' ? 'selected' : '' ?>>Failed / Cancelled</option>
                    <option value="refund" <?= $filter == 'refund' ? 'selected' : '' ?>>Refund Processing</option>
                </select>
            </div>

            <div class="filter-group">
                <label>Sort by Date</label>
                <select name="sort" class="filter-select">
                    <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="oldest" <?= $sort == 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                </select>
            </div>

            <button type="submit" class="filter-btn"><i class="fa-solid fa-filter"></i> Apply</button>
        </form>

        <?php if (empty($batches)): ?>
            <div style="text-align:center; padding: 50px; background:white; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.05);">
                <i class="fa-solid fa-box-open" style="font-size:40px; color:#ddd; margin-bottom:10px;"></i>
                <p style="color:#777; margin:0;">No orders found matching your criteria.</p>
            </div>
        <?php else: ?>
            <?php foreach ($batches as $batch): ?>
                <div class="batch-container">
                    <div class="batch-header">
                        <span>Order #<?= htmlspecialchars($batch['order_code']) ?></span>
                        <span style="color:#666; font-weight:500;">
                            <i class="fa-regular fa-calendar" style="margin-right:5px;"></i>
                            Placed: <?= date('M d, h:i A', strtotime($batch['order_date'])) ?>
                        </span>
                    </div>

                    <?php foreach ($batch['delivery_groups'] as $groupType => $group):
                        $info = $group['status_info'];
                        // Unified Status Logic: Use express_status for Express, regular_status for Regular
                        $status = ($groupType == 'express') ? $info['express_status'] : $info['regular_status'];
                        if(!$status) $status = 'pending'; // Fallback
                    ?>
                        <div class="delivery-group">

                            <div class="group-meta">
                                <div class="group-title">
                                    <?php if ($groupType == 'express'): ?>
                                        <i class="fa-solid fa-bolt" style="color:#ffb400;"></i> Express Shipment
                                    <?php else: ?>
                                        <i class="fa-solid fa-truck" style="color:#2196F3;"></i> Regular Shipment
                                    <?php endif; ?>
                                </div>

                                <div style="text-align:right;">
                                    <?php if ($status === 'delivered' && !empty($info['delivered_at'])): ?>
                                        <div class="date-badge">
                                            <i class="fa-solid fa-check-circle"></i>
                                            Delivered: <?= date('M d, h:i A', strtotime($info['delivered_at'])) ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- OTP Display logic: Show for BOTH types if active (not delivered/failed) -->
                                    <?php if ($status != 'delivered' && $status != 'refund_processing' && $status != 'failed_attempt' && !empty($info['delivery_otp'])): ?>
                                        <div class="otp-display">OTP: <?= $info['delivery_otp'] ?></div>
                                    <?php endif; ?>

                                    <?php if ($groupType == 'express' && $status != 'delivered'):
                                        $remaining = intval($info['remaining_seconds']);
                                        if ($status == 'failed_attempt'): ?>
                                            <div style="color:red; font-weight:bold; font-size:12px;">Delivery Missed</div>
                                        <?php elseif ($status == 'refund_processing'): ?>
                                            <div style="color:orange; font-weight:bold; font-size:12px;">Refund Processing</div>
                                        <?php else: ?>
                                            <div class="timer-box" data-time="<?= $remaining ?>">Calculating...</div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($groupType == 'express'): ?>
                                <div class="animation-stage express-stage state-<?= $status ?>"></div>
                                <div class="status-text">Status: <?= strtoupper(str_replace('_', ' ', $status)) ?></div>
                            <?php else: ?>
                                <!-- Changed class to turtle-stage to handle dynamic states in CSS -->
                                <div class="animation-stage turtle-stage state-<?= $status ?>"></div>
                                <div class="status-text">Status: <?= strtoupper(str_replace('_', ' ', $status)) ?> (Standard Delivery)</div>
                            <?php endif; ?>

                            <div class="items-list">
                                <?php foreach ($group['items'] as $item): ?>
                                    <div class="item-tile">
                                        <img src="<?= htmlspecialchars(resolveImage($item['images'])) ?>" title="<?= htmlspecialchars($item['product_name']) ?>">
                                        <div class="item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="animations.js?v=<?php echo time(); ?>"></script>
    <script>
        document.querySelectorAll('.timer-box').forEach(el => {
            let timeLeft = parseInt(el.getAttribute('data-time'));
            const updateTimer = () => {
                if (timeLeft <= 0) {
                    el.innerHTML = "Time Expired";
                    el.style.color = "grey";
                    el.style.background = "#eee";
                    el.style.borderColor = "#ddd";
                    return;
                }
                const h = Math.floor(timeLeft / 3600);
                const m = Math.floor((timeLeft % 3600) / 60);
                const s = timeLeft % 60;
                el.innerHTML = `<i class="fa-solid fa-stopwatch"></i> ${h}h ${m}m ${s}s`;
                timeLeft--;
            };
            updateTimer();
            setInterval(updateTimer, 1000);
        });
    </script>
    <?php include 'footer.php'; ?>
</body>

</html>
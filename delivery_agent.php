<?php
session_start();
require 'db.php'; 

date_default_timezone_set('Asia/Dhaka');

if (!isset($_SESSION['agent_id']) || !isset($_SESSION['agent_name'])) {
    session_destroy();
    header("Location: delivery_agent_login.php");
    exit;
}

$agentId = $_SESSION['agent_id'];
$agentName = $_SESSION['agent_name'];

// handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idString = $_POST['order_ids'] ?? '';
    $action = $_POST['action'];

    $idsArray = array_filter(array_map('intval', explode(',', $idString)));

    if (!empty($idsArray)) {
        $safeIds = implode(',', $idsArray);
        
        // fetch delivery types for these ids to separate express/regular updates
        $typeQuery = $conn->query("SELECT id, delivery_type FROM orders WHERE id IN ($safeIds)");
        
        $expressIds = [];
        $regularIds = [];
        
        while($row = $typeQuery->fetch_assoc()){
            if($row['delivery_type'] === 'express'){
                $expressIds[] = $row['id'];
            } else {
                $regularIds[] = $row['id'];
            }
        }

        $success = false;
        $message = "";
        $msgType = "error";

        // action: verify otp (includes late check)
        if ($action === 'verify_otp') {
            $inputOtp = trim($_POST['otp']);
            
            // fetch order date to calculate if late
            $chk = $conn->query("SELECT id, order_date, delivery_type FROM orders WHERE id IN ($safeIds) AND delivery_agent_id = $agentId AND delivery_otp = '$inputOtp' LIMIT 1");

            if ($chk->num_rows > 0) {
                $row = $chk->fetch_assoc();
                
                // check for late delivery (3 hour logic)
                $isLate = false;
                if ($row['delivery_type'] === 'express') {
                    $orderTime = strtotime($row['order_date']);
                    $deadline = $orderTime + (3 * 60 * 60); 
                    if (time() > $deadline) {
                        $isLate = true;
                    }
                }

                // set status string
                $finalStatus = $isLate ? 'delivered_late' : 'delivered';

                // update database
                if(!empty($expressIds)) {
                    $eIds = implode(',', $expressIds);
                    $conn->query("UPDATE orders SET express_status = '$finalStatus', order_status='$finalStatus', delivered_at = NOW() WHERE id IN ($eIds)");
                }

                if(!empty($regularIds)) {
                    $rIds = implode(',', $regularIds);
                    $conn->query("UPDATE orders SET regular_status = 'delivered', order_status='delivered', delivered_at = NOW() WHERE id IN ($rIds)");
                }

                $success = true;
                if($isLate) {
                    $message = "⚠️ Delivered, but marked as LATE (Time limit exceeded).";
                    $msgType = "warning"; 
                } else {
                    $message = "✅ OTP Matched! Package Delivered.";
                    $msgType = "success";
                }

            } else {
                $message = "❌ Invalid OTP.";
            }
        } 
        // action: report failed delivery
        elseif ($action === 'report_failed') {
            $reason = $conn->real_escape_string($_POST['reason'] ?? 'No reason provided');
            
            if(!empty($expressIds)) {
                $eIds = implode(',', $expressIds);
                $conn->query("UPDATE orders SET express_status = 'failed_attempt', failure_reason = '$reason' WHERE id IN ($eIds)");
            }
            
            if(!empty($regularIds)) {
                $rIds = implode(',', $regularIds);
                $conn->query("UPDATE orders SET regular_status = 'failed_attempt', failure_reason = '$reason' WHERE id IN ($rIds)");
            }

            $success = true;
            $message = "❌ Delivery marked as failed.";
            $msgType = "error";
        }
        // action: regular status updates
        else {
            $updates = [
                'picked' => [
                    'express' => "UPDATE orders SET express_status = 'picked', picked_at = NOW() WHERE id IN (IDS)",
                    'regular' => "UPDATE orders SET regular_status = 'picked', picked_at = NOW() WHERE id IN (IDS)"
                ],
                'out' => [
                    'express' => "UPDATE orders SET express_status = 'out_for_delivery', out_at = NOW() WHERE id IN (IDS)",
                    'regular' => "UPDATE orders SET regular_status = 'out_for_delivery', out_at = NOW() WHERE id IN (IDS)"
                ],
                'arrived' => [
                    'express' => "UPDATE orders SET express_status = 'arrived', arrived_at = NOW() WHERE id IN (IDS)",
                    'regular' => "UPDATE orders SET regular_status = 'arrived', arrived_at = NOW() WHERE id IN (IDS)"
                ]
            ];

            if (isset($updates[$action])) {
                if(!empty($expressIds)) {
                    $sql = str_replace('IDS', implode(',', $expressIds), $updates[$action]['express']);
                    $conn->query($sql);
                }
                if(!empty($regularIds)) {
                    $sql = str_replace('IDS', implode(',', $regularIds), $updates[$action]['regular']);
                    $conn->query($sql);
                }
                $success = true;
                $message = "Shipment status updated.";
                $msgType = "success";
            }
        }

        if ($message) {
            $_SESSION['flash_msg'] = $message;
            $_SESSION['flash_type'] = $msgType;
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// fetch & group orders
$sql = "SELECT o.*, sp.product_name, sp.images, u.address as user_address, u.fullname as user_name, u.contact as user_phone,
        TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(o.order_date, INTERVAL 3 HOUR)) as remaining_seconds
        FROM orders o
        JOIN sellers_post sp ON o.product_id = sp.id
        JOIN users u ON o.user_id = u.id
        WHERE o.delivery_agent_id = ?
        ORDER BY o.order_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $agentId);
$stmt->execute();
$allRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// grouping logic
$groups = [];
foreach ($allRows as $row) {
    $key = $row['order_code'] . '_' . $row['delivery_type'];

    if (!isset($groups[$key])) {
        $groups[$key] = [
            'ids' => [],
            'info' => $row,
            'items' => [],
            'is_complete' => true,
            'is_failed' => false 
        ];
    }

    $groups[$key]['ids'][] = $row['id'];
    $groups[$key]['items'][] = $row;

    $currentStatus = ($row['delivery_type'] === 'express') ? $row['express_status'] : $row['regular_status'];

    // check complete
    if ($currentStatus !== 'delivered' && $currentStatus !== 'delivered_late' && $currentStatus !== 'refund_processing' && $currentStatus !== 'failed_attempt') {
        $groups[$key]['is_complete'] = false;
    }
    
    // check failed
    if ($currentStatus === 'failed_attempt') {
        $groups[$key]['is_failed'] = true;
    }
}

$activeShipments = [];
$historyShipments = [];

foreach ($groups as $g) {
    if ($g['is_complete'] || $g['is_failed']) {
        $historyShipments[] = $g;
    } else {
        $activeShipments[] = $g;
    }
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
    <title>Agent Dashboard</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="delivery_agent.css?v=<?php echo time(); ?>">
</head>

<body>
    <div class="header">
        <div>
            <h2 style="font-weight:700;">Dashboard</h2>
            <span style="font-size:13px; color:#777;">Hi, <?= htmlspecialchars($agentName) ?></span>
        </div>
        <a href="delivery_agent_logout.php" class="logout-btn">
            <i class="fa-solid fa-power-off"></i> Logout
        </a>
    </div>

    <?php if (isset($_SESSION['flash_msg'])): ?>
        <?php 
            $bg = '#d4edda'; $col = '#155724'; $icon = 'fa-circle-check';
            if($_SESSION['flash_type'] == 'error') { $bg = '#f8d7da'; $col = '#721c24'; $icon = 'fa-circle-exclamation'; }
            if($_SESSION['flash_type'] == 'warning') { $bg = '#fff3cd'; $col = '#856404'; $icon = 'fa-triangle-exclamation'; }
        ?>
        <div style="background:<?=$bg?>; color:<?=$col?>; padding:15px; border-radius:12px; margin-bottom:25px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
            <i class="fa-solid <?=$icon?>"></i> <?= htmlspecialchars($_SESSION['flash_msg']) ?>
        </div>
        <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <div class="tabs">
        <button class="tab-btn active" onclick="showTab('active')">Active</button>
        <button class="tab-btn" onclick="showTab('history')">History</button>
    </div>

    <div id="tab-active" class="tab-content active">
        <?php if (empty($activeShipments)): ?>
            <div style="text-align:center; padding:60px 20px; color:#aaa;">
                <i class="fa-solid fa-box-open" style="font-size:40px; margin-bottom:15px; opacity:0.5;"></i>
                <p>No tasks currently assigned.</p>
            </div>
        <?php else: ?>
            <?php foreach ($activeShipments as $shipment):
                $info = $shipment['info'];
                $idsString = implode(',', $shipment['ids']);
                $isExpress = ($info['delivery_type'] === 'express');
                $status = $isExpress ? $info['express_status'] : $info['regular_status'];
            ?>
                <div class="card <?= $isExpress ? 'status-express' : 'status-regular' ?>">
                    <div class="card-body">
                        <div class="shipment-header">
                            <div>
                                <div style="display:flex; align-items:center; gap:10px; margin-bottom:5px;">
                                    <h3 style="margin:0; font-size:18px;">#<?= htmlspecialchars($info['order_code']) ?></h3>
                                    <span class="badge <?= $isExpress ? 'express' : 'regular' ?>">
                                        <?= $isExpress ? '<i class="fa-solid fa-bolt"></i> Express' : '<i class="fa-solid fa-truck"></i> Regular' ?>
                                    </span>
                                </div>
                                <?php if ($isExpress && !in_array($status, ['delivered','delivered_late','failed_attempt'])):
                                    $rem = intval($info['remaining_seconds']);
                                    if ($rem > 0): ?>
                                        <div class="timer-box" data-time="<?= $rem ?>">
                                            <i class="fa-solid fa-stopwatch fa-spin" style="--fa-animation-duration: 3s;"></i> Calculating...
                                        </div>
                                    <?php else: ?>
                                        <div style="color:#e03131; font-weight:bold; font-size:12px; margin-top:5px;">
                                            <i class="fa-solid fa-circle-exclamation"></i> Late Delivery
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-weight:700; font-size:12px; color:#aaa; letter-spacing:1px; margin-bottom:2px;">STATUS</div>
                                <div style="font-weight:600; color:var(--dark);"><?= strtoupper(str_replace('_', ' ', $status)) ?></div>
                            </div>
                        </div>

                        <div class="customer-info">
                            <div style="margin-bottom:8px;">
                                <i class="fa-regular fa-user" style="color:#aaa; width:20px;"></i>
                                <strong><?= htmlspecialchars($info['user_name']) ?></strong>
                            </div>
                            <div style="margin-bottom:8px;">
                                <i class="fa-solid fa-phone" style="color:#aaa; width:20px;"></i>
                                <a href="tel:<?= htmlspecialchars($info['user_phone']) ?>" style="text-decoration:none; color:var(--primary); font-weight:600;"><?= htmlspecialchars($info['user_phone']) ?></a>
                            </div>
                            <div>
                                <i class="fa-solid fa-location-dot" style="color:#aaa; width:20px;"></i>
                                <?= htmlspecialchars($info['user_address']) ?>
                            </div>
                        </div>

                        <div class="shipment-items">
                            <?php foreach ($shipment['items'] as $item): ?>
                                <div class="mini-item">
                                    <img src="<?= htmlspecialchars(resolveImage($item['images'])) ?>">
                                    <p><?= htmlspecialchars($item['product_name']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <form method="POST" class="control-panel">
                        <input type="hidden" name="order_ids" value="<?= $idsString ?>">

                        <?php if ($status == 'handed_over' || $status == 'pending'): ?>
                             <button type="submit" name="action" value="picked" class="btn btn-pickup">
                                <i class="fa-solid fa-box-archive"></i> Confirm Pickup
                            </button>

                        <?php elseif ($status == 'picked'): ?>
                            <button type="submit" name="action" value="out" class="btn btn-start">
                                <i class="fa-solid fa-motorcycle"></i> Start Delivery Route
                            </button>

                        <?php elseif ($status == 'out_for_delivery'): ?>
                            <button type="submit" name="action" value="arrived" class="btn btn-arrive">
                                <i class="fa-solid fa-location-dot"></i> Arrived at Location
                            </button>

                        <?php elseif ($status == 'arrived'): ?>
                            <div>
                                <label style="font-size:12px; font-weight:600; color:#777; margin-bottom:5px; display:block;">ENTER OTP FROM CUSTOMER</label>
                                <input type="text" name="otp" class="otp-input" placeholder="• • • •" maxlength="6" inputmode="numeric" autocomplete="off">
                            </div>
                            <button type="submit" name="action" value="verify_otp" class="btn btn-verify" style="margin-top:10px;">
                                <i class="fa-solid fa-check-double"></i> Verify & Deliver
                            </button>
                            
                            <details style="margin-top:15px; border-top:1px solid #eee; padding-top:10px;">
                                <summary style="font-size:12px; color:#e03131; cursor:pointer; font-weight:600;">Could not deliver?</summary>
                                <div style="margin-top:10px;">
                                    <input type="text" name="reason" placeholder="Reason (e.g. Customer not home)" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:6px; margin-bottom:5px; font-size:12px; box-sizing:border-box;">
                                    <button type="submit" name="action" value="report_failed" style="background:#e03131; color:white; border:none; padding:8px; border-radius:6px; width:100%; font-size:12px; font-weight:600; cursor:pointer;">
                                        Confirm Failed Attempt
                                    </button>
                                </div>
                            </details>

                        <?php endif; ?>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div id="tab-history" class="tab-content">
        <?php if (empty($historyShipments)): ?>
            <div style="text-align:center; padding:40px; color:#888;">No history yet.</div>
        <?php else: ?>
            <?php foreach ($historyShipments as $shipment):
                $info = $shipment['info'];
                $isExpress = ($info['delivery_type'] === 'express');
                $histStatus = $isExpress ? $info['express_status'] : $info['regular_status'];
                
                // Visual Logic
                $borderColor = '#0ca678'; // green (success)
                $badgeIcon = '<i class="fa-solid fa-check"></i>';
                $badgeText = 'Delivered';
                $badgeColor = 'color:#0ca678; background:#e6fcf5;';
                $amountColor = '#2b2d42';

                if($histStatus === 'delivered_late') {
                    $borderColor = '#f59f00'; // orange
                    $badgeIcon = '<i class="fa-solid fa-clock"></i>';
                    $badgeText = 'Late';
                    $badgeColor = 'color:#f59f00; background:#fff9db;';
                } elseif($histStatus === 'failed_attempt') {
                    $borderColor = '#e03131'; // red
                    $badgeIcon = '<i class="fa-solid fa-xmark"></i>';
                    $badgeText = 'Failed';
                    $badgeColor = 'color:#e03131; background:#ffe3e3;';
                    $amountColor = '#aaa'; // grey out money if failed
                }
            ?>
                <div class="card" style="border-left:5px solid <?= $borderColor ?>;">
                    <div class="card-body">
                        <div class="shipment-header" style="margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f3f5;">
                            <div>
                                <h3 style="margin:0; font-size:16px;">#<?= htmlspecialchars($info['order_code']) ?></h3>
                                <div style="font-size:11px; color:#aaa; margin-top:2px;">
                                    <?= date('d M, h:i A', strtotime($info['delivered_at'] ?? $info['order_date'])) ?>
                                </div>
                            </div>
                            <div style="text-align:right;">
                                <span class="badge" style="<?= $badgeColor ?>"><?= $badgeIcon ?> <?= $badgeText ?></span>
                            </div>
                        </div>

                        <div style="font-size:13px; color:#555; margin-bottom:12px;">
                            <div style="margin-bottom:5px;">
                                <i class="fa-solid fa-location-dot" style="width:20px; color:#aaa;"></i> 
                                <?= htmlspecialchars($info['user_address']) ?>
                            </div>
                            <div>
                                <i class="fa-regular fa-user" style="width:20px; color:#aaa;"></i> 
                                <?= htmlspecialchars($info['user_name']) ?>
                            </div>
                        </div>

                        <?php if($histStatus === 'failed_attempt' && !empty($info['failure_reason'])): ?>
                            <div style="background:#fff5f5; color:#e03131; padding:8px; border-radius:6px; font-size:12px; margin-bottom:10px;">
                                <strong>Reason:</strong> <?= htmlspecialchars($info['failure_reason']) ?>
                            </div>
                        <?php endif; ?>

                        <div style="display:flex; justify-content:space-between; align-items:center; background:#f8f9fa; padding:10px; border-radius:8px;">
                            <div style="font-size:12px; color:#666;">
                                <i class="fa-solid fa-box-open"></i> 
                                <?= count($shipment['items']) ?> Item(s)
                            </div>
                            
                            <div style="text-align:right;">
                                <div style="font-size:10px; color:#aaa; text-transform:uppercase; font-weight:700;">Cash Collected</div>
                                <div style="font-size:16px; font-weight:700; color:<?= $amountColor ?>;">
                                    <?php if($histStatus === 'failed_attempt'): ?>
                                        <span style="text-decoration:line-through;">৳<?= number_format($info['total_price'], 2) ?></span>
                                    <?php else: ?>
                                        ৳<?= number_format($info['total_price'], 2) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
            document.getElementById('tab-' + tabName).classList.add('active');

            const btns = document.querySelectorAll('.tab-btn');
            if (tabName === 'active') btns[0].classList.add('active');
            else btns[1].classList.add('active');
        }

        document.querySelectorAll('.timer-box').forEach(el => {
            let timeLeft = parseInt(el.getAttribute('data-time'));

            const updateTimer = () => {
                if (timeLeft <= 0) {
                    el.innerHTML = "<i class='fa-solid fa-triangle-exclamation'></i> Expired";
                    el.style.background = "#ffe3e3";
                    el.style.color = "#c92a2a";
                    return;
                }

                const h = Math.floor(timeLeft / 3600);
                const m = Math.floor((timeLeft % 3600) / 60);
                const s = timeLeft % 60;
                const pad = (n) => n < 10 ? '0' + n : n;

                el.innerHTML = `<i class="fa-solid fa-stopwatch"></i> ${h}:${pad(m)}:${pad(s)}`;
                timeLeft--;
            };

            updateTimer();
            setInterval(updateTimer, 1000);
        });
    </script>
</body>
</html>
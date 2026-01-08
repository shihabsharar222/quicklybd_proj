<?php
$ids = $_GET['ids'] ?? '';
if (empty($ids)) {
    echo "No orders selected";
    exit;
}

$idArray = array_map('intval', explode(',', $ids));
$idList = implode(',', $idArray);

// query orders
$sql = "SELECT o.*, u.fullname AS user_name, u.contact AS user_contact, o.delivery_address, 
                p.product_name, p.images, s.shop_name 
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        LEFT JOIN sellers_post p ON o.product_id = p.id
        LEFT JOIN sellers s ON p.seller_id = s.id
        WHERE o.id IN ($idList)
        ORDER BY o.user_id ASC, o.id DESC";

$result = $conn->query($sql);

// group by user id to create packages
$packages = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $uid = $row['user_id'];
        if (!isset($packages[$uid])) {
            $packages[$uid] = [
                'user' => [
                    'name' => $row['user_name'],
                    'contact' => $row['user_contact'],
                    'address' => $row['delivery_address']
                ],
                'orders' => [],
                'shipping_calc' => []
            ];
        }
        $packages[$uid]['orders'][] = $row;

        // delivery fee logic 
        $shopName = $row['shop_name'] ?? 'Unknown';
        $type = $row['delivery_type'] ?? 'regular';
        $uniqueKey = $shopName . '_' . $type;

        $cost = ($type === 'express') ? 60 : 80;

        $packages[$uid]['shipping_calc'][$uniqueKey] = $cost;
    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Delivery Memo - QuicklyBD</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #eee;
            padding: 20px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .print-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .memo-card {
            background: #fff;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid #ccc;
            page-break-inside: avoid;
            position: relative;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .brand {
            font-size: 24px;
            font-weight: 900;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .meta-table {
            width: 100%;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .meta-table td {
            padding: 4px 0;
            vertical-align: top;
        }

        .label {
            font-weight: bold;
            color: #555;
            width: 120px;
        }

        .item-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .item-table th,
        .item-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-size: 13px;
        }

        .item-table th {
            background: #f9f9f9;
            font-weight: 600;
        }

        .totals {
            margin-top: 20px;
            text-align: right;
        }

        .total-row {
            display: flex;
            justify-content: flex-end;
            gap: 30px;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .grand-total {
            font-size: 18px;
            font-weight: bold;
            border-top: 2px solid #333;
            padding-top: 10px;
            margin-top: 10px;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .memo-card {
                border: none;
                border-bottom: 1px dashed #000;
                margin-bottom: 40px;
                box-shadow: none;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="print-container">
        <div class="no-print" style="text-align:center; margin-bottom:20px; position:sticky; top:0; background:#eee; padding:10px; z-index:100;">
            <button onclick="window.print()" style="padding:10px 20px; font-size:16px; cursor:pointer; background:#007bff; color:white; border:none; border-radius:5px;">Print Memos</button>
            <button onclick="window.close()" style="padding:10px 20px; font-size:16px; cursor:pointer; background:#6c757d; color:white; border:none; border-radius:5px;">Close</button>
        </div>

        <?php foreach ($packages as $pkg):
            $productTotal = 0;
            foreach ($pkg['orders'] as $o) $productTotal += $o['total_price'];
            $shippingFee = array_sum($pkg['shipping_calc']);
            $grandTotal = $productTotal + $shippingFee;
        ?>
            <div class="memo-card">
                <div class="header">
                    <div class="brand">QUICKLY BD</div>
                    <div style="font-size:14px; margin-top:5px; color:#555;">Delivery Invoice / Memo</div>
                </div>

                <table class="meta-table">
                    <tr>
                        <td class="label">Customer:</td>
                        <td><b><?= htmlspecialchars($pkg['user']['name']) ?></b></td>
                        <td class="label">Date:</td>
                        <td><?= date('d M Y') ?></td>
                    </tr>
                    <tr>
                        <td class="label">Contact:</td>
                        <td><?= htmlspecialchars($pkg['user']['contact']) ?></td>
                        <td class="label">Time:</td>
                        <td><?= date('h:i A') ?></td>
                    </tr>
                    <tr>
                        <td class="label">Address:</td>
                        <td colspan="3"><?= nl2br(htmlspecialchars($pkg['user']['address'])) ?></td>
                    </tr>
                </table>

                <table class="item-table">
                    <thead>
                        <tr>
                            <th style="width:60px;">Ord ID</th>
                            <th>Product Details</th>
                            <th>Shop</th>
                            <th>Type</th>
                            <th style="text-align:right">Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pkg['orders'] as $item):
                            $isExpress = ($item['delivery_type'] === 'express');
                        ?>
                            <tr>
                                <td>#<?= $item['id'] ?></td>
                                <td>
                                    <b><?= htmlspecialchars($item['product_name']) ?></b><br>
                                    <span style="color:#666">Qty: <?= $item['quantity'] ?> | Color: <?= htmlspecialchars($item['color']) ?> | Size: <?= htmlspecialchars($item['size']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($item['shop_name']) ?></td>
                                <td><?= $isExpress ? '<b style="color:#d63384">Express</b>' : 'Regular' ?></td>
                                <td style="text-align:right">৳<?= number_format($item['total_price'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="totals">
                    <div class="total-row">
                        <span>Product Subtotal:</span>
                        <span>৳<?= number_format($productTotal, 2) ?></span>
                    </div>
                    <div class="total-row">
                        <span>Delivery Fee:</span>
                        <span>৳<?= number_format($shippingFee, 2) ?></span>
                    </div>
                    <div class="total-row grand-total">
                        <span>Total to Collect:</span>
                        <span>৳<?= number_format($grandTotal, 2) ?></span>
                    </div>
                </div>

                <div style="margin-top:30px; text-align:center; font-size:12px; color:#777; border-top:1px solid #eee; padding-top:10px;">
                    Thank you for choosing Quickly BD! <br> For support contact: support@quicklybd.com
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</body>

</html>
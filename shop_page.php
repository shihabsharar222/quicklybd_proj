<?php
session_start();
require 'db.php';
$sellerId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$sellerId) {
    header("Location: index.php");
    exit;
}

// fetch seller info
$stmt = $conn->prepare("SELECT id, fullname, shop_name, email, created_at FROM sellers WHERE id = ?");
$stmt->bind_param("i", $sellerId);
$stmt->execute();
$seller = $stmt->get_result()->fetch_assoc();

if (!$seller) {
    echo "Shop not found.";
    exit;
}

// fetch sellers posts
$sql = "
    SELECT * FROM sellers_post 
    WHERE seller_id = ? 
    AND approval_status = 'approved' 
    AND is_deleted = 0 
    AND delete_requested = 0 
    ORDER BY id DESC
";
$pStmt = $conn->prepare($sql);
$pStmt->bind_param("i", $sellerId);
$pStmt->execute();
$result = $pStmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);

// helper for image resolution
function resolveImage($jsonImages)
{
    $imgs = json_decode($jsonImages, true);
    $img = isset($imgs[0]) ? htmlspecialchars($imgs[0]) : 'img/default.jpg';
    if (file_exists($img) || file_exists('uploads/' . $img)) return $img;
    return 'img/default.jpg';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($seller['shop_name']) ?> - Shop</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f6f8;
            margin-top: 85px;
            padding: 0;
            max-width: 1280px;
            margin-left: auto;
            margin-right: auto;
        }

        .shop-header {
            background: #fff;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 0;
        }

        .shop-cover {
            height: 200px;
            background: linear-gradient(120deg, #a1c4fd 0%, #c2e9fb 100%);
            width: 100%;
            position: relative;
        }

        .shop-info-bar {
            max-width: 1280px;
            margin: 0 auto;
            padding: 15px 20px;
            display: flex;
            align-items: flex-end;
            position: relative;
            top: -40px;
            margin-bottom: -20px;
        }

        .shop-avatar {
            width: 120px;
            height: 120px;
            background: #fff;
            border-radius: 50%;
            border: 4px solid #fff;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            color: #555;
            margin-right: 20px;
        }

        .shop-details h1 {
            margin: 0;
            font-size: 26px;
            color: #222;
            text-shadow: 2px 2px 4px #fff;
        }

        .shop-details p {
            margin: 5px 0 0;
            color: #555;
            font-size: 14px;
            font-weight: 500;
        }

        .shop-stats {
            margin-left: auto;
            display: flex;
            gap: 30px;
            padding-bottom: 15px;
        }

        .stat-box {
            text-align: center;
        }

        .stat-num {
            font-size: 20px;
            font-weight: 700;
            color: #333;
        }

        .stat-label {
            font-size: 13px;
            color: #777;
        }

        .container {
            max-width: 1620px;
            margin: 20px auto;
            padding: 0 20px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 20px;
        }

        .product-card {
            background: #fff;
            border: 1px solid #eee;
            border-radius: 10px;
            padding: 10px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .product-card img {
            width: 100%;
            height: 200px;
            object-fit: contain;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        .p-title {
            font-size: 15px;
            font-weight: 500;
            color: #333;
            height: 42px;
            overflow: hidden;
            margin-bottom: 6px;
        }

        .p-price {
            color: #e63946;
            font-weight: 700;
            font-size: 16px;
        }

        .p-old {
            text-decoration: line-through;
            color: #999;
            font-size: 13px;
            margin-left: 5px;
        }

        @media(max-width: 768px) {
            .shop-info-bar {
                flex-direction: column;
                align-items: center;
                text-align: center;
                top: -60px;
                margin-bottom: -40px;
            }

            .shop-avatar {
                margin: 0 0 10px 0;
            }

            .shop-stats {
                margin: 15px 0 0;
                gap: 20px;
            }

            .product-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
        }
    </style>
</head>

<body>
    <?php include 'navbar.php'; ?>

    <div class="shop-header">
        <div class="shop-cover"></div>
        <div class="shop-info-bar">
            <div class="shop-avatar">
                <i class="fas fa-store"></i> <!-- placeholder icon -->
            </div>
            <div class="shop-details">
                <h1><?= htmlspecialchars($seller['shop_name']) ?></h1>
                <p><i class="fas fa-user-tie"></i> Owner: <?= htmlspecialchars($seller['fullname']) ?></p>
                <p><i class="fas fa-calendar-alt"></i> Joined: <?= date('M Y', strtotime($seller['created_at'])) ?></p>
            </div>
            <div class="shop-stats">
                <div class="stat-box">
                    <div class="stat-num"><?= count($products) ?></div>
                    <div class="stat-label">Products</div>
                </div>
                <!-- future: add rating/sold count per shop -->
            </div>
        </div>
    </div>

    <div class="container">
        <div class="section-title">All Products from <?= htmlspecialchars($seller['shop_name']) ?></div>

        <?php if (empty($products)): ?>
            <p style="text-align:center; padding: 40px; color:#777;">This shop has no products yet.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $p):
                    $img = resolveImage($p['images']);
                    $price = floatval($p['product_price']);
                    $disc = intval($p['discount_percent']);
                    $final = $disc > 0 ? $price * (1 - $disc / 100) : $price;
                ?>
                    <div class="product-card">
                        <a href="productpage.php?id=<?= $p['id'] ?>" style="text-decoration:none; color:inherit;">
                            <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($p['product_name']) ?>">
                            <div class="p-title"><?= htmlspecialchars($p['product_name']) ?></div>
                            <div class="p-price">
                                ৳<?= number_format($final, 2) ?>
                                <?php if ($disc > 0): ?>
                                    <span class="p-old">৳<?= number_format($price, 2) ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>
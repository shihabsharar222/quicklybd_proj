<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: userlogin.php");
    exit;
}

$userId = $_SESSION['user_id'];

// fetch wishlist items
$sql = "SELECT w.id as wishlist_id, w.product_id, p.* FROM wishlist w 
        JOIN sellers_post p ON w.product_id = p.id 
        WHERE w.user_id = ? 
        ORDER BY w.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $userId);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

function resolveImage($arr, $index = 0)
{
    $default = 'img/default.jpg';
    $images = json_decode($arr, true) ?? [];
    if (!is_array($images) || !isset($images[$index])) return $default;
    $p = $images[$index];
    if (file_exists($p)) return $p;
    if (file_exists(__DIR__ . '/uploads/' . $p)) return 'uploads/' . $p;
    return $default;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #fafafa;
            margin-top: 85px;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        h2 {
            font-weight: 600;
            margin-bottom: 25px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
        }

        .product-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s, box-shadow 0.2s;
            overflow: hidden;
            position: relative;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .img-wrap {
            width: 100%;
            height: 200px;
            background: #f9f9f9;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .info {
            padding: 15px;
        }

        .name {
            font-size: 15px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            line-height: 1.4;
            height: 42px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .price {
            color: #e63946;
            font-weight: 700;
            font-size: 16px;
        }

        .old-price {
            font-size: 13px;
            color: #999;
            text-decoration: line-through;
            margin-left: 6px;
        }

        .remove-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 30px;
            height: 30px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ff4d4d;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            z-index: 10;
            transition: 0.2s;
        }

        .remove-btn:hover {
            background: #ff4d4d;
            color: #fff;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #777;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #ddd;
        }

        .btn-shop {
            background: #333;
            color: #fff;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
            margin-top: 15px;
            display: inline-block;
        }
    </style>
</head>

<body>

    <?php include 'navbar.php'; ?>

    <div class="container">
        <h2><i class="fa-solid fa-heart" style="color: #e63946;"></i> My Wishlist</h2>

        <?php if (empty($items)): ?>
            <div class="empty-state">
                <i class="fa-regular fa-heart"></i>
                <p>Your wishlist is empty.</p>
                <a href="index.php" class="btn-shop">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="wishlist-grid">
                <?php foreach ($items as $item):
                    $img = resolveImage($item['images'], 0);
                    $price = floatval($item['product_price']);
                    $discount = intval($item['discount_percent']);
                    $finalPrice = $price * (1 - $discount / 100);
                ?>
                    <div class="product-card-wrapper" style="position: relative;">
                        <div class="remove-btn" onclick="removeItem(this, <?= $item['product_id'] ?>)">
                            <i class="fa-solid fa-trash"></i>
                        </div>

                        <a href="productpage.php?id=<?= $item['id'] ?>" class="product-card">
                            <div class="img-wrap">
                                <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>">
                            </div>
                            <div class="info">
                                <div class="name"><?= htmlspecialchars($item['product_name']) ?></div>
                                <div class="price">
                                    ৳<?= number_format($finalPrice, 2) ?>
                                    <?php if ($discount > 0): ?>
                                        <span class="old-price">৳<?= number_format($price, 2) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function removeItem(btn, productId) {
            if (!confirm('Remove this item from wishlist?')) return;

            fetch('toggle_wishlist.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        product_id: productId
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // remove the tile from dom
                        const tile = btn.closest('.product-card-wrapper');
                        tile.style.opacity = '0';
                        setTimeout(() => {
                            tile.remove();
                            // check if grid is empty
                            if (document.querySelectorAll('.product-card-wrapper').length === 0) {
                                location.reload(); 
                            }
                        }, 300);
                    } else {
                        alert(data.message);
                    }
                })
                .catch(err => console.error(err));
        }
    </script>

    <?php include 'footer.php'; ?>
</body>

</html>
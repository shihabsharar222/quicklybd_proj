<?php
session_start();
require 'db.php';
date_default_timezone_set('Asia/Dhaka');

// banners configuration
$sideBannerLeft = "img/vertical_banner/fashion_sale_vertical.png";
$sideBannerRight = "img/vertical_banner/holiday_sale_vertical.png";
$centerWideBanner = "img/hq_banners/hq_flash_sale_banner1.png";
$inlineBanner1 = "img/vertical_banner/inner_tile_wide_thanksgiving.png";
$inlineBanner2 = "img/vertical_banner/inner_tile_wide_pink.png";

$now = date('Y-m-d H:i:s');

// fetch promotions for countdown (active & upcoming)
$promoSql = "SELECT name, start_date, end_date FROM promotions 
             WHERE end_date >= '$now' 
             ORDER BY start_date ASC";
$promoRes = $conn->query($promoSql);
$promotions = [];
while($row = $promoRes->fetch_assoc()) {
    $promotions[] = $row;
}

// fetch active promotion products
$sql = "
    SELECT sp.*, p.admin_discount_percent, p.name as promo_name, p.end_date
    FROM sellers_post sp
    JOIN promotion_items pi ON sp.id = pi.post_id
    JOIN promotions p ON pi.promotion_id = p.id
    WHERE p.start_date <= '$now' 
      AND p.end_date >= '$now'
      AND sp.approval_status = 'approved'
      AND sp.is_deleted = 0
      AND sp.quantity > 0
    ORDER BY p.end_date ASC, sp.id DESC
    LIMIT 60
";

$result = $conn->query($sql);
$products = [];
if ($result) {
    while($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// function to render tile
function renderSaleTile($p, $conn) {
    $imgs = json_decode($p['images'], true);
    $img = isset($imgs[0]) ? htmlspecialchars($imgs[0]) : 'img/default.jpg';
    
    $price = floatval($p['product_price']);
    $sellerDisc = intval($p['discount_percent']);
    $adminDisc = intval($p['admin_discount_percent']);
    
    $priceAfterSeller = $price - ($price * $sellerDisc / 100);
    $finalPrice = $priceAfterSeller - ($priceAfterSeller * $adminDisc / 100);
    $totalDisc = $sellerDisc + $adminDisc;

    // safe fetch for rating & sold
    $sold = 0;
    $rating = 0;
    $prodRes = $conn->query("SELECT rating, sold FROM products WHERE post_id = {$p['id']} LIMIT 1");
    if ($prodRes && $prodRes->num_rows > 0) {
        $prodData = $prodRes->fetch_assoc();
        $sold = isset($prodData['sold']) ? intval($prodData['sold']) : 0;
        $rating = isset($prodData['rating']) ? floatval($prodData['rating']) : 0;
    }

    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5;

    ?>
    <div class="product-tile sale-tile">
        <a href="productpage.php?id=<?= $p['id'] ?>">
            <div class="img-wrapper">
                <img src="<?= $img ?>" loading="lazy" alt="Product">
                <span class="discount-badge flash">-<?= $totalDisc ?>%</span>
                <?php if ($sold > 0): ?>
                    <span class="sold-badge">Sold <?= $sold ?></span>
                <?php endif; ?>
                <div class="promo-tag">⚡ <?= htmlspecialchars($p['promo_name']) ?></div>
            </div>
            
            <div class="product-info-padding">
                <div class="product-title"><?= htmlspecialchars($p['product_name']) ?></div>
                <div class="product-price">
                    <span style="color:#e63946;">৳<?= number_format($finalPrice, 0) ?></span>
                    <span class="product-original-price">৳<?= number_format($price, 0) ?></span>
                </div>
                <div class="rating-line">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <?php if ($i <= $fullStars): ?>
                            <span class="star full">★</span>
                        <?php elseif ($halfStar && $i == $fullStars + 1): ?>
                            <span class="star half">★</span>
                        <?php else: ?>
                            <span class="star empty">★</span>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <span class="rating-number">(<?= number_format($rating, 1) ?>)</span>
                </div>
            </div>
            <button class="add-cart-btn" onclick="addToCart(event, <?= $p['id'] ?>)">🛒</button>
        </a>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Flash Sale & Promotions</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="on_sale.css?v=<?php echo time(); ?>">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="promo-timers" id="promoTimers">
    </div>

<div class="sale-container">
    
    <div class="side-banner left">
        <img src="<?= $sideBannerLeft ?>" alt="Sale" onerror="this.style.display='none'">
    </div>

    <div class="center-content">
        <div class="wide-banner">
            <img src="<?= $centerWideBanner ?>" alt="Flash Sale">
            <div class="sale-header-text">
                <h1>⚡ Live Promotions</h1>
                <p>Limited Time Offers. Grab them before they expire!</p>
            </div>
        </div>

        <div class="sale-grid">
            <?php 
            $count = 0;
            if (empty($products)) {
                echo '<div style="grid-column:1/-1; text-align:center; padding:50px; color:#666;">No active products in sale right now.</div>';
            }

            foreach ($products as $prod) {
                renderSaleTile($prod, $conn);
                $count++;
                if ($count === 12) {
                    echo '<div class="inline-banner"><img src="'.$inlineBanner1.'" alt="Special Offer"></div>';
                }
                if ($count === 24) {
                    echo '<div class="inline-banner"><img src="'.$inlineBanner2.'" alt="Special Offer"></div>';
                }
            }
            ?>
        </div>
        
        <?php if (!empty($products)): ?>
            <div style="text-align:center; padding:30px; color:#888;">
                <i class="fa fa-check-circle"></i> You've reached the end of the list
            </div>
        <?php endif; ?>
    </div>

    <div class="side-banner right">
        <img src="<?= $sideBannerRight ?>" alt="Sale" onerror="this.style.display='none'">
    </div>

</div>

<script>
    const promotions = <?php echo json_encode($promotions); ?>;
</script>

<script>
    function startTimers() {
        const container = document.getElementById('promoTimers');
        if (!promotions || promotions.length === 0) return;

        // sync with server time roughly, or just use client time
        const now = new Date().getTime();

        promotions.forEach((promo, index) => {
            const start = new Date(promo.start_date).getTime();
            const end = new Date(promo.end_date).getTime();
            const name = promo.name;

            // determine initial state
            let targetTime, label, isUpcoming;
            
            if (now < start) {
                // case a: upcoming
                targetTime = start;
                label = "Starts In";
                isUpcoming = true;
            } else if (now >= start && now < end) {
                // case b: already live
                targetTime = end;
                label = "🔥 Hurry! Ends In";
                isUpcoming = false;
            } else {
                // case c: expired
                return;
            }

            // create html element
            const timerDiv = document.createElement('div');
            timerDiv.className = 'timer-box';
            // if already live, add urgent styling immediately
            if(!isUpcoming) {
                timerDiv.style.borderColor = '#d63384';
                timerDiv.style.background = '#fff0f6';
            }

            timerDiv.innerHTML = `
                <div class="timer-title" style="${!isUpcoming ? 'color:#d63384;' : ''}">${name}</div>
                <div class="timer-countdown" id="timer-${index}">--:--:--</div>
                <div class="timer-status" id="label-${index}">${label}</div>
            `;
            container.appendChild(timerDiv);

            // interval logic
            const interval = setInterval(() => {
                const currentTime = new Date().getTime();
                let distance = targetTime - currentTime;

                // transition logic 
                if (distance < 0) {
                    if (isUpcoming) {
                        // phase change: upcoming -> active
                        isUpcoming = false;
                        targetTime = end; // switch target to end date
                        distance = targetTime - currentTime; // recalculate distance immediately
                        
                        // Update Visuals for Urgency
                        document.getElementById(`label-${index}`).innerText = "🔥 Hurry! Ends In";
                        document.getElementById(`label-${index}`).style.color = "#d63384";
                        document.getElementById(`label-${index}`).style.fontWeight = "bold";
                        timerDiv.style.borderColor = '#d63384';
                        timerDiv.style.background = '#fff0f6'; // light pink bg
                        
                        // reload page shortly after to fetch the new products from db
                        setTimeout(() => location.reload(), 3000); 
                    } else {
                        // phase change: active -> ended
                        clearInterval(interval);
                        timerDiv.innerHTML = `<div class="timer-title">${name}</div><div class="timer-status" style="color:#666; font-weight:bold;">SALE ENDED</div>`;
                        timerDiv.style.opacity = "0.6";
                        return;
                    }
                }

                // calculation
                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                let timeStr = "";
                if(days > 0) timeStr += days + "d ";
                timeStr += ("0" + hours).slice(-2) + "h " + ("0" + minutes).slice(-2) + "m " + ("0" + seconds).slice(-2) + "s";

                const displayEl = document.getElementById(`timer-${index}`);
                if(displayEl) displayEl.innerText = timeStr;

            }, 1000);
        });
    }

    // cart logic
    async function addToCart(event, productId) {
        event.stopPropagation(); event.preventDefault();
        const btn = event.currentTarget;
        btn.classList.add('loading');
        
        const payload = { productId: parseInt(productId), qty: 1, color: '', size: '' };
        
        try {
            const res = await fetch('add_to_cart.php', {
                method: 'POST', headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            btn.classList.remove('loading');
            
            if (data.success) {
                btn.classList.add('success');
                btn.innerHTML = '✔';
                if(typeof loadCartCount === 'function') loadCartCount();
                setTimeout(()=>{ btn.classList.remove('success'); btn.innerHTML = '🛒'; }, 1500);
            } else {
                alert(data.message);
                btn.innerHTML = '🛒';
            }
        } catch(e) { 
            console.error(e); 
            btn.classList.remove('loading'); 
            btn.innerHTML = '🛒';
        }
    }

    startTimers();
</script>

<?php include 'scroll-button.php'; ?>
<?php include 'footer.php'; ?>

</body>
</html>
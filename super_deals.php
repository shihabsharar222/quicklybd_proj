<?php
session_start();
require 'db.php';
date_default_timezone_set('Asia/Dhaka'); 

// configuration sections
$sections = [
    [
        "title" => "Electronics Super Deals",
        "desc" => "Top gadgets with massive discounts over 15%",
        "keyword" => "electronic",
        "banner" => "img/small_banners/electronic_small_banner2.png"
    ],
    [
        "title" => "Beauty & Health Steals",
        "desc" => "Glow up for less with these limited time offers",
        "keyword" => "beauty",
        "banner" => "img/small_banners/beauty_small_banner1.png"
    ],
    [
        "title" => "All Super Deals",
        "desc" => "Browse every single deal available on the platform",
        "keyword" => "all",
        "banner" => "img/super_banners/all_banner1.png"
    ]
];

// helper to build the query dynamically
function getSuperDealsQuery($keyword, $offset, $conn) {
    $now = date('Y-m-d H:i:s');
    
    // select products and calculate 'total_discount' on the fly
    // COALESCE(p.admin_discount_percent, 0) handles products without active admin promotions
    $sql = "
        SELECT sp.*, 
               COALESCE(promo.admin_discount_percent, 0) as admin_discount,
               (sp.discount_percent + COALESCE(promo.admin_discount_percent, 0)) as total_discount
        FROM sellers_post sp
        
        -- Join for Active Promotions
        LEFT JOIN promotion_items pi ON sp.id = pi.post_id
        LEFT JOIN promotions promo ON pi.promotion_id = promo.id 
             AND '$now' BETWEEN promo.start_date AND promo.end_date
        
        WHERE sp.delete_requested = 0 
          AND sp.approval_status = 'approved' 
          AND sp.is_deleted = 0
          -- The Critical Filter: Combined discount > 14%
          AND (sp.discount_percent + COALESCE(promo.admin_discount_percent, 0)) > 14
    ";

    if ($keyword !== 'all') {
        $safeKeyword = $conn->real_escape_string($keyword);
        $sql .= " AND sp.categories LIKE '%$safeKeyword%'";
    }

    $sql .= " ORDER BY total_discount DESC, sp.id DESC LIMIT $offset, 10";
    
    return $conn->query($sql);
}

// reusable product tile renderer
function renderProductTile($p, $conn)
{
    $imgs = json_decode($p['images'], true);
    $img = isset($imgs[0]) ? htmlspecialchars($imgs[0]) : 'img/default.jpg';
    
    // pricing
    $price = floatval($p['product_price']);
    $sellerDiscount = intval($p['discount_percent']);
    // admin discount comes from our new sql query directly
    $adminDiscount = intval($p['admin_discount']); 
    
    // compound calculation
    $priceAfterSeller = $price - ($price * $sellerDiscount / 100);
    $finalPrice = $priceAfterSeller - ($priceAfterSeller * $adminDiscount / 100);
    
    $totalDiscountDisplay = $sellerDiscount + $adminDiscount;
    
    // meta data
    $sold = 0;
    $rating = 0;
    $prodRes = $conn->query("SELECT rating, sold FROM products WHERE post_id = {$p['id']} LIMIT 1");
    if ($prodRes && $prodRes->num_rows > 0) {
        $prodData = $prodRes->fetch_assoc();
        $sold = intval($prodData['sold']);
        $rating = floatval($prodData['rating']);
    }

    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5;

    ob_start(); ?>
    <div class="product-tile">
        <a href="productpage.php?id=<?= $p['id'] ?>" style="text-decoration:none;color:inherit;position:relative;display:block;height:100%;">

            <div class="img-wrapper">
                <img src="<?= $img ?>" alt="<?= htmlspecialchars($p['product_name']) ?>">
                <span class="discount-badge">-<?= $totalDiscountDisplay ?>%</span>
                <?php if ($sold > 0): ?>
                    <span class="sold-badge">Sold <?= $sold ?></span>
                <?php endif; ?>
            </div>

            <div class="product-info-padding">
                <div class="product-title"><?= htmlspecialchars($p['product_name']) ?></div>

                <div class="product-price">
                    <span style="color:#e63946;font-weight:700;">৳<?= number_format($finalPrice, 0) ?></span>
                    <span style="text-decoration:line-through;color:#999;font-size:14px;">৳<?= number_format($price, 0) ?></span>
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

            <button class="add-cart-btn" onclick="addToCart(event, <?= $p['id'] ?>)" title="Add to Cart">🛒</button>
        </a>
    </div>
<?php
    return ob_get_clean();
}

// handle ajax load more
if (isset($_GET['ajax_load_deals']) && $_GET['ajax_load_deals'] == 1) {
    $keyword = $_GET['keyword'] ?? 'all';
    $offset = (int)($_GET['offset'] ?? 10);

    $q = getSuperDealsQuery($keyword, $offset, $conn);
    if ($q) {
        while ($p = $q->fetch_assoc()) {
            echo renderProductTile($p, $conn);
        }
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Deals - >15% Off</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <link rel="stylesheet" href="super_deals.css?v=<?php echo time(); ?>">
</head>

<body>
    <?php include 'navbar.php'; ?>

    <div class="super-banner-lg"></div>
    <div class="super-banner-sm"></div>

    <?php foreach ($sections as $sec): ?>
        <?php
        $keyword = $sec['keyword'];
        $query = getSuperDealsQuery($keyword, 0, $conn);
        $hasProducts = ($query && $query->num_rows > 0);
        ?>

        <div class="section-wrapper">
            <div class="section-header-banner" style="background-image: url('<?= $sec['banner'] ?>');">
                <span><?= htmlspecialchars($sec['title']) ?></span>
            </div>
            <div class="section-desc"><?= htmlspecialchars($sec['desc']) ?></div>

            <div class="product-grid" id="grid-<?= $keyword ?>">
                <?php
                if ($hasProducts):
                    while ($p = $query->fetch_assoc()) echo renderProductTile($p, $conn);
                else:
                    echo '<div class="no-deals">No deals found in this category right now.</div>';
                endif;
                ?>
            </div>

            <?php if ($hasProducts): ?>
                <button class="show-more"
                    data-keyword="<?= htmlspecialchars($keyword) ?>"
                    data-offset="10"
                    data-grid-id="grid-<?= $keyword ?>">
                    See More Deals
                </button>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <script>
        document.querySelectorAll('.show-more').forEach(btn => {
            btn.addEventListener('click', function() {
                const keyword = this.dataset.keyword;
                let offset = parseInt(this.dataset.offset);
                const gridId = this.dataset.gridId;

                fetch(`super_deals.php?ajax_load_deals=1&keyword=${encodeURIComponent(keyword)}&offset=${offset}`)
                    .then(res => res.text())
                    .then(html => {
                        const grid = document.getElementById(gridId);
                        if (html.trim() === "") {
                            this.textContent = "No More Deals";
                            this.style.opacity = "0.5";
                            this.style.pointerEvents = "none";
                        } else {
                            grid.insertAdjacentHTML('beforeend', html);
                            this.dataset.offset = offset + 10;
                        }
                    })
                    .catch(err => console.error(err));
            });
        });

        async function addToCart(event, productId) {
            event.stopPropagation(); 
            event.preventDefault(); 
            const btn = event.currentTarget;
            btn.classList.add('loading');
            const originalContent = '🛒';
            btn.innerHTML = '';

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
                    btn.innerHTML = '<span style="font-weight:bold;">✔</span>';
                    if (typeof loadCartCount === 'function') loadCartCount();
                    setTimeout(() => {
                        btn.classList.remove('success');
                        btn.innerHTML = originalContent;
                    }, 1500);
                } else {
                    alert(data.message);
                    btn.innerHTML = originalContent;
                }
            } catch (err) {
                console.error('Error:', err);
                btn.classList.remove('loading');
                btn.innerHTML = originalContent;
            }
        }
    </script>

    <?php include 'scroll-button.php'; ?>
    <?php include 'footer.php'; ?>
</body>
</html>
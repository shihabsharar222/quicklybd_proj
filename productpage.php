<?php
session_start();
require 'db.php';
date_default_timezone_set('Asia/Dhaka');

// get product id
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    die('No product specified.');
}

// check if a seller is logged in (for preview logic)
$loggedInSellerId = isset($_SESSION['seller_id']) ? intval($_SESSION['seller_id']) : 0;
// check if a user is logged in (for wishlist logic)
$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

// fetch product with seller info
$sql = "
  SELECT sp.*, s.fullname AS seller_name, s.shop_name AS seller_shop, s.id AS seller_user_id
  FROM sellers_post sp
  LEFT JOIN sellers s ON sp.seller_id = s.id
  WHERE sp.id = ? 
    AND sp.is_deleted = 0
  LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

// access control logic
if (!$product) {
    header("Location: product_not_available.php");
    exit;
}

// is the viewer the owner of this product?
$isOwner = ($loggedInSellerId > 0 && $loggedInSellerId === intval($product['seller_id']));

// logic show if approved or if owner is viewing (preview mode)
if ($product['approval_status'] !== 'approved' && !$isOwner) {
    header("Location: product_not_available.php");
    exit;
}

if (!empty($product['delete_requested']) && !$isOwner) {
    header("Location: product_not_available.php");
    exit;
}

// promotion logic
$now = date('Y-m-d H:i:s');
$adminDiscount = 0;
$promoSql = "SELECT promo.admin_discount_percent 
             FROM promotion_items pi
             JOIN promotions promo ON pi.promotion_id = promo.id
             WHERE pi.post_id = $id 
               AND '$now' >= promo.start_date 
               AND '$now' <= promo.end_date
             ORDER BY promo.admin_discount_percent DESC LIMIT 1";

$promoRes = $conn->query($promoSql);
if ($promoRes && $r = $promoRes->fetch_assoc()) {
    $adminDiscount = intval($r['admin_discount_percent']);
}

// check wishlist status
$inWishlist = false;
if ($userId > 0) {
    $wCheck = $conn->query("SELECT id FROM wishlist WHERE user_id = $userId AND product_id = $id");
    if ($wCheck && $wCheck->num_rows > 0) {
        $inWishlist = true;
    }
}

// stock logic
$currentStock = intval($product['quantity']);
$isOutOfStock = ($currentStock <= 0);
$isLowStock = ($currentStock > 0 && $currentStock <= 3);

// fetch rating and sold info from products table
$rating = 0;
$sold = 0;

$pq = $conn->prepare("SELECT rating, sold FROM products WHERE post_id = ? LIMIT 1");
$pq->bind_param("i", $id);
$pq->execute();
$pRes = $pq->get_result()->fetch_assoc();

if ($pRes) {
    $rating = floatval($pRes['rating']);
    $sold = intval($pRes['sold']);
}

// reviews logic
$revSql = "SELECT pr.*, u.fullname, u.profile_image 
           FROM product_reviews pr 
           JOIN users u ON pr.user_id = u.id 
           WHERE pr.product_id = ? 
           ORDER BY pr.created_at DESC";
$revStmt = $conn->prepare($revSql);
$revStmt->bind_param('i', $id);
$revStmt->execute();
$reviews = $revStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// decode images and banners
$images = json_decode($product['images'], true) ?? [];
$banners = json_decode($product['banners'], true) ?? [];

// helper to resolve first image or default
function resolveImage($arr, $index = 0) {
    $default = 'img/default.jpg';
    if (!is_array($arr) || !isset($arr[$index])) return $default;
    $p = $arr[$index];
    if (file_exists($p)) return $p;
    if (file_exists(__DIR__ . '/' . $p)) return $p;
    if (file_exists(__DIR__ . '/uploads/' . $p)) return 'uploads/' . $p;
    return $default;
}

// fetch sizes from db
$sizes = [];
if (!empty($product['sizes'])) {
  $sizes = json_decode($product['sizes'], true);
  if (!is_array($sizes)) $sizes = array_map('trim', explode(',', $product['sizes']));
}

// user shipping address if logged in
$userAddress = null;
if (isset($_SESSION['user_id'])) {
    $uSql = "SELECT address, city, division, fullname FROM users WHERE id = ? LIMIT 1";
    $uSt = $conn->prepare($uSql);
    $uSt->bind_param('i', $_SESSION['user_id']);
    $uSt->execute();
    $userAddress = $uSt->get_result()->fetch_assoc();
}

// helper to get admin discount for related/store items
function getAdminDiscountForId($conn, $pid) {
    $now = date('Y-m-d H:i:s');
    $sql = "SELECT promo.admin_discount_percent 
            FROM promotion_items pi
            JOIN promotions promo ON pi.promotion_id = promo.id
            WHERE pi.post_id = $pid
              AND '$now' >= promo.start_date 
              AND '$now' <= promo.end_date
            ORDER BY promo.admin_discount_percent DESC LIMIT 1";
    $res = $conn->query($sql);
    if ($res && $row = $res->fetch_assoc()) return intval($row['admin_discount_percent']);
    return 0;
}

// related products
$relLimit = 10;
$rSql = "SELECT id, product_name, product_price, discount_percent, images 
         FROM sellers_post 
         WHERE id != ? 
           AND approval_status = 'approved'
           AND delete_requested = 0
           AND is_deleted = 0
           AND quantity > 0
         ORDER BY RAND() 
         LIMIT ?";
$rSt = $conn->prepare($rSql);
$rSt->bind_param('ii', $id, $relLimit);
$rSt->execute();
$related = $rSt->get_result()->fetch_all(MYSQLI_ASSOC);

// store products
$storeLimit = 8;
$sSql = "SELECT id, product_name, product_price, discount_percent, images 
         FROM sellers_post 
         WHERE seller_id = ? 
           AND id != ?
           AND approval_status = 'approved'
           AND delete_requested = 0
           AND is_deleted = 0
           AND quantity > 0
         ORDER BY id DESC 
         LIMIT ?";
$sSt = $conn->prepare($sSql);
$currentSellerId = intval($product['seller_id']);
$sSt->bind_param('iii', $currentSellerId, $id, $storeLimit);
$sSt->execute();
$storeProducts = $sSt->get_result()->fetch_all(MYSQLI_ASSOC);

?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title><?= htmlspecialchars($product['product_name']) ?></title>
<link rel="icon" type="image/png" href="img/only-logo.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://kit.fontawesome.com/a2e0e6ad4b.js" crossorigin="anonymous"></script>
<link rel="stylesheet" href="productpage.css?v=<?php echo time(); ?>">

</head>

<body>
<?php include 'navbar.php'; ?>

<?php if ($isOwner && $product['approval_status'] !== 'approved'): ?>
    <div class="preview-banner">
        ⚠️ Preview Mode: This product is currently <?= strtoupper($product['approval_status']) ?>. Only you can see this page.
    </div>
<?php endif; ?>

<div class="product-main">
  <div class="product-block">
    
    <div class="left-section">
      <div class="gallery">
        <img id="mainImage" src="<?= htmlspecialchars(resolveImage($images,0)) ?>" alt="Main image">
        <div class="thumbs">
          <?php foreach ($images as $i => $img): $src = resolveImage($images, $i); ?>
            <img src="<?= htmlspecialchars($src) ?>" data-src="<?= htmlspecialchars($src) ?>" onclick="document.getElementById('mainImage').src=this.dataset.src">
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="middle-section">
      <h2 class="product-title"><?= htmlspecialchars($product['product_name']) ?></h2>
      <div class="price-row">
        <?php
          $price = floatval($product['product_price']);
          $sellerDiscount = intval($product['discount_percent']);
          
          // compound calculation
          $priceAfterSeller = $price - ($price * $sellerDiscount/100);
          $finalPrice = $priceAfterSeller - ($priceAfterSeller * $adminDiscount/100);
          
          $totalDiscount = $sellerDiscount + $adminDiscount;
        ?>
        
        <?php if ($totalDiscount > 0): ?>
             <div class="price">৳<?= number_format($finalPrice,2) ?></div>
             <div class="old-price">৳<?= number_format($price,2) ?></div>
             <div class="discount-tag"><?= $totalDiscount ?>% OFF</div>
        <?php else: ?>
             <div class="price" style="color:#2a9d8f;">৳<?= number_format($price,2) ?></div>
        <?php endif; ?>
      </div>

      <div class="product-meta">
        <?php if ($rating > 0): ?>
          <span class="rating">
            <i class="fa-solid fa-star"></i>
            <span class="rating-value"><?php echo number_format($rating, 1); ?></span>
          </span>
        <?php endif; ?>
        <span class="sold"><i class="fa-solid fa-bag-shopping"></i> <?php echo $sold; ?> sold</span>
      </div>
      <hr>
    
      <div>
        <strong>Colors:</strong>
        <?php
          $colors = array_map('trim', explode(',', $product['colors'] ?? ''));
          foreach ($colors as $c): if ($c === '') continue;
        ?>
          <button class="color-option" onclick="selectColor(this)"><?= htmlspecialchars($c) ?></button>
        <?php endforeach; ?>
        <?php if (empty($colors) || (count($colors)===1 && $colors[0]==='')): ?><span class="color-option">Default</span><?php endif; ?>
      </div>

      <div style="margin-top:12px;">
        <strong>Sizes:</strong>
        <?php if (!empty($sizes)): ?>
          <?php foreach ($sizes as $sz): ?>
            <button class="size-option" onclick="selectSize(this)"><?= htmlspecialchars($sz) ?></button>
          <?php endforeach; ?>
        <?php else: ?>
          <span class="color-option">No sizes listed</span>
        <?php endif; ?>
      </div>

      <div class="qty">
        <label>Quantity:</label>
        <input id="qtyInput" type="number" value="1" min="1" max="<?= $isOutOfStock ? 0 : $currentStock ?>" <?= $isOutOfStock ? 'disabled' : '' ?>>
      </div>

      <div class="action-btns">
        <button class="btn-buy" onclick="buyNow()" <?= $isOutOfStock ? 'disabled' : '' ?>>Buy Now</button>
        <button class="btn-cart" onclick="addToCart()" <?= $isOutOfStock ? 'disabled' : '' ?>>Add to Cart</button>
        <button class="btn-icon btn-wishlist <?= $inWishlist ? 'active' : '' ?>" onclick="toggleWishlist(this, <?= $product['id'] ?>)" title="Add to Wishlist">
            <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
        </button>
        <button class="btn-icon btn-share" onclick="shareProduct()" title="Share Link">
            <i class="fa-solid fa-share-nodes"></i>
        </button>
      </div>

      <?php if ($isOutOfStock): ?>
          <div class="stock-alert out"><i class="fas fa-exclamation-circle"></i> Out of Stock</div>
      <?php elseif ($isLowStock): ?>
          <div class="stock-alert low"><i class="fas fa-fire"></i> Hurry! Only <?= $currentStock ?> left in stock.</div>
      <?php endif; ?>

    </div>

    <div class="right-section">
      <div class="seller-card">
          <div class="seller-header">
              <div class="seller-icon"><i class="fas fa-store"></i></div>
              <div class="seller-info">
                  <h5><?= htmlspecialchars($product['seller_shop'] ?? 'Seller Shop') ?></h5>
                  <p>Verified Seller</p>
              </div>
          </div>
          <a href="shop_page.php?id=<?= $product['seller_id'] ?>" class="visit-shop-btn">View Shop</a>
      </div>

      <h4>Delivery Address</h4>
      <?php if ($userAddress): ?>
        <p><i class="fas fa-map-marker-alt" style="color:#e63946;width:15px;"></i> <?= htmlspecialchars($userAddress['city']) ?>, <?= htmlspecialchars($userAddress['division']) ?></p>
        <p style="font-size:13px; color:#888;"><?= htmlspecialchars($userAddress['address']) ?></p>
      <?php else: ?>
        <p>Please <a href="userlogin.php" style="color:#e63946;">login</a> to see delivery.</p>
      <?php endif; ?>

      <h4 style="margin-top:20px;">Service</h4>
      <p><i class="fas fa-shield-alt" style="color:#2ecc71;width:15px;"></i> 100% Authentic</p>
      <p><i class="fas fa-undo" style="color:#3498db;width:15px;"></i> 7 Days Return</p>
      
      <?php if (isset($product['express_delivery']) && $product['express_delivery'] == 1): ?>
          <p><i class="fas fa-truck-fast" style="color:#28a745;width:15px;"></i> Express delivery available</p>
      <?php else: ?>
          <p><i class="fas fa-truck" style="color:#dc3545;width:15px;"></i> Express delivery not available</p>
      <?php endif; ?>
    </div>

  </div>
</div>

<hr class="section-break" style="margin:20px auto; border-top:1px solid #eee;">

<div class="nav-bar-container">
    <div class="nav-links">
      <a href="#reviews">Reviews</a>
      <a href="#specs">Specifications</a>
      <a href="#desc">Product Highlights</a>
      <a href="#store">Store Products</a>
      <a href="#related">Related Products</a>
    </div>
</div>

<div id="reviews" class="content-section">
  <h3>Customer Reviews</h3>
  <?php if (empty($reviews)): ?>
    <p style="color:#777;">No reviews yet.</p>
  <?php else: ?>
    <?php foreach ($reviews as $rev): 
        $avatar = !empty($rev['profile_image']) ? 'uploads/'.$rev['profile_image'] : 'img/user_default.png';
    ?>
    <div class="review-item" style="border-bottom:1px solid #eee; padding:15px 0; display:flex; gap:15px;">
        <img src="<?= htmlspecialchars($avatar) ?>" style="width:40px; height:40px; border-radius:50%; object-fit:cover;" alt="User">
        <div>
            <div><strong><?= htmlspecialchars($rev['fullname']) ?></strong> <span style="font-size:12px; color:#888;"><?= date('M d, Y', strtotime($rev['created_at'])) ?></span></div>
            <div style="color:#ffb400; font-size:12px; margin:4px 0;">
                <?php for($k=1; $k<=5; $k++) echo ($k <= $rev['rating']) ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>'; ?>
            </div>
            <div style="font-size:14px; color:#555;"><?= nl2br(htmlspecialchars($rev['review_text'])) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php if (!empty($product['features'])): ?>
<div id="specs" class="content-section">
  <h3>Specifications</h3>
  <div style="font-size: 15px; color: #555; line-height: 1.8; white-space: pre-line;">
      <?= htmlspecialchars($product['features']) ?>
  </div>
</div>
<?php endif; ?>

<div id="desc" class="content-section">
  <h3>Product Highlights</h3>
  <?php if (!empty($banners)): ?>
    <?php foreach ($banners as $b): 
        $bpath = (file_exists($b) ? $b : (file_exists('uploads/'.$b) ? 'uploads/'.$b : 'img/default.jpg'));
    ?>
      <img src="<?= htmlspecialchars($bpath) ?>" style="width:100%; margin-top:10px; border-radius:6px; display:block;">
    <?php endforeach; ?>
  <?php else: ?>
    <p style="color:#777;">No highlights available.</p>
  <?php endif; ?>
</div>

<div id="store" class="content-section">
  <div class="store-header">
      <div class="store-meta">
          <div class="store-meta-icon"><i class="fas fa-store"></i></div>
          <div>
              <h3 style="margin:0; border:none; padding:0;"><?= htmlspecialchars($product['seller_shop']) ?></h3>
              <span style="color:#777; font-size:14px;">More from this seller</span>
          </div>
      </div>
      <a href="shop_page.php?id=<?= $product['seller_id'] ?>" class="visit-shop-btn" style="width:auto; padding:10px 20px; background:#e63946; color:#fff; border:none;">Visit Store Page</a>
  </div>

  <?php if(empty($storeProducts)): ?>
      <p style="text-align:center;">No other products found from this seller.</p>
  <?php else: ?>
      <div class="related-wrapper">
        <button class="scroll-btn left" onclick="scrollSlider('storeSlider', -1)"><i class="fas fa-chevron-left"></i></button>
        <div class="related-slider" id="storeSlider">
          <?php foreach ($storeProducts as $s): 
            $sImages = json_decode($s['images'], true) ?? [];
            $sImg = resolveImage($sImages, 0);
            
            // Store Item Pricing Logic
            $sPrice = floatval($s['product_price']);
            $sSellerDisc = intval($s['discount_percent']);
            $sAdminDisc = getAdminDiscountForId($conn, $s['id']); // Fetch promo
            
            $sPriceAfterSeller = $sPrice - ($sPrice * $sSellerDisc/100);
            $sFinalPrice = $sPriceAfterSeller - ($sPriceAfterSeller * $sAdminDisc/100);
            $sTotalDisc = $sSellerDisc + $sAdminDisc;
          ?>
          <div class="related-tile">
            <a href="productpage.php?id=<?= $s['id'] ?>">
              <img src="<?= htmlspecialchars($sImg) ?>" alt="<?= htmlspecialchars($s['product_name']) ?>">
              <?php if($sTotalDisc > 0): ?><span class="discount-badge" style="position:absolute;top:5px;right:5px;background:#e63946;color:#fff;padding:2px 5px;font-size:10px;border-radius:3px;">-<?= $sTotalDisc ?>%</span><?php endif; ?>
              <div class="name"><?= htmlspecialchars($s['product_name']) ?></div>
              
              <div class="price">
                  <?php if($sTotalDisc > 0): ?>
                    <span style="color:#e63946;">৳<?= number_format($sFinalPrice,2) ?></span>
                    <span class="original-price" style="text-decoration:line-through;color:#999;font-size:11px;">৳<?= number_format($sPrice,2) ?></span>
                  <?php else: ?>
                    <span style="color:#2a9d8f;">৳<?= number_format($sPrice,2) ?></span>
                  <?php endif; ?>
              </div>
            </a>
          </div>
          <?php endforeach; ?>
        </div>
        <button class="scroll-btn right" onclick="scrollSlider('storeSlider', 1)"><i class="fas fa-chevron-right"></i></button>
      </div>
  <?php endif; ?>
</div>

<div id="related" class="content-section">
  <h3>Related Products</h3>
  <div class="related-wrapper">
    <button class="scroll-btn left" onclick="scrollSlider('relatedSlider', -1)"><i class="fas fa-chevron-left"></i></button>
    <div class="related-slider" id="relatedSlider">
      <?php foreach ($related as $r): 
        $rImages = json_decode($r['images'], true) ?? [];
        $rImg = resolveImage($rImages, 0);
        
        // related item pricing logic
        $rPrice = floatval($r['product_price']);
        $rSellerDisc = intval($r['discount_percent']);
        $rAdminDisc = getAdminDiscountForId($conn, $r['id']); // fetch promo
        
        $rPriceAfterSeller = $rPrice - ($rPrice * $rSellerDisc/100);
        $rFinalPrice = $rPriceAfterSeller - ($rPriceAfterSeller * $rAdminDisc/100);
        $rTotalDisc = $rSellerDisc + $rAdminDisc;
      ?>
      <div class="related-tile">
        <a href="productpage.php?id=<?= $r['id'] ?>">
          <img src="<?= htmlspecialchars($rImg) ?>" alt="<?= htmlspecialchars($r['product_name']) ?>">
          <?php if($rTotalDisc > 0): ?><span class="discount-badge" style="position:absolute;top:5px;right:5px;background:#e63946;color:#fff;padding:2px 5px;font-size:10px;border-radius:3px;">-<?= $rTotalDisc ?>%</span><?php endif; ?>
          <div class="name"><?= htmlspecialchars($r['product_name']) ?></div>
          
          <div class="price">
              <?php if($rTotalDisc > 0): ?>
                <span style="color:#e63946;">৳<?= number_format($rFinalPrice,2) ?></span>
                <span class="original-price" style="text-decoration:line-through;color:#999;font-size:11px;">৳<?= number_format($rPrice,2) ?></span>
              <?php else: ?>
                <span style="color:#2a9d8f;">৳<?= number_format($rPrice,2) ?></span>
              <?php endif; ?>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
    <button class="scroll-btn right" onclick="scrollSlider('relatedSlider', 1)"><i class="fas fa-chevron-right"></i></button>
  </div>
</div>

<script>
let selectedColor = null;
let selectedSize = null;

function selectColor(el) {
  document.querySelectorAll('.color-option').forEach(btn => btn.classList.remove('selected'));
  el.classList.add('selected');
  selectedColor = el.textContent.trim();
}

function selectSize(el) {
  document.querySelectorAll('.size-option').forEach(btn => btn.classList.remove('selected'));
  el.classList.add('selected');
  selectedSize = el.textContent.trim();
}

function buyNow() {
  const btn = document.querySelector('.btn-buy');
  if (btn && btn.disabled) return;

  const qty = parseInt(document.getElementById('qtyInput').value) || 1;
  const productId = <?= $product['id'] ?>;
  
  if (!selectedColor && document.querySelectorAll('.color-option').length > 0 && !document.querySelector('.color-option').innerText.includes('Default')) {
      showToast('⚠️ Please select a color');
      return;
  }
  if (!selectedSize && document.querySelectorAll('.size-option').length > 0) {
      showToast('⚠️ Please select a size');
      return;
  }

  const color = selectedColor || 'Default';
  const size = selectedSize || 'Default';

  fetch('add_to_cart.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ productId, qty, color, size })
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = 'checkout.php';
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'selected[]'; 
      input.value = data.cart_id;
      form.appendChild(input);
      document.body.appendChild(form);
      form.submit();
    } else {
      if(data.message.toLowerCase().includes('login')) {
          window.location.href = 'userlogin.php';
      } else {
          showToast('⚠️ ' + data.message);
      }
    }
  })
  .catch(err => console.error(err));
}

function addToCart() { 
  const btn = document.querySelector('.btn-cart');
  if (btn && btn.disabled) return;

  const qty = parseInt(document.getElementById('qtyInput').value) || 1;
  const productId = <?= $product['id'] ?>;
  const color = selectedColor || 'Default';
  const size = selectedSize || 'Default';

  fetch('add_to_cart.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ productId, qty, color, size })
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      showToast('✅ ' + data.message);
      if (typeof loadCartCount === 'function') {
          loadCartCount();
      }
    } else {
      showToast('⚠️ ' + data.message);
    }
  })
  .catch(err => console.error(err));
}

function showToast(msg) {
  const t = document.createElement('div');
  t.className = 'toast';
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.classList.add('show'), 100);
  setTimeout(() => {
    t.classList.remove('show');
    setTimeout(() => t.remove(), 300);
  }, 2000);
}

function scrollSlider(elementId, dir) {
  const slider = document.getElementById(elementId);
  if(slider) {
      const amt = slider.clientWidth / 1.2;
      slider.scrollBy({ left: amt * dir, behavior: 'smooth' });
  }
}

document.querySelectorAll('.thumbs img').forEach(img => {
  img.addEventListener('click', () => {
    const main = document.getElementById('mainImage');
    main.classList.add('fade');
    setTimeout(() => {
      main.src = img.dataset.src;
      main.classList.remove('fade');
    }, 150);
  });
});

function toggleWishlist(btn, productId) {
    fetch('toggle_wishlist.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ product_id: productId })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const icon = btn.querySelector('i');
            if (data.action === 'added') {
                btn.classList.add('active');
                icon.classList.remove('fa-regular');
                icon.classList.add('fa-solid');
            } else {
                btn.classList.remove('active');
                icon.classList.remove('fa-solid');
                icon.classList.add('fa-regular');
            }
            showToast(data.message);
        } else {
            if (data.message.toLowerCase().includes('login')) {
                window.location.href = 'userlogin.php';
            } else {
                showToast(data.message);
            }
        }
    })
    .catch(err => console.error(err));
}

function shareProduct() {
    const url = window.location.href;
    navigator.clipboard.writeText(url).then(() => {
        showToast("✅ Link copied to clipboard!");
    }).catch(err => {
        console.error('Failed to copy: ', err);
        showToast("⚠️ Failed to copy link");
    });
}
</script>
<?php include 'scroll-button.php'; ?>
<?php include 'footer.php'; ?>
</body>
</html>
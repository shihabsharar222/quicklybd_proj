<?php
session_start();
require 'db.php';

// get logged in user location
$userCity = '';
$userDivision = '';
$isUserLoggedIn = false;

if (isset($_SESSION['user_id'])) {
  $userId = intval($_SESSION['user_id']);
  $userQuery = $conn->query("SELECT city, division FROM users WHERE id = $userId");
  if ($row = $userQuery->fetch_assoc()) {
    $userCity = $conn->real_escape_string($row['city']);
    $userDivision = $conn->real_escape_string($row['division']);
    $isUserLoggedIn = true;
  }
}

// reusable product tile renderer
function renderProductTile($p, $conn, $index = 0)
{
  $imgs = json_decode($p['images'], true);
  $img = isset($imgs[0]) ? htmlspecialchars($imgs[0]) : 'img/default.jpg';
  
  // base price & seller discount
  $price = floatval($p['product_price']);
  $sellerDiscount = intval($p['discount_percent']);
  
  // check for active admin promotion
  $now = date('Y-m-d H:i:s');
  $postId = $p['id'];
  $adminDiscount = 0;

  $promoSql = "SELECT promo.admin_discount_percent 
               FROM promotion_items pi
               JOIN promotions promo ON pi.promotion_id = promo.id
               WHERE pi.post_id = $postId 
                 AND '$now' >= promo.start_date 
                 AND '$now' <= promo.end_date
               ORDER BY promo.admin_discount_percent DESC LIMIT 1";
               
  $promoRes = $conn->query($promoSql);
  if ($promoRes && $r = $promoRes->fetch_assoc()) {
      $adminDiscount = intval($r['admin_discount_percent']);
  }

  // calculate final price (compound logic)
  // apply seller discount
  $priceAfterSeller = $price - ($price * $sellerDiscount / 100);
  // apply admin discount on top
  $finalPrice = $priceAfterSeller - ($priceAfterSeller * $adminDiscount / 100);

  // total discount percentage for display (approximate)
  $totalDiscountPercent = $sellerDiscount + $adminDiscount;
  $hasDiscount = ($totalDiscountPercent > 0);

  // fetch rating
  $prodRes = $conn->query("SELECT rating, sold FROM products WHERE post_id = $postId LIMIT 1");
  $prodData = $prodRes->fetch_assoc();
  $rating = floatval($prodData['rating'] ?? 0);
  $sold = intval($prodData['sold'] ?? 0);

  $fullStars = floor($rating);
  $halfStar = ($rating - $fullStars) >= 0.5;

  $delay = $index * 50;

  ob_start(); ?>

  <div class="tile-wrapper" style="animation-delay: <?= $delay ?>ms;">

    <div class="product-tile">
      <a href="productpage.php?id=<?= $p['id'] ?>" style="text-decoration:none;color:inherit;position:relative;display:block;height:100%;">
        <div class="img-wrapper" style="position:relative;">
          <img src="<?= $img ?>" alt="<?= htmlspecialchars($p['product_name']) ?>">

          <?php if ($hasDiscount): ?>
            <span class="discount-badge">-<?= $totalDiscountPercent ?>%</span>
          <?php endif; ?>

          <?php if ($sold > 0): ?>
            <span class="sold-badge">Sold <?= $sold ?></span>
          <?php endif; ?>
        </div>

        <div class="product-info-padding">
          <div class="product-title"><?= htmlspecialchars($p['product_name']) ?></div>

          <div class="product-price">
            <?php if ($hasDiscount): ?>
              <span style="color:#e63946;font-weight:700;">৳<?= number_format($finalPrice, 2) ?></span>
              <span style="text-decoration:line-through;color:#999;font-size:14px;">৳<?= number_format($price, 2) ?></span>
            <?php else: ?>
              <span style="color:#2a9d8f;font-weight:700;">৳<?= number_format($price, 2) ?></span>
            <?php endif; ?>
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
  </div>
<?php
  return ob_get_clean();
}


// handle ajax requests 
if (isset($_GET['ajax_load']) && $_GET['ajax_load'] == 1) {
  if (!$isUserLoggedIn || empty($userCity)) {
    echo '';
    exit;
  }

  // receive keywords as a comma-separated string
  $keywordsParam = $_GET['keywords'] ?? '';
  $offset = (int)($_GET['offset'] ?? 10);

  // build array from comma string
  $keywordsArray = explode(',', $keywordsParam);

  // construct sql 
  $likeConditions = [];
  foreach ($keywordsArray as $kw) {
    $kw = trim($kw);
    if (!empty($kw)) {
      $safeKw = $conn->real_escape_string($kw);
      $likeConditions[] = "sp.categories LIKE '%$safeKw%'";
    }
  }

  // join with or, wrap in parenthesis
  $categorySql = "";
  if (!empty($likeConditions)) {
    $categorySql = "AND (" . implode(" OR ", $likeConditions) . ")";
  } else {
    $categorySql = "AND 1=0"; // prevent showing random items if no keyword
  }

  $sql = "
      SELECT sp.* FROM sellers_post sp
      JOIN sellers s ON sp.seller_id = s.id
      WHERE sp.express_delivery = 1 
      $categorySql
      AND s.city = '$userCity'
      AND s.division = '$userDivision'
      ORDER BY sp.id DESC 
      LIMIT $offset, 10
    ";

  $q = $conn->query($sql);
  $idx = 0;
  while ($p = $q->fetch_assoc()) {
    echo renderProductTile($p, $conn, $idx);
    $idx++;
  }
  exit;
}

// data arrays
$categories = [
  ["name" => "Electronics", "keywords" => ["electronic", "gadget", "tech"], "banner" => "img/small_banners/electronic_small_banner2.png"],
  ["name" => "Fashion", "keywords" => ["fashion", "cloth", "dress", "wear"], "banner" => "img/small_banners/fashion_small_banner1.png"],
  ["name" => "Home & Living", "keywords" => ["home", "living", "decor", "furniture"], "banner" => "img/small_banners/home_small_banner1.png"],
  ["name" => "Beauty & Health", "keywords" => ["beauty", "health", "care", "makeup"], "banner" => "img/small_banners/beauty_small_banner1.png"],
  ["name" => "Groceries & Food", "keywords" => ["food", "grocery", "snack"], "banner" => "img/small_banners/grocery_small_banner1.png"],
  ["name" => "Books", "keywords" => ["book", "novel", "stationery"], "banner" => "img/small_banners/books_small_banner1.png"],
  ["name" => "Smart Phones", "keywords" => ["phone", "mobile", "android", "iphone"], "banner" => "img/small_banners/phone_small_banner1.png"],
  ["name" => "Watches & Accesories", "keywords" => ["watch", "jewelry", "bag"], "banner" => "img/small_banners/watch_small_banner1.png"]
];

$top_banners = [
  "img/sale_banner/hq_express_banner_green.png",
  "img/hq_banners/hq_electronics_banner1.png",
  "img/hq_banners/hq_grocery_banner1.png",
  "img/hq_banners/hq_clothing_banner1.png",
  "img/sale_banner/winter_collection_wide_banner.png",
  
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Express Delivery Products</title>
  <link rel="icon" type="image/png" href="img/only-logo.png">
  <link rel="stylesheet" href="express_products.css?v=<?php echo time(); ?>">
  
</head>

<body>

  <?php include 'navbar.php'; ?>

  <div class="slider" id="topSlider">
    <div class="slides">
      <?php foreach ($top_banners as $banner): ?>
        <div class="slide" style="background-image:url('<?= htmlspecialchars($banner) ?>');"></div>
      <?php endforeach; ?>
    </div>
    <div class="slider-dots">
      <?php foreach ($top_banners as $i => $b): ?>
        <span data-index="<?= $i ?>" class="<?= $i == 0 ? 'active' : '' ?>"></span>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (!$isUserLoggedIn): ?>
    <div class="login-alert">
      <div class="no-match-icon">🔒</div>
      <div class="no-match-title">Login Required</div>
      <div class="no-match-desc">
        Express Delivery connects you with sellers in your city. <br>
        Please <a href="userlogin.php" class="login-btn-link">Login</a> to see products available near you.
      </div>
    </div>

  <?php elseif (empty($userCity)): ?>
    <div class="login-alert">
      <div class="no-match-icon">📍</div>
      <div class="no-match-title">Location Needed</div>
      <div class="no-match-desc">
        We need to know where you are to show express products. <br>
        Please update your <strong>City and Division</strong> in your profile.
      </div>
      <a href="profile.php" class="browse-btn">Update Profile</a>
    </div>

  <?php else: ?>

    <?php
    $productsFoundTotal = false;

    foreach ($categories as $catData):
      $catName = $catData['name'];
      // get the array of keywords
      $keywordsList = $catData['keywords'];
      $banner = $catData['banner'];

      // build the or clause for multiple keywords
      $likeConditions = [];
      foreach ($keywordsList as $kw) {
        $safeKw = $conn->real_escape_string(trim($kw));
        if (!empty($safeKw)) {
          $likeConditions[] = "sp.categories LIKE '%$safeKw%'";
        }
      }

      $categorySql = "";
      if (!empty($likeConditions)) {
        $categorySql = "AND (" . implode(" OR ", $likeConditions) . ")";
      } else {
        continue; // skip if no keywords
      }

      $sql = "
            SELECT sp.* FROM sellers_post sp
            JOIN sellers s ON sp.seller_id = s.id
            WHERE sp.express_delivery = 1 
              $categorySql
              AND s.city = '$userCity'
              AND s.division = '$userDivision'
            ORDER BY sp.id DESC 
            LIMIT 10
        ";

      $query = $conn->query($sql);
      if (!$query || !$query->num_rows) continue;

      $productsFoundTotal = true;
      // create a unique id based on first keyword for grid
      $gridId = "grid-" . md5($keywordsList[0]);
    ?>

      <div class="section">
        <h2 class="section-title">
          <?= htmlspecialchars($catName) ?>
          <span style="font-size:16px; color:#777; font-weight:400; margin-left:10px;">
            <i class="fa-solid fa-location-dot"></i> Near <?= htmlspecialchars($userCity) ?>
          </span>
        </h2>

        <div class="category-banner" style="background-image:url('<?= htmlspecialchars($banner) ?>');">
        </div>

        <div class="product-grid" id="<?= $gridId ?>">
          <?php
          $idx = 0;
          while ($p = $query->fetch_assoc()) {
            echo renderProductTile($p, $conn, $idx);
            $idx++;
          }
          ?>
        </div>
        <button class="show-more"
          data-keywords="<?= htmlspecialchars(implode(',', $keywordsList)) ?>"
          data-offset="10"
          data-grid-id="<?= $gridId ?>">Show More</button>
      </div>
    <?php endforeach; ?>

    <?php if (!$productsFoundTotal): ?>
      <div class="no-match-container">
        <div class="no-match-icon">📦</div>
        <div class="no-match-title">No Express Products Available</div>
        <div class="no-match-desc">
          We couldn't find any express delivery items available in <strong><?= htmlspecialchars($userCity) ?>, <?= htmlspecialchars($userDivision) ?></strong> at the moment.
        </div>
        <a href="index.php" class="browse-btn">Browse All Products</a>
      </div>
    <?php endif; ?>

  <?php endif; ?>

  <script> 
    const slider = document.querySelector('.slides');
    const dots = document.querySelectorAll('.slider-dots span');
    let currentIndex = 0;
    const totalSlides = dots.length;

    function showSlide(index) {
      currentIndex = index;
      slider.style.transform = `translateX(-${index*100}%)`;
      dots.forEach((d, i) => d.classList.toggle('active', i === index));
    }
    dots.forEach(dot => {
      dot.addEventListener('click', () => showSlide(parseInt(dot.dataset.index)));
    });
    setInterval(() => {
      showSlide((currentIndex + 1) % totalSlides);
    }, 8000);

    // show more logic
    document.querySelectorAll('.show-more').forEach(btn => {
      btn.addEventListener('click', function() {
        const keywords = this.dataset.keywords;
        let offset = parseInt(this.dataset.offset || '10');
        const gridId = this.dataset.gridId;

        fetch(`?ajax_load=1&keywords=${encodeURIComponent(keywords)}&offset=${offset}`)
          .then(res => res.text())
          .then(html => {
            const grid = document.getElementById(gridId);
            if (html.trim() === "") {
              this.style.display = 'none';
            } else {
              if (grid) grid.insertAdjacentHTML('beforeend', html);
              this.dataset.offset = offset + 10;
            }
          })
          .catch(err => console.error(err));
      });
    });

    // cart function
    async function addToCart(event, productId) {
      event.stopPropagation(); 
      const btn = event.currentTarget;

      btn.innerHTML = '...';
      const payload = {
        productId: parseInt(productId),
        qty: 1,
        color: '',
        size: ''
      };

      try {
        const res = await fetch('add_to_cart.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(payload)
        });
        const data = await res.json();

        if (data.success) {
          btn.style.background = '#4caf50';
          btn.innerHTML = '✓';
          if (typeof loadCartCount === 'function') loadCartCount(); 

          setTimeout(() => {
            btn.style.background = '#1b9c85';
            btn.innerHTML = '🛒';
          }, 1500);
        } else {
          alert(data.message);
          btn.innerHTML = '🛒';
        }
      } catch (err) {
        console.error('Error:', err);
        alert('Something went wrong.');
        btn.innerHTML = '🛒';
      }
    }
  </script>
  <?php include 'scroll-button.php'; ?>
  <?php include 'footer.php'; ?>
</body>

</html>
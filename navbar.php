<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require 'db.php'; 

$userImage = '';
if (isset($_SESSION['user_id'])) {
  $userId = intval($_SESSION['user_id']);
  $res = $conn->query("SELECT profile_image FROM users WHERE id = $userId LIMIT 1");
  if ($res && $row = $res->fetch_assoc()) {
    $userImage = $row['profile_image'] ?? '';
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <title>Navbar</title>
  <link rel="stylesheet" href="navbar.css?v=<?php echo time(); ?>">
</head>

<body>

  <div class="main-header">
    <div class="navbar-inner">
      <div class="navbar-container">
        
        <div class="left-section">
            <div class="logo" onclick="window.location.href='index.php'">
            <picture>
                <source media="(max-width: 768px)" srcset="img/logo.png">
                <img src="img/logo.png" alt="logo">
            </picture>
            </div>
            
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>

        <div class="nav-center" id="navLinks">
            <div class="mobile-drawer-header">
                <span>Menu</span>
                <i class="fa-solid fa-xmark" id="closeDrawerBtn"></i>
            </div>

            <button class="category-item home-btn" onclick="window.location.href='index.php'">
                <i class="fa-solid fa-home"></i>
            </button>

            <div class="dropdown-wrapper" id="categoryWrapper">
                <button class="category-item cat-btn" id="categoryToggleBtn">
                    Categories <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-left:5px;"></i>
                </button>
                <div class="cat-dropdown-menu" id="categoryDropdown">
                    <a href="#" onclick="goToCategory('watch')">Watches</a>
                    <a href="#" onclick="goToCategory('smartphone')">Smartphones</a>
                    <a href="#" onclick="goToCategory('laptop')">Laptops</a>
                    <a href="#" onclick="goToCategory('audio')">Audio</a>
                    <a href="#" onclick="goToCategory('camera')">Cameras</a>
                    <a href="#" onclick="goToCategory('cloth')">Clothing</a>
                    <a href="#" onclick="goToCategory('shoe')">Footwear</a>
                    <a href="#" onclick="goToCategory('home')">Appliances</a>
                    <a href="#" onclick="goToCategory('food')">Groceries</a>
                </div>
            </div>

            <button class="category-item all-products-btn" id="scroll-products-btn">All Products</button>
            <button class="category-item highlight" onclick="window.location.href='super_deals.php'">Super Deals</button>
            <button class="category-item highlight" onclick="window.location.href='on_sale.php'">On Sale</button>
            <button class="category-item highlight" onclick="window.location.href='express_products.php'">Express</button>
            <button class="category-item" onclick="window.location.href='seller_loginpage.php'">Seller Center</button>
            <button class="category-item" onclick="window.location.href='help_support.php'">Support</button>
        </div>

        <div class="nav-right">
            
            <div class="search-container-wrapper">
                <?php include 'search.php'; ?>
            </div>

            <div class="cart">
                <div class="cart-icon" onclick="window.location.href='cart.php'">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span class="cart-count" id="cartCount">0</span>
                </div>
            </div>

            <div class="auth-wrapper">
                <div class="signin">
                    <button class="btn" onclick="window.location.href='userlogin.php'">
                        <i class="fa-solid fa-user"></i> Sign In
                    </button>
                </div>

                <div class="profile-container">
                    <div class="profile-icon">
                    <?php $imagePath = !empty($userImage) ? "uploads/" . $userImage : ""; ?>
                    <?php if (!empty($imagePath)): ?>
                        <img src="<?= htmlspecialchars($imagePath) ?>" alt="Profile">
                    <?php else: ?>
                        <i class="fa-solid fa-user-circle"></i>
                    <?php endif; ?>

                    <p><?= $_SESSION['user_fullname'] ?? 'Profile' ?></p>
                    <i class="fa-solid fa-caret-down dropdown-arrow"></i>
                    </div>

                    <div class="dropdown-menu">
                    <ul>
                        <li onclick="window.location.href='profile.php'"><i class="fa-solid fa-user"></i> My Profile</li>
                        <li onclick="window.location.href='my_orders.php'"><i class="fa-solid fa-box"></i> My Orders</li>
                        <li onclick="window.location.href='track_order.php'"><i class="fa-solid fa-map-location-dot"></i> Track Orders</li>
                        <li onclick="window.location.href='my_wishlist.php'"><i class="fa-solid fa-heart"></i> My Wishlist</li>
                        <li><i class="fa-solid fa-credit-card"></i> Payments</li>
                        <li onclick="logoutUser()" style="color: #ff3b30;"><i class="fa-solid fa-right-from-bracket"></i> Logout</li>
                    </ul>
                    </div>
                </div>
            </div>
        </div>

      </div>
    </div>
  </div>

  <div class="mobile-overlay" id="mobileOverlay"></div>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const profileContainer = document.querySelector(".profile-container");
      const signin = document.querySelector(".signin");
      const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;

      if (isLoggedIn) {
        document.body.classList.add("logged-in");
        if(signin) signin.style.display = "none";
        if(profileContainer) profileContainer.style.display = "inline-block";
      } else {
        if(profileContainer) profileContainer.style.display = "none";
        if(signin) signin.style.display = "block";
      }

      profileContainer?.addEventListener("click", (e) => {
        e.stopPropagation();
        profileContainer.classList.toggle("active");
      });

      document.addEventListener("click", (e) => {
        if (profileContainer && !profileContainer.contains(e.target)) {
          profileContainer.classList.remove("active");
        }
      });

      // mobile drawer logic
      const mobileBtn = document.getElementById('mobileMenuBtn');
      const closeBtn = document.getElementById('closeDrawerBtn');
      const navLinks = document.getElementById('navLinks');
      const overlay = document.getElementById('mobileOverlay');

      function toggleMenu() {
        navLinks.classList.toggle('active');
        overlay.classList.toggle('active');
      }

      if(mobileBtn) mobileBtn.addEventListener('click', toggleMenu);
      if(closeBtn) closeBtn.addEventListener('click', toggleMenu);
      if(overlay) overlay.addEventListener('click', toggleMenu);


      // mobile dropdown
      const catToggleBtn = document.querySelector('.cat-btn'); 
      const catDropdown = document.querySelector('.cat-dropdown-menu');

      if(catToggleBtn && catDropdown) {
          catToggleBtn.addEventListener('click', (e) => {
              if (window.innerWidth <= 760) {
                  e.preventDefault();
                  e.stopPropagation();
                  
                  if (catDropdown.style.display === 'block') {
                      catDropdown.style.display = 'none';
                  } else {
                      catDropdown.style.display = 'block';
                  }
              }
          });
      }

      // scroll to products
      const scrollBtn = document.getElementById("scroll-products-btn");
      function scrollToProducts() {
        if(navLinks.classList.contains('active')) toggleMenu(); 

        const target = document.querySelector(".section-title"); 
        const header = document.querySelector(".main-header");
        if (target) {
          const navHeight = header ? header.offsetHeight : 130; 
          const elementPosition = target.getBoundingClientRect().top;
          const offsetPosition = elementPosition + window.pageYOffset - navHeight - 20;
          window.scrollTo({ top: offsetPosition, behavior: "smooth" });
        }
      }
      if (scrollBtn) scrollBtn.addEventListener("click", scrollToProducts);

      loadCartCount();
    });

    async function loadCartCount() {
      try {
        const res = await fetch('get_cart_count.php');
        const data = await res.json();
        const countEl = document.getElementById('cartCount');
        if (countEl) countEl.textContent = data.count || 0;
      } catch (err) { console.error('Error fetching cart count:', err); }
    }

    function logoutUser() {
      sessionStorage.clear();
      window.location.href = "logout.php";
    }

    function goToCategory(cat) {
      window.location.href = `search_results.php?category=${cat}`;
    }
  </script>
</body>
</html>
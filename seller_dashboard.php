<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Seller Dashboard</title>
  <link rel="icon" type="image/png" href="img/only-logo.png">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link rel="stylesheet" href="seller_dashboard.css?v=<?php echo time(); ?>">

</head>
<body>

  <div class="dashboard-container">
    
    <nav class="sidebar">
  <div class="brand">
    <span>🛒 Seller Center</span>
  </div>
  <ul class="nav-links">
    <li class="nav-item active" data-section="dashboard">
      <span>📊</span> Overview
    </li>
    <li class="nav-item" data-section="products">
      <span>📦</span> My Products
    </li>
    <li class="nav-item" data-section="add-product">
      <span>➕</span> Add New Product
    </li>
    <li class="nav-item" data-section="orders">
      <span>🚚</span> Orders
    </li>
    <li class="nav-item" data-section="support">
      <span>💬</span> Support / Admin</li>
  </ul>
</nav>

    <main class="main-content">
      
      <header class="topbar">
        <div class="seller-identity">
          <h3 id="top-shop-name">Shop Name</h3>
          <p id="top-address">Loading Address...</p>
        </div>
        <div class="top-actions">
          <div class="seller-name-display" id="top-seller-name" style="font-size:14px; color: #fff;">User</div>
          <div class="notif-icon">🔔<div class="notif-badge"></div></div>
          <button class="logout-btn" id="logout-btn">Logout</button>
        </div>
      </header>

      <div class="content-area">

        <section id="dashboard-section" class="section active-section">
  <h2 class="section-title">Dashboard Overview</h2>
  
  <div class="stats-grid">
    <div style="margin-top: 25px; background: rgba(88, 166, 255, 0.1); border: 1px solid var(--accent); padding: 15px; border-radius: 8px; display:flex; align-items:center; justify-content:space-between;">
  <div>
    <h3 style="margin:0 0 5px 0; color: var(--accent);">🚀 Pending Orders</h3>
    <p style="margin:0; font-size:13px; color: var(--text-muted);">You have <strong style="color:white;" id="pending-count">0</strong> orders waiting to be processed.</p>
  </div>
  <button onclick="switchSection('orders')" style="background:var(--accent); border:none; padding:8px 16px; border-radius:6px; color:white; cursor:pointer; font-weight:600;">View Orders</button>
</div>
    <div class="stat-card">
      <div class="card-header">
        <h3>Sold Items</h3>
        <select class="card-select" id="filter-sold" onchange="updateStatCard('sold')">
          <option value="all">All Time</option>
          <option value="month" selected>This Month</option>
          <option value="7days">Last 7 Days</option>
          <option value="today">Today</option>
        </select>
      </div>
      <div class="stat-value" id="val-sold">0</div>
      <div class="stat-desc">Delivered orders count</div>
    </div>

    <div class="stat-card">
      <div class="card-header">
        <h3>Earnings (80%)</h3>
        <select class="card-select" id="filter-earn" onchange="updateStatCard('earn')">
          <option value="all">All Time</option>
          <option value="month" selected>This Month</option>
          <option value="7days">Last 7 Days</option>
          <option value="today">Today</option>
        </select>
      </div>
      <div class="stat-value" style="color: var(--success);" id="val-earn">৳0.00</div>
      <div class="stat-desc">Net revenue after fees</div>
    </div>

    <div class="stat-card">
      <div class="card-header">
        <h3>My Products</h3>
        <select class="card-select" id="filter-posts" onchange="updateStatCard('posts')">
          <option value="all" selected>All Posts</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
          <option value="pending">Pending</option>
        </select>
      </div>
      <div class="stat-value" id="val-posts">0</div>
      <div class="stat-desc">Total product listings</div>
    </div>

    <div class="stat-card border-warning">
      <div class="card-header">
        <h3>Low Stock</h3>
      </div>
      <div class="stat-value" style="color: #d29922;" id="val-low">0</div>
      <div class="stat-desc">Products with qty &lt; 3</div>
    </div>

    <div class="stat-card border-danger">
      <div class="card-header">
        <h3>Out of Stock</h3>
      </div>
      <div class="stat-value" style="color: var(--danger);" id="val-out">0</div>
      <div class="stat-desc">Products with qty 0</div>
    </div>

  </div>
</section>

        <section id="products-section" class="section">
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 15px;">
     <h2 class="section-title" style="margin:0; border:none;">My Products</h2>
     <button onclick="switchSection('add-product')" class="btn-submit" style="width:auto; padding:8px 15px; margin-top:0;">+ Add New</button>
  </div>

  <div class="products-controls">
    <input type="text" id="product-search" class="search-input" placeholder="Search by product name...">
    <select id="status-filter" class="filter-select">
  <option value="">All Status</option>
  <option value="pending">Pending</option>
  <option value="approved">Approved</option>
  <option value="rejected">Rejected</option>
  <option value="denied">Denied</option>
  <option disabled>──────────</option>
  <option value="low_stock">Low Stock (&lt; 3)</option>
  <option value="out_of_stock">Out of Stock (0)</option>
</select>
  </div>

  <div id="products-container" class="products-grid"></div>
</section>

        <section id="add-product-section" class="section">
          <h2 class="section-title" id="form-header">Add New Product</h2>
          
          <div class="form-container">
            <form id="product-form" enctype="multipart/form-data">
              <input type="hidden" name="post_id" id="edit_post_id" value="">
              
              <div class="form-group">
                <label>Product Name</label>
                <input type="text" name="product_name" id="p_name" required>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label>Price</label>
                  <input type="number" name="product_price" id="p_price" required>
                </div>
                <div class="form-group">
                  <label>Discount (%)</label>
                  <input type="number" name="discount_percent" id="p_discount" value="0">
                </div>
                <div class="form-group">
                   <label>Quantity</label>
                   <input type="number" name="quantity" id="p_qty" required>
                </div>
              </div>

              <div class="form-row">
                 <div class="form-group">
                   <label>Colors</label>
                   <input type="text" name="colors" id="p_colors" placeholder="Red, Blue...">
                 </div>
                 <div class="form-group">
                   <label>Sizes</label>
                   <input type="text" name="sizes" id="p_sizes" placeholder="S, M, L...">
                 </div>
              </div>

              <div class="form-group">
                <label>Category Tags</label>
                <input type="text" name="categories" id="p_cats" placeholder="Electronics, Men, etc.">
              </div>

              <div class="form-group">
                <label>Express Delivery?</label>
                <select name="express_delivery" id="p_express">
                  <option value="0">No</option>
                  <option value="1">Yes</option>
                </select>
              </div>

              <div class="form-group">
                <label>Features / Description</label>
                <textarea name="features" id="p_features" rows="5"></textarea>
              </div>

              <div class="form-group">
                <label>Product Images (Max 5)</label>
                <input type="file" name="product_images[]" id="file-input" multiple accept="image/*">
                <div class="preview-area" id="img-preview-box"></div>
              </div>

              <div class="form-group">
                <label>Banner Images (Max 3)</label>
                <input type="file" name="banners[]" id="banner-input" multiple accept="image/*">
                <div class="preview-area" id="banner-preview-box"></div>
              </div>

              <button type="submit" class="btn-submit" id="submit-btn">Publish Product</button>
              <button type="button" class="btn-submit" style="background:#555; margin-top:10px; display:none;" id="cancel-edit-btn">Cancel Edit</button>
            </form>
          </div>
        </section>

        <section id="orders-section" class="section">
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 15px;">
     <h2 class="section-title" style="margin:0; border:none;">Order History</h2>
  </div>

  <div class="products-controls">
    <input type="text" id="order-search" class="search-input" placeholder="Search Order ID or Product Name...">
    <select id="order-filter" class="filter-select">
      <option value="">All Orders</option>
      <option value="pending">Pending</option>
      <option value="delivered">Delivered</option>
      <option value="failed">Failed</option>
    </select>
  </div>

  <div id="orders-list">
     </div>
</section>

<section id="support-section" class="section">
  <h2 class="section-title">Message Admin</h2>
  <div class="chat-container" style="display:flex; flex-direction:column; height:70vh; background:var(--bg-panel); border:1px solid var(--border); border-radius:12px; overflow:hidden;">
    <div id="chat-window" style="flex:1; overflow-y:auto; padding:20px; display:flex; flex-direction:column; gap:10px;">
       </div>
    <div style="padding:15px; border-top:1px solid var(--border); display:flex; gap:10px; background:var(--bg-dark);">
       <input type="text" id="msg-input" placeholder="Type your request..." style="flex:1; background:var(--bg-panel); border:1px solid var(--border); color:white; padding:12px; border-radius:6px;">
       <button id="send-msg-btn" class="btn-submit" style="width:auto; margin:0;">Send</button>
    </div>
  </div>
</section>

      </div>
    </main>
  </div>

  <script src="seller_dashboard.js?v=<?php echo time(); ?>"></script>
</body>
</html>
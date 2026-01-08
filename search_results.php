<?php
session_start();
$query = isset($_GET['query']) ? trim($_GET['query']) : '';
$categoryFromUrl = isset($_GET['category']) ? trim($_GET['category']) : '';
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Results for <?php echo htmlspecialchars($query); ?></title>
<link rel="icon" type="image/png" href="img/only-logo.png">
<link rel="stylesheet" href="search_results.css?v=<?php echo time(); ?>">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="section-title">Results for: <b><?php echo htmlspecialchars($query); ?></b></div>

<div class="search-container">
  <div class="left-col">
    <div class="sidebar-box">
      <h4>Sort by</h4>
      <div class="custom-select-wrapper">
          <select id="sort-select">
            <option value="relevance">Relevance</option>
            <option value="newest">Newest Arrivals</option>
            <option value="price_asc">Price: Low to High</option>
            <option value="price_desc">Price: High to Low</option>
          </select>
      </div>
    </div>

    <div class="sidebar-box">
      <h4>Categories</h4>
      <div id="category-list"></div>
      <button id="toggle-cats" style="display:none;">Show More +</button>
    </div>
  </div>

  <div class="main-col">
    <div id="product-grid" class="product-grid">
        <div id="main-loader" class="loader-container">
            <i class="fas fa-spinner fa-spin" style="font-size:30px; margin-bottom:15px; color:#00aaff;"></i><br>Loading products...
        </div>
    </div>
    <div class="pagination" id="pagination"></div>
  </div>
</div>

<div class="recommended-section" style="display:none;">
    <h3>You May Also Like</h3>
    <div class="recommended-grid" id="recommended-grid"></div>
    
    <button id="rec-show-more-btn" class="show-more-rec" onclick="triggerRecAutoScroll()">Show More Recommendations</button>
    
    <div id="rec-loader" style="text-align:center; padding:20px; display:none; color:#777;">Loading more...</div>
    <div id="rec-end-msg" style="text-align:center; padding:20px; display:none; color:#777;">🎉 End of recommendations</div>
</div>

<script>
  const initialQuery = <?php echo json_encode($query); ?>;
  const initialCategory = <?php echo json_encode($categoryFromUrl); ?>;

  // cart logic
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.add-cart-btn');
    if (btn) {
      e.preventDefault();
      e.stopPropagation(); 
      
      const productId = btn.dataset.id;
      const payload = { productId: parseInt(productId), qty: 1, color: '', size: '' };

      // start animation
      btn.classList.add('loading');
      const originalContent = '🛒';
      btn.innerHTML = ''; 

      try {
        const res = await fetch('add_to_cart.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();

        // stop animation
        btn.classList.remove('loading');

        if (data.success) {
          btn.classList.add('success');
          btn.innerHTML = '<span style="font-weight:bold;">✔</span>';
          if(typeof loadCartCount === 'function') loadCartCount(); 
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
  });

// main search variables
let page = 1;
let perPage = 12;
let totalPages = 1;
let sort = 'relevance';
let category = '';

const grid = document.getElementById('product-grid');
const mainLoader = document.getElementById('main-loader');
const paginationEl = document.getElementById('pagination');
const sortSelect = document.getElementById('sort-select');
const catList = document.getElementById('category-list');
const moreCatsBtn = document.getElementById('toggle-cats');

// recommended variables
const recSection = document.querySelector('.recommended-section');
const recGrid = document.getElementById('recommended-grid');
const recLoader = document.getElementById('rec-loader');
const recShowMoreBtn = document.getElementById('rec-show-more-btn');
const recEndMsg = document.getElementById('rec-end-msg');

let recPage = 1;
let recLimit = 10; 
let recTotalLoaded = 0;
let recLoading = false;
let recFinished = false;
const REC_BATCH_LIMIT = 30; 
let recCurrentBatchMax = REC_BATCH_LIMIT; 

function escapeHtml(t) {
  return t.replace(/[&<>"']/g, m => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[m]));
}

// set initial category
if (initialCategory) category = initialCategory.trim().toLowerCase();


// main search logic
function fetchResults() {
  grid.style.opacity = '0.5';
  mainLoader.style.display = 'block';

  const cleanCategory = category ? category.trim().toLowerCase() : '';
  const cleanQuery = (initialQuery || '').trim().toLowerCase();

  const params = new URLSearchParams({
    query: cleanQuery,
    sort: sort,
    category: cleanCategory,
    page: page,
    limit: perPage
  });

  fetch(`search_fetch_products.php?${params.toString()}`)
    .then(r => r.json())
    .then(data => {
      grid.style.opacity = '1';
      mainLoader.style.display = 'none';
      
      renderProducts(data.products || [], grid);
      renderPagination(data.total, data.limit);
      
      if (catList.innerHTML === '') renderCategories(data.categories || []);
      
      highlightActiveCategory();
      
      const containerTop = document.querySelector('.search-container').offsetTop - 150;
      window.scrollTo({ top: containerTop, behavior: 'smooth' });
    })
    .catch(err => {
      console.error('Fetch error:', err);
      mainLoader.style.display = 'none';
      grid.innerHTML = '<div style="text-align:center; padding:20px;">Error loading products.</div>';
    });
}


// recommended section logic
function initRecommended() {
    recLoading = true;
    fetchRecommendedBatch();
    window.addEventListener('scroll', handleRecScroll);
}

function fetchRecommendedBatch() {
    const cleanCategory = category ? category.trim().toLowerCase() : '';
    
    fetch(`search_fetch_products.php?recommended_page=${recPage}&category=${cleanCategory}&limit=${recLimit}`)
        .then(r => r.json())
        .then(data => {
            if (data.recommended && data.recommended.length > 0) {
                recSection.style.display = 'block';
                renderProducts(data.recommended, recGrid);
                recTotalLoaded += data.recommended.length;
            } else {
                recFinished = true;
                if(recTotalLoaded > 0) recEndMsg.style.display = 'block';
            }
            recLoading = false;
            recLoader.style.display = 'none';
        })
        .catch(err => {
            recLoading = false;
            recLoader.style.display = 'none';
        });
}

function handleRecScroll() {
    if (recLoading || recFinished) return;
    if (recTotalLoaded >= recCurrentBatchMax) {
        recShowMoreBtn.style.display = 'block';
        return;
    }
    if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 400) {
        recLoading = true;
        recLoader.style.display = 'block';
        recPage++;
        setTimeout(fetchRecommendedBatch, 200); 
    }
}

function triggerRecAutoScroll() {
    recCurrentBatchMax += REC_BATCH_LIMIT;
    recShowMoreBtn.style.display = 'none';
    recLoading = true;
    recLoader.style.display = 'block';
    recPage++;
    fetchRecommendedBatch();
}


// shared renderer
function renderProducts(items, container) {
  if (container === grid) {
      container.innerHTML = '';
      container.appendChild(mainLoader); 
  }

  if (!items.length && container === grid) {
    container.innerHTML = '<div style="text-align:center; padding:40px; color:#777; grid-column:1/-1;">No products found.</div>';
    return;
  }

  items.forEach((p, index) => {
    // get values calculated from backend (search_fetch_products.php)
    const originalPrice = parseFloat(p.price);
    const finalPrice = parseFloat(p.final_price);
    const totalDiscountPercent = parseInt(p.total_discount_display);
    
    // logic check
    const hasDiscount = (finalPrice < originalPrice);
    
    const sold = parseInt(p.sold) || 0;
    const rating = parseFloat(p.rating) || 0; 

    const wrapper = document.createElement('div');
    wrapper.classList.add('tile-wrapper');
    wrapper.style.animationDelay = `${index * 50}ms`;

    const fullStars = Math.floor(rating);
    const halfStar = rating - fullStars >= 0.5;
    let starsHTML = '';
    for (let i = 1; i <= 5; i++) {
      if (i <= fullStars) starsHTML += '<span class="star full">★</span>';
      else if (halfStar && i === fullStars + 1) starsHTML += '<span class="star half">★</span>';
      else starsHTML += '<span class="star empty">★</span>';
    }

    const tileHTML = `
      <div class="product-tile">
        <a href="productpage.php?id=${p.id}" style="display:block; height:100%;">
            
            <div class="img-wrapper">
                <img src="${p.image}" alt="${escapeHtml(p.title)}" loading="lazy">
                
                ${hasDiscount ? `<span class="discount-badge">-${totalDiscountPercent}%</span>` : ''}
                
                ${sold > 0 ? `<span class="sold-badge">Sold ${sold}</span>` : ''}
            </div>

            <div class="product-info-padding">
                <div class="product-title">${escapeHtml(p.title)}</div>

                <div class="product-price">
                    ${hasDiscount 
                      ? `<span style="color:#e63946;">৳${finalPrice.toFixed(2)}</span> <span class="product-original-price">৳${originalPrice.toFixed(2)}</span>`
                      : `<span style="color:#2a9d8f;">৳${originalPrice.toFixed(2)}</span>`
                    }
                </div>

                <div class="rating-line">
                    ${starsHTML}
                    <span class="rating-number">(${rating.toFixed(1)})</span>
                </div>
            </div>

            <button class="add-cart-btn" data-id="${p.id}" title="Add to Cart">🛒</button>
        </a>
      </div>
    `;

    wrapper.innerHTML = tileHTML;
    container.appendChild(wrapper);
  });
}

function renderPagination(total, limit) {
  totalPages = Math.ceil(total / limit);
  paginationEl.innerHTML = '';
  if (totalPages <= 1) return;
  
  for (let i = 1; i <= totalPages; i++) {
    const btn = document.createElement('button');
    btn.textContent = i;
    if (i === page) btn.classList.add('active');
    btn.addEventListener('click', () => {
      page = i;
      fetchResults();
    });
    paginationEl.appendChild(btn);
  }
}

function renderCategories(cats) {
  const showCount = 6;
  let hidden = [];
  catList.innerHTML = '';

  cats.forEach((c, i) => {
    const div = document.createElement('div');
    div.className = 'category-item';
    div.textContent = c;
    
    div.addEventListener('click', () => {
      category = (category === c.trim().toLowerCase()) ? '' : c.trim().toLowerCase();
      page = 1;
      fetchResults();
    });
    
    catList.appendChild(div);
    if (i >= showCount) {
        div.style.display = 'none';
        hidden.push(div);
    }
  });

  if (hidden.length > 0) {
    moreCatsBtn.style.display = 'inline-block';
    let expanded = false;
    moreCatsBtn.onclick = () => {
      expanded = !expanded;
      if (expanded) catList.classList.add('expanded');
      else catList.classList.remove('expanded');

      hidden.forEach(d => d.style.display = expanded ? 'flex' : 'none');
      moreCatsBtn.textContent = expanded ? 'Show Less ▲' : 'Show More +';
    };
  }
}

function highlightActiveCategory() {
  document.querySelectorAll('.category-item').forEach(ci => {
    const text = ci.textContent.trim().toLowerCase();
    if (category && text === category) ci.classList.add('active');
    else ci.classList.remove('active');
  });
}

sortSelect.onchange = () => {
  sort = sortSelect.value;
  page = 1;
  fetchResults();
};

window.onload = () => {
    fetchResults();
    initRecommended();
};
</script>
<?php include 'scroll-button.php'; ?>
<?php include 'footer.php'; ?>
</body>
</html>
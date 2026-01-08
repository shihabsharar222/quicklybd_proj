<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>More to Buy</title>
  <link rel="stylesheet" href="product_section.css?v=<?php echo time(); ?>">
</head>

<body>

  <h2 class="section-title">More to Buy</h2>

  <div id="product-grid" class="product-grid"></div>

  <button id="show-more-btn" class="show-more" onclick="loadMoreBatch()">Show More Products</button>

  <script>
    const LOAD_CHUNK_SIZE = 10;
    const BATCH_LIMIT = 80;

    let allProducts = [];
    let displayedCount = 0;
    let currentBatchMax = BATCH_LIMIT;
    let isLoading = false;
    let allDataExhausted = false;

    const grid = document.getElementById('product-grid');
    const showMoreBtn = document.getElementById('show-more-btn');

    function loadProducts() {
      fetch('fetch_products.php')
        .then(response => {
          if (!response.ok) throw new Error("Network response was not ok");
          return response.json();
        })
        .then(products => {
          if (!Array.isArray(products)) throw new Error("Invalid data format");
          allProducts = products;
          displayNextChunk();
          window.addEventListener('scroll', handleScroll);
        })
        .catch(err => {
          console.warn("Backend fetch failed, using mock data:", err);
          allProducts = Array.from({
            length: 50
          }, (_, i) => ({
            id: i + 1,
            title: "Product " + (i + 1),
            price: (Math.random() * 1000).toFixed(0),
            discount_percent: i % 3 == 0 ? 10 : 0,
            image: "img/default.jpg",
            rating: 4.5,
            sold: 10
          }));
          displayNextChunk();
          window.addEventListener('scroll', handleScroll);
        });
    }

    // render logic
    function displayNextChunk() {
      if (allDataExhausted) return;

      if (displayedCount >= currentBatchMax) {
        showMoreBtn.style.display = 'block';
        isLoading = false;
        return;
      }

      const nextEnd = displayedCount + LOAD_CHUNK_SIZE;
      const slice = allProducts.slice(displayedCount, nextEnd);

      if (slice.length === 0) {
        allDataExhausted = true;
        showMoreBtn.style.display = 'none';
        showEndMessage();
        return;
      }


slice.forEach((p, index) => {
  const originalPrice = parseFloat(p.price);
  const finalPrice = p.final_price ? parseFloat(p.final_price) : originalPrice;
  const hasDiscount = finalPrice < originalPrice;
  const displayBadgePercent = p.total_discount_display || 0;

  const wrapper = document.createElement('div');
  wrapper.classList.add('tile-wrapper');
  wrapper.style.animationDelay = `${index * 50}ms`;

  const tileHTML = `
    <div class="product-tile" onclick="window.location.href='productpage.php?id=${p.id}'">
      
      <div class="img-wrapper">
        <img loading="lazy" src="${p.image}" alt="${p.title}" onerror="this.src='img/default.jpg'">
        
        ${hasDiscount ? `<span class="discount-badge">-${displayBadgePercent}%</span>` : ''}
        
        ${p.sold > 0 ? `<span class="sold-badge">Sold ${p.sold}</span>` : ''}
      </div>

      <div class="product-info-padding">
          <div class="product-title">${p.title}</div>
          <div class="product-price">
          ${hasDiscount
              ? `<span>৳${finalPrice.toFixed(0)}</span> <span class="product-original-price">৳${originalPrice.toFixed(0)}</span>`
              : `<span>৳${originalPrice.toFixed(0)}</span>`
          }
          </div>
          <div class="rating-line">
          ${generateStars(p.rating)}
          <span class="rating-number">(${parseFloat(p.rating).toFixed(1)})</span>
          </div>
      </div>

      <button class="add-cart-btn" onclick="addToCart(event, ${p.id})" title="Add to Cart">🛒</button>
    </div>
  `;

  wrapper.innerHTML = tileHTML;
  grid.appendChild(wrapper);
});

      displayedCount += slice.length;
      isLoading = false;

      if (displayedCount >= allProducts.length) {
        allDataExhausted = true;
        showMoreBtn.style.display = 'none';
        showEndMessage();
      }
    }

    function handleScroll() {
      if (isLoading || allDataExhausted) return;
      if (displayedCount >= currentBatchMax) return;
      if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 500) {
        isLoading = true;
        setTimeout(displayNextChunk, 200);
      }
    }

    function loadMoreBatch() {
      currentBatchMax += BATCH_LIMIT;
      showMoreBtn.style.display = 'none';
      isLoading = true;
      displayNextChunk();
    }

    function generateStars(rating) {
      const r = parseFloat(rating) || 0;
      const full = Math.floor(r);
      const half = r - full >= 0.5;
      let html = '';
      for (let i = 1; i <= 5; i++) {
        if (i <= full) html += '<span class="star full">★</span>';
        else if (half && i === full + 1) html += '<span class="star half">★</span>';
        else html += '<span class="star empty">★</span>';
      }
      return html;
    }

    function showEndMessage() {
      if (!document.querySelector('.no-more-products')) {
        const msg = document.createElement('div');
        msg.className = 'no-more-products';
        msg.textContent = "🎉 You've reached the end!";
        grid.parentNode.appendChild(msg);
      }
    }

    async function addToCart(event, productId) {
      event.stopPropagation();
      const btn = event.currentTarget;
      btn.classList.add('loading');
      const originalContent = '🛒';
      btn.innerHTML = '';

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
        console.error(err);
        btn.classList.remove('loading');
        btn.innerHTML = originalContent;
      }
    }

    loadProducts();
  </script>

</body>

</html>
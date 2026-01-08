<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Categories</title>
  <style>
    .category-container {
      width: 100%;
      max-width: 1280px;
      margin: 30px auto 20px;
      padding: 0 15px;
      display: flex;
      align-items: center;
    }

    .category-container h1 {
      font-size: 24px;
      font-weight: 700;
      color: #222;
      margin: 0;
      position: relative;
      padding-left: 15px;
    }

    .category-container h1::before {
      content: '';
      position: absolute;
      left: 0;
      top: 50%;
      transform: translateY(-50%);
      width: 5px;
      height: 25px;
      background-color: #007bff;
      border-radius: 3px;
    }

    .category-section {
      width: 100%;
      max-width: 1280px;
      margin: 0 auto;
      padding: 0 15px;
      box-sizing: border-box;
    }

    .category-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
      gap: 15px;
    }

    .category-tile {
      background: #fff;
      border-radius: 16px;
      position: relative;
      overflow: hidden;
      cursor: pointer;
      text-align: center;
      padding: 2px;
      transition: transform 0.3s ease;
      height: 170px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }

    .category-tile::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(45deg, #ff0000, #ff7300, #fffb00, #48ff00, #00ffd5, #002bff, #7a00ff, #ff00c8, #ff0000);
      background-size: 400%;
      z-index: 0;
      opacity: 0;
      transition: opacity 0.3s ease;
      animation: glowing 20s linear infinite;
      border-radius: 16px;
    }

    @keyframes glowing {
      0% {
        background-position: 0 0;
      }

      50% {
        background-position: 400% 0;
      }

      100% {
        background-position: 0 0;
      }
    }

    .category-tile:hover {
      transform: translateY(-5px);
    }

    .category-tile:hover::before {
      opacity: 1;
    }

    .tile-inner {
      background: #fff;
      width: 100%;
      height: 100%;
      border-radius: 14px;
      position: relative;
      z-index: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 15px;
      box-sizing: border-box;
    }

    .tile-inner img {
      width: 80px;
      height: 80px;
      object-fit: contain;
      margin-bottom: 15px;
      transition: transform 0.3s ease;
    }

    .category-tile:hover img {
      transform: scale(1.1);
    }

    .tile-inner p {
      font-size: 14px;
      font-weight: 600;
      color: #333;
      margin: 0;
      line-height: 1.2;
    }

    @media (max-width: 768px) {
      .category-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
      }

      .category-tile {
        height: 150px;
      }

      .tile-inner {
        padding: 10px;
      }

      .tile-inner img {
        width: 60px;
        height: 60px;
        margin-bottom: 10px;
      }

      .tile-inner p {
        font-size: 12px;
      }
    }
  </style>
</head>

<body>

  <div class="category-container">
    <h1>Categories</h1>
  </div>

  <div class="category-section">
    <div class="category-grid">
      <div class="category-tile" onclick="goToCategory('watch')">
        <div class="tile-inner">
          <img src="img/watches.png" alt="Watches">
          <p>Watches</p>
        </div>
      </div>
      <div class="category-tile" onclick="goToCategory('smartphone')">
        <div class="tile-inner">
          <img src="img/smartphones.png" alt="Phones">
          <p>Phones</p>
        </div>
      </div>
      <div class="category-tile" onclick="goToCategory('laptop')">
        <div class="tile-inner">
          <img src="img/laptops.png" alt="Laptops">
          <p>Laptops</p>
        </div>
      </div>
      <div class="category-tile" onclick="goToCategory('audio')">
        <div class="tile-inner">
          <img src="img/audios.png" alt="Audio">
          <p>Audio</p>
        </div>
      </div>
      <div class="category-tile" onclick="goToCategory('camera')">
        <div class="tile-inner">
          <img src="img/cameras.png" alt="Cameras">
          <p>Cameras</p>
        </div>
      </div>
      <div class="category-tile" onclick="goToCategory('cloth')">
        <div class="tile-inner">
          <img src="img/cloths.png" alt="Clothing">
          <p>Clothing</p>
        </div>
      </div>
      <div class="category-tile" onclick="goToCategory('shoe')">
        <div class="tile-inner">
          <img src="img/footwears.png" alt="Shoes">
          <p>Shoes</p>
        </div>
      </div>
      <div class="category-tile" onclick="goToCategory('home')">
        <div class="tile-inner">
          <img src="img/home-appliences.png" alt="Appliances">
          <p>Appliances</p>
        </div>
      </div>
      <div class="category-tile" onclick="goToCategory('toy')">
        <div class="tile-inner">
          <img src="img/toys.png" alt="Toys">
          <p>Toys</p>
        </div>
      </div>
      <div class="category-tile" onclick="goToCategory('book')">
        <div class="tile-inner">
          <img src="img/books.png" alt="Books">
          <p>Books</p>
        </div>
      </div>
      <div class="category-tile" onclick="goToCategory('food')">
        <div class="tile-inner">
          <img src="img/groceries.png" alt="Groceries">
          <p>Groceries</p>
        </div>
      </div>
    </div>
  </div>

  <script>
    function goToCategory(...categories) {
      const joined = categories.map(c => c.trim().toLowerCase()).join(',');
      window.location.href = `search_results.php?category=${joined}`;
    }
  </script>

</body>

</html>
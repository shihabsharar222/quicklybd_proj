<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <title>Search</title>
  <style>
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

    .search-wrapper {
      position: relative;
      width: 50px;
      height: 50px;
      margin: 0 10px;
      z-index: 2000;
      display: flex;
      align-items: center;
      justify-content: flex-end;
    }

    .search {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      position: absolute;
      right: 0;
      padding: 3px;
      border-radius: 50px;
      transition: width 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55);
      width: 50px;
      height: 50px;
      box-sizing: border-box;
      background: transparent;
      z-index: 2001;
      overflow: hidden;
    }

    .search-wrapper.active .search {
      width: 300px;
      background: #fff;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .search::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(45deg, #ff0000, #ff7300, #fffb00, #48ff00, #00ffd5, #002bff, #7a00ff, #ff00c8, #ff0000);
      background-size: 400%;
      z-index: -2;
      border-radius: 50px;
      opacity: 0;
      transition: opacity 0.3s ease;
      animation: glowing 20s linear infinite;
    }

    .search::after {
      content: "";
      position: absolute;
      top: 2px;
      left: 2px;
      right: 2px;
      bottom: 2px;
      background: #f1f3f4;
      border-radius: 50px;
      z-index: -1;
      transition: background 0.3s ease;
    }

    .search-wrapper.active .search::before {
      opacity: 1;
    }

    .search-wrapper.active .search::after {
      background: #fff;
    }

    .search-input {
      font-family: 'Poppins', sans-serif;
      font-size: 15px;
      color: #333;
      margin-left: 15px;
      outline: none;
      border: none;
      background: transparent;

      width: 0;
      opacity: 0;
      transition: all 0.3s ease;

      position: relative;
      z-index: 2;
    }

    .search-wrapper.active .search-input {
      width: 100%;
      opacity: 1;
      flex: 1;
      margin-right: 5px;
    }

    .search-btn {
      position: relative;
      background: #237f8f;
      color: white;
      border: none;
      border-radius: 50%;
      width: 42px;
      height: 42px;
      flex-shrink: 0;
      cursor: pointer;
      z-index: 2;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: transform 0.3s ease;
      margin: 0;
    }

    .search-btn:hover {
      background: #217685ff;
      transform: scale(1.05);
    }

    .search-results {
      display: none;
      position: absolute;
      top: 60px;
      right: 0;
      width: 300px;
      background: white;
      border-radius: 12px;
      box-shadow: 0 4px 6px rgba(32, 33, 36, 0.28);
      overflow: hidden;
      border: 1px solid #dfe1e5;
      z-index: 1999;
    }

    .suggestion-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 15px;
      cursor: pointer;
      transition: background 0.1s;
      border-bottom: 1px solid #f1f3f4;
    }

    .suggestion-item:last-child {
      border-bottom: none;
    }

    .suggestion-item:hover {
      background: #f8f9fa;
    }

    .suggestion-item img {
      width: 40px;
      height: 40px;
      object-fit: cover;
      border-radius: 4px;
      background: #eee;
    }

    .suggestion-item span {
      font-size: 14px;
      color: #202124;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .see-all {
      padding: 12px;
      text-align: center;
      font-size: 14px;
      font-weight: 600;
      color: #237f8f;
      background: #f8f9fa;
      cursor: pointer;
      border-top: 1px solid #eee;
    }

    .see-all:hover {
      background: #e8f0fe;
    }

    .no-suggestion {
      padding: 15px;
      text-align: center;
      color: #70757a;
      font-size: 14px;
    }

    @media (max-width: 760px) {
      .search-wrapper.active .search {
        width: 260px;
      }

      .search-results {
        width: 260px;
      }
    }
  </style>
</head>

<body>

  <form id="search-form" class="search-wrapper" action="search_results.php" method="GET" onsubmit="return false;">
    <div class="search">
      <input
        id="search-input"
        name="query"
        class="search-input"
        type="search"
        placeholder="Search..."
        autocomplete="off"
        value="<?php echo isset($_GET['query']) ? htmlspecialchars($_GET['query']) : ''; ?>">

      <button type="button" id="search-btn" class="search-btn">
        <i class="fa-solid fa-magnifying-glass"></i>
      </button>
    </div>
    <div id="search-results" class="search-results"></div>
  </form>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const input = document.getElementById("search-input");
      const resultsBox = document.getElementById("search-results");
      const searchBtn = document.getElementById("search-btn");
      const searchWrapper = document.getElementById("search-form");
      let debounceTimer = null;

      function hideResults() {
        resultsBox.style.display = "none";
        resultsBox.innerHTML = "";
      }

      function showResults() {
        resultsBox.style.display = "block";
      }

      function renderSuggestions(items, query) {
        resultsBox.innerHTML = "";
        if (!items.length) {
          resultsBox.innerHTML = `<div class="no-suggestion">No matches found</div>`;
          showResults();
          return;
        }
        items.forEach((p) => {
          const item = document.createElement("div");
          item.classList.add("suggestion-item");
          item.innerHTML = `
          <img src="${p.image}" alt="">
          <span>${p.title}</span>
        `;
          item.addEventListener("click", () => {
            window.location.href = `productpage.php?id=${p.id}`;
          });
          resultsBox.appendChild(item);
        });
        const seeAll = document.createElement("div");
        seeAll.className = "see-all";
        seeAll.innerHTML = `See all results for "<b>${query}</b>"`;
        seeAll.addEventListener("click", () => {
          window.location.href = `search_results.php?query=${encodeURIComponent(query)}`;
        });
        resultsBox.appendChild(seeAll);
        showResults();
      }

      function fetchSuggestions(query) {
        fetch(`search_suggestions.php?q=${encodeURIComponent(query)}`)
          .then((res) => res.json())
          .then((items) => renderSuggestions(items, query))
          .catch(() => hideResults());
      }

      searchBtn.addEventListener("click", () => {
        const isActive = searchWrapper.classList.contains("active");
        const query = input.value.trim();

        if (!isActive) {
          searchWrapper.classList.add("active");
          input.focus();
        } else if (isActive && query === "") {
          searchWrapper.classList.remove("active");
          hideResults();
        } else {
          triggerSearch();
        }
      });

      document.addEventListener("click", (e) => {
        if (!searchWrapper.contains(e.target)) {
          searchWrapper.classList.remove("active");
          hideResults();
        }
      });

      input.addEventListener("input", () => {
        clearTimeout(debounceTimer);
        const query = input.value.trim();
        if (!query) {
          hideResults();
          return;
        }
        debounceTimer = setTimeout(() => fetchSuggestions(query), 250);
      });

      function triggerSearch() {
        const query = input.value.trim();
        if (query) {
          window.location.href = `search_results.php?query=${encodeURIComponent(query)}`;
        }
      }

      input.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
          e.preventDefault();
          triggerSearch();
        }
      });
    });
  </script>

</body>

</html>
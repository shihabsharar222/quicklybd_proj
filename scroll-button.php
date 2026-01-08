<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

<style>
  :root {
    --scroll-gradient: linear-gradient(135deg, #06b6d4, #0284c7);
    --scroll-shadow: rgba(8, 145, 178, 0.4);
  }

  #scrollBtn {
    position: fixed;
    bottom: 25px;
    right: 25px;
    z-index: 9998;

    width: 50px;
    height: 50px;
    background: var(--scroll-gradient);
    color: #fff;
    border: none;
    border-radius: 50%;
    font-size: 20px;
    cursor: pointer;
    display: none;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 14px var(--scroll-shadow);
    transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.3s ease;
  }

  #scrollBtn:hover {
    transform: scale(1.15) translateY(-2px);
    box-shadow: 0 8px 20px var(--scroll-shadow);
  }

  @media (max-width: 700px) {
    #scrollBtn {
      width: 45px;
      height: 45px;
      font-size: 18px;
      right: 20px;
      bottom: 90px;
    }
  }
</style>

<button id="scrollBtn" title="Scroll">
  <i class="fa-solid fa-arrow-down"></i>
</button>

<script>
  const scrollBtn = document.getElementById("scrollBtn");
  const scrollIcon = scrollBtn.querySelector("i");

  window.addEventListener("scroll", () => {
    const scrolled = window.scrollY;
    const scrollHeight = document.body.scrollHeight - window.innerHeight;

    // show button after scrolling down 300px
    if (scrolled > 300) {
      scrollBtn.style.display = "flex";
    } else {
      scrollBtn.style.display = "none";
    }

    // logic if >50% arrow up <50% arrow down
    if (scrolled > scrollHeight / 2) {
      scrollIcon.className = "fa-solid fa-arrow-up";
      scrollBtn.title = "Scroll to Top";
    } else {
      scrollIcon.className = "fa-solid fa-arrow-down";
      scrollBtn.title = "Scroll to Bottom";
    }
  });

  scrollBtn.addEventListener("click", () => {
    const scrolled = window.scrollY;
    const scrollHeight = document.body.scrollHeight - window.innerHeight;

    if (scrolled > scrollHeight / 2) {
      // go to top
      window.scrollTo({
        top: 0,
        behavior: "smooth"
      });
    } else {
      // go to bottom
      window.scrollTo({
        top: document.body.scrollHeight,
        behavior: "smooth"
      });
    }
  });
</script>
<?php
session_start();
require 'db.php';

// left main banner slider array
$main_banners = [
    [ "image" => "img/sale_banner/pink_sale_banner.png", "action" => "goToCategory('winter')" ],
    [ "image" => "img/hq_banners/hq_grocery_banner2.png", "action" => "goToCategory('food')" ],
    [ "image" => "img/hq_banners/hq_flash_sale_banner1.png", "action" => "window.location.href='on_sale.php" ],
    [ "image" => "img/hq_banners/hq_express_banner2.png", "action" => "window.location.href='express_products.php" ],
    [ "image" => "img/sale_banner/cristmas_sale_banner.png", "action" => "window.location.href='on_sale.php" ],
    [ "image" => "img/sale_banner/black_friday_sale_banner.png", "action" => "window.location.href='on_sale.php" ],
];

// right top fixed banner (single item)
$right_top_banner = [
    "image" => "img/sale_banner/express_van_banner.png", 
    "action" => "window.location.href='express_products.php'"
];

// right bottom slider array
$right_bottom_banners = [
    [ "image" => "img/sale_banner/elecrtonic_green_banner.png", "action" => "goToCategory('electronics')" ],
    [ "image" => "img/express_banners/all_banner3.png", "action" => "goToCategory('all')" ],
    [ "image" => "img/grocery-banner.png", "action" => "goToCategory('food')" ]
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <title>QuicklyBD</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #fcfcfc;
            margin-top: 85px; 
        }

        .main-container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .hero-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            height: 300px;
            margin-bottom: 40px;
        }

        .banner-box {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            background: #fff;
            z-index: 1; 
        }

        .banner-box:hover {
            transform: scale(1.025); 
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            z-index: 5; 
        }

        .hero-left {
            height: 100%;
            width: 100%;
        }

        .hero-right {
            display: flex;
            flex-direction: column;
            gap: 20px;
            height: 100%;
        }

        .hero-right-top, .hero-right-bottom {
            flex: 1; 
            width: 100%;
            position: relative;
        }

        .wrapper { width: 100%; height: 100%; overflow: hidden; }
        .wrapper-holder {
            display: flex;
            height: 100%;
            width: 100%;
            transition: transform 0.6s cubic-bezier(0.25, 1, 0.5, 1);
        }

        .slider-img {
            min-width: 100%;
            height: 100%;
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
            cursor: pointer;
            background-size: 100% 100%;
        }

        .static-img {
            width: 100%;
            height: 100%;
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
            cursor: pointer;
            background-size: 100% 100%;
        }

        .arrow-buttons {
            position: absolute; width: 100%; top: 50%;
            transform: translateY(-50%);
            display: flex; justify-content: space-between;
            padding: 0 10px; pointer-events: none;
            opacity: 0; transition: opacity 0.3s;
            z-index: 10;
        }
        
        .banner-box:hover .arrow-buttons { opacity: 1; }

        .arrow {
            pointer-events: auto; 
            cursor: pointer;
            font-size: 2.5rem; 
            color: rgba(255, 255, 255, 0.7); 
            background: transparent; 
            width: auto; height: auto;
            padding: 0 10px;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.3s ease;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .arrow:hover { 
            transform: scale(1.2); 
            color: #fff; 
            text-shadow: 0 2px 15px rgba(0,0,0,0.5);
        }

        .dots {
            position: absolute; bottom: 15px; width: 100%;
            text-align: center; z-index: 10;
        }
        .dot {
            display: inline-block; height: 8px; width: 8px;
            margin: 0 4px; background-color: rgba(255, 255, 255, 0.5);
            border-radius: 50%; cursor: pointer; transition: all 0.3s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .dot.active {
            background-color: #fff; transform: scale(1.3);
            box-shadow: 0 2px 5px rgba(0,0,0,0.3);
        }

        @media (max-width: 900px) {
            .hero-section {
                grid-template-columns: 1fr; 
                height: auto;
            }
            .hero-left { height: 350px; }
            .hero-right { 
                height: 200px; 
                flex-direction: row; 
            }
        }

        @media (max-width: 760px) {
            .main-container { padding: 0 10px; }
            .hero-section { gap: 15px; }
            
            .hero-left { height: 200px; }
            
            .hero-right { 
                flex-direction: column; 
                height: auto; 
                gap: 15px; 
            }
            .hero-right-top, .hero-right-bottom { height: 160px; }
            .arrow-buttons { opacity: 1; }
            .arrow { font-size: 1.8rem; }
        }
    </style>
</head>

<body>

    <?php include 'navbar.php'; ?>

    <div class="main-container">
        
        <div class="hero-section">
            
            <div class="banner-box hero-left" id="main-slider">
                <div class="wrapper">
                    <div class="wrapper-holder">
                        <?php foreach ($main_banners as $banner): ?>
                            <div class="slider-img"
                                 style="background-image: url('<?= htmlspecialchars($banner['image']) ?>');"
                                 onclick="<?= $banner['action'] ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="arrow-buttons">
                    <span class="arrow left"><i class="fa-solid fa-angle-left"></i></span>
                    <span class="arrow right"><i class="fa-solid fa-angle-right"></i></span>
                </div>
                <div class="dots">
                    <?php foreach ($main_banners as $index => $banner): ?>
                        <span class="dot <?= $index === 0 ? 'active' : '' ?>" data-index="<?= $index ?>"></span>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="hero-right">
                
                <div class="banner-box hero-right-top">
                    <div class="static-img"
                         style="background-image: url('<?= htmlspecialchars($right_top_banner['image']) ?>');"
                         onclick="<?= $right_top_banner['action'] ?>">
                    </div>
                </div>

                <div class="banner-box hero-right-bottom" id="sub-slider">
                    <div class="wrapper">
                        <div class="wrapper-holder">
                            <?php foreach ($right_bottom_banners as $banner): ?>
                                <div class="slider-img"
                                     style="background-image: url('<?= htmlspecialchars($banner['image']) ?>');"
                                     onclick="<?= $banner['action'] ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="arrow-buttons">
                        <span class="arrow left"><i class="fa-solid fa-angle-left"></i></span>
                        <span class="arrow right"><i class="fa-solid fa-angle-right"></i></span>
                    </div>
                    <div class="dots">
                        <?php foreach ($right_bottom_banners as $index => $banner): ?>
                            <span class="dot <?= $index === 0 ? 'active' : '' ?>" data-index="<?= $index ?>"></span>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div> </div> <?php include 'category_section.php'; ?>
        <br>
        <?php include 'product_section.php'; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {

            function initSlider(containerId, autoSlideTime) {
                const container = document.getElementById(containerId);
                if (!container) return;

                const slidesWrapper = container.querySelector('.wrapper-holder');
                const dots = container.querySelectorAll('.dot');
                const arrowLeft = container.querySelector('.arrow.left');
                const arrowRight = container.querySelector('.arrow.right');

                let index = 0;
                let totalSlides = dots.length;
                let slideInterval;
                
                // variable to track direction: 1 = moving right, -1 = moving left
                let slideDirection = 1; 

                function updateSlide() {
                    slidesWrapper.style.transform = `translateX(-${index * 100}%)`;
                    dots.forEach(d => d.classList.remove('active'));
                    if (dots[index]) dots[index].classList.add('active');
                }

                // automatic scrolling
                function autoPlay() {
                    if (index >= totalSlides - 1) {
                        slideDirection = -1;
                    } 
                    else if (index <= 0) {
                        slideDirection = 1;
                    }
                    index += slideDirection;
                    updateSlide();
                }

                // manual next button 
                function nextSlide() {
                    if (index < totalSlides - 1) {
                        index++;
                    } else {
                        index = 0; 
                    }
                    updateSlide();
                    if(index === 0) slideDirection = 1;
                }

                // manual prev button
                function prevSlide() {
                    if (index > 0) {
                        index--;
                    } else {
                        index = totalSlides - 1;
                    }
                    updateSlide();
                    if(index === totalSlides - 1) slideDirection = -1;
                }

                function startTimer() {
                    clearInterval(slideInterval);
                    slideInterval = setInterval(autoPlay, autoSlideTime); 
                }

                if (arrowRight) arrowRight.addEventListener('click', () => {
                    nextSlide();
                    startTimer();
                });

                if (arrowLeft) arrowLeft.addEventListener('click', () => {
                    prevSlide();
                    startTimer();
                });

                dots.forEach((dot, i) => {
                    dot.addEventListener('click', () => {
                        index = i;
                        if(index === totalSlides - 1) slideDirection = -1;
                        if(index === 0) slideDirection = 1;
                        
                        updateSlide();
                        startTimer();
                    });
                });

                container.addEventListener('mouseenter', () => clearInterval(slideInterval));
                container.addEventListener('mouseleave', startTimer);

                updateSlide();
                startTimer();
            }

            initSlider('main-slider', 5000);
            initSlider('sub-slider', 6500);
        });

        function logoutUser() {
            sessionStorage.clear();
            window.location.href = "logout.php";
        }
    </script>

    <?php include 'chat_button.php'; ?>
    <?php include 'scroll-button.php'; ?>
    <?php include 'footer.php'; ?>
</body>

</html>
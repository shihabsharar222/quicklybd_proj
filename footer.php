<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Footer</title>
  <style>
    .footer {
      background-color: #f8f9fa;
      border-top: 1px solid #eaeaea;
      margin-top: 60px;
      padding: 60px 0 30px;
      font-family: "Poppins", sans-serif;
      color: #333;
    }

    .footer-container {
      width: 100%;
      max-width: 1280px;
      margin: 0 auto;
      padding: 0 20px;
      box-sizing: border-box;
    }

    .footer-top {
      display: flex;
      justify-content: space-between;
      gap: 40px;
      flex-wrap: wrap;
      margin-bottom: 40px;
    }

    .footer-section h4 {
      font-size: 14px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 15px;
      color: #888;
    }

    .footer-section img {
      height: 45px;
      object-fit: contain;
    }

    .footer-divider {
      border: 0;
      border-top: 1px solid #e0e0e0;
      margin-bottom: 40px;
    }

    .footer-main {
      display: grid;
      grid-template-columns: 1.5fr 1fr 1fr 1fr;
      gap: 40px;
    }

    .brand-col h3 {
      margin-top: 0;
      font-size: 22px;
      color: #000;
    }

    .brand-col p {
      color: #666;
      font-size: 14px;
      line-height: 1.6;
      max-width: 300px;
    }

    .link-col h4 {
      font-size: 16px;
      font-weight: 600;
      margin-bottom: 20px;
      color: #000;
    }

    .link-col a {
      display: block;
      color: #555;
      text-decoration: none;
      margin-bottom: 10px;
      font-size: 14px;
      transition: color 0.2s;
    }

    .link-col a:hover {
      color: #007bff;
      transform: translateX(3px);
    }

    .social-icons a {
      font-size: 20px;
      color: #444;
      margin-right: 15px;
      transition: color 0.2s;
    }

    .social-icons a:hover {
      color: #007bff;
    }

    @media (max-width: 1024px) {
      .footer-main {
        grid-template-columns: 1fr 1fr;
      }
    }

    @media (max-width: 600px) {
      .footer {
        padding: 40px 0 20px;
      }

      .footer-main {
        grid-template-columns: 1fr;
        gap: 30px;
      }

      .footer-top {
        flex-direction: column;
        gap: 20px;
      }
    }
  </style>
</head>

<body>
  <div class="footer">
    <div class="footer-container">

      <div class="footer-top">
        <div class="footer-section">
          <h4>Payment Methods</h4>
          <img src="img/payment_methods.png" alt="Visa, Mastercard, Bkash">
        </div>
        <div class="footer-section">
          <h4>Verified By</h4>
          <img src="img/verified_by.png" alt="Security Badges">
        </div>
      </div>

      <hr class="footer-divider">

      <div class="footer-main">
        <div class="brand-col">
          <h3>Quickly BD</h3>
          <p>Your trusted online marketplace for fast deliveries and quality products across Bangladesh.</p>
          <div class="social-icons" style="margin-top:20px;">
            <a href="#"><i class="fab fa-facebook"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
            <a href="#"><i class="fab fa-youtube"></i></a>
          </div>
        </div>

        <div class="link-col">
          <h4>Customer Care</h4>
          <a href="help_support.php">Help Center</a>
          <a href="track_order.php">Track Order</a>
          <a href="help_support.php">Returns & Refunds</a>
          <a href="help_support.php">Contact Us</a>
        </div>

        <div class="link-col">
          <h4>About Us</h4>
          <a href="aboutus.php">Our Story</a>
          <a href="#">Privacy Policy</a>
          <a href="terms_conditions.php">Terms & Conditions</a>
          <a href="#">Blog</a>
        </div>

        <div class="link-col">
          <h4>Earn With Us</h4>
          <a href="seller_loginpage.php">Sell on QuicklyBD</a>
          <a href="#">Code of Conduct</a>
          <a href="#">Join Affiliate</a>
        </div>
      </div>

      <div style="text-align:center; margin-top:50px; font-size:13px; color:#888;">
        &copy; <?php echo date("Y"); ?> Quickly BD. All rights reserved.
      </div>

    </div>
  </div>
</body>

</html>
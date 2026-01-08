<?php
session_start();
require 'db.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>QuicklyBD Help & Support</title>
  <link rel="icon" type="image/png" href="img/only-logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background-color: #f9f9f9;
      margin: 0;
      color: #222;
      margin-top: 85px;
    }

    .help-container {
      max-width: 1280px;
      margin: 0 auto;
      padding: 40px 20px;
    }

    .page-title {
      text-align: center;
      font-size: 2rem;
      font-weight: 600;
      margin-bottom: 40px;
      color: #222;
    }

    .contact-box {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #fff;
      border-radius: 12px;
      padding: 30px 40px;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
      flex-wrap: wrap;
      gap: 20px;
    }

    .contact-item {
      display: flex;
      align-items: center;
      gap: 15px;
      flex: 1;
      min-width: 260px;
    }

    .icon-circle {
      background-color: #ff5722;
      color: white;
      border-radius: 50%;
      width: 48px;
      height: 48px;
      display: flex;
      justify-content: center;
      align-items: center;
      font-size: 22px;
    }

    .contact-text h3 {
      font-size: 1.1rem;
      margin: 0;
    }

    .contact-text p {
      margin: 4px 0 0;
      font-size: 0.95rem;
      color: #555;
    }

    .contact-text a {
      color: #007bff;
      text-decoration: none;
    }

    .contact-text a:hover {
      text-decoration: underline;
    }

    .divider {
      width: 2px;
      height: 50px;
      background-color: #ddd;
    }

    .faq-section {
      margin-top: 50px;
      background: #fff;
      border-radius: 12px;
      padding: 30px 40px;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
    }

    .faq-section h2 {
      margin-bottom: 20px;
      font-size: 1.5rem;
      color: #222;
    }

    .faq {
      margin-bottom: 20px;
    }

    .faq h3 {
      font-size: 1.05rem;
      margin-bottom: 5px;
      color: #333;
    }

    .faq p {
      font-size: 0.95rem;
      color: #555;
      margin: 0;
    }

    @media (max-width: 768px) {
      body {
        padding-top: 65px;
      }

      .contact-box {
        flex-direction: column;
        text-align: center;
      }

      .divider {
        display: none;
      }

      .contact-item {
        justify-content: center;
      }

      .faq-section {
        padding: 20px;
      }
    }
  </style>
</head>
<?php include 'navbar.php'; ?>

<body>
  <main class="help-container">
    <h1 class="page-title">QuicklyBD Help & Support</h1>

    <div class="contact-box">
      <div class="contact-item">
        <div class="icon-circle">
          <i class="fas fa-phone-alt"></i>
        </div>
        <div class="contact-text">
          <h3>Contact Us</h3>
          <p><a href="tel:01628000000">01628000000</a></p>
        </div>
      </div>

      <div class="divider"></div>

      <div class="contact-item">
        <div class="icon-circle">
          <i class="fas fa-envelope"></i>
        </div>
        <div class="contact-text">
          <h3>Contact Via Mail</h3>
          <p><a href="mailto:support.quicklybd@gmail.com">support.quicklybd@gmail.com</a></p>
        </div>
      </div>
    </div>

    <section class="faq-section">
      <h2>Frequently Asked Questions</h2>
      <div class="faq">
        <h3>1. How can I track my order?</h3>
        <p>You can track your order by logging into your QuicklyBD account and visiting the "My Orders" section.</p>
      </div>

      <div class="faq">
        <h3>2. What payment methods are accepted?</h3>
        <p>We accept Bkash, Nagad, Rocket, and all major debit/credit cards.</p>
      </div>

      <div class="faq">
        <h3>3. How do I return or exchange a product?</h3>
        <p>You can request a return or exchange within 7 days of delivery from the "My Orders" section.</p>
      </div>

      <div class="faq">
        <h3>4. How long does delivery take?</h3>
        <p>Delivery usually takes 2–7 working days depending on your location.</p>
      </div>

      <div class="faq">
        <h3>5. How do I contact customer care?</h3>
        <p>You can call us at 01628000000 or email support.quicklybd@gmail.com between 9 AM and 6 PM.</p>
      </div>
    </section>
  </main>
  <?php include 'scroll-button.php'; ?>
  <?php include 'footer.php'; ?>
</body>

</html>
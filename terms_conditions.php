<?php
session_start();
require 'db.php';
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Terms & Conditions | QuicklyBD</title>
  <link rel="icon" type="image/png" href="img/only-logo.png">
  <style>
    :root {
      --max-width: 1280px;
      --accent: #0b74de;
      --muted: #6b7280;
      --border-color: rgba(15, 23, 42, 0.08);
    }

    body {
      height: 100%;
      margin: 0;
      margin-top: 85px;
      font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
      color: #111827;
      background: #f7fafc
    }

    .page {
      max-width: var(--max-width);
      margin: 48px auto;
      padding: 24px;
      box-sizing: border-box
    }

    header h1 {
      margin: 0 0 10px;
      font-size: clamp(28px, 3.5vw, 40px);
      letter-spacing: -0.5px
    }

    header .subtitle {
      color: var(--muted);
      margin-bottom: 30px;
      font-size: 15px;
    }

    .card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
      padding: 40px;
      border: 1px solid rgba(15, 23, 42, 0.04);
      margin-bottom: 24px;
    }

    .section-title {
      font-size: 22px;
      font-weight: 700;
      color: #1f2937;
      margin-top: 30px;
      margin-bottom: 15px;
      border-bottom: 1px solid var(--border-color);
      padding-bottom: 10px;
    }

    .section-title:first-child {
      margin-top: 0;
    }

    h3 {
      font-size: 18px;
      font-weight: 600;
      margin-top: 20px;
      margin-bottom: 10px;
      color: var(--accent);
    }

    p {
      margin: 0 0 16px;
      font-size: 15px;
      line-height: 1.7;
      color: #374151;
    }

    ul {
      margin: 0 0 20px 20px;
      padding: 0;
    }

    ul li {
      margin-bottom: 8px;
      font-size: 15px;
      line-height: 1.6;
      color: #374151;
    }

    .highlight-box {
      background: #f0f9ff;
      border-left: 4px solid var(--accent);
      padding: 15px;
      border-radius: 4px;
      margin: 20px 0;
    }

    .highlight-box p {
      margin-bottom: 0;
      color: #0c4a6e;
    }

    @media (max-width:700px) {
      .page {
        margin: 24px 16px;
        padding: 18px
      }

      .card {
        padding: 24px;
      }
    }
  </style>
</head>

<body>
  <?php include 'navbar.php'; ?>

  <main class="page">
    <header>
      <h1>Terms & Conditions</h1>
      <div class="subtitle">Last updated: November 2024</div>
    </header>

    <section class="card">
      <div class="section-title">1. Introduction</div>
      <p>Welcome to QuicklyBD. By accessing our website and using our services, you agree to comply with and be bound by the following terms and conditions. Please review these terms carefully. If you do not agree to these terms, you should not use this site.</p>
      <p>QuicklyBD acts as a marketplace connecting buyers with local and nationwide sellers. We prioritize speed, reliability, and transparency in every transaction.</p>

      <div class="section-title">2. Shipping & Delivery Policy</div>
      <p>We offer two distinct delivery methods tailored to your needs and location. Availability depends on the seller's inventory location relative to the customer.</p>

      <h3>2.1 Express Delivery (City-Based)</h3>
      <p>The <strong>Express Delivery</strong> option appears automatically for products sold by vendors located within your specific city or division.</p>
      <ul>
        <li><strong>Timeline:</strong> We strive to deliver Express orders within <strong>3 hours</strong> of order confirmation.</li>
        <li><strong>Failed Delivery Protocol:</strong> In the unlikely event that delivery is not completed within the initial 3-hour window due to unforeseen circumstances or logistical issues, a second delivery attempt will be made within the following <strong>24 hours</strong>.</li>
        <li><strong>Refund on Failure:</strong> If the re-attempt also fails after the 24-hour extension, the order will be automatically cancelled, and a full refund will be initiated to your original payment method immediately.</li>
      </ul>

      <h3>2.2 Regular Delivery (Nationwide)</h3>
      <p><strong>Regular Delivery</strong> covers all regions across Bangladesh for sellers outside your immediate vicinity.</p>
      <ul>
        <li><strong>Timeline:</strong> Standard shipping takes between <strong>2 to 7 working days</strong> depending on the destination and courier service performance.</li>
        <li><strong>Refund on Failure:</strong> If the product fails to arrive within the maximum stipulated time frame of 7 working days (plus any communicated delays), the order will be marked as undeliverable, and an automatic refund will be generated.</li>
      </ul>

      <div class="highlight-box">
        <p><strong>Note:</strong> Delivery timelines start from the moment the order status changes to "Processing". Delays caused by force majeure (natural disasters, strikes, political unrest) are exempt from the standard compensation protocols.</p>
      </div>

      <div class="section-title">3. Returns & Refunds</div>
      <p>At QuicklyBD, we ensure buyer protection through our automated refund systems.</p>
      <ul>
        <li><strong>Automatic Refunds:</strong> As stated in the delivery policy, failure to deliver within the promised timeframe triggers an automatic refund process. Please allow 3-5 business days for the funds to reflect in your bank or mobile wallet account.</li>
        <li><strong>Damaged/Wrong Items:</strong> If you receive a product that is damaged, defective, or incorrect, you must report it within 24 hours of delivery. We will arrange for a return and full replacement or refund at no extra cost to you.</li>
      </ul>

      <div class="section-title">4. User Responsibilities</div>
      <p>When creating an account on QuicklyBD, you agree to:</p>
      <ul>
        <li>Provide accurate and current information (Name, Address, City) to ensure successful delivery.</li>
        <li>Maintain the confidentiality of your account credentials.</li>
        <li>Refrain from engaging in fraudulent activities or abusing the refund policy.</li>
      </ul>

      <div class="section-title">5. Limitation of Liability</div>
      <p>QuicklyBD operates as an e-commerce platform. While we vet our sellers and courier partners rigorously, we are not directly liable for manufacturing defects of products. However, we will facilitate all warranty claims and return requests on behalf of the customer to ensure satisfaction.</p>

      <div class="section-title">6. Contact Us</div>
      <p>If you have any questions regarding these Terms, please contact our support team:</p>
      <p style="color:var(--muted); margin-bottom:0;">
        Email: support@quicklybd.com<br>
        Hotline: +880 1XXX-XXXXXX
      </p>
    </section>

  </main>

  <?php include 'scroll-button.php'; ?>
  <?php include 'footer.php'; ?>
</body>

</html>
<?php
session_start();
require 'db.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>About QuicklyBD</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <style> :root {
      --max-width: 1280px;
      --accent: #0b74de;
      --muted: #6b7280;
    }
  
   body {
      height: 100%;
      margin: 0;
      padding-top: 85px;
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
      margin: 0 0 20px;
      font-size: clamp(28px, 3.5vw, 40px);
      letter-spacing: -0.5px
    }
  
    .card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
      padding: 28px;
      border: 1px solid rgba(15, 23, 42, 0.04)
    }
  
    .notice-heading {
      display: inline-block;
      background: linear-gradient(90deg, #fff, #f8fafc);
      padding: 8px 12px;
      border-radius: 8px;
      font-weight: 700;
      color: var(--accent);
      margin-bottom: 12px
    }
  
    .notice p {
      margin: 0;
      font-size: 16px;
      line-height: 1.6;
      color: #374151
    }
  
    .meta {
      margin-top: 18px;
      color: var(--muted);
      font-size: 14px
    }
  
    @media (max-width:700px) {
      .page {
        margin: 24px 16px;
        padding: 18px
      }
    }
  
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
  <main class="page">
    <header>
      <h1>About QuicklyBD</h1>
    </header>

    <section class="card" aria-labelledby="notice-title">
      <h2 id="notice-title" class="notice-heading">Important notice!</h2>
      <div class="notice">
        <p>
          This is my university project. A demo website. Hopefully one day it can be mainstreamed. There might be some copyrighted images but I think it's not an issue for anyone. I tried to do not use copyrighted staff that much. If you find yourself here without my shared link, then I am a lucky person. Have a great day.
        </p>
        <div class="meta">— QuicklyBD team</div>
      </div>
    </section>
  </main>
    <?php include 'scroll-button.php'; ?>
  <?php include 'footer.php'; ?>
</body>
</html>

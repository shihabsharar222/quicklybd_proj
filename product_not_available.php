<?php
session_start();
require 'db.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Product Not Available</title>
  <link rel="icon" type="image/png" href="img/only-logo.png">
  <style>
    body {
      font-family: Poppins, system-ui;
      background: #f9fafb;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      margin: 0;
    }

    .box {
      background: white;
      padding: 40px 50px;
      border-radius: 12px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
      text-align: center;
    }

    .box h1 {
      color: #e63946;
      font-size: 24px;
      margin-bottom: 10px;
    }

    .box p {
      color: #444;
      font-size: 16px;
    }

    .box a {
      display: inline-block;
      margin-top: 15px;
      text-decoration: none;
      background: #238636;
      color: white;
      padding: 8px 16px;
      border-radius: 8px;
      font-weight: 600;
    }
  </style>
</head>

<body>
  <div class="box">
    <h1>Product Not Available</h1>
    <p>This product is no longer available or has not been approved for display.</p>
    <a href="index.php">← Back to Home</a>
  </div>
</body>

</html>
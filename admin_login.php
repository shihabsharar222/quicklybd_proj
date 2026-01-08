<?php
session_start();
require 'db.php';

if (isset($_SESSION['admin_logged_in'])) {
  header("Location: admin_panel.php");
  exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email']);
  $password = trim($_POST['password']);

  $stmt = $conn->prepare("SELECT * FROM admin_data WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $res = $stmt->get_result();

  if ($res->num_rows === 1) {
    $admin = $res->fetch_assoc();
    $dbPass = $admin['password'];

    // detect bcrypt hash 
    $isHashed = (substr($dbPass, 0, 4) === '$2y$' || substr($dbPass, 0, 4) === '$2b$');
    $verified = false;

    if ($isHashed) {
      $verified = password_verify($password, $dbPass);
    } else {
      // legacy plain/md5
      if ($password === $dbPass || md5($password) === $dbPass) {
        $verified = true;

        // upgrade password to bcrypt
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $u = $conn->prepare("UPDATE admin_data SET password=? WHERE id=?");
        $u->bind_param("si", $newHash, $admin['id']);
        $u->execute();
      }
    }

    if ($verified) {
      $_SESSION['admin_logged_in'] = true;
      $_SESSION['admin_email'] = $admin['email'];
      $_SESSION['admin_role'] = $admin['role'];
      $_SESSION['admin_name'] = $admin['fullname'];

      header("Location: admin_panel.php");
      exit;
    } else {
      $error = "❌ Invalid password.";
    }
  } else {
    $error = "⚠️ No admin found with that email.";
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login</title>
  <link rel="icon" type="image/png" href="img/only-logo.png">
  <style>
    body {
      background: #f4f6f9;
      font-family: Poppins, sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }

    .login-box {
      background: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
      width: 350px;
    }

    h2 {
      text-align: center;
      color: #333;
    }

    input {
      width: 94%;
      padding: 10px;
      margin-top: 10px;
      border-radius: 8px;
      border: 1px solid #ccc;
      font-size: 14px;
    }

    button {
      width: 100%;
      padding: 10px;
      background: #007bff;
      color: white;
      border: none;
      border-radius: 8px;
      margin-top: 15px;
      cursor: pointer;
      font-weight: 600;
    }

    button:hover {
      background: #0056b3;
    }

    .error {
      color: red;
      font-size: 14px;
      margin-top: 10px;
      text-align: center;
    }
  </style>
</head>

<body>
  <div class="login-box">
    <h2>Admin Login</h2>
    <form method="POST">
      <input type="email" name="email" placeholder="Admin Email" required>
      <input type="password" name="password" placeholder="Password" required>
      <button type="submit">Login</button>
    </form>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  </div>
</body>

</html>
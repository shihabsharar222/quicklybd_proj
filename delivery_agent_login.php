<?php
session_start();
require 'db.php';

if (isset($_SESSION['agent_id'])) {
    header("Location: delivery_agent.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // check is_active not is_online
    $stmt = $conn->prepare("SELECT id, fullname, password, city, division FROM delivery_agents WHERE email = ? AND is_active = 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $valid = false;
        if (password_verify($password, $row['password'])) {
            $valid = true;
        } else if ($password === $row['password']) {
            // auto-hash legacy passwords
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $conn->query("UPDATE delivery_agents SET password = '$newHash' WHERE id = " . $row['id']);
            $valid = true;
        }

        if ($valid) {
            // set agent online
            $conn->query("UPDATE delivery_agents SET is_online = 1 WHERE id = " . $row['id']);

            $_SESSION['agent_id'] = $row['id'];
            $_SESSION['agent_name'] = $row['fullname'];
            $_SESSION['agent_city'] = $row['city'];
            header("Location: delivery_agent.php");
            exit;
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "Agent not found or account inactive.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Agent Login</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Poppins', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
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
            margin-top: 0;
        }

        input {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
            box-sizing: border-box;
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
        <h2>Delivery Agent</h2>
        <form method="POST">
            <input type="email" name="email" placeholder="Agent Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    </div>
</body>

</html>
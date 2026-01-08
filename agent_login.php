<?php
session_start();
$config = include __DIR__ . '/chat_config.php';

$mysqli = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);

if ($mysqli->connect_errno) {
    die("DB connection failed: " . $mysqli->connect_error);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter username and password.';
    } else {
        $stmt = $mysqli->prepare("SELECT id, password_hash FROM agents WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (strlen($row['password_hash']) === 60) {
                if (!password_verify($password, $row['password_hash'])) {
                    $error = 'Invalid credentials.';
                } else {
                    loginSuccess($row['id'], $mysqli);
                }
            } else {
                $newHash = password_hash($password, PASSWORD_BCRYPT);
                $upd = $mysqli->prepare("UPDATE agents SET password_hash = ? WHERE id = ?");
                $upd->bind_param('si', $newHash, $row['id']);
                $upd->execute();

                loginSuccess($row['id'], $mysqli);
            }
        } else {
            $error = 'Invalid credentials.';
        }
    }
}

function loginSuccess($agentId, $mysqli)
{
    $_SESSION['agent_id'] = (int)$agentId;

    // mark online
    $u = $mysqli->prepare("UPDATE agents SET online = 1 WHERE id = ?");
    $u->bind_param('i', $agentId);
    $u->execute();

    header("Location: agent_panel.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Login</title>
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
        <h2>Customer Agent</h2>
        <form method="post" action="">
            <input name="email" type="email" placeholder="Email Address" required />
            <input name="password" type="password" placeholder="Password" required />
            <button type="submit">Login</button>
        </form>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
    </div>
</body>

</html>
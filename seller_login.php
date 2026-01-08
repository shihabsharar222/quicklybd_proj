<?php
header("Content-Type: application/json");
require "db.php";
session_start();

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) die(json_encode(["success" => false, "error" => "Invalid input."]));

$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (!$email || !$password) {
    die(json_encode(["success" => false, "error" => "Email and password required."]));
}

$stmt = $conn->prepare("SELECT id, fullname, shop_name, password FROM sellers WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$seller = $result->fetch_assoc();

if ($seller) {
    $dbPassword = $seller['password'];
    $isValid = false;

    if (strpos($dbPassword, '$2y$') === 0) {
        $isValid = password_verify($password, $dbPassword);
    } else {
        $isValid = ($password === $dbPassword);
        if ($isValid) {
            $newHash = password_hash($dbPassword, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE sellers SET password = ? WHERE id = ?");
            $update->bind_param("si", $newHash, $seller['id']);
            $update->execute();
            $update->close();
        }
    }

    if ($isValid) {
        $_SESSION['seller_id'] = $seller['id'];
        
        // unique session key for sellers
        $_SESSION['seller_fullname'] = $seller['fullname'];
        $_SESSION['shop_name'] = $seller['shop_name'];

        echo json_encode([
            "success" => true,
            "seller_id" => $seller['id'],
            "fullname" => $seller['fullname'],
            "shop_name" => $seller['shop_name']
        ]);
    } else {
        echo json_encode(["success" => false, "error" => "Invalid credentials."]);
    }
} else {
    echo json_encode(["success" => false, "error" => "Seller not found."]);
}

$stmt->close();
$conn->close();
?>
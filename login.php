<?php
header("Content-Type: application/json");
require "db.php";
session_start();

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    die(json_encode(["success" => false, "error" => "Invalid input."]));
}

$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (!$email || !$password) {
    die(json_encode(["success" => false, "error" => "Email and password required."]));
}

// fetch the user details
$stmt = $conn->prepare("SELECT id, fullname, password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$loginSuccess = false;

if ($user) {
    $storedPassword = $user['password'];
    if (password_verify($password, $storedPassword)) {
        $loginSuccess = true;
    } 

    elseif ($storedPassword === $password) {
        $newHash = password_hash($password, PASSWORD_BCRYPT);

        $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $updateStmt->bind_param("si", $newHash, $user['id']);
        $updateStmt->execute();
        $updateStmt->close();

        $loginSuccess = true;
    }
}

// login or error
if ($loginSuccess) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_fullname'] = $user['fullname'];
    
    echo json_encode(["success" => true, "fullname" => $user['fullname']]);
} else {
    echo json_encode(["success" => false, "error" => "Invalid credentials."]);
}

$conn->close();
?>
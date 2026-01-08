<?php
header("Content-Type: application/json");
require "db.php";

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');
$otp = trim($data['otp'] ?? '');
$newPass = $data['new_password'] ?? '';

if (!$email || !$otp || !$newPass) {
    die(json_encode(["success" => false, "error" => "All fields are required."]));
}

// find user id by email first
$uStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$uStmt->bind_param("s", $email);
$uStmt->execute();
$uResult = $uStmt->get_result();
$user = $uResult->fetch_assoc();
$uStmt->close();

if (!$user) {
    die(json_encode(["success" => false, "error" => "Invalid request."]));
}

$userId = $user['id'];

// verify otp in password_resets table
// check if user_id matches, token matches, type is 'user' and not expired
$stmt = $conn->prepare("SELECT id FROM password_resets WHERE user_id = ? AND token = ? AND type = 'user' AND expires_at > NOW()");
$stmt->bind_param("is", $userId, $otp);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    die(json_encode(["success" => false, "error" => "Invalid or expired OTP."]));
}
$stmt->close();

// update password in users table
$hashedPassword = password_hash($newPass, PASSWORD_BCRYPT);
$updStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
$updStmt->bind_param("si", $hashedPassword, $userId);

if ($updStmt->execute()) {
    // cleanup delete the used token
    $delStmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ? AND type = 'user'");
    $delStmt->bind_param("i", $userId);
    $delStmt->execute();
    
    echo json_encode(["success" => true, "message" => "Password updated successfully."]);
} else {
    echo json_encode(["success" => false, "error" => "Database update failed."]);
}

$conn->close();
?>
<?php
header("Content-Type: application/json");
require "db.php";

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');
$otp = trim($data['otp'] ?? '');
$newPass = $data['new_password'] ?? '';

if (!$email || !$otp || !$newPass) {
    die(json_encode(["success" => false, "error" => "All fields required."]));
}

// find seller id
$uStmt = $conn->prepare("SELECT id FROM sellers WHERE email = ?");
$uStmt->bind_param("s", $email);
$uStmt->execute();
$res = $uStmt->get_result();
$seller = $res->fetch_assoc();
$uStmt->close();

if (!$seller) {
    die(json_encode(["success" => false, "error" => "Invalid request."]));
}
$sellerId = $seller['id'];

// verify otp ensures type seller
$stmt = $conn->prepare("SELECT id FROM password_resets WHERE user_id = ? AND token = ? AND type = 'seller' AND expires_at > NOW()");
$stmt->bind_param("is", $sellerId, $otp);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    die(json_encode(["success" => false, "error" => "Invalid or expired OTP."]));
}
$stmt->close();

// update seller password
$hashedPassword = password_hash($newPass, PASSWORD_BCRYPT);
$updStmt = $conn->prepare("UPDATE sellers SET password = ? WHERE id = ?");
$updStmt->bind_param("si", $hashedPassword, $sellerId);

if ($updStmt->execute()) {
    // cleanup token
    $delStmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ? AND type = 'seller'");
    $delStmt->bind_param("i", $sellerId);
    $delStmt->execute();
    
    echo json_encode(["success" => true, "message" => "Password updated successfully."]);
} else {
    echo json_encode(["success" => false, "error" => "Update failed."]);
}

$conn->close();
?>
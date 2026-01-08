<?php
header("Content-Type: application/json");
require "db.php"; 

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');

if (!$email) {
    die(json_encode(["success" => false, "error" => "Email required."]));
}

// check if seller exists
$stmt = $conn->prepare("SELECT id FROM sellers WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$seller = $result->fetch_assoc();
$stmt->close();

if (!$seller) {
    echo json_encode(["success" => true, "message" => "OTP sent (if email exists)."]);
    exit;
}

$sellerId = $seller['id'];

// generate otp
$otp = rand(100000, 999999);
$expiry = date("Y-m-d H:i:s", time() + 900); // 15 mins

// clean old tokens for this seller
$delStmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ? AND type = 'seller'");
$delStmt->bind_param("i", $sellerId);
$delStmt->execute();
$delStmt->close();

// insert new token 
$insStmt = $conn->prepare("INSERT INTO password_resets (user_id, type, token, expires_at) VALUES (?, 'seller', ?, ?)");
$insStmt->bind_param("iss", $sellerId, $otp, $expiry);
$insStmt->execute();
$insStmt->close();

// send email
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'techwithpanda222@gmail.com'; 
    $mail->Password   = 'jugy vmrr awrr iaku';   // app pass
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->setFrom('no-reply@quicklybd.com', 'Quickly BD Seller Support');
    $mail->addAddress($email);

    $mail->isHTML(true);
    $mail->Subject = 'Seller Password Reset OTP';
    $mail->Body    = "<h3>Seller Account Reset</h3><p>Your OTP is:</p><h1 style='color:#ff5722;'>$otp</h1><p>Valid for 15 minutes.</p>";

    $mail->send();
    echo json_encode(["success" => true, "message" => "OTP sent successfully."]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => "Mailer Error: {$mail->ErrorInfo}"]);
}

$conn->close();
?>
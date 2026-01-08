<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    exit('unauthorized');
}

$user_id = $_SESSION['user_id'];

// profile & password update 
$fullname = $_POST['fullname'] ?? '';
$address = $_POST['address'] ?? '';
$city = $_POST['city'] ?? '';
$division = $_POST['division'] ?? '';
$contact = $_POST['contact'] ?? '';
$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// image upload if provided
$profile_image = null;
if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
    $targetDir = "uploads/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    $fileName = uniqid() . "_" . basename($_FILES["profile_image"]["name"]);
    $targetFilePath = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
    $allowedTypes = ['jpg','jpeg','png','gif','webp'];

    if (in_array($fileType, $allowedTypes) && move_uploaded_file($_FILES["profile_image"]["tmp_name"], $targetFilePath)) {
        $profile_image = $fileName;
    }
}

// update basic info
if ($fullname) {
    if ($profile_image) {
        $sql = "UPDATE users SET fullname=?, address=?, city=?, division=?, contact=?, profile_image=?, updated_at=NOW() WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssi", $fullname, $address, $city, $division, $contact, $profile_image, $user_id);
    } else {
        $sql = "UPDATE users SET fullname=?, address=?, city=?, division=?, contact=?, updated_at=NOW() WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $fullname, $address, $city, $division, $contact, $user_id);
    }
    $stmt->execute();
}

// handle password change
if (!empty($current_password) && !empty($new_password) && !empty($confirm_password)) {
    if ($new_password !== $confirm_password) {
        echo "pw_mismatch";
        exit;
    }

    $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !password_verify($current_password, $user['password'])) {
        echo "pw_wrong";
        exit;
    }

    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password=?, updated_at=NOW() WHERE id=?");
    $stmt->bind_param("si", $hashed, $user_id);
    if ($stmt->execute()) {
        echo "pw_success";
        exit;
    }
}

echo "success";
?>

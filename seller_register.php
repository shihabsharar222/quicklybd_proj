<?php
header("Content-Type: application/json");
require "db.php";

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) die(json_encode(["success" => false, "error" => "Invalid input."]));

$fullname = trim($data['fullname'] ?? '');
$shop_name = trim($data['shop_name'] ?? '');
$dob = trim($data['dob'] ?? '');
$email = trim($data['email'] ?? '');
$address = trim($data['address'] ?? '');
$city = trim($data['city'] ?? '');
$division = trim($data['division'] ?? '');
$contact = trim($data['contact'] ?? '');
$password = $data['password'] ?? '';

if (!$fullname || !$shop_name || !$email || !$password)
    die(json_encode(["success" => false, "error" => "Missing required fields."]));

// check if email already exists
$stmt = $conn->prepare("SELECT id FROM sellers WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0)
    die(json_encode(["success" => false, "error" => "Email already registered."]));
$stmt->close();

// hash password
$hashed = password_hash($password, PASSWORD_BCRYPT);

// insert new seller
$stmt = $conn->prepare("INSERT INTO sellers (fullname, shop_name, dob, email, address, city, division, contact, password) VALUES (?,?,?,?,?,?,?,?,?)");
$stmt->bind_param("sssssssss", $fullname, $shop_name, $dob, $email, $address, $city, $division, $contact, $hashed);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => "Database error."]);
}
$stmt->close();
$conn->close();
?>

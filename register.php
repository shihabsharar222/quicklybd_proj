<?php
header("Content-Type: application/json");
require "db.php";

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) die(json_encode(["success" => false, "error" => "Invalid input."]));

$fullname = trim($data['fullname'] ?? '');
$dob      = trim($data['dob'] ?? '');
$gender   = trim($data['gender'] ?? ''); 
$email    = trim($data['email'] ?? '');
$address  = trim($data['address'] ?? '');
$city     = trim($data['city'] ?? '');
$division = trim($data['division'] ?? '');
$contact  = trim($data['contact'] ?? '');
$password = $data['password'] ?? '';

// basic validation
if (!$fullname || !$email || !$password || !$gender)
    die(json_encode(["success" => false, "error" => "Missing required fields."]));

// check if already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0)
    die(json_encode(["success" => false, "error" => "Email already registered."]));
$stmt->close();

// hash password
$hashed = password_hash($password, PASSWORD_BCRYPT);

// insert new user 
$stmt = $conn->prepare("INSERT INTO users (fullname, dob, gender, email, address, city, division, contact, password) VALUES (?,?,?,?,?,?,?,?,?)");
$stmt->bind_param("sssssssss", $fullname, $dob, $gender, $email, $address, $city, $division, $contact, $hashed);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => "Database error: " . $stmt->error]);
}
$stmt->close();
$conn->close();
?>
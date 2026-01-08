<?php
require "db.php";
header("Content-Type: application/json");

// get inputs
$post_id = intval($_POST['post_id'] ?? 0);
$seller_id = intval($_POST['seller_id'] ?? 0);
$name = trim($_POST['product_name'] ?? '');
$price = floatval($_POST['product_price'] ?? 0);
$discount = intval($_POST['discount_percent'] ?? 0);
$quantity = intval($_POST['quantity'] ?? 0);
$colors = trim($_POST['colors'] ?? '');
$sizes = trim($_POST['sizes'] ?? '');
$categories = trim($_POST['categories'] ?? '');
$features = trim($_POST['features'] ?? '');
$express_delivery = isset($_POST['express_delivery']) ? intval($_POST['express_delivery']) : 0;
$uploadDir = "uploads/";

if (!$post_id || !$seller_id) {
    echo json_encode(["success" => false, "error" => "Missing post ID or seller ID."]);
    exit;
}

if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

// helper function
function saveUploadedFiles($fileKey, $uploadDir, $prefix, $maxCount = 5) {
    $storedPaths = [];
    if (!isset($_FILES[$fileKey])) return $storedPaths;
    foreach ($_FILES[$fileKey]['tmp_name'] as $i => $tmpName) {
        if (count($storedPaths) >= $maxCount) break;
        if (empty($_FILES[$fileKey]['name'][$i]) || !is_uploaded_file($tmpName)) continue; 
        $ext = pathinfo($_FILES[$fileKey]['name'][$i], PATHINFO_EXTENSION);
        $safeExt = strtolower(preg_replace('/[^a-z0-9]/', '', $ext)) ?: 'jpg';
        $filename = uniqid($prefix . "_") . "." . $safeExt;
        $targetPath = $uploadDir . $filename;
        if (move_uploaded_file($tmpName, $targetPath)) $storedPaths[] = $targetPath;
    }
    return $storedPaths;
}

// handle new file uploads (only if user selected new ones)
$imagePaths = saveUploadedFiles('product_images', $uploadDir, 'prod', 5);
$bannerPaths = saveUploadedFiles('banners', $uploadDir, 'banner', 3);

// construct payload for request table
$payload = [
    'product_name' => $name,
    'product_price' => $price,
    'discount_percent' => $discount,
    'quantity' => $quantity,
    'colors' => $colors,
    'sizes' => $sizes,
    'categories' => $categories,
    'features' => $features,
    'express_delivery' => $express_delivery
];

// only add image keys if new files were actually uploaded
if (!empty($imagePaths)) {
    $payload['images'] = json_encode($imagePaths, JSON_UNESCAPED_SLASHES);
}
if (!empty($bannerPaths)) {
    $payload['banners'] = json_encode($bannerPaths, JSON_UNESCAPED_SLASHES);
}

$payloadJSON = json_encode($payload);

// insert into post_requests
$stmt = $conn->prepare("INSERT INTO post_requests (seller_id, post_id, payload, request_type, status) VALUES (?, ?, ?, 'edit', 'pending')");
$stmt->bind_param("iis", $seller_id, $post_id, $payloadJSON);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Update request submitted for approval."]);
} else {
    echo json_encode(["success" => false, "error" => "Request failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
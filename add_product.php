<?php
require "db.php";
header("Content-Type: application/json");

// inputs 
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

// validation
if (!$seller_id || !$name || !$price) {
    echo json_encode(["success" => false, "error" => "Missing required fields."]);
    exit;
}

if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

// image upload handler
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

// upload images
$imagePaths = saveUploadedFiles('product_images', $uploadDir, 'prod', 5);
$bannerPaths = saveUploadedFiles('banners', $uploadDir, 'banner', 3);
$imageJSON = json_encode($imagePaths, JSON_UNESCAPED_SLASHES);
$bannerJSON = json_encode($bannerPaths, JSON_UNESCAPED_SLASHES);

// insert into sellers_post with 'pending' status
$stmt = $conn->prepare("
    INSERT INTO sellers_post 
    (seller_id, product_name, product_price, discount_percent, quantity, colors, sizes, categories, features, express_delivery, images, banners, approval_status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
");

if (!$stmt) { echo json_encode(["success" => false, "error" => "SQL prepare failed: " . $conn->error]); exit; }

$stmt->bind_param("isdiissssiss", $seller_id, $name, $price, $discount, $quantity, $colors, $sizes, $categories, $features, $express_delivery, $imageJSON, $bannerJSON);

if ($stmt->execute()) {
    $post_id = $stmt->insert_id;

    // initialize products table entry
    $conn->query("INSERT INTO products (post_id, rating, sold) VALUES ($post_id, 0, 0)");

    // insert into post_requests for log
    $payload = [
        'product_name' => $name, 'product_price' => $price, 'discount_percent' => $discount,
        'quantity' => $quantity, 'colors' => $colors, 'sizes' => $sizes,
        'categories' => $categories, 'features' => $features, 'express_delivery' => $express_delivery,
        'images' => $imageJSON, 'banners' => $bannerJSON
    ];
    $payloadJSON = json_encode($payload);
    
    $reqStmt = $conn->prepare("INSERT INTO post_requests (seller_id, post_id, payload, request_type, status) VALUES (?, ?, ?, 'create', 'pending')");
    $reqStmt->bind_param("iis", $seller_id, $post_id, $payloadJSON);
    $reqStmt->execute();

    echo json_encode([
        "success" => true,
        "message" => "Product created and submitted for approval.",
        "data" => ["product_id" => $post_id]
    ]);
} else {
    echo json_encode(["success" => false, "error" => "Database error: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
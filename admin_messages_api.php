<?php
require 'db.php';
session_start();
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

// get conversation 
if ($action === 'fetch') {
    if (isset($_SESSION['admin_logged_in']) && isset($_GET['seller_id'])) {
        $target_seller_id = intval($_GET['seller_id']);
        
        $sql = "SELECT * FROM admin_messages WHERE seller_id = ? ORDER BY created_at ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $target_seller_id);
        $stmt->execute();
        $msgs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        $conn->query("UPDATE admin_messages SET is_read = 1 WHERE seller_id = $target_seller_id AND sender_type = 'seller'");
        
        echo json_encode($msgs);
        exit;
    } 
    elseif (isset($_SESSION['seller_id'])) {
        $seller_id = intval($_SESSION['seller_id']);
        
        $sql = "SELECT * FROM admin_messages WHERE seller_id = ? ORDER BY created_at ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $seller_id);
        $stmt->execute();
        $msgs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($msgs);
        exit;
    } 
    else {
        echo json_encode([]); 
        exit;
    }
}

// send message
if ($action === 'send') {
    $data = json_decode(file_get_contents('php://input'), true);
    $msg = trim($data['message'] ?? '');
    $target_input_id = isset($data['seller_id']) ? intval($data['seller_id']) : 0;
    
    if ($msg === '') { echo json_encode(['ok'=>false]); exit; }

    // priority 1: admin sending reply
    if (isset($_SESSION['admin_logged_in']) && $target_input_id > 0) {
        $admin_id = $_SESSION['admin_id'] ?? 1;
        $sender = 'admin';
        
        $stmt = $conn->prepare("INSERT INTO admin_messages (seller_id, admin_id, sender_type, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('iiss', $target_input_id, $admin_id, $sender, $msg);
        
        if ($stmt->execute()) echo json_encode(['ok'=>true]);
        else echo json_encode(['ok'=>false]);
        exit;
    }

    // priority 2: seller sending message
    if (isset($_SESSION['seller_id'])) {
        $seller_id = intval($_SESSION['seller_id']);
        $sender = 'seller';
        
        $stmt = $conn->prepare("INSERT INTO admin_messages (seller_id, sender_type, message) VALUES (?, ?, ?)");
        $stmt->bind_param('iss', $seller_id, $sender, $msg);
        
        if ($stmt->execute()) echo json_encode(['ok'=>true]);
        else echo json_encode(['ok'=>false]);
        exit;
    }

    // if no session found
    echo json_encode(['ok'=>false, 'error'=>'Unauthorized - Session Expired']); 
    exit;
}

// admin only: list conversations
if ($action === 'list_conversations') {
    if (!isset($_SESSION['admin_logged_in'])) { echo json_encode([]); exit; }
    
    $sql = "
        SELECT s.id, s.fullname, s.shop_name,
        (SELECT message FROM admin_messages WHERE seller_id = s.id ORDER BY id DESC LIMIT 1) as last_msg,
        (SELECT created_at FROM admin_messages WHERE seller_id = s.id ORDER BY id DESC LIMIT 1) as last_time,
        (SELECT COUNT(*) FROM admin_messages WHERE seller_id = s.id AND sender_type = 'seller' AND is_read = 0) as unread
        FROM sellers s
        WHERE s.id IN (SELECT DISTINCT seller_id FROM admin_messages)
        ORDER BY last_time DESC
    ";
    $res = $conn->query($sql);
    echo json_encode($res->fetch_all(MYSQLI_ASSOC));
    exit;
}
?>
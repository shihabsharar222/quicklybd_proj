<?php
require 'db.php';
header('Content-Type: application/json');

if (!isset($_GET['chat_id'])) {
    echo json_encode([]);
    exit;
}

$chat_id = intval($_GET['chat_id']);

$stmt = $conn->prepare("
    SELECT 
        id,
        sender,
        content,
        created_at
    FROM messages
    WHERE chat_id = ?
    ORDER BY created_at ASC
");
$stmt->bind_param('i', $chat_id);
$stmt->execute();
$res = $stmt->get_result();

$output = [];
while ($row = $res->fetch_assoc()) {
    $sender = $row['sender']; 

    $output[] = [
        "id"         => (int)$row['id'],
        "sender"     => $sender,
        "content"    => $row['content'],
        "created_at" => $row['created_at']
    ];
}

echo json_encode($output);

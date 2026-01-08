<?php
session_start();
require 'db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { echo json_encode([]); exit; }
$user_id = intval($_SESSION['user_id']);

// get or create chat
$q = $conn->prepare("SELECT id FROM chats WHERE user_id = ? AND status = 'open' LIMIT 1");
$q->bind_param('i', $user_id);
$q->execute();
$res = $q->get_result();
if ($res->num_rows) {
  $chat_id = $res->fetch_assoc()['id'];
} else {
  $ins = $conn->prepare("INSERT INTO chats (user_id, status) VALUES (?, 'open')");
  $ins->bind_param('i', $user_id);
  $ins->execute();
  $chat_id = $ins->insert_id;
}

// fetch messages
$q2 = $conn->prepare("SELECT id, chat_id, sender, sender_user_id, sender_agent_id, content, meta, created_at FROM messages WHERE chat_id = ? ORDER BY created_at ASC");
$q2->bind_param('i', $chat_id);
$q2->execute();
$res2 = $q2->get_result();
$messages = [];
while ($r = $res2->fetch_assoc()) $messages[] = $r;

echo json_encode(['chat_id' => $chat_id, 'messages' => $messages]);

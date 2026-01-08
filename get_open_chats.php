<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db.php';

$stmt = $conn->prepare("SELECT id, user_id, agent_id, status, created_at, updated_at FROM chats WHERE status = 'open' ORDER BY created_at DESC LIMIT 200");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'db_prepare_failed']);
    exit;
}

$stmt->execute();
$res = $stmt->get_result();
$out = [];
while ($r = $res->fetch_assoc()) $out[] = $r;

echo json_encode($out);

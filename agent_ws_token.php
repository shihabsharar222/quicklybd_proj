<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$config = include __DIR__ . '/chat_config.php';

if (!isset($_SESSION['agent_id']) || empty($_SESSION['agent_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'agent_not_signed_in']);
    exit;
}

$payload = [
    'type' => 'agent',
    'id' => (int)$_SESSION['agent_id'],
    'exp' => time() + 360 
];

$payload_json = json_encode($payload);
$payload_b64 = base64_encode($payload_json);
$signature = hash_hmac('sha256', $payload_json, $config['hmac_secret']);
$token = $payload_b64 . '.' . $signature;

echo json_encode(['token' => $token]);
exit;

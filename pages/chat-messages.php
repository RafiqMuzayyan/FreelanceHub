<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/messages.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
$afterId = filter_input(INPUT_GET, 'after_id', FILTER_VALIDATE_INT);
$afterId = ($afterId !== false && $afterId !== null && $afterId >= 0) ? $afterId : 0;

if ($orderId === false || $orderId === null || $orderId < 1) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}

$currentUserId = (int) $_SESSION['user']['id'];
$order = find_order_for_participant($orderId, $currentUserId);

if ($order === null) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}

$rows = find_chat_messages_by_order((int) $order['id'], $afterId);
$items = [];

foreach ($rows as $row) {
    $senderId = (int) $row['sender_id'];
    $items[] = [
        'id' => (int) $row['id'],
        'sender_name' => (string) $row['sender_name'],
        'role_label' => ($senderId === (int) $order['client_id']) ? 'Client' : 'Freelancer',
        'is_own' => ($senderId === $currentUserId),
        'message_text' => (string) $row['message_text'],
    ];
}

echo json_encode(['messages' => $items]);
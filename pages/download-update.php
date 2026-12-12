<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-updates.php';

if (!is_logged_in()) {
    http_response_code(401);
    exit('Silakan login terlebih dahulu.');
}

$updateId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($updateId === false || $updateId === null || $updateId < 1) {
    http_response_code(404);
    exit;
}

$update = find_order_update_by_id($updateId);

if ($update === null || empty($update['file_path'])) {
    http_response_code(404);
    exit;
}

$currentUserId = (int) $_SESSION['user']['id'];
$order = find_order_for_participant((int) $update['order_id'], $currentUserId);

if ($order === null) {
    abort_forbidden();
}

$storageRoot = realpath(BASE_PATH . '/storage/uploads/order-updates');
$absolutePath = realpath(BASE_PATH . '/' . ltrim((string) $update['file_path'], '/'));

if (
    $storageRoot === false
    || $absolutePath === false
    || !str_starts_with($absolutePath, $storageRoot . DIRECTORY_SEPARATOR)
    || !is_file($absolutePath)
) {
    http_response_code(404);
    exit;
}

$mimeType = !empty($update['mime_type']) ? (string) $update['mime_type'] : 'application/octet-stream';
$downloadName = !empty($update['original_file_name'])
    ? basename((string) $update['original_file_name'])
    : basename($absolutePath);

$isInline = str_starts_with($mimeType, 'image/') || $mimeType === 'application/pdf';
$disposition = $isInline ? 'inline' : 'attachment';

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . (string) filesize($absolutePath));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . $disposition . '; filename="' . str_replace('"', '', $downloadName) . '"');

readfile($absolutePath);
exit;
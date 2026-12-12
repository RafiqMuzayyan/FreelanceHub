<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/payment.php';

if (!is_logged_in()) {
    http_response_code(401);
    exit('Silakan login terlebih dahulu.');
}

$proofId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($proofId === false || $proofId === null || $proofId < 1) {
    http_response_code(404);
    exit;
}

$proof = find_payment_proof_by_id($proofId);

if ($proof === null || empty($proof['file_path'])) {
    http_response_code(404);
    exit;
}

$currentUserId = (int) ($_SESSION['user']['id'] ?? 0);
$accountType = (string) ($_SESSION['user']['account_type'] ?? '');

// Hanya Admin dan Client pemilik pesanan yang diizinkan mengakses bukti transfer privat
$isAuthorized = ($accountType === 'admin') || ($currentUserId === (int) $proof['client_id']);

if (!$isAuthorized) {
    abort_forbidden();
}

$storageRoot = realpath(BASE_PATH . '/storage/uploads/payment-proofs');
$absolutePath = realpath(BASE_PATH . '/' . ltrim((string) $proof['file_path'], '/'));

if (
    $storageRoot === false
    || $absolutePath === false
    || !str_starts_with($absolutePath, $storageRoot . DIRECTORY_SEPARATOR)
    || !is_file($absolutePath)
) {
    http_response_code(404);
    exit;
}

$mimeType = !empty($proof['mime_type']) ? (string) $proof['mime_type'] : 'application/octet-stream';
$downloadName = !empty($proof['original_file_name'])
    ? basename((string) $proof['original_file_name'])
    : basename($absolutePath);

$forceDownload = (($_GET['download'] ?? '') === '1');
$isInlineSupported = str_starts_with($mimeType, 'image/') || $mimeType === 'application/pdf';
$disposition = (!$forceDownload && $isInlineSupported) ? 'inline' : 'attachment';

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . (string) filesize($absolutePath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Content-Disposition: ' . $disposition . '; filename="' . str_replace('"', '', $downloadName) . '"');

readfile($absolutePath);
exit;

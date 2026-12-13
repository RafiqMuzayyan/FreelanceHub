<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$portfolioId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$portfolioId || $portfolioId <= 0) {
    http_response_code(404);
    exit;
}

$stmt = db()->prepare('SELECT image_path FROM portfolios WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $portfolioId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || empty($row['image_path'])) {
    http_response_code(404);
    exit;
}

// Pastikan file benar-benar berada di dalam storage/uploads/portfolios/
$allowedDir = realpath(BASE_PATH . '/storage/uploads/portfolios');
$filePath = realpath(BASE_PATH . '/' . $row['image_path']);

if ($allowedDir === false || $filePath === false || !str_starts_with($filePath, $allowedDir) || !is_file($filePath)) {
    http_response_code(404);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($filePath);
$allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

if (!in_array($mimeType, $allowedMimes, true)) {
    http_response_code(403);
    exit;
}

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;

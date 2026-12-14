<?php

declare(strict_types=1);

/**
 * Mengambil daftar portofolio milik Freelancer tertentu.
 */
function get_freelancer_portfolios(int $freelancerId): array
{
    $stmt = db()->prepare(
        'SELECT id, freelancer_id, title, description, image_path, project_url, created_at, updated_at
         FROM portfolios
         WHERE freelancer_id = ?
         ORDER BY created_at DESC, id DESC'
    );
    $stmt->bind_param('i', $freelancerId);
    $stmt->execute();

    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();

    return $rows;
}

/**
 * Mengambil satu portofolio milik Freelancer tertentu (memastikan kepemilikan).
 */
function find_freelancer_portfolio_by_id(int $portfolioId, int $freelancerId): ?array
{
    $stmt = db()->prepare(
        'SELECT id, freelancer_id, title, description, image_path, project_url, created_at, updated_at
         FROM portfolios
         WHERE id = ? AND freelancer_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('ii', $portfolioId, $freelancerId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    return $row;
}

/**
 * Mengembalikan URL gambar portofolio untuk ditampilkan di UI.
 */
function get_freelancer_portfolio_image_url(?string $imagePath, int $portfolioId): string
{
    if (!empty($imagePath)) {
        if (str_starts_with($imagePath, 'storage/uploads/portfolios/') && is_file(BASE_PATH . '/' . $imagePath)) {
            return app_url('pages/portfolio-image.php?id=' . $portfolioId . '&v=' . filemtime(BASE_PATH . '/' . $imagePath));
        }

        if (str_starts_with($imagePath, 'assets/') && is_file(BASE_PATH . '/' . $imagePath)) {
            return app_url($imagePath);
        }
    }

    return app_url('assets/images/portfolio/portfolio-1.svg');
}

/**
 * Validasi dan simpan file upload gambar portofolio (maks 5 MB, JPG/PNG/WEBP).
 */
function process_portfolio_image_upload(
    int $freelancerId,
    ?array $imageFile,
    ?string $currentImagePath,
    bool $isRequired
): array {
    $hasUpload = $imageFile !== null && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if (!$hasUpload) {
        if ($isRequired && empty($currentImagePath)) {
            return ['ok' => false, 'path' => null, 'uploaded' => false, 'error' => 'Gambar portofolio wajib diunggah.'];
        }

        return ['ok' => true, 'path' => $currentImagePath, 'uploaded' => false, 'error' => null];
    }

    if ($imageFile['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => $currentImagePath, 'uploaded' => false, 'error' => 'Gagal mengunggah gambar portofolio. Silakan coba lagi.'];
    }

    $maxSize = 5 * 1024 * 1024; // 5 MB
    if (($imageFile['size'] ?? 0) > $maxSize) {
        return ['ok' => false, 'path' => $currentImagePath, 'uploaded' => false, 'error' => 'Ukuran gambar portofolio maksimal 5 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($imageFile['tmp_name']);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mimeType])) {
        return ['ok' => false, 'path' => $currentImagePath, 'uploaded' => false, 'error' => 'Format gambar portofolio harus JPG, JPEG, PNG, atau WEBP.'];
    }

    $uploadDir = BASE_PATH . '/storage/uploads/portfolios';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return ['ok' => false, 'path' => $currentImagePath, 'uploaded' => false, 'error' => 'Folder penyimpanan portofolio tidak dapat dibuat.'];
    }

    $ext = $allowedMimes[$mimeType];
    $safeFilename = 'portfolio_' . $freelancerId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = $uploadDir . '/' . $safeFilename;

    if (!move_uploaded_file($imageFile['tmp_name'], $destination)) {
        return ['ok' => false, 'path' => $currentImagePath, 'uploaded' => false, 'error' => 'Gagal menyimpan file gambar portofolio ke server.'];
    }

    return [
        'ok'       => true,
        'path'     => 'storage/uploads/portfolios/' . $safeFilename,
        'uploaded' => true,
        'error'    => null,
    ];
}

/**
 * Validasi dan simpan portofolio Freelancer (Create jika $portfolioId null, Update jika diisi).
 */
function save_freelancer_portfolio(
    int $freelancerId,
    array $input,
    ?array $imageFile = null,
    ?int $portfolioId = null
): array {
    $errors = [];

    $existing = null;
    if ($portfolioId !== null) {
        $existing = find_freelancer_portfolio_by_id($portfolioId, $freelancerId);
        if (!$existing) {
            return ['ok' => false, 'errors' => ['Portofolio tidak ditemukan atau bukan milik Anda.'], 'created' => false];
        }
    }

    $title = trim((string) ($input['title'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $projectUrl = trim((string) ($input['project_url'] ?? ''));

    if ($title === '' || mb_strlen($title) < 3 || mb_strlen($title) > 150) {
        $errors[] = 'Judul proyek wajib diisi (3–150 karakter).';
    }

    if ($description !== '' && mb_strlen($description) > 2000) {
        $errors[] = 'Deskripsi portofolio maksimal 2000 karakter.';
    }

    if ($projectUrl !== '') {
        if (mb_strlen($projectUrl) > 255) {
            $errors[] = 'URL proyek maksimal 255 karakter.';
        } elseif (!filter_var($projectUrl, FILTER_VALIDATE_URL) || (!str_starts_with($projectUrl, 'http://') && !str_starts_with($projectUrl, 'https://'))) {
            $errors[] = 'URL proyek harus diawali dengan http:// atau https:// dan berformat valid.';
        }
    }

    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors, 'created' => false];
    }

    $currentImagePath = $existing['image_path'] ?? null;
    $isCreate = ($existing === null);
    $imageResult = process_portfolio_image_upload($freelancerId, $imageFile, $currentImagePath, $isCreate);

    if (!$imageResult['ok']) {
        return ['ok' => false, 'errors' => [$imageResult['error']], 'created' => false];
    }

    $newImagePath = (string) $imageResult['path'];
    $descriptionParam = $description === '' ? null : $description;
    $projectUrlParam = $projectUrl === '' ? null : $projectUrl;

    if ($isCreate) {
        $stmt = db()->prepare(
            'INSERT INTO portfolios
                (freelancer_id, title, description, image_path, project_url, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->bind_param('issss', $freelancerId, $title, $descriptionParam, $newImagePath, $projectUrlParam);
        $stmt->execute();
        $stmt->close();

        return ['ok' => true, 'errors' => [], 'created' => true];
    }

    $stmt = db()->prepare(
        'UPDATE portfolios
         SET title = ?, description = ?, image_path = ?, project_url = ?, updated_at = NOW()
         WHERE id = ? AND freelancer_id = ?'
    );
    $stmt->bind_param('ssssii', $title, $descriptionParam, $newImagePath, $projectUrlParam, $portfolioId, $freelancerId);
    $stmt->execute();
    $stmt->close();

    if ($imageResult['uploaded'] && !empty($currentImagePath) && str_starts_with($currentImagePath, 'storage/uploads/portfolios/')) {
        $oldFile = BASE_PATH . '/' . $currentImagePath;
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    return ['ok' => true, 'errors' => [], 'created' => false];
}

/**
 * Menghapus portofolio milik Freelancer beserta file gambarnya di storage.
 */
function delete_freelancer_portfolio(int $portfolioId, int $freelancerId): array
{
    $existing = find_freelancer_portfolio_by_id($portfolioId, $freelancerId);
    if (!$existing) {
        return ['ok' => false, 'error' => 'Portofolio tidak ditemukan atau bukan milik Anda.'];
    }

    $stmt = db()->prepare('DELETE FROM portfolios WHERE id = ? AND freelancer_id = ?');
    $stmt->bind_param('ii', $portfolioId, $freelancerId);
    $stmt->execute();
    $stmt->close();

    if (!empty($existing['image_path']) && str_starts_with($existing['image_path'], 'storage/uploads/portfolios/')) {
        $filePath = BASE_PATH . '/' . $existing['image_path'];
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    return ['ok' => true, 'error' => null];
}

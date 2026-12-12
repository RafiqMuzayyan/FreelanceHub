<?php

declare(strict_types=1);

/**
 * Mengambil detail satu layanan aktif beserta data kategori dan Freelancer-nya.
 */
function find_active_service_by_id(int $serviceId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            s.id,
            s.freelancer_id,
            s.title,
            s.description,
            s.starting_price,
            s.estimated_days,
            s.cover_image_path,
            c.name AS category_name,
            u.full_name AS freelancer_name,
            u.avatar_path,
            fp.headline,
            fp.bio,
            fp.location,
            fp.experience_years
        FROM services s
        INNER JOIN users u ON u.id = s.freelancer_id
        INNER JOIN freelancer_profiles fp ON fp.user_id = u.id
        INNER JOIN categories c ON c.id = s.category_id
        WHERE s.id = ? AND s.status = 'active'
        LIMIT 1"
    );

    $stmt->bind_param('i', $serviceId);
    $stmt->execute();

    $result = $stmt->get_result();
    $service = $result->fetch_assoc();

    $stmt->close();

    return $service ?: null;
}

/**
 * Mengambil seluruh kategori yang aktif untuk dropdown layanan dan filter marketplace.
 */
function get_active_categories(): array
{
    $stmt = db()->prepare(
        'SELECT id, name, slug, description
         FROM categories
         WHERE is_active = 1
         ORDER BY name ASC'
    );
    $stmt->execute();

    $result = $stmt->get_result();
    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    $stmt->close();

    return $categories;
}

/**
 * Mengembalikan URL gambar cover layanan (atau gambar bawaan jika belum diunggah).
 */
function get_service_cover_url(?string $coverPath, int $serviceId): string
{
    if (!empty($coverPath) && is_file(BASE_PATH . '/' . $coverPath)) {
        return app_url('pages/service-cover.php?service_id=' . $serviceId . '&v=' . filemtime(BASE_PATH . '/' . $coverPath));
    }

    return app_url('assets/images/services/logo-design.svg');
}

/**
 * Mengambil daftar layanan milik Freelancer tertentu (kecuali yang berstatus removed).
 */
function get_freelancer_services(int $freelancerId, string $statusFilter = 'all'): array
{
    if (in_array($statusFilter, ['active', 'inactive'], true)) {
        $stmt = db()->prepare(
            "SELECT
                s.id,
                s.freelancer_id,
                s.category_id,
                s.title,
                s.slug,
                s.description,
                s.starting_price,
                s.estimated_days,
                s.cover_image_path,
                s.status,
                s.created_at,
                s.updated_at,
                c.name AS category_name
             FROM services s
             INNER JOIN categories c ON c.id = s.category_id
             WHERE s.freelancer_id = ? AND s.status = ?
             ORDER BY s.updated_at DESC, s.id DESC"
        );
        $stmt->bind_param('is', $freelancerId, $statusFilter);
    } else {
        $stmt = db()->prepare(
            "SELECT
                s.id,
                s.freelancer_id,
                s.category_id,
                s.title,
                s.slug,
                s.description,
                s.starting_price,
                s.estimated_days,
                s.cover_image_path,
                s.status,
                s.created_at,
                s.updated_at,
                c.name AS category_name
             FROM services s
             INNER JOIN categories c ON c.id = s.category_id
             WHERE s.freelancer_id = ? AND s.status <> 'removed'
             ORDER BY s.updated_at DESC, s.id DESC"
        );
        $stmt->bind_param('i', $freelancerId);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $services = [];
    while ($row = $result->fetch_assoc()) {
        $services[] = $row;
    }
    $stmt->close();

    return $services;
}

/**
 * Mengambil satu layanan milik Freelancer tertentu (memastikan kepemilikan).
 */
function find_freelancer_service_by_id(int $serviceId, int $freelancerId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            s.id,
            s.freelancer_id,
            s.category_id,
            s.title,
            s.slug,
            s.description,
            s.starting_price,
            s.estimated_days,
            s.cover_image_path,
            s.status,
            s.created_at,
            s.updated_at
         FROM services s
         WHERE s.id = ? AND s.freelancer_id = ? AND s.status <> 'removed'
         LIMIT 1"
    );
    $stmt->bind_param('ii', $serviceId, $freelancerId);
    $stmt->execute();

    $result = $stmt->get_result();
    $service = $result->fetch_assoc() ?: null;
    $stmt->close();

    return $service;
}

/**
 * Membuat slug unik untuk layanan baru berdasarkan judul.
 */
function generate_unique_service_slug(string $title, ?int $excludeServiceId = null): string
{
    $base = strtolower(trim($title));
    $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
    $base = trim($base, '-');
    if ($base === '') {
        $base = 'layanan';
    }
    $base = substr($base, 0, 150);

    $slug = $base;
    $counter = 2;

    while (true) {
        if ($excludeServiceId !== null) {
            $stmt = db()->prepare('SELECT id FROM services WHERE slug = ? AND id <> ? LIMIT 1');
            $stmt->bind_param('si', $slug, $excludeServiceId);
        } else {
            $stmt = db()->prepare('SELECT id FROM services WHERE slug = ? LIMIT 1');
            $stmt->bind_param('s', $slug);
        }
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();

        if (!$exists) {
            return $slug;
        }

        $slug = substr($base, 0, 140) . '-' . $counter;
        $counter++;
    }
}

/**
 * Validasi dan simpan file upload cover layanan (maks 5 MB, JPG/PNG/WEBP).
 */
function process_service_cover_upload(int $freelancerId, ?array $coverFile, ?string $currentCoverPath): array
{
    if ($coverFile === null || ($coverFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => $currentCoverPath, 'uploaded' => false, 'error' => null];
    }

    if ($coverFile['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => $currentCoverPath, 'uploaded' => false, 'error' => 'Gagal mengunggah gambar cover layanan. Silakan coba lagi.'];
    }

    $maxSize = 5 * 1024 * 1024; // 5 MB
    if (($coverFile['size'] ?? 0) > $maxSize) {
        return ['ok' => false, 'path' => $currentCoverPath, 'uploaded' => false, 'error' => 'Ukuran gambar cover maksimal 5 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($coverFile['tmp_name']);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mimeType])) {
        return ['ok' => false, 'path' => $currentCoverPath, 'uploaded' => false, 'error' => 'Format gambar cover harus JPG, JPEG, PNG, atau WEBP.'];
    }

    $uploadDir = BASE_PATH . '/storage/uploads/services';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return ['ok' => false, 'path' => $currentCoverPath, 'uploaded' => false, 'error' => 'Folder penyimpanan cover layanan tidak dapat dibuat.'];
    }

    $ext = $allowedMimes[$mimeType];
    $safeFilename = 'service_' . $freelancerId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = $uploadDir . '/' . $safeFilename;

    if (!move_uploaded_file($coverFile['tmp_name'], $destination)) {
        return ['ok' => false, 'path' => $currentCoverPath, 'uploaded' => false, 'error' => 'Gagal menyimpan file cover layanan ke server.'];
    }

    return [
        'ok'       => true,
        'path'     => 'storage/uploads/services/' . $safeFilename,
        'uploaded' => true,
        'error'    => null,
    ];
}

/**
 * Validasi dan simpan layanan Freelancer (Create jika $serviceId null, Update jika diisi).
 */
function save_freelancer_service(int $freelancerId, array $input, ?array $coverFile = null, ?int $serviceId = null): array
{
    $errors = [];

    $existing = null;
    if ($serviceId !== null) {
        $existing = find_freelancer_service_by_id($serviceId, $freelancerId);
        if (!$existing) {
            return ['ok' => false, 'errors' => ['Layanan tidak ditemukan atau bukan milik Anda.'], 'service_id' => null, 'created' => false];
        }
    }

    $title = trim((string) ($input['title'] ?? ''));
    $categoryIdRaw = trim((string) ($input['category_id'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $priceRaw = str_replace(['.', ',', ' '], ['', '.', ''], trim((string) ($input['starting_price'] ?? '')));
    $daysRaw = trim((string) ($input['estimated_days'] ?? ''));
    $status = trim((string) ($input['status'] ?? 'active'));

    if ($title === '' || mb_strlen($title) < 5 || mb_strlen($title) > 150) {
        $errors[] = 'Judul layanan wajib diisi (5–150 karakter).';
    }

    $categoryId = ctype_digit($categoryIdRaw) ? (int) $categoryIdRaw : 0;
    if ($categoryId < 1) {
        $errors[] = 'Kategori layanan wajib dipilih.';
    } else {
        $stmtCat = db()->prepare('SELECT id FROM categories WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmtCat->bind_param('i', $categoryId);
        $stmtCat->execute();
        $stmtCat->store_result();
        if ($stmtCat->num_rows === 0) {
            $errors[] = 'Kategori yang dipilih tidak valid atau tidak aktif.';
        }
        $stmtCat->close();
    }

    if ($description === '' || mb_strlen($description) < 20 || mb_strlen($description) > 5000) {
        $errors[] = 'Deskripsi layanan wajib diisi (minimal 20 karakter, maksimal 5000 karakter).';
    }

    $startingPrice = 0.0;
    if ($priceRaw === '' || !is_numeric($priceRaw) || (float) $priceRaw <= 0) {
        $errors[] = 'Harga mulai harus berupa angka lebih dari 0.';
    } elseif ((float) $priceRaw > 999999999) {
        $errors[] = 'Harga mulai terlalu besar.';
    } else {
        $startingPrice = round((float) $priceRaw, 2);
    }

    $estimatedDays = 0;
    if ($daysRaw === '' || !ctype_digit($daysRaw) || (int) $daysRaw < 1 || (int) $daysRaw > 365) {
        $errors[] = 'Estimasi pengerjaan harus antara 1 sampai 365 hari.';
    } else {
        $estimatedDays = (int) $daysRaw;
    }

    if (!in_array($status, ['active', 'inactive'], true)) {
        $status = 'active';
    }

    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors, 'service_id' => $serviceId, 'created' => false];
    }

    $currentCoverPath = $existing['cover_image_path'] ?? null;
    $coverResult = process_service_cover_upload($freelancerId, $coverFile, $currentCoverPath);
    if (!$coverResult['ok']) {
        return ['ok' => false, 'errors' => [$coverResult['error']], 'service_id' => $serviceId, 'created' => false];
    }

    $newCoverPath = $coverResult['path'];

    if ($existing === null) {
        $slug = generate_unique_service_slug($title);

        $stmt = db()->prepare(
            'INSERT INTO services
                (freelancer_id, category_id, title, slug, description, starting_price, estimated_days, cover_image_path, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->bind_param(
            'iisssdiss',
            $freelancerId,
            $categoryId,
            $title,
            $slug,
            $description,
            $startingPrice,
            $estimatedDays,
            $newCoverPath,
            $status
        );
        $stmt->execute();
        $newId = (int) db()->insert_id;
        $stmt->close();

        return ['ok' => true, 'errors' => [], 'service_id' => $newId, 'created' => true];
    }

    $stmt = db()->prepare(
        'UPDATE services
         SET category_id = ?, title = ?, description = ?, starting_price = ?, estimated_days = ?, cover_image_path = ?, status = ?, updated_at = NOW()
         WHERE id = ? AND freelancer_id = ?'
    );
    $stmt->bind_param(
        'issdissii',
        $categoryId,
        $title,
        $description,
        $startingPrice,
        $estimatedDays,
        $newCoverPath,
        $status,
        $serviceId,
        $freelancerId
    );
    $stmt->execute();
    $stmt->close();

    if ($coverResult['uploaded'] && !empty($currentCoverPath)) {
        $oldFile = BASE_PATH . '/' . $currentCoverPath;
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    return ['ok' => true, 'errors' => [], 'service_id' => $serviceId, 'created' => false];
}

/**
 * Mengaktifkan atau menonaktifkan layanan milik Freelancer.
 */
function toggle_freelancer_service_status(int $serviceId, int $freelancerId): array
{
    $service = find_freelancer_service_by_id($serviceId, $freelancerId);
    if (!$service) {
        return ['ok' => false, 'new_status' => null, 'error' => 'Layanan tidak ditemukan atau bukan milik Anda.'];
    }

    $newStatus = $service['status'] === 'active' ? 'inactive' : 'active';

    $stmt = db()->prepare(
        'UPDATE services
         SET status = ?, updated_at = NOW()
         WHERE id = ? AND freelancer_id = ?'
    );
    $stmt->bind_param('sii', $newStatus, $serviceId, $freelancerId);
    $stmt->execute();
    $stmt->close();

    return ['ok' => true, 'new_status' => $newStatus, 'error' => null];
}

/**
 * Menghapus (soft delete -> status removed) layanan milik Freelancer agar riwayat order tetap aman.
 */
function remove_freelancer_service(int $serviceId, int $freelancerId): array
{
    $service = find_freelancer_service_by_id($serviceId, $freelancerId);
    if (!$service) {
        return ['ok' => false, 'error' => 'Layanan tidak ditemukan atau bukan milik Anda.'];
    }

    $stmt = db()->prepare(
        "UPDATE services
         SET status = 'removed', updated_at = NOW()
         WHERE id = ? AND freelancer_id = ?"
    );
    $stmt->bind_param('ii', $serviceId, $freelancerId);
    $stmt->execute();
    $stmt->close();

    return ['ok' => true, 'error' => null];
}
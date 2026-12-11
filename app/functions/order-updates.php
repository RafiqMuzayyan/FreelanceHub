<?php

declare(strict_types=1);

/**
 * Mengambil riwayat update order berdasarkan jenisnya ('progress', 'preview', 'final', 'revision_delivery'),
 * urut dari versi terbaru.
 */
function find_order_updates_by_type(int $orderId, string $updateType): array
{
    $stmt = db()->prepare(
        "SELECT
            ou.id,
            ou.order_id,
            ou.uploaded_by,
            ou.update_type,
            ou.message,
            ou.file_path,
            ou.original_file_name,
            ou.mime_type,
            ou.file_size,
            ou.version_no,
            ou.created_at,
            u.full_name AS uploader_name
        FROM order_updates ou
        INNER JOIN users u ON u.id = ou.uploaded_by
        WHERE ou.order_id = ? AND ou.update_type = ?
        ORDER BY ou.version_no DESC, ou.created_at DESC"
    );

    $stmt->bind_param('is', $orderId, $updateType);
    $stmt->execute();

    $updates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $updates;
}

/**
 * Mengambil satu record order_updates berdasarkan ID (dipakai untuk download aman dari storage).
 */
function find_order_update_by_id(int $updateId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            id,
            order_id,
            uploaded_by,
            update_type,
            message,
            file_path,
            original_file_name,
            mime_type,
            file_size,
            version_no,
            created_at
        FROM order_updates
        WHERE id = ?
        LIMIT 1"
    );

    $stmt->bind_param('i', $updateId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Menyimpan catatan/kiriman baru ke tabel order_updates dengan version_no otomatis.
 */
function create_order_update(
    int $orderId,
    int $uploadedBy,
    string $updateType,
    string $message,
    ?string $filePath = null,
    ?string $originalFileName = null,
    ?string $mimeType = null,
    ?int $fileSize = null
): array {
    $conn = db();

    $verStmt = $conn->prepare(
        "SELECT COALESCE(MAX(version_no), 0) AS max_version
         FROM order_updates
         WHERE order_id = ? AND update_type = ?"
    );
    $verStmt->bind_param('is', $orderId, $updateType);
    $verStmt->execute();
    $maxVersion = (int) ($verStmt->get_result()->fetch_assoc()['max_version'] ?? 0);
    $verStmt->close();

    $nextVersion = $maxVersion + 1;

    $stmt = $conn->prepare(
        "INSERT INTO order_updates (
            order_id,
            uploaded_by,
            update_type,
            message,
            file_path,
            original_file_name,
            mime_type,
            file_size,
            version_no
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        'iisssssii',
        $orderId,
        $uploadedBy,
        $updateType,
        $message,
        $filePath,
        $originalFileName,
        $mimeType,
        $fileSize,
        $nextVersion
    );
    $stmt->execute();

    $updateId = (int) $stmt->insert_id;
    $stmt->close();

    return [
        'id' => $updateId,
        'version_no' => $nextVersion,
    ];
}

/**
 * Memvalidasi dan menyimpan file upload ke folder private storage/order-updates/order-{id}/.
 * Mengembalikan array metadata file jika berhasil, atau ['error' => '...'] jika gagal.
 */
function store_order_update_file(array $file, int $orderId, string $prefix = 'progress'): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['error' => 'Gagal mengunggah file. Pastikan ukuran file tidak melebihi batas server.'];
    }

    $maxBytes = 20 * 1024 * 1024; // 20 MB
    $fileSize = (int) ($file['size'] ?? 0);

    if ($fileSize <= 0 || $fileSize > $maxBytes) {
        return ['error' => 'Ukuran file maksimal 20 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['error' => 'File upload tidak valid.'];
    }

    // Periksa MIME type asli dari isi file (bukan dari ekstensi nama file)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = (string) $finfo->file($tmpPath);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];

    if (!isset($allowedMimes[$mimeType])) {
        return ['error' => 'Format file tidak didukung. Gunakan JPG, PNG, WEBP, PDF, atau ZIP.'];
    }

    $extension = $allowedMimes[$mimeType];
    $relativeDir = 'storage/uploads/order-updates/order-' . $orderId;
    $absoluteDir = BASE_PATH . '/' . $relativeDir;

    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0755, true) && !is_dir($absoluteDir)) {
        return ['error' => 'Folder penyimpanan tidak dapat dibuat.'];
    }

    $safeFileName = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $relativePath = $relativeDir . '/' . $safeFileName;
    $absolutePath = BASE_PATH . '/' . $relativePath;

    if (!move_uploaded_file($tmpPath, $absolutePath)) {
        return ['error' => 'File gagal disimpan ke penyimpanan server.'];
    }

    return [
        'file_path' => $relativePath,
        'original_file_name' => basename((string) ($file['name'] ?? $safeFileName)),
        'mime_type' => $mimeType,
        'file_size' => $fileSize,
    ];
}

/**
 * Memformat ukuran file (byte) menjadi teks KB / MB yang enak dibaca.
 */
function format_file_size(?int $bytes): string
{
    if ($bytes === null || $bytes <= 0) {
        return '0 B';
    }

    if ($bytes >= 1024 * 1024) {
        return number_format($bytes / (1024 * 1024), 1) . ' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }

    return $bytes . ' B';
}

/**
 * Menyimpan file preview ke order_updates dan mengubah status order menjadi 'preview_submitted'
 * dalam satu transaksi database.
 */
function submit_preview_and_update_order(
    int $orderId,
    int $uploadedBy,
    string $message,
    string $filePath,
    string $originalFileName,
    string $mimeType,
    int $fileSize
): array {
    $conn = db();
    $conn->begin_transaction();

    try {
        $result = create_order_update(
            $orderId,
            $uploadedBy,
            'preview',
            $message,
            $filePath,
            $originalFileName,
            $mimeType,
            $fileSize
        );

        $ordStmt = $conn->prepare(
            "UPDATE orders
             SET status = 'preview_submitted'
             WHERE id = ? AND status IN ('in_progress', 'overdue', 'preview_submitted')"
        );
        $ordStmt->bind_param('i', $orderId);
        $ordStmt->execute();
        $ordStmt->close();

        $conn->commit();

        return $result;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
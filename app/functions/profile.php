<?php

declare(strict_types=1);

/**
 * Mengambil data lengkap user berdasarkan ID.
 */
function get_user_profile(int $userId): ?array
{
    $stmt = db()->prepare(
        'SELECT id, username, email, full_name, phone, avatar_path, account_type, status
         FROM users
         WHERE id = ?
         LIMIT 1'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc() ?: null;
    $stmt->close();

    return $user;
}

/**
 * Mengecek apakah user sudah mengaktifkan profil Freelancer.
 */
function is_user_freelancer(int $userId): bool
{
    $stmt = db()->prepare(
        'SELECT user_id
         FROM freelancer_profiles
         WHERE user_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->store_result();

    $exists = $stmt->num_rows > 0;
    $stmt->close();

    return $exists;
}

/**
 * Mengembalikan URL foto profil user (atau avatar bawaan jika belum upload).
 */
function get_avatar_url(?string $avatarPath, int $userId): string
{
    if (!empty($avatarPath) && is_file(BASE_PATH . '/' . $avatarPath)) {
        return app_url('pages/avatar.php?user_id=' . $userId . '&v=' . filemtime(BASE_PATH . '/' . $avatarPath));
    }

    return app_url('assets/images/avatars/rafiq.svg');
}

/**
 * Validasi dan update profil dasar user (tabel users) + upload foto opsional.
 * Mengembalikan ['ok' => bool, 'errors' => string[]].
 */
function update_user_profile(int $userId, array $input, ?array $avatarFile = null): array
{
    $errors = [];

    $fullName = trim((string) ($input['full_name'] ?? ''));
    $username = trim((string) ($input['username'] ?? ''));
    $email = trim((string) ($input['email'] ?? ''));
    $phone = trim((string) ($input['phone'] ?? ''));

    // 1. Validasi field teks
    if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
        $errors[] = 'Nama lengkap wajib diisi (2–100 karakter).';
    }

    if ($username === '' || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
        $errors[] = 'Username harus 3–50 karakter (huruf, angka, titik, garis bawah, atau strip).';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }

    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{8,20}$/', $phone)) {
        $errors[] = 'Format nomor telepon tidak valid (8–20 karakter angka/tanda + -).';
    }

    // 2. Cek keunikan username dan email (kecuali milik user sendiri)
    if (empty($errors)) {
        $stmt = db()->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
        $stmt->bind_param('si', $username, $userId);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'Username sudah digunakan oleh pengguna lain.';
        }
        $stmt->close();

        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $stmt->bind_param('si', $email, $userId);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'Email sudah terdaftar pada akun lain.';
        }
        $stmt->close();
    }

    // 3. Validasi upload avatar (jika user memilih file baru)
    $currentUser = get_user_profile($userId);
    if (!$currentUser) {
        return ['ok' => false, 'errors' => ['Data akun tidak ditemukan.']];
    }

    $newAvatarPath = $currentUser['avatar_path'];
    $uploadedNewFile = false;

    if ($avatarFile !== null && ($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($avatarFile['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Gagal mengunggah foto profil. Silakan coba lagi.';
        } else {
            $maxSize = 2 * 1024 * 1024; // 2 MB
            if (($avatarFile['size'] ?? 0) > $maxSize) {
                $errors[] = 'Ukuran foto profil maksimal 2 MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($avatarFile['tmp_name']);

                $allowedMimes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($allowedMimes[$mimeType])) {
                    $errors[] = 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.';
                } elseif (empty($errors)) {
                    $uploadDir = BASE_PATH . '/storage/uploads/avatars';
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                        $errors[] = 'Folder penyimpanan foto profil tidak dapat dibuat.';
                    } else {
                        $ext = $allowedMimes[$mimeType];
                        $safeFilename = 'avatar_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                        $destination = $uploadDir . '/' . $safeFilename;

                        if (!move_uploaded_file($avatarFile['tmp_name'], $destination)) {
                            $errors[] = 'Gagal menyimpan file foto profil ke server.';
                        } else {
                            $newAvatarPath = 'storage/uploads/avatars/' . $safeFilename;
                            $uploadedNewFile = true;
                        }
                    }
                }
            }
        }
    }

    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors];
    }

    // 4. Simpan perubahan ke database
    $phoneParam = $phone === '' ? null : $phone;

    $stmt = db()->prepare(
        'UPDATE users
         SET full_name = ?, username = ?, email = ?, phone = ?, avatar_path = ?, updated_at = NOW()
         WHERE id = ?'
    );
    $stmt->bind_param('sssssi', $fullName, $username, $email, $phoneParam, $newAvatarPath, $userId);
    $stmt->execute();
    $stmt->close();

    // Hapus file avatar lama jika baru saja upload avatar baru
    if ($uploadedNewFile && !empty($currentUser['avatar_path'])) {
        $oldFile = BASE_PATH . '/' . $currentUser['avatar_path'];
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    // 5. Sinkronkan data session agar nama di topbar langsung berubah
    $_SESSION['user']['full_name'] = $fullName;
    $_SESSION['user']['username'] = $username;
    $_SESSION['user']['email'] = $email;

    return ['ok' => true, 'errors' => []];
}

/**
 * Mengambil data profil Freelancer berdasarkan user_id.
 */
function get_freelancer_profile(int $userId): ?array
{
    $stmt = db()->prepare(
        'SELECT user_id, headline, bio, location, experience_years,
                bank_name, bank_account_holder, bank_account_number, is_available
         FROM freelancer_profiles
         WHERE user_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $profile = $result->fetch_assoc() ?: null;
    $stmt->close();

    return $profile;
}

/**
 * Mengambil statistik nyata (rating & proyek selesai) dari database.
 */
function get_freelancer_stats(int $userId): array
{
    $avgRating = null;
    $reviewCount = 0;
    $completedOrders = 0;

    $stmt = db()->prepare(
        'SELECT AVG(rating) AS avg_rating, COUNT(*) AS total_reviews
         FROM reviews
         WHERE freelancer_id = ?'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row && (int) $row['total_reviews'] > 0) {
        $avgRating = round((float) $row['avg_rating'], 1);
        $reviewCount = (int) $row['total_reviews'];
    }

    $stmt = db()->prepare(
        'SELECT COUNT(*) AS total_completed
         FROM orders
         WHERE freelancer_id = ? AND status = "completed"'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $orderRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($orderRow) {
        $completedOrders = (int) $orderRow['total_completed'];
    }

    return [
        'avg_rating'       => $avgRating,
        'review_count'     => $reviewCount,
        'completed_orders' => $completedOrders,
    ];
}

/**
 * Validasi dan simpan file upload foto profil user (maks 2 MB, JPG/PNG/WEBP).
 * Mengembalikan ['ok' => bool, 'path' => ?string, 'uploaded' => bool, 'error' => ?string].
 */
function process_avatar_upload(int $userId, ?array $avatarFile, ?string $currentAvatarPath): array
{
    if ($avatarFile === null || ($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => $currentAvatarPath, 'uploaded' => false, 'error' => null];
    }

    if ($avatarFile['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => $currentAvatarPath, 'uploaded' => false, 'error' => 'Gagal mengunggah foto profil. Silakan coba lagi.'];
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
    if (($avatarFile['size'] ?? 0) > $maxSize) {
        return ['ok' => false, 'path' => $currentAvatarPath, 'uploaded' => false, 'error' => 'Ukuran foto profil maksimal 2 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($avatarFile['tmp_name']);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mimeType])) {
        return ['ok' => false, 'path' => $currentAvatarPath, 'uploaded' => false, 'error' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.'];
    }

    $uploadDir = BASE_PATH . '/storage/uploads/avatars';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return ['ok' => false, 'path' => $currentAvatarPath, 'uploaded' => false, 'error' => 'Folder penyimpanan foto profil tidak dapat dibuat.'];
    }

    $ext = $allowedMimes[$mimeType];
    $safeFilename = 'avatar_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = $uploadDir . '/' . $safeFilename;

    if (!move_uploaded_file($avatarFile['tmp_name'], $destination)) {
        return ['ok' => false, 'path' => $currentAvatarPath, 'uploaded' => false, 'error' => 'Gagal menyimpan file foto profil ke server.'];
    }

    return [
        'ok'       => true,
        'path'     => 'storage/uploads/avatars/' . $safeFilename,
        'uploaded' => true,
        'error'    => null,
    ];
}

/**
 * Validasi dan simpan profil Freelancer (INSERT jika baru, UPDATE jika sudah ada),
 * sekaligus mendukung upload foto profil opsional ke tabel users.
 */
function save_freelancer_profile(int $userId, array $input, ?array $avatarFile = null): array
{
    $errors = [];

    $headline = trim((string) ($input['headline'] ?? ''));
    $bio = trim((string) ($input['bio'] ?? ''));
    $location = trim((string) ($input['location'] ?? ''));
    $expRaw = trim((string) ($input['experience_years'] ?? ''));
    $isAvailable = isset($input['is_available']) && (string) $input['is_available'] === '1' ? 1 : 0;

    $bankName = trim((string) ($input['bank_name'] ?? ''));
    $bankHolder = trim((string) ($input['bank_account_holder'] ?? ''));
    $bankNumber = trim((string) ($input['bank_account_number'] ?? ''));

    if ($headline === '' || mb_strlen($headline) < 3 || mb_strlen($headline) > 150) {
        $errors[] = 'Headline profesi wajib diisi (3–150 karakter).';
    }

    if ($bio === '' || mb_strlen($bio) < 10 || mb_strlen($bio) > 2000) {
        $errors[] = 'Bio profesional wajib diisi (10–2000 karakter).';
    }

    if ($location !== '' && mb_strlen($location) > 100) {
        $errors[] = 'Lokasi maksimal 100 karakter.';
    }

    $experienceYears = 0;
    if ($expRaw !== '') {
        if (!ctype_digit($expRaw) || (int) $expRaw < 0 || (int) $expRaw > 60) {
            $errors[] = 'Pengalaman harus berupa angka tahun yang valid (0–60).';
        } else {
            $experienceYears = (int) $expRaw;
        }
    }

    if ($bankName !== '' && mb_strlen($bankName) > 100) {
        $errors[] = 'Nama bank maksimal 100 karakter.';
    }
    if ($bankHolder !== '' && mb_strlen($bankHolder) > 100) {
        $errors[] = 'Nama pemilik rekening maksimal 100 karakter.';
    }
    if ($bankNumber !== '' && !preg_match('/^[0-9\-\s]{5,50}$/', $bankNumber)) {
        $errors[] = 'Nomor rekening hanya boleh berisi angka, spasi, atau strip (5–50 karakter).';
    }

    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors, 'created' => false];
    }

    // Proses upload avatar opsional (hanya jika tidak ada error validasi teks)
    $currentUser = get_user_profile($userId);
    if (!$currentUser) {
        return ['ok' => false, 'errors' => ['Data akun tidak ditemukan.'], 'created' => false];
    }

    $avatarResult = process_avatar_upload($userId, $avatarFile, $currentUser['avatar_path']);
    if (!$avatarResult['ok']) {
        return ['ok' => false, 'errors' => [$avatarResult['error']], 'created' => false];
    }

    if ($avatarResult['uploaded']) {
        $newAvatarPath = $avatarResult['path'];
        $stmtAvatar = db()->prepare('UPDATE users SET avatar_path = ?, updated_at = NOW() WHERE id = ?');
        $stmtAvatar->bind_param('si', $newAvatarPath, $userId);
        $stmtAvatar->execute();
        $stmtAvatar->close();

        if (!empty($currentUser['avatar_path'])) {
            $oldFile = BASE_PATH . '/' . $currentUser['avatar_path'];
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }
    }

    $locationParam = $location === '' ? null : $location;
    $bankNameParam = $bankName === '' ? null : $bankName;
    $bankHolderParam = $bankHolder === '' ? null : $bankHolder;
    $bankNumberParam = $bankNumber === '' ? null : $bankNumber;

    $alreadyFreelancer = is_user_freelancer($userId);

    if (!$alreadyFreelancer) {
        $stmt = db()->prepare(
            'INSERT INTO freelancer_profiles
                (user_id, headline, bio, location, experience_years,
                 bank_name, bank_account_holder, bank_account_number, is_available,
                 created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->bind_param(
            'isssisssi',
            $userId,
            $headline,
            $bio,
            $locationParam,
            $experienceYears,
            $bankNameParam,
            $bankHolderParam,
            $bankNumberParam,
            $isAvailable
        );
        $stmt->execute();
        $stmt->close();

        return ['ok' => true, 'errors' => [], 'created' => true];
    }

    $stmt = db()->prepare(
        'UPDATE freelancer_profiles
         SET headline = ?, bio = ?, location = ?, experience_years = ?,
             bank_name = ?, bank_account_holder = ?, bank_account_number = ?,
             is_available = ?, updated_at = NOW()
         WHERE user_id = ?'
    );
    $stmt->bind_param(
        'sssisssii',
        $headline,
        $bio,
        $locationParam,
        $experienceYears,
        $bankNameParam,
        $bankHolderParam,
        $bankNumberParam,
        $isAvailable,
        $userId
    );
    $stmt->execute();
    $stmt->close();

    return ['ok' => true, 'errors' => [], 'created' => false];
}
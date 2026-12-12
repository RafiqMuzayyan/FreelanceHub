<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/functions/admin-management-helpers.php';
require_once BASE_PATH . '/app/functions/payment-helpers.php';
require_once BASE_PATH . '/app/functions/notification.php';

/**
 * Ringkasan KPI pengguna untuk halaman Admin Kelola Pengguna.
 */
function get_admin_user_summary_counts(): array
{
    $conn = db();

    $uStmt = $conn->prepare(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) AS active,
            COALESCE(SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END), 0) AS suspended,
            COALESCE(SUM(CASE WHEN account_type = 'admin' THEN 1 ELSE 0 END), 0) AS admins
         FROM users"
    );
    $uStmt->execute();
    $uRow = $uStmt->get_result()->fetch_assoc() ?: [];
    $uStmt->close();

    $fStmt = $conn->prepare("SELECT COUNT(*) AS freelancers FROM freelancer_profiles");
    $fStmt->execute();
    $fRow = $fStmt->get_result()->fetch_assoc() ?: [];
    $fStmt->close();

    return [
        'total' => (int) ($uRow['total'] ?? 0),
        'active' => (int) ($uRow['active'] ?? 0),
        'suspended' => (int) ($uRow['suspended'] ?? 0),
        'admins' => (int) ($uRow['admins'] ?? 0),
        'freelancers' => (int) ($fRow['freelancers'] ?? 0),
    ];
}

/**
 * Mengambil daftar pengguna beserta status mode Freelancer dan jumlah order.
 */
function find_admin_users(
    string $roleFilter = 'all',
    string $statusFilter = 'all',
    string $search = ''
): array {
    $conditions = [];
    $types = '';
    $params = [];

    if ($roleFilter === 'admin') {
        $conditions[] = "u.account_type = 'admin'";
    } elseif ($roleFilter === 'freelancer') {
        $conditions[] = "u.account_type = 'user' AND fp.user_id IS NOT NULL";
    } elseif ($roleFilter === 'client_only') {
        $conditions[] = "u.account_type = 'user' AND fp.user_id IS NULL";
    }

    if (in_array($statusFilter, ['active', 'suspended'], true)) {
        $conditions[] = 'u.status = ?';
        $types .= 's';
        $params[] = $statusFilter;
    }

    $trimmedSearch = trim($search);
    if ($trimmedSearch !== '') {
        $conditions[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
        $like = '%' . $trimmedSearch . '%';
        $types .= 'sss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT
                u.id,
                u.username,
                u.email,
                u.full_name,
                u.phone,
                u.account_type,
                u.status,
                u.last_activity_at,
                u.created_at,
                CASE WHEN fp.user_id IS NOT NULL THEN 1 ELSE 0 END AS is_freelancer,
                fp.headline,
                (SELECT COUNT(*) FROM orders oc WHERE oc.client_id = u.id) AS client_orders_count,
                (SELECT COUNT(*) FROM orders ofr WHERE ofr.freelancer_id = u.id) AS freelancer_orders_count
            FROM users u
            LEFT JOIN freelancer_profiles fp ON fp.user_id = u.id
            {$whereSql}
            ORDER BY
                CASE WHEN u.status = 'suspended' THEN 0 ELSE 1 END ASC,
                u.created_at DESC,
                u.id DESC";

    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengaktifkan atau menangguhkan (suspend) akun user reguler oleh Admin.
 */
function update_user_status_by_admin(
    int $targetUserId,
    int $adminId,
    string $newStatus,
    string $reason = ''
): array {
    if (!in_array($newStatus, ['active', 'suspended'], true)) {
        return ['error' => 'Status akun tujuan tidak valid.'];
    }

    if ($targetUserId === $adminId) {
        return ['error' => 'Anda tidak dapat mengubah status akun Admin milik sendiri.'];
    }

    $cleanReason = trim($reason);
    if ($newStatus === 'suspended' && $cleanReason === '') {
        return ['error' => 'Alasan penangguhan akun wajib diisi.'];
    }

    $conn = db();
    $selStmt = $conn->prepare(
        "SELECT id, full_name, account_type, status
         FROM users
         WHERE id = ?
         LIMIT 1"
    );
    $selStmt->bind_param('i', $targetUserId);
    $selStmt->execute();
    $targetUser = $selStmt->get_result()->fetch_assoc();
    $selStmt->close();

    if (!$targetUser) {
        return ['error' => 'Pengguna tidak ditemukan.'];
    }

    if ((string) $targetUser['account_type'] === 'admin') {
        return ['error' => 'Akun Admin tidak dapat ditangguhkan dari halaman ini.'];
    }

    if ((string) $targetUser['status'] === $newStatus) {
        return ['error' => 'Status akun pengguna sudah sesuai dengan status yang dipilih.'];
    }

    $updStmt = $conn->prepare(
        "UPDATE users
         SET status = ?
         WHERE id = ?
           AND account_type = 'user'"
    );
    $updStmt->bind_param('si', $newStatus, $targetUserId);
    $updStmt->execute();
    $affected = $updStmt->affected_rows;
    $updStmt->close();

    if ($affected < 1) {
        return ['error' => 'Gagal memperbarui status akun pengguna.'];
    }

    if ($newStatus === 'suspended') {
        create_notification(
            $targetUserId,
            'account_suspended',
            'Akun Anda Ditangguhkan Sementara',
            "Akun Anda ditangguhkan (suspended) oleh Admin. Alasan: {$cleanReason}.",
            null
        );
    } else {
        create_notification(
            $targetUserId,
            'account_activated',
            'Akun Anda Diaktifkan Kembali',
            'Akun Anda telah diaktifkan kembali oleh Admin dan dapat menggunakan layanan FreelanceHub seperti biasa.',
            'client/my-orders.php'
        );
    }

    return ['user_id' => $targetUserId, 'status' => $newStatus];
}

/**
 * Ringkasan KPI kategori layanan untuk Admin.
 */
function get_admin_category_summary_counts(): array
{
    $stmt = db()->prepare(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active,
            COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS inactive
         FROM categories"
    );
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();

    return [
        'total' => (int) ($row['total'] ?? 0),
        'active' => (int) ($row['active'] ?? 0),
        'inactive' => (int) ($row['inactive'] ?? 0),
    ];
}

/**
 * Mengambil daftar kategori beserta jumlah layanan yang menggunakannya.
 */
function find_admin_categories(string $statusFilter = 'all', string $search = ''): array
{
    $conditions = [];
    $types = '';
    $params = [];

    if ($statusFilter === 'active') {
        $conditions[] = 'c.is_active = 1';
    } elseif ($statusFilter === 'inactive') {
        $conditions[] = 'c.is_active = 0';
    }

    $trimmedSearch = trim($search);
    if ($trimmedSearch !== '') {
        $conditions[] = '(c.name LIKE ? OR c.slug LIKE ? OR c.description LIKE ?)';
        $like = '%' . $trimmedSearch . '%';
        $types .= 'sss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT
                c.id,
                c.name,
                c.slug,
                c.description,
                c.is_active,
                c.created_at,
                c.updated_at,
                COUNT(s.id) AS service_count
            FROM categories c
            LEFT JOIN services s ON s.category_id = c.id
            {$whereSql}
            GROUP BY c.id, c.name, c.slug, c.description, c.is_active, c.created_at, c.updated_at
            ORDER BY c.name ASC, c.id ASC";

    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengambil detail satu kategori berdasarkan ID.
 */
function find_admin_category_by_id(int $categoryId): ?array
{
    $stmt = db()->prepare(
        "SELECT id, name, slug, description, is_active, created_at, updated_at
         FROM categories
         WHERE id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $categoryId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Memastikan slug kategori unik di tabel categories.
 */
function build_unique_category_slug(mysqli $conn, string $name, int $excludeId = 0): string
{
    $baseSlug = generate_category_slug($name);
    $candidate = $baseSlug;
    $suffix = 2;

    while (true) {
        $stmt = $conn->prepare(
            "SELECT id
             FROM categories
             WHERE slug = ?
               AND id != ?
             LIMIT 1"
        );
        $stmt->bind_param('si', $candidate, $excludeId);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists === null) {
            return $candidate;
        }

        $candidate = mb_substr($baseSlug, 0, 90) . '-' . $suffix;
        $suffix++;
    }
}

/**
 * Menambahkan kategori layanan baru oleh Admin.
 */
function create_category_by_admin(string $name, string $description, int $isActive): array
{
    $cleanName = trim($name);
    $cleanDesc = trim($description);
    $activeFlag = $isActive === 1 ? 1 : 0;

    if ($cleanName === '') {
        return ['error' => 'Nama kategori wajib diisi.'];
    }

    $conn = db();

    $dupStmt = $conn->prepare("SELECT id FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1");
    $dupStmt->bind_param('s', $cleanName);
    $dupStmt->execute();
    $exists = $dupStmt->get_result()->fetch_assoc();
    $dupStmt->close();

    if ($exists !== null) {
        return ['error' => 'Nama kategori tersebut sudah terdaftar.'];
    }

    $slug = build_unique_category_slug($conn, $cleanName);
    $descParam = $cleanDesc !== '' ? $cleanDesc : null;

    $insStmt = $conn->prepare(
        "INSERT INTO categories (name, slug, description, is_active)
         VALUES (?, ?, ?, ?)"
    );
    $insStmt->bind_param('sssi', $cleanName, $slug, $descParam, $activeFlag);
    $insStmt->execute();
    $categoryId = (int) $insStmt->insert_id;
    $insStmt->close();

    return ['id' => $categoryId, 'slug' => $slug];
}

/**
 * Memperbarui data kategori layanan oleh Admin.
 */
function update_category_by_admin(
    int $categoryId,
    string $name,
    string $description,
    int $isActive
): array {
    $cleanName = trim($name);
    $cleanDesc = trim($description);
    $activeFlag = $isActive === 1 ? 1 : 0;

    if ($cleanName === '') {
        return ['error' => 'Nama kategori wajib diisi.'];
    }

    $conn = db();

    $existing = find_admin_category_by_id($categoryId);
    if ($existing === null) {
        return ['error' => 'Kategori tidak ditemukan.'];
    }

    $dupStmt = $conn->prepare(
        "SELECT id
         FROM categories
         WHERE LOWER(name) = LOWER(?)
           AND id != ?
         LIMIT 1"
    );
    $dupStmt->bind_param('si', $cleanName, $categoryId);
    $dupStmt->execute();
    $dup = $dupStmt->get_result()->fetch_assoc();
    $dupStmt->close();

    if ($dup !== null) {
        return ['error' => 'Nama kategori tersebut sudah digunakan kategori lain.'];
    }

    $slug = build_unique_category_slug($conn, $cleanName, $categoryId);
    $descParam = $cleanDesc !== '' ? $cleanDesc : null;

    $updStmt = $conn->prepare(
        "UPDATE categories
         SET name = ?,
             slug = ?,
             description = ?,
             is_active = ?
         WHERE id = ?"
    );
    $updStmt->bind_param('sssii', $cleanName, $slug, $descParam, $activeFlag, $categoryId);
    $updStmt->execute();
    $updStmt->close();

    return ['id' => $categoryId, 'slug' => $slug];
}

/**
 * Mengaktifkan atau menonaktifkan kategori layanan.
 */
function toggle_category_status_by_admin(int $categoryId, int $isActive): array
{
    $activeFlag = $isActive === 1 ? 1 : 0;

    $stmt = db()->prepare("UPDATE categories SET is_active = ? WHERE id = ?");
    $stmt->bind_param('ii', $activeFlag, $categoryId);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected < 1 && find_admin_category_by_id($categoryId) === null) {
        return ['error' => 'Kategori tidak ditemukan.'];
    }

    return ['id' => $categoryId, 'is_active' => $activeFlag];
}

/**
 * Menghapus kategori yang belum digunakan layanan mana pun; menolak jika sudah dipakai layanan.
 */
function delete_category_by_admin(int $categoryId): array
{
    $conn = db();

    if (find_admin_category_by_id($categoryId) === null) {
        return ['error' => 'Kategori tidak ditemukan.'];
    }

    $cntStmt = $conn->prepare("SELECT COUNT(*) AS total FROM services WHERE category_id = ?");
    $cntStmt->bind_param('i', $categoryId);
    $cntStmt->execute();
    $serviceCount = (int) ($cntStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $cntStmt->close();

    if ($serviceCount > 0) {
        return ['error' => "Kategori tidak dapat dihapus karena masih digunakan oleh {$serviceCount} layanan. Nonaktifkan saja kategori ini agar data layanan lama tetap aman."];
    }

    $delStmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $delStmt->bind_param('i', $categoryId);
    $delStmt->execute();
    $delStmt->close();

    return ['deleted' => true];
}

/**
 * Ringkasan KPI layanan marketplace untuk Admin Moderasi Layanan.
 */
function get_admin_service_summary_counts(): array
{
    $stmt = db()->prepare(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) AS active,
            COALESCE(SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END), 0) AS inactive,
            COALESCE(SUM(CASE WHEN status = 'removed' THEN 1 ELSE 0 END), 0) AS removed
         FROM services"
    );
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();

    return [
        'total' => (int) ($row['total'] ?? 0),
        'active' => (int) ($row['active'] ?? 0),
        'inactive' => (int) ($row['inactive'] ?? 0),
        'removed' => (int) ($row['removed'] ?? 0),
    ];
}

/**
 * Mengambil seluruh layanan marketplace untuk moderasi Admin.
 */
function find_admin_services(
    string $statusFilter = 'all',
    int $categoryId = 0,
    string $search = ''
): array {
    $conditions = [];
    $types = '';
    $params = [];

    if (in_array($statusFilter, ['active', 'inactive', 'removed'], true)) {
        $conditions[] = 's.status = ?';
        $types .= 's';
        $params[] = $statusFilter;
    }

    if ($categoryId > 0) {
        $conditions[] = 's.category_id = ?';
        $types .= 'i';
        $params[] = $categoryId;
    }

    $trimmedSearch = trim($search);
    if ($trimmedSearch !== '') {
        $conditions[] = '(s.title LIKE ? OR s.description LIKE ? OR u.full_name LIKE ? OR c.name LIKE ?)';
        $like = '%' . $trimmedSearch . '%';
        $types .= 'ssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT
                s.id,
                s.freelancer_id,
                s.category_id,
                s.title,
                s.slug,
                s.description,
                s.starting_price,
                s.estimated_days,
                s.status,
                s.created_at,
                s.updated_at,
                c.name AS category_name,
                u.full_name AS freelancer_name,
                u.status AS freelancer_account_status,
                (SELECT COUNT(*) FROM orders o WHERE o.service_id = s.id) AS orders_count
            FROM services s
            INNER JOIN categories c ON c.id = s.category_id
            INNER JOIN users u ON u.id = s.freelancer_id
            {$whereSql}
            ORDER BY
                FIELD(s.status, 'active', 'inactive', 'removed'),
                s.created_at DESC,
                s.id DESC";

    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengubah status moderasi layanan ('active', 'inactive', 'removed') tanpa hard-delete agar riwayat order tetap aman.
 */
function moderate_service_by_admin(
    int $serviceId,
    int $adminId,
    string $newStatus,
    string $reason = ''
): array {
    if (!in_array($newStatus, ['active', 'inactive', 'removed'], true)) {
        return ['error' => 'Status moderasi layanan tidak valid.'];
    }

    $cleanReason = trim($reason);
    if (in_array($newStatus, ['inactive', 'removed'], true) && $cleanReason === '') {
        return ['error' => 'Alasan moderasi wajib diisi ketika menonaktifkan atau menghapus layanan.'];
    }

    $conn = db();
    $selStmt = $conn->prepare(
        "SELECT id, freelancer_id, title, status
         FROM services
         WHERE id = ?
         LIMIT 1"
    );
    $selStmt->bind_param('i', $serviceId);
    $selStmt->execute();
    $service = $selStmt->get_result()->fetch_assoc();
    $selStmt->close();

    if (!$service) {
        return ['error' => 'Layanan tidak ditemukan.'];
    }

    if ((string) $service['status'] === $newStatus) {
        return ['error' => 'Layanan sudah berada pada status tersebut.'];
    }

    $updStmt = $conn->prepare("UPDATE services SET status = ? WHERE id = ?");
    $updStmt->bind_param('si', $newStatus, $serviceId);
    $updStmt->execute();
    $updStmt->close();

    $freelancerId = (int) $service['freelancer_id'];
    $title = (string) $service['title'];

    if ($newStatus === 'removed') {
        create_notification(
            $freelancerId,
            'service_moderated',
            'Layanan Dihapus oleh Admin',
            "Layanan \"{$title}\" ditandai dihapus (removed) oleh Admin karena melanggar ketentuan. Alasan: {$cleanReason}.",
            null
        );
    } elseif ($newStatus === 'inactive') {
        create_notification(
            $freelancerId,
            'service_moderated',
            'Layanan Dinonaktifkan oleh Admin',
            "Layanan \"{$title}\" dinonaktifkan oleh Admin. Alasan: {$cleanReason}.",
            null
        );
    } else {
        create_notification(
            $freelancerId,
            'service_moderated',
            'Layanan Diaktifkan Kembali oleh Admin',
            "Layanan \"{$title}\" telah diaktifkan kembali oleh Admin dan kembali tampil di marketplace.",
            "pages/service-detail.php?id={$serviceId}"
        );
    }

    return ['service_id' => $serviceId, 'status' => $newStatus, 'admin_id' => $adminId];
}

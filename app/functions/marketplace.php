<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/functions/profile.php';
require_once BASE_PATH . '/app/functions/services.php';

/**
 * Format angka nominal ke format Rupiah (contoh: Rp500.000).
 */
function format_rupiah(float|int|string $amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Mengembalikan URL gambar portofolio yang aman (atau placeholder bawaan).
 */
function get_portfolio_image_url(?string $imagePath, int $portfolioId): string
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
 * Mengambil kategori aktif beserta jumlah layanan aktif di dalamnya.
 */
function get_public_categories_with_counts(): array
{
    $stmt = db()->prepare(
        "SELECT
            c.id,
            c.name,
            c.slug,
            c.description,
            COUNT(s.id) AS active_service_count
         FROM categories c
         LEFT JOIN services s
            ON s.category_id = c.id
            AND s.status = 'active'
            AND EXISTS (
                SELECT 1
                FROM users u
                WHERE u.id = s.freelancer_id
                  AND u.status = 'active'
                  AND u.account_type = 'user'
            )
         WHERE c.is_active = 1
         GROUP BY c.id, c.name, c.slug, c.description
         ORDER BY c.name ASC"
    );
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
 * Mencari dan menyaring layanan aktif untuk halaman publik (Explore Services & Landing).
 * Filter yang didukung: q, category_id, min_price, max_price, sort.
 */
function search_public_services(array $filters = [], int $limit = 24): array
{
    $where = [
        "s.status = 'active'",
        "c.is_active = 1",
        "u.status = 'active'",
        "u.account_type = 'user'",
    ];
    $types = '';
    $params = [];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(s.title LIKE ? OR s.description LIKE ? OR c.name LIKE ? OR u.full_name LIKE ?)';
        $like = '%' . $q . '%';
        $types .= 'ssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $categoryId = (int) ($filters['category_id'] ?? 0);
    if ($categoryId > 0) {
        $where[] = 's.category_id = ?';
        $types .= 'i';
        $params[] = $categoryId;
    }

    $minPriceRaw = trim((string) ($filters['min_price'] ?? ''));
    if ($minPriceRaw !== '' && is_numeric($minPriceRaw) && (float) $minPriceRaw >= 0) {
        $where[] = 's.starting_price >= ?';
        $types .= 'd';
        $params[] = (float) $minPriceRaw;
    }

    $maxPriceRaw = trim((string) ($filters['max_price'] ?? ''));
    if ($maxPriceRaw !== '' && is_numeric($maxPriceRaw) && (float) $maxPriceRaw > 0) {
        $where[] = 's.starting_price <= ?';
        $types .= 'd';
        $params[] = (float) $maxPriceRaw;
    }

    $minRatingRaw = trim((string) ($filters['min_rating'] ?? ''));
    if ($minRatingRaw !== '' && is_numeric($minRatingRaw) && (float) $minRatingRaw > 0) {
        $where[] = 'COALESCE(r.avg_rating, 0) >= ?';
        $types .= 'd';
        $params[] = (float) $minRatingRaw;
    }

    $sort = (string) ($filters['sort'] ?? 'newest');
    $orderBy = match ($sort) {
        'price_asc'   => 's.starting_price ASC, s.id DESC',
        'price_desc'  => 's.starting_price DESC, s.id DESC',
        'rating_desc' => 'COALESCE(r.avg_rating, 0) DESC, COALESCE(r.review_count, 0) DESC, s.created_at DESC',
        default       => 's.created_at DESC, s.id DESC',
    };

    $limit = max(1, min(60, $limit));
    $types .= 'i';
    $params[] = $limit;

    $sql = "SELECT
                s.id,
                s.freelancer_id,
                s.category_id,
                s.title,
                s.slug,
                s.description,
                s.starting_price,
                s.estimated_days,
                s.cover_image_path,
                s.created_at,
                c.name AS category_name,
                u.full_name AS freelancer_name,
                u.avatar_path AS freelancer_avatar,
                fp.headline AS freelancer_headline,
                fp.location AS freelancer_location,
                r.avg_rating,
                COALESCE(r.review_count, 0) AS review_count
            FROM services s
            INNER JOIN categories c ON c.id = s.category_id
            INNER JOIN users u ON u.id = s.freelancer_id
            INNER JOIN freelancer_profiles fp ON fp.user_id = u.id
            LEFT JOIN (
                SELECT freelancer_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
                FROM reviews
                GROUP BY freelancer_id
            ) r ON r.freelancer_id = s.freelancer_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$orderBy}
            LIMIT ?";

    $stmt = db()->prepare($sql);
    $stmt->bind_param($types, ...$params);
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
 * Mencari Freelancer aktif untuk halaman publik (Search Freelancers).
 * Data rekening payout TIDAK pernah diambil.
 */
function search_public_freelancers(array $filters = [], int $limit = 24): array
{
    $where = [
        "u.status = 'active'",
        "u.account_type = 'user'",
    ];
    $types = '';
    $params = [];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR fp.headline LIKE ? OR fp.bio LIKE ? OR fp.location LIKE ?)';
        $like = '%' . $q . '%';
        $types .= 'sssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if (!empty($filters['available_only'])) {
        $where[] = 'fp.is_available = 1';
    }

    $categoryId = (int) ($filters['category_id'] ?? 0);
    if ($categoryId > 0) {
        $where[] = "EXISTS (SELECT 1 FROM services s2 WHERE s2.freelancer_id = fp.user_id AND s2.category_id = ? AND s2.status = 'active')";
        $types .= 'i';
        $params[] = $categoryId;
    }

    $minRatingRaw = trim((string) ($filters['min_rating'] ?? ''));
    if ($minRatingRaw !== '' && is_numeric($minRatingRaw) && (float) $minRatingRaw > 0) {
        $where[] = 'COALESCE(r.avg_rating, 0) >= ?';
        $types .= 'd';
        $params[] = (float) $minRatingRaw;
    }

    $minProjects = (int) ($filters['min_projects'] ?? 0);
    if ($minProjects > 0) {
        $where[] = 'COALESCE(o.completed_orders, 0) >= ?';
        $types .= 'i';
        $params[] = $minProjects;
    }

    $sort = (string) ($filters['sort'] ?? 'rating_desc');
    $orderBy = match ($sort) {
        'projects_desc'   => 'COALESCE(o.completed_orders, 0) DESC, COALESCE(r.avg_rating, 0) DESC, fp.created_at DESC',
        'name_asc'        => 'u.full_name ASC, u.id ASC',
        'experience_desc' => 'fp.experience_years DESC, COALESCE(r.avg_rating, 0) DESC, fp.created_at DESC',
        'newest'          => 'fp.created_at DESC, u.id DESC',
        default           => 'COALESCE(r.avg_rating, 0) DESC, COALESCE(o.completed_orders, 0) DESC, fp.created_at DESC',
    };

    $limit = max(1, min(60, $limit));
    $types .= 'i';
    $params[] = $limit;

    $sql = "SELECT
                u.id,
                u.username,
                u.full_name,
                u.avatar_path,
                fp.headline,
                fp.bio,
                fp.location,
                fp.experience_years,
                fp.is_available,
                fp.created_at,
                r.avg_rating,
                COALESCE(r.review_count, 0) AS review_count,
                COALESCE(o.completed_orders, 0) AS completed_orders,
                COALESCE(sv.active_services_count, 0) AS active_services_count
            FROM freelancer_profiles fp
            INNER JOIN users u ON u.id = fp.user_id
            LEFT JOIN (
                SELECT freelancer_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
                FROM reviews
                GROUP BY freelancer_id
            ) r ON r.freelancer_id = fp.user_id
            LEFT JOIN (
                SELECT freelancer_id, COUNT(*) AS completed_orders
                FROM orders
                WHERE status = 'completed'
                GROUP BY freelancer_id
            ) o ON o.freelancer_id = fp.user_id
            LEFT JOIN (
                SELECT freelancer_id, COUNT(*) AS active_services_count
                FROM services
                WHERE status = 'active'
                GROUP BY freelancer_id
            ) sv ON sv.freelancer_id = fp.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$orderBy}
            LIMIT ?";

    $stmt = db()->prepare($sql);
    $stmt->bind_param($types, ...$params);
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
 * Mengambil detail profil publik satu Freelancer aktif (tanpa data rekening payout).
 */
function get_public_freelancer_detail(int $freelancerId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            u.id,
            u.username,
            u.full_name,
            u.avatar_path,
            u.created_at AS member_since,
            fp.headline,
            fp.bio,
            fp.location,
            fp.experience_years,
            fp.is_available,
            r.avg_rating,
            COALESCE(r.review_count, 0) AS review_count,
            COALESCE(o.completed_orders, 0) AS completed_orders
         FROM freelancer_profiles fp
         INNER JOIN users u ON u.id = fp.user_id
         LEFT JOIN (
             SELECT freelancer_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
             FROM reviews
             GROUP BY freelancer_id
         ) r ON r.freelancer_id = fp.user_id
         LEFT JOIN (
             SELECT freelancer_id, COUNT(*) AS completed_orders
             FROM orders
             WHERE status = 'completed'
             GROUP BY freelancer_id
         ) o ON o.freelancer_id = fp.user_id
         WHERE fp.user_id = ? AND u.status = 'active' AND u.account_type = 'user'
         LIMIT 1"
    );
    $stmt->bind_param('i', $freelancerId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    return $row;
}

/**
 * Mengambil daftar layanan aktif milik satu Freelancer untuk halaman profil publik.
 */
function get_public_freelancer_services(int $freelancerId): array
{
    $stmt = db()->prepare(
        "SELECT
            s.id,
            s.title,
            s.description,
            s.starting_price,
            s.estimated_days,
            s.cover_image_path,
            c.name AS category_name
         FROM services s
         INNER JOIN categories c ON c.id = s.category_id
         WHERE s.freelancer_id = ? AND s.status = 'active' AND c.is_active = 1
         ORDER BY s.created_at DESC, s.id DESC"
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
 * Mengambil daftar portofolio milik satu Freelancer untuk halaman profil publik.
 */
function get_public_freelancer_portfolios(int $freelancerId): array
{
    $stmt = db()->prepare(
        'SELECT id, title, description, image_path, project_url, created_at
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
 * Mengambil daftar ulasan nyata dari Client untuk satu Freelancer.
 */
function get_public_freelancer_reviews(int $freelancerId, int $limit = 20): array
{
    $limit = max(1, min(50, $limit));
    $stmt = db()->prepare(
        'SELECT
            rv.id,
            rv.rating,
            rv.comment,
            rv.created_at,
            u.id AS client_id,
            u.full_name AS client_name,
            u.avatar_path AS client_avatar,
            o.service_title_snapshot
         FROM reviews rv
         INNER JOIN users u ON u.id = rv.client_id
         INNER JOIN orders o ON o.id = rv.order_id
         WHERE rv.freelancer_id = ?
         ORDER BY rv.created_at DESC, rv.id DESC
         LIMIT ?'
    );
    $stmt->bind_param('ii', $freelancerId, $limit);
    $stmt->execute();

    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();

    return $rows;
}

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
<?php

declare(strict_types=1);

/**
 * Label status akun pengguna ('active' atau 'suspended').
 */
function format_user_status_label(string $status): string
{
    return match ($status) {
        'active' => 'Aktif',
        'suspended' => 'Ditangguhkan (Suspended)',
        default => ucfirst($status),
    };
}

/**
 * Class CSS badge untuk status akun pengguna.
 */
function get_user_status_badge_class(string $status): string
{
    return match ($status) {
        'active' => 'badge badge-success',
        'suspended' => 'badge badge-danger',
        default => 'badge',
    };
}

/**
 * Label status layanan marketplace ('active', 'inactive', 'removed').
 */
function format_service_status_label(string $status): string
{
    return match ($status) {
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'removed' => 'Dihapus (Removed)',
        default => ucfirst($status),
    };
}

/**
 * Class CSS badge untuk status layanan marketplace.
 */
function get_service_status_badge_class(string $status): string
{
    return match ($status) {
        'active' => 'badge badge-success',
        'inactive' => 'badge badge-warning',
        'removed' => 'badge badge-danger',
        default => 'badge',
    };
}

/**
 * Label status kategori layanan.
 */
function format_category_active_label(int $isActive): string
{
    return $isActive === 1 ? 'Aktif' : 'Nonaktif';
}

/**
 * Class CSS badge untuk status kategori layanan.
 */
function get_category_active_badge_class(int $isActive): string
{
    return $isActive === 1 ? 'badge badge-success' : 'badge badge-warning';
}

/**
 * Menghasilkan slug URL bersih dari nama kategori.
 */
function generate_category_slug(string $name): string
{
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');

    if ($slug === '') {
        return 'kategori';
    }

    return mb_substr($slug, 0, 100);
}

<?php

declare(strict_types=1);

/**
 * Label status sengketa (disputes.status) untuk tampilan Admin.
 */
function format_dispute_status_label(string $status): string
{
    $labels = [
        'open' => 'Terbuka (Open)',
        'under_review' => 'Sedang Ditinjau (Under Review)',
        'resolved' => 'Diputuskan (Resolved)',
        'closed' => 'Ditutup (Closed)',
    ];

    return $labels[$status] ?? ucfirst($status);
}

/**
 * Class CSS badge untuk status sengketa.
 */
function get_dispute_status_badge_class(string $status): string
{
    $classes = [
        'open' => 'badge badge-danger',
        'under_review' => 'badge badge-warning',
        'resolved' => 'badge badge-success',
        'closed' => 'badge',
    ];

    return $classes[$status] ?? 'badge';
}

/**
 * Label keputusan akhir sengketa oleh Admin.
 */
function format_dispute_decision_label(?string $decision): string
{
    return match ($decision) {
        'client_wins' => 'Client Menang (Refund 100%)',
        'freelancer_wins' => 'Freelancer Menang',
        default => 'Belum Diputuskan',
    };
}

/**
 * Label jenis pengajuan pembatalan order.
 */
function format_cancellation_type_label(?string $type): string
{
    return match ($type) {
        'client_request' => 'Pengajuan Client',
        'freelancer_request' => 'Pengajuan Freelancer',
        'missed_deadline' => 'Melewati Deadline (Overdue)',
        default => '-',
    };
}

/**
 * Label status peninjauan pembatalan pada tabel orders.
 */
function format_cancellation_status_label(string $status): string
{
    $labels = [
        'none' => 'Tidak Ada',
        'pending' => 'Menunggu Keputusan Admin',
        'approved' => 'Disetujui Admin',
        'rejected' => 'Ditolak Admin',
    ];

    return $labels[$status] ?? ucfirst($status);
}

/**
 * Class CSS badge untuk status pembatalan order.
 */
function get_cancellation_status_badge_class(string $status): string
{
    $classes = [
        'none' => 'badge',
        'pending' => 'badge badge-warning',
        'approved' => 'badge badge-success',
        'rejected' => 'badge badge-danger',
    ];

    return $classes[$status] ?? 'badge';
}

/**
 * Label jenis update pekerjaan pada tabel order_updates.
 */
function format_order_update_type_label(string $updateType): string
{
    return match ($updateType) {
        'progress' => 'Update Progres',
        'preview' => 'Work Preview',
        'final' => 'Link Hasil Final',
        'revision_delivery' => 'Hasil Revisi',
        default => ucfirst($updateType),
    };
}

/**
 * Matriks persentase refund DP untuk pembatalan oleh Client setelah DP Verified.
 */
function get_client_cancellation_refund_options(): array
{
    return [
        100 => '100% Refund DP — Freelancer belum mulai & tidak ada bukti pekerjaan valid',
        50 => '50% Refund DP — Freelancer sudah bekerja tetapi tanpa bukti pekerjaan valid',
        0 => '0% (DP Hangus) — Freelancer memiliki bukti pekerjaan valid sesuai Agreement',
    ];
}

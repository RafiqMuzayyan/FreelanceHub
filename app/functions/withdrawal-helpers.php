<?php

declare(strict_types=1);

/**
 * Label status payout Freelancer pada tabel withdrawals.
 */
function format_withdrawal_status_label(string $status): string
{
    $labels = [
        'pending' => 'Menunggu Antrean (Pending)',
        'processing' => 'Sedang Diproses (Processing)',
        'paid' => 'Sudah Dibayarkan (Paid)',
        'failed' => 'Gagal Diproses (Failed)',
    ];

    return $labels[$status] ?? ucfirst($status);
}

/**
 * Class CSS badge untuk status payout pada tabel withdrawals.
 */
function get_withdrawal_status_badge_class(string $status): string
{
    $classes = [
        'pending' => 'badge badge-warning',
        'processing' => 'badge badge-primary',
        'paid' => 'badge badge-success',
        'failed' => 'badge badge-danger',
    ];

    return $classes[$status] ?? 'badge';
}

/**
 * Menghasilkan kode batch unik untuk pengelompokan beberapa payout Admin.
 */
function generate_payout_batch_code(): string
{
    return 'BATCH-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

/**
 * Menyamarkan nomor rekening bank agar tidak terbuka penuh saat ditampilkan di ringkasan.
 */
function mask_bank_account_number(?string $accountNumber): string
{
    $trimmed = trim((string) $accountNumber);

    if ($trimmed === '') {
        return '-';
    }

    $length = mb_strlen($trimmed);
    if ($length <= 4) {
        return $trimmed;
    }

    return '•••• ' . mb_substr($trimmed, -4);
}

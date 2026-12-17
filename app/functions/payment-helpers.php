<?php

declare(strict_types=1);

/**
 * Daftar rekening resmi platform (simulasi manual transfer) untuk pembayaran DP & Pelunasan.
 */
function get_platform_bank_accounts(): array
{
    return [
        [
            'bank_name' => 'Bank Aceh Syariah',
            'account_number' => '010-01-99-004429-1',
            'account_holder' => 'PT FreelanceHub Indonesia',
        ],
        [
            'bank_name' => 'Bank Syariah Indonesia (BSI)',
            'account_number' => '718-8822-991',
            'account_holder' => 'PT FreelanceHub Indonesia',
        ],
    ];
}

/**
 * Memformat angka nominal ke format Rupiah (contoh: Rp250.000).
 */
function format_rupiah(float|int|string $amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Memformat ukuran file bukti pembayaran (byte) menjadi teks KB / MB.
 */
function format_payment_file_size(?int $bytes): string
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
 * Label jenis pembayaran ('dp' atau 'final').
 */
function format_payment_type_label(string $paymentType): string
{
    return match ($paymentType) {
        'dp' => 'Down Payment (DP)',
        'final' => 'Pelunasan (Final Payment)',
        default => ucfirst($paymentType),
    };
}

/**
 * Label status pembayaran di tabel payments.
 */
function format_payment_status_label(string $status): string
{
    $labels = [
        'awaiting_payment' => 'Menunggu Pembayaran',
        'pending_verification' => 'Menunggu Verifikasi Admin',
        'verified' => 'Terverifikasi',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
    ];

    return $labels[$status] ?? ucfirst($status);
}

/**
 * Class CSS badge untuk status pembayaran di tabel payments.
 */
function get_payment_status_badge_class(string $status): string
{
    $classes = [
        'awaiting_payment' => 'badge badge-warning',
        'pending_verification' => 'badge badge-warning',
        'verified' => 'badge badge-success',
        'expired' => 'badge badge-danger',
        'cancelled' => 'badge badge-danger',
    ];

    return $classes[$status] ?? 'badge';
}

/**
 * Label status bukti transfer di tabel payment_proofs.
 */
function format_proof_status_label(string $status): string
{
    $labels = [
        'pending' => 'Menunggu Pemeriksaan Admin',
        'approved' => 'Disetujui Admin',
        'rejected' => 'Ditolak Admin',
    ];

    return $labels[$status] ?? ucfirst($status);
}

/**
 * Class CSS badge untuk status bukti transfer di tabel payment_proofs.
 */
function get_proof_status_badge_class(string $status): string
{
    $classes = [
        'pending' => 'badge badge-warning',
        'approved' => 'badge badge-success',
        'rejected' => 'badge badge-danger',
    ];

    return $classes[$status] ?? 'badge';
}

/**
 * Label status refund pada tabel payments.
 */
function format_refund_status_label(string $refundStatus): string
{
    $labels = [
        'none' => 'Tidak Ada Refund',
        'pending' => 'Menunggu Proses Refund',
        'processed' => 'Refund Telah Diproses',
    ];

    return $labels[$refundStatus] ?? ucfirst($refundStatus);
}

/**
 * Class CSS badge untuk status refund pada tabel payments.
 */
function get_refund_status_badge_class(string $refundStatus): string
{
    $classes = [
        'none' => 'badge',
        'pending' => 'badge badge-warning',
        'processed' => 'badge badge-success',
    ];

    return $classes[$refundStatus] ?? 'badge';
}

/**
 * Memvalidasi dan menyimpan file bukti pembayaran secara privat di storage/uploads/payment-proofs/order-{id}/.
 * Batas ukuran maksimal sesuai spesifikasi: 3 MB. Format: JPG/JPEG, PNG, WEBP, PDF.
 */
function store_payment_proof_file(array $file, int $orderId, string $paymentType): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['error' => 'Gagal mengunggah bukti pembayaran. Pastikan file telah dipilih dan tidak melebihi batas ukuran.'];
    }

    $maxBytes = 3 * 1024 * 1024; // Maksimal 3 MB untuk bukti pembayaran
    $fileSize = (int) ($file['size'] ?? 0);

    if ($fileSize <= 0 || $fileSize > $maxBytes) {
        return ['error' => 'Ukuran file bukti pembayaran maksimal 3 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['error' => 'File bukti pembayaran tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = (string) $finfo->file($tmpPath);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    if (!isset($allowedMimes[$mimeType])) {
        return ['error' => 'Format bukti pembayaran tidak didukung. Gunakan JPG, PNG, WEBP, atau PDF.'];
    }

    $extension = $allowedMimes[$mimeType];
    $safePrefix = ($paymentType === 'final') ? 'final' : 'dp';
    $relativeDir = 'storage/uploads/payment-proofs/order-' . $orderId;
    $absoluteDir = BASE_PATH . '/' . $relativeDir;

    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0755, true) && !is_dir($absoluteDir)) {
        return ['error' => 'Folder penyimpanan privat bukti pembayaran tidak dapat dibuat.'];
    }

    $safeFileName = 'proof_' . $safePrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
    $relativePath = $relativeDir . '/' . $safeFileName;
    $absolutePath = BASE_PATH . '/' . $relativePath;

    if (!move_uploaded_file($tmpPath, $absolutePath)) {
        return ['error' => 'File bukti pembayaran gagal disimpan ke server.'];
    }

    return [
        'file_path' => $relativePath,
        'original_file_name' => basename((string) ($file['name'] ?? $safeFileName)),
        'mime_type' => $mimeType,
        'file_size' => $fileSize,
    ];
}

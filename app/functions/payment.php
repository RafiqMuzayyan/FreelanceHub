<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/functions/notification.php';

/**
 * Daftar rekening resmi platform (simulasi manual transfer) untuk pembayaran DP & Pelunasan.
 */
function get_platform_bank_accounts(): array
{
    return [
        [
            'bank_name' => 'Bank BCA',
            'account_number' => '8810-4429-10',
            'account_holder' => 'PT FreelanceHub Indonesia',
        ],
        [
            'bank_name' => 'Bank Mandiri',
            'account_number' => '137-00-9988221-4',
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
 * Mengambil Agreement yang sudah disetujui (terkunci) untuk satu order.
 */
function find_approved_agreement_by_order(int $orderId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            id,
            order_id,
            version_no,
            scope_description,
            deliverables_description,
            terms,
            total_amount,
            dp_amount,
            remaining_amount,
            estimated_duration_days,
            status,
            sent_at,
            approved_at
         FROM agreements
         WHERE order_id = ?
           AND status = 'approved'
         ORDER BY version_no DESC
         LIMIT 1"
    );
    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Mengambil satu record pembayaran berdasarkan order_id dan payment_type ('dp' | 'final').
 */
function find_payment_by_order_and_type(int $orderId, string $paymentType): ?array
{
    $stmt = db()->prepare(
        "SELECT
            p.id,
            p.order_id,
            p.agreement_id,
            p.payment_type,
            p.amount,
            p.status,
            p.due_at,
            p.verified_by,
            p.verified_at,
            p.refund_amount,
            p.refund_status,
            p.refund_reason,
            p.refund_processed_by,
            p.refund_processed_at,
            p.created_at,
            p.updated_at,
            v.full_name AS verifier_name
         FROM payments p
         LEFT JOIN users v ON v.id = p.verified_by
         WHERE p.order_id = ?
           AND p.payment_type = ?
         LIMIT 1"
    );
    $stmt->bind_param('is', $orderId, $paymentType);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Mengambil seluruh record pembayaran ('dp' & 'final') untuk satu order.
 */
function find_payments_by_order(int $orderId): array
{
    $stmt = db()->prepare(
        "SELECT
            p.id,
            p.order_id,
            p.agreement_id,
            p.payment_type,
            p.amount,
            p.status,
            p.due_at,
            p.verified_by,
            p.verified_at,
            p.refund_amount,
            p.refund_status,
            p.refund_reason,
            p.refund_processed_by,
            p.refund_processed_at,
            p.created_at,
            p.updated_at
         FROM payments p
         WHERE p.order_id = ?
         ORDER BY FIELD(p.payment_type, 'dp', 'final')"
    );
    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengambil detail lengkap satu record pembayaran beserta informasi order dan Agreement.
 */
function find_payment_by_id(int $paymentId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            p.id,
            p.order_id,
            p.agreement_id,
            p.payment_type,
            p.amount,
            p.status,
            p.due_at,
            p.verified_by,
            p.verified_at,
            p.refund_amount,
            p.refund_status,
            p.refund_reason,
            p.refund_processed_by,
            p.refund_processed_at,
            p.created_at,
            p.updated_at,
            o.order_code,
            o.client_id,
            o.freelancer_id,
            o.service_title,
            o.status AS order_status,
            c.full_name AS client_name,
            f.full_name AS freelancer_name,
            a.total_amount,
            a.dp_amount,
            a.remaining_amount,
            a.estimated_duration_days
         FROM payments p
         INNER JOIN orders o ON o.id = p.order_id
         INNER JOIN users c ON c.id = o.client_id
         INNER JOIN users f ON f.id = o.freelancer_id
         INNER JOIN agreements a ON a.id = p.agreement_id
         WHERE p.id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $paymentId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Memeriksa apakah batas waktu 1x24 jam pembayaran/upload ulang DP telah habis.
 * Jika kedaluwarsa saat masih 'awaiting_payment', batalkan pesanan sesuai aturan 5.4.
 */
function check_and_expire_dp_payment(int $orderId): bool
{
    $payment = find_payment_by_order_and_type($orderId, 'dp');

    if ($payment === null) {
        return false;
    }

    if ($payment['status'] !== 'awaiting_payment' || empty($payment['due_at'])) {
        return false;
    }

    if (strtotime((string) $payment['due_at']) > time()) {
        return false;
    }

    $conn = db();
    $conn->begin_transaction();

    try {
        $ordCheckStmt = $conn->prepare(
            "SELECT id, order_code, client_id, freelancer_id, status
             FROM orders
             WHERE id = ?
             LIMIT 1"
        );
        $ordCheckStmt->bind_param('i', $orderId);
        $ordCheckStmt->execute();
        $orderRow = $ordCheckStmt->get_result()->fetch_assoc();
        $ordCheckStmt->close();

        if (!$orderRow || $orderRow['status'] !== 'awaiting_dp_payment') {
            $conn->rollback();
            return false;
        }

        $paymentId = (int) $payment['id'];
        $payStmt = $conn->prepare(
            "UPDATE payments
             SET status = 'expired'
             WHERE id = ?
               AND status = 'awaiting_payment'"
        );
        $payStmt->bind_param('i', $paymentId);
        $payStmt->execute();
        $payAffected = $payStmt->affected_rows;
        $payStmt->close();

        if ($payAffected < 1) {
            $conn->rollback();
            return false;
        }

        $reason = 'Pesanan dibatalkan otomatis karena bukti pembayaran DP tidak diunggah dalam batas waktu 1 x 24 jam.';
        $ordStmt = $conn->prepare(
            "UPDATE orders
             SET status = 'cancelled',
                 cancelled_at = NOW(),
                 cancellation_reason = ?,
                 cancellation_status = 'approved',
                 cancellation_decided_at = NOW()
             WHERE id = ?
               AND status = 'awaiting_dp_payment'"
        );
        $ordStmt->bind_param('si', $reason, $orderId);
        $ordStmt->execute();
        $ordStmt->close();

        $conn->commit();

        $orderCode = (string) $orderRow['order_code'];
        create_notification(
            (int) $orderRow['client_id'],
            'dp_expired',
            "Tenggat DP Berakhir — #{$orderCode}",
            "Pesanan #{$orderCode} dibatalkan karena melewati batas waktu 1 x 24 jam pembayaran/upload bukti DP.",
            "client/order-progress.php?order_id={$orderId}"
        );
        create_notification(
            (int) $orderRow['freelancer_id'],
            'dp_expired',
            "Order #{$orderCode} Dibatalkan (DP Kedaluwarsa)",
            "Pesanan #{$orderCode} dibatalkan otomatis karena Client tidak mengunggah bukti DP dalam 1 x 24 jam.",
            "freelance/order-detail.php?order_id={$orderId}"
        );

        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Memastikan baris pembayaran DP tersedia di tabel payments untuk order yang Agreement-nya sudah disetujui,
 * sekaligus memeriksa batas kedaluwarsa 1 x 24 jam.
 */
function ensure_dp_payment_for_order(int $orderId): ?array
{
    $agreement = find_approved_agreement_by_order($orderId);

    if ($agreement === null) {
        return null;
    }

    $existing = find_payment_by_order_and_type($orderId, 'dp');

    if ($existing === null) {
        $agreementId = (int) $agreement['id'];
        $dpAmount = (float) $agreement['dp_amount'];

        $approvedBaseTime = !empty($agreement['approved_at'])
            ? strtotime((string) $agreement['approved_at'])
            : time();
        $dueAt = date('Y-m-d H:i:s', $approvedBaseTime + 86400);

        $stmt = db()->prepare(
            "INSERT IGNORE INTO payments (
                order_id,
                agreement_id,
                payment_type,
                amount,
                status,
                due_at
            ) VALUES (?, ?, 'dp', ?, 'awaiting_payment', ?)"
        );
        $stmt->bind_param('iids', $orderId, $agreementId, $dpAmount, $dueAt);
        $stmt->execute();
        $stmt->close();
    }

    check_and_expire_dp_payment($orderId);

    return find_payment_by_order_and_type($orderId, 'dp');
}

/**
 * Memastikan baris pembayaran Pelunasan (Final) tersedia di tabel payments setelah preview dikirim.
 */
function ensure_final_payment_for_order(int $orderId): ?array
{
    $agreement = find_approved_agreement_by_order($orderId);

    if ($agreement === null) {
        return null;
    }

    $existing = find_payment_by_order_and_type($orderId, 'final');

    if ($existing !== null) {
        return $existing;
    }

    $ordStmt = db()->prepare("SELECT status FROM orders WHERE id = ? LIMIT 1");
    $ordStmt->bind_param('i', $orderId);
    $ordStmt->execute();
    $orderRow = $ordStmt->get_result()->fetch_assoc();
    $ordStmt->close();

    if (!$orderRow) {
        return null;
    }

    $allowedStatuses = [
        'preview_submitted',
        'awaiting_final_payment',
        'final_verification',
        'awaiting_client_approval',
        'revision_requested',
        'completed',
    ];

    if (!in_array((string) $orderRow['status'], $allowedStatuses, true)) {
        return null;
    }

    $agreementId = (int) $agreement['id'];
    $finalAmount = (float) $agreement['remaining_amount'];
    $dueAt = date('Y-m-d H:i:s', time() + 86400);

    $stmt = db()->prepare(
        "INSERT IGNORE INTO payments (
            order_id,
            agreement_id,
            payment_type,
            amount,
            status,
            due_at
        ) VALUES (?, ?, 'final', ?, 'awaiting_payment', ?)"
    );
    $stmt->bind_param('iids', $orderId, $agreementId, $finalAmount, $dueAt);
    $stmt->execute();
    $stmt->close();

    return find_payment_by_order_and_type($orderId, 'final');
}

/**
 * Mengambil seluruh riwayat percobaan upload bukti pembayaran (termasuk yang pernah ditolak),
 * urut dari yang paling baru.
 */
function find_payment_proofs_by_payment(int $paymentId): array
{
    $stmt = db()->prepare(
        "SELECT
            pp.id,
            pp.payment_id,
            pp.file_path,
            pp.original_file_name,
            pp.mime_type,
            pp.file_size,
            pp.status,
            pp.rejection_reason,
            pp.reviewed_by,
            pp.submitted_at,
            pp.verification_due_at,
            pp.reviewed_at,
            pp.resubmit_due_at,
            u.full_name AS reviewer_name
         FROM payment_proofs pp
         LEFT JOIN users u ON u.id = pp.reviewed_by
         WHERE pp.payment_id = ?
         ORDER BY pp.submitted_at DESC, pp.id DESC"
    );
    $stmt->bind_param('i', $paymentId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengambil bukti pembayaran paling baru untuk satu payment_id.
 */
function find_latest_payment_proof(int $paymentId): ?array
{
    $proofs = find_payment_proofs_by_payment($paymentId);

    return $proofs[0] ?? null;
}

/**
 * Mengambil satu record bukti pembayaran berdasarkan ID beserta informasi pemilik order
 * (digunakan untuk pemeriksaan hak akses file privat dan proses verifikasi Admin).
 */
function find_payment_proof_by_id(int $proofId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            pp.id,
            pp.payment_id,
            pp.file_path,
            pp.original_file_name,
            pp.mime_type,
            pp.file_size,
            pp.status,
            pp.rejection_reason,
            pp.reviewed_by,
            pp.submitted_at,
            pp.verification_due_at,
            pp.reviewed_at,
            pp.resubmit_due_at,
            p.order_id,
            p.agreement_id,
            p.payment_type,
            p.amount,
            p.status AS payment_status,
            o.order_code,
            o.client_id,
            o.freelancer_id,
            o.service_title,
            o.status AS order_status,
            a.estimated_duration_days
         FROM payment_proofs pp
         INNER JOIN payments p ON p.id = pp.payment_id
         INNER JOIN orders o ON o.id = p.order_id
         INNER JOIN agreements a ON a.id = p.agreement_id
         WHERE pp.id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $proofId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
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

/**
 * Mencatat percobaan upload bukti pembayaran baru di payment_proofs (tanpa menimpa bukti lama yang ditolak),
 * mengubah status payment ke 'pending_verification', memperbarui status order, dan mengirim notifikasi.
 */
function submit_payment_proof(int $paymentId, int $clientId, array $fileMeta): array
{
    $conn = db();
    $conn->begin_transaction();

    try {
        $payStmt = $conn->prepare(
            "SELECT
                p.id,
                p.order_id,
                p.payment_type,
                p.amount,
                p.status,
                p.due_at,
                o.order_code,
                o.client_id,
                o.freelancer_id,
                o.status AS order_status
             FROM payments p
             INNER JOIN orders o ON o.id = p.order_id
             WHERE p.id = ?
             LIMIT 1
             FOR UPDATE"
        );
        $payStmt->bind_param('i', $paymentId);
        $payStmt->execute();
        $payment = $payStmt->get_result()->fetch_assoc();
        $payStmt->close();

        if (!$payment || (int) $payment['client_id'] !== $clientId) {
            $conn->rollback();
            return ['error' => 'Data pembayaran tidak ditemukan atau Anda tidak memiliki akses.'];
        }

        if ($payment['status'] !== 'awaiting_payment') {
            $conn->rollback();
            return ['error' => 'Bukti pembayaran hanya dapat diunggah saat status Menunggu Pembayaran.'];
        }

        $orderId = (int) $payment['order_id'];
        $paymentType = (string) $payment['payment_type'];
        $orderStatus = (string) $payment['order_status'];

        if ($paymentType === 'dp') {
            if ($orderStatus !== 'awaiting_dp_payment') {
                $conn->rollback();
                return ['error' => 'Status pesanan saat ini tidak sedang menunggu pembayaran DP.'];
            }

            if (!empty($payment['due_at']) && strtotime((string) $payment['due_at']) <= time()) {
                $conn->rollback();
                check_and_expire_dp_payment($orderId);
                return ['error' => 'Batas waktu 1 x 24 jam pembayaran DP telah berakhir sehingga pesanan dibatalkan.'];
            }

            $nextOrderStatus = 'dp_verification';
        } else {
            if (!in_array($orderStatus, ['preview_submitted', 'awaiting_final_payment'], true)) {
                $conn->rollback();
                return ['error' => 'Pelunasan hanya dapat diunggah setelah Freelancer mengirimkan Work Preview.'];
            }

            $nextOrderStatus = 'final_verification';
        }

        // Pastikan tidak ada bukti 'pending' yang masih menggantung pada payment yang sama
        $pendingCheck = $conn->prepare(
            "SELECT id FROM payment_proofs WHERE payment_id = ? AND status = 'pending' LIMIT 1"
        );
        $pendingCheck->bind_param('i', $paymentId);
        $pendingCheck->execute();
        $hasPending = $pendingCheck->get_result()->fetch_assoc();
        $pendingCheck->close();

        if ($hasPending !== null) {
            $conn->rollback();
            return ['error' => 'Masih ada bukti pembayaran yang sedang menunggu verifikasi Admin.'];
        }

        $insStmt = $conn->prepare(
            "INSERT INTO payment_proofs (
                payment_id,
                file_path,
                original_file_name,
                mime_type,
                file_size,
                status,
                submitted_at,
                verification_due_at
            ) VALUES (?, ?, ?, ?, ?, 'pending', NOW(), DATE_ADD(NOW(), INTERVAL 24 HOUR))"
        );

        $filePath = (string) $fileMeta['file_path'];
        $originalName = (string) $fileMeta['original_file_name'];
        $mimeType = (string) $fileMeta['mime_type'];
        $fileSize = (int) $fileMeta['file_size'];

        $insStmt->bind_param(
            'isssi',
            $paymentId,
            $filePath,
            $originalName,
            $mimeType,
            $fileSize
        );
        $insStmt->execute();
        $proofId = (int) $insStmt->insert_id;
        $insStmt->close();

        $updPay = $conn->prepare(
            "UPDATE payments
             SET status = 'pending_verification'
             WHERE id = ?
               AND status = 'awaiting_payment'"
        );
        $updPay->bind_param('i', $paymentId);
        $updPay->execute();
        $updPay->close();

        $updOrd = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $updOrd->bind_param('si', $nextOrderStatus, $orderId);
        $updOrd->execute();
        $updOrd->close();

        $conn->commit();

        $orderCode = (string) $payment['order_code'];
        $typeLabel = format_payment_type_label($paymentType);
        $amountFormatted = format_rupiah((float) $payment['amount']);

        notify_all_admins(
            'payment_proof_submitted',
            "Verifikasi {$typeLabel} — #{$orderCode}",
            "Client telah mengunggah bukti {$typeLabel} sebesar {$amountFormatted} untuk Order #{$orderCode}. Harap verifikasi maksimal 1 x 24 jam.",
            "admin/payments.php?order_id={$orderId}"
        );

        create_notification(
            (int) $payment['freelancer_id'],
            'payment_proof_submitted',
            "Bukti {$typeLabel} Diunggah — #{$orderCode}",
            "Client telah mengunggah bukti {$typeLabel} untuk Order #{$orderCode} dan sedang menunggu verifikasi Admin.",
            "freelance/order-detail.php?order_id={$orderId}"
        );

        return ['proof_id' => $proofId];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Mengambil daftar pembayaran beserta bukti terbaru untuk halaman verifikasi & monitoring Admin.
 */
function find_admin_payments(
    string $statusFilter = 'all',
    string $typeFilter = 'all',
    string $search = ''
): array {
    $conditions = [];
    $types = '';
    $params = [];

    if ($statusFilter !== '' && $statusFilter !== 'all') {
        if ($statusFilter === 'refund_pending') {
            $conditions[] = "p.refund_status = 'pending'";
        } elseif ($statusFilter === 'refund_processed') {
            $conditions[] = "p.refund_status = 'processed'";
        } else {
            $conditions[] = 'p.status = ?';
            $types .= 's';
            $params[] = $statusFilter;
        }
    }

    if (in_array($typeFilter, ['dp', 'final'], true)) {
        $conditions[] = 'p.payment_type = ?';
        $types .= 's';
        $params[] = $typeFilter;
    }

    $trimmedSearch = trim($search);
    if ($trimmedSearch !== '') {
        $conditions[] = '(o.order_code LIKE ? OR o.service_title LIKE ? OR c.full_name LIKE ? OR f.full_name LIKE ?)';
        $likeTerm = '%' . $trimmedSearch . '%';
        $types .= 'ssss';
        $params[] = $likeTerm;
        $params[] = $likeTerm;
        $params[] = $likeTerm;
        $params[] = $likeTerm;
    }

    $whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT
                p.id,
                p.order_id,
                p.agreement_id,
                p.payment_type,
                p.amount,
                p.status,
                p.due_at,
                p.verified_by,
                p.verified_at,
                p.refund_amount,
                p.refund_status,
                p.refund_reason,
                p.refund_processed_at,
                p.created_at,
                p.updated_at,
                o.order_code,
                o.service_title,
                o.status AS order_status,
                c.full_name AS client_name,
                f.full_name AS freelancer_name,
                pp.id AS latest_proof_id,
                pp.status AS latest_proof_status,
                pp.original_file_name AS latest_proof_file_name,
                pp.mime_type AS latest_proof_mime,
                pp.submitted_at AS latest_proof_submitted_at,
                pp.verification_due_at AS latest_proof_due_at,
                pp.rejection_reason AS latest_proof_rejection_reason
            FROM payments p
            INNER JOIN orders o ON o.id = p.order_id
            INNER JOIN users c ON c.id = o.client_id
            INNER JOIN users f ON f.id = o.freelancer_id
            LEFT JOIN payment_proofs pp
                ON pp.id = (
                    SELECT pp2.id
                    FROM payment_proofs pp2
                    WHERE pp2.payment_id = p.id
                    ORDER BY pp2.submitted_at DESC, pp2.id DESC
                    LIMIT 1
                )
            {$whereSql}
            ORDER BY
                CASE WHEN p.status = 'pending_verification' THEN 0 ELSE 1 END ASC,
                p.updated_at DESC,
                p.id DESC";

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
 * Memverifikasi (menyetujui) bukti pembayaran oleh Admin dalam satu transaksi database.
 * - DP Verified -> orders.status = 'in_progress', work_started_at = NOW(), work_deadline_at = +estimated_duration_days.
 * - Final Verified -> orders.status = 'awaiting_client_approval', client_approval_due_at = +2 hari.
 */
function approve_payment_proof(int $proofId, int $adminId): array
{
    $conn = db();
    $conn->begin_transaction();

    try {
        $proofStmt = $conn->prepare(
            "SELECT
                pp.id,
                pp.payment_id,
                pp.status AS proof_status,
                p.order_id,
                p.payment_type,
                p.amount,
                p.status AS payment_status,
                o.order_code,
                o.client_id,
                o.freelancer_id,
                o.status AS order_status,
                a.estimated_duration_days
             FROM payment_proofs pp
             INNER JOIN payments p ON p.id = pp.payment_id
             INNER JOIN orders o ON o.id = p.order_id
             INNER JOIN agreements a ON a.id = p.agreement_id
             WHERE pp.id = ?
             LIMIT 1
             FOR UPDATE"
        );
        $proofStmt->bind_param('i', $proofId);
        $proofStmt->execute();
        $row = $proofStmt->get_result()->fetch_assoc();
        $proofStmt->close();

        if (!$row) {
            $conn->rollback();
            return ['error' => 'Bukti pembayaran tidak ditemukan.'];
        }

        if ($row['proof_status'] !== 'pending' || $row['payment_status'] !== 'pending_verification') {
            $conn->rollback();
            return ['error' => 'Bukti pembayaran ini sudah diproses sebelumnya.'];
        }

        $paymentId = (int) $row['payment_id'];
        $orderId = (int) $row['order_id'];
        $paymentType = (string) $row['payment_type'];
        $durationDays = max(1, (int) $row['estimated_duration_days']);

        $updProof = $conn->prepare(
            "UPDATE payment_proofs
             SET status = 'approved',
                 reviewed_by = ?,
                 reviewed_at = NOW()
             WHERE id = ?
               AND status = 'pending'"
        );
        $updProof->bind_param('ii', $adminId, $proofId);
        $updProof->execute();
        $updProof->close();

        $updPay = $conn->prepare(
            "UPDATE payments
             SET status = 'verified',
                 verified_by = ?,
                 verified_at = NOW()
             WHERE id = ?
               AND status = 'pending_verification'"
        );
        $updPay->bind_param('ii', $adminId, $paymentId);
        $updPay->execute();
        $updPay->close();

        if ($paymentType === 'dp') {
            $updOrd = $conn->prepare(
                "UPDATE orders
                 SET status = 'in_progress',
                     work_started_at = NOW(),
                     work_deadline_at = DATE_ADD(NOW(), INTERVAL ? DAY)
                 WHERE id = ?
                   AND status = 'dp_verification'"
            );
            $updOrd->bind_param('ii', $durationDays, $orderId);
            $updOrd->execute();
            $ordAffected = $updOrd->affected_rows;
            $updOrd->close();
        } else {
            $updOrd = $conn->prepare(
                "UPDATE orders
                 SET status = 'awaiting_client_approval',
                     client_approval_due_at = DATE_ADD(NOW(), INTERVAL 2 DAY)
                 WHERE id = ?
                   AND status = 'final_verification'"
            );
            $updOrd->bind_param('i', $orderId);
            $updOrd->execute();
            $ordAffected = $updOrd->affected_rows;
            $updOrd->close();
        }

        if ($ordAffected < 1) {
            $conn->rollback();
            return ['error' => 'Status pesanan tidak sesuai untuk verifikasi pembayaran ini.'];
        }

        $conn->commit();

        $orderCode = (string) $row['order_code'];
        $amountFormatted = format_rupiah((float) $row['amount']);

        if ($paymentType === 'dp') {
            create_notification(
                (int) $row['client_id'],
                'dp_verified',
                "Pembayaran DP Terverifikasi — #{$orderCode}",
                "Pembayaran DP sebesar {$amountFormatted} untuk Order #{$orderCode} telah diverifikasi Admin. Freelancer mulai mengerjakan pesanan Anda.",
                "client/order-progress.php?order_id={$orderId}"
            );
            create_notification(
                (int) $row['freelancer_id'],
                'dp_verified',
                "DP Verified, Mulai Pengerjaan — #{$orderCode}",
                "Pembayaran DP untuk Order #{$orderCode} telah diverifikasi Admin. Silakan mulai pengerjaan sesuai tenggat {$durationDays} hari kerja.",
                "freelance/order-detail.php?order_id={$orderId}"
            );
        } else {
            create_notification(
                (int) $row['client_id'],
                'final_payment_verified',
                "Pelunasan Terverifikasi — #{$orderCode}",
                "Pelunasan sebesar {$amountFormatted} untuk Order #{$orderCode} telah diverifikasi Admin. Akses hasil pekerjaan final kini terbuka (batas tinjauan 2 hari).",
                "client/final-deliverables.php?order_id={$orderId}"
            );
            create_notification(
                (int) $row['freelancer_id'],
                'final_payment_verified',
                "Pelunasan Order #{$orderCode} Terverifikasi",
                "Pelunasan Client untuk Order #{$orderCode} telah diverifikasi Admin. Client kini dapat meninjau dan menyetujui hasil final Anda.",
                "freelance/submit-final-work.php?order_id={$orderId}"
            );
        }

        return ['payment_id' => $paymentId, 'order_id' => $orderId];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Menolak bukti pembayaran oleh Admin dengan alasan wajib dan memberikan tenggat upload ulang 1 x 24 jam.
 * Bukti lama tetap tersimpan sebagai riwayat dengan status 'rejected'.
 */
function reject_payment_proof(int $proofId, int $adminId, string $rejectionReason): array
{
    $cleanReason = trim($rejectionReason);

    if ($cleanReason === '') {
        return ['error' => 'Alasan penolakan bukti pembayaran wajib diisi oleh Admin.'];
    }

    $conn = db();
    $conn->begin_transaction();

    try {
        $proofStmt = $conn->prepare(
            "SELECT
                pp.id,
                pp.payment_id,
                pp.status AS proof_status,
                p.order_id,
                p.payment_type,
                p.amount,
                p.status AS payment_status,
                o.order_code,
                o.client_id,
                o.status AS order_status
             FROM payment_proofs pp
             INNER JOIN payments p ON p.id = pp.payment_id
             INNER JOIN orders o ON o.id = p.order_id
             WHERE pp.id = ?
             LIMIT 1
             FOR UPDATE"
        );
        $proofStmt->bind_param('i', $proofId);
        $proofStmt->execute();
        $row = $proofStmt->get_result()->fetch_assoc();
        $proofStmt->close();

        if (!$row) {
            $conn->rollback();
            return ['error' => 'Bukti pembayaran tidak ditemukan.'];
        }

        if ($row['proof_status'] !== 'pending' || $row['payment_status'] !== 'pending_verification') {
            $conn->rollback();
            return ['error' => 'Bukti pembayaran ini sudah diproses sebelumnya.'];
        }

        $paymentId = (int) $row['payment_id'];
        $orderId = (int) $row['order_id'];
        $paymentType = (string) $row['payment_type'];

        $updProof = $conn->prepare(
            "UPDATE payment_proofs
             SET status = 'rejected',
                 rejection_reason = ?,
                 reviewed_by = ?,
                 reviewed_at = NOW(),
                 resubmit_due_at = DATE_ADD(NOW(), INTERVAL 24 HOUR)
             WHERE id = ?
               AND status = 'pending'"
        );
        $updProof->bind_param('sii', $cleanReason, $adminId, $proofId);
        $updProof->execute();
        $updProof->close();

        $updPay = $conn->prepare(
            "UPDATE payments
             SET status = 'awaiting_payment',
                 due_at = DATE_ADD(NOW(), INTERVAL 24 HOUR)
             WHERE id = ?
               AND status = 'pending_verification'"
        );
        $updPay->bind_param('i', $paymentId);
        $updPay->execute();
        $updPay->close();

        $expectedOrderStatus = ($paymentType === 'dp') ? 'dp_verification' : 'final_verification';
        $targetOrderStatus = ($paymentType === 'dp') ? 'awaiting_dp_payment' : 'awaiting_final_payment';

        $updOrd = $conn->prepare(
            "UPDATE orders
             SET status = ?
             WHERE id = ?
               AND status = ?"
        );
        $updOrd->bind_param('sis', $targetOrderStatus, $orderId, $expectedOrderStatus);
        $updOrd->execute();
        $ordAffected = $updOrd->affected_rows;
        $updOrd->close();

        if ($ordAffected < 1) {
            $conn->rollback();
            return ['error' => 'Status pesanan saat ini tidak mengizinkan penolakan bukti pembayaran.'];
        }

        $conn->commit();

        $orderCode = (string) $row['order_code'];
        $typeLabel = format_payment_type_label($paymentType);
        $clientActionUrl = ($paymentType === 'dp')
            ? "client/dp-payment.php?order_id={$orderId}"
            : "client/final-payment.php?order_id={$orderId}";

        create_notification(
            (int) $row['client_id'],
            'payment_proof_rejected',
            "Bukti {$typeLabel} Ditolak — #{$orderCode}",
            "Bukti {$typeLabel} Anda untuk Order #{$orderCode} ditolak Admin. Alasan: {$cleanReason}. Silakan unggah ulang bukti pembayaran yang benar dalam 1 x 24 jam.",
            $clientActionUrl
        );

        return ['payment_id' => $paymentId, 'order_id' => $orderId];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

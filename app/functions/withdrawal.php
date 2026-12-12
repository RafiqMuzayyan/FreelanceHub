<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/functions/withdrawal-helpers.php';
require_once BASE_PATH . '/app/functions/payment-helpers.php';
require_once BASE_PATH . '/app/functions/notification.php';

/**
 * Menyinkronkan order berstatus 'completed' (yang belum punya record payout & bebas sengketa aktif)
 * ke antrean tabel withdrawals jika rekening Freelancer pada freelancer_profiles sudah terisi.
 */
function sync_completed_orders_to_withdrawals(?int $freelancerId = null): int
{
    $conn = db();

    $whereExtra = '';
    $types = '';
    $params = [];

    if ($freelancerId !== null && $freelancerId > 0) {
        $whereExtra = ' AND o.freelancer_id = ?';
        $types = 'i';
        $params[] = $freelancerId;
    }

    $sql = "SELECT
                o.id AS order_id,
                o.order_code,
                o.freelancer_id,
                a.total_amount,
                fp.bank_name,
                fp.bank_account_holder,
                fp.bank_account_number
            FROM orders o
            INNER JOIN freelancer_profiles fp ON fp.user_id = o.freelancer_id
            INNER JOIN agreements a
                ON a.id = (
                    SELECT a2.id
                    FROM agreements a2
                    WHERE a2.order_id = o.id
                      AND a2.status = 'approved'
                    ORDER BY a2.version_no DESC
                    LIMIT 1
                )
            LEFT JOIN withdrawals w ON w.order_id = o.id
            WHERE o.status = 'completed'
              AND w.id IS NULL
              AND NOT EXISTS (
                  SELECT 1
                  FROM disputes d
                  WHERE d.order_id = o.id
                    AND d.status IN ('open', 'under_review')
              )
              AND TRIM(COALESCE(fp.bank_name, '')) != ''
              AND TRIM(COALESCE(fp.bank_account_holder, '')) != ''
              AND TRIM(COALESCE(fp.bank_account_number, '')) != ''
              {$whereExtra}
            ORDER BY o.completed_at ASC, o.id ASC";

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if ($rows === []) {
        return 0;
    }

    $createdCount = 0;

    foreach ($rows as $row) {
        $orderId = (int) $row['order_id'];
        $fId = (int) $row['freelancer_id'];
        $amount = (float) $row['total_amount'];
        $bankName = trim((string) $row['bank_name']);
        $bankHolder = trim((string) $row['bank_account_holder']);
        $bankNumber = trim((string) $row['bank_account_number']);

        if ($amount <= 0.0) {
            continue;
        }

        $insStmt = $conn->prepare(
            "INSERT IGNORE INTO withdrawals (
                order_id,
                freelancer_id,
                amount,
                status,
                bank_name,
                bank_account_holder,
                bank_account_number
             ) VALUES (?, ?, ?, 'pending', ?, ?, ?)"
        );
        $insStmt->bind_param(
            'iidsss',
            $orderId,
            $fId,
            $amount,
            $bankName,
            $bankHolder,
            $bankNumber
        );
        $insStmt->execute();
        $affected = $insStmt->affected_rows;
        $insStmt->close();

        if ($affected > 0) {
            $createdCount++;
            $orderCode = (string) $row['order_code'];
            $amountFormatted = format_rupiah($amount);

            create_notification(
                $fId,
                'payout_queued',
                "Payout Masuk Antrean — #{$orderCode}",
                "Order #{$orderCode} telah selesai. Payout sebesar {$amountFormatted} masuk antrean Admin untuk diproses ke rekening {$bankName}.",
                'freelance/earnings-payout-history.php'
            );
        }
    }

    return $createdCount;
}

/**
 * Mengambil order completed yang belum bisa masuk antrean withdrawals karena rekening Freelancer belum lengkap.
 */
function find_completed_orders_missing_bank_details(?int $freelancerId = null): array
{
    $whereExtra = '';
    $types = '';
    $params = [];

    if ($freelancerId !== null && $freelancerId > 0) {
        $whereExtra = ' AND o.freelancer_id = ?';
        $types = 'i';
        $params[] = $freelancerId;
    }

    $sql = "SELECT
                o.id AS order_id,
                o.order_code,
                o.service_title,
                o.freelancer_id,
                o.completed_at,
                u.full_name AS freelancer_name,
                a.total_amount
            FROM orders o
            INNER JOIN users u ON u.id = o.freelancer_id
            INNER JOIN freelancer_profiles fp ON fp.user_id = o.freelancer_id
            INNER JOIN agreements a
                ON a.id = (
                    SELECT a2.id
                    FROM agreements a2
                    WHERE a2.order_id = o.id
                      AND a2.status = 'approved'
                    ORDER BY a2.version_no DESC
                    LIMIT 1
                )
            LEFT JOIN withdrawals w ON w.order_id = o.id
            WHERE o.status = 'completed'
              AND w.id IS NULL
              AND (
                  TRIM(COALESCE(fp.bank_name, '')) = ''
                  OR TRIM(COALESCE(fp.bank_account_holder, '')) = ''
                  OR TRIM(COALESCE(fp.bank_account_number, '')) = ''
              )
              {$whereExtra}
            ORDER BY o.completed_at DESC, o.id DESC";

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
 * Mengambil data rekening payout utama milik Freelancer dari freelancer_profiles.
 */
function find_freelancer_bank_account(int $freelancerId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            bank_name,
            bank_account_holder,
            bank_account_number
         FROM freelancer_profiles
         WHERE user_id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $freelancerId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Menghitung ringkasan penghasilan Freelancer secara dinamis dari tabel withdrawals, payments, dan orders.
 */
function get_freelancer_earnings_summary(int $freelancerId): array
{
    $conn = db();

    $wStmt = $conn->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) AS total_paid,
            COALESCE(SUM(CASE WHEN status IN ('pending', 'processing') THEN amount ELSE 0 END), 0) AS pending_payout
         FROM withdrawals
         WHERE freelancer_id = ?"
    );
    $wStmt->bind_param('i', $freelancerId);
    $wStmt->execute();
    $wRow = $wStmt->get_result()->fetch_assoc() ?: [];
    $wStmt->close();

    $hStmt = $conn->prepare(
        "SELECT
            COALESCE(SUM(GREATEST(p.amount - p.refund_amount, 0)), 0) AS held_escrow
         FROM payments p
         INNER JOIN orders o ON o.id = p.order_id
         WHERE o.freelancer_id = ?
           AND p.status = 'verified'
           AND o.status IN (
               'in_progress',
               'overdue',
               'preview_submitted',
               'awaiting_final_payment',
               'final_verification',
               'awaiting_client_approval',
               'revision_requested',
               'disputed',
               'cancellation_review'
           )"
    );
    $hStmt->bind_param('i', $freelancerId);
    $hStmt->execute();
    $hRow = $hStmt->get_result()->fetch_assoc() ?: [];
    $hStmt->close();

    $oStmt = $conn->prepare(
        "SELECT COUNT(*) AS completed_orders_count
         FROM orders
         WHERE freelancer_id = ?
           AND status = 'completed'"
    );
    $oStmt->bind_param('i', $freelancerId);
    $oStmt->execute();
    $oRow = $oStmt->get_result()->fetch_assoc() ?: [];
    $oStmt->close();

    return [
        'total_paid' => (float) ($wRow['total_paid'] ?? 0),
        'pending_payout' => (float) ($wRow['pending_payout'] ?? 0),
        'held_escrow' => (float) ($hRow['held_escrow'] ?? 0),
        'completed_orders_count' => (int) ($oRow['completed_orders_count'] ?? 0),
    ];
}

/**
 * Mengambil riwayat payout (withdrawals) milik satu Freelancer.
 */
function find_withdrawals_by_freelancer(int $freelancerId, string $statusFilter = 'all'): array
{
    $conditions = ['w.freelancer_id = ?'];
    $types = 'i';
    $params = [$freelancerId];

    if (in_array($statusFilter, ['pending', 'processing', 'paid', 'failed'], true)) {
        $conditions[] = 'w.status = ?';
        $types .= 's';
        $params[] = $statusFilter;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $conditions);

    $sql = "SELECT
                w.id,
                w.order_id,
                w.freelancer_id,
                w.amount,
                w.status,
                w.batch_code,
                w.bank_name,
                w.bank_account_holder,
                w.bank_account_number,
                w.transfer_reference,
                w.failure_reason,
                w.created_at,
                w.processed_at,
                o.order_code,
                o.service_title,
                c.full_name AS client_name,
                proc.full_name AS processor_name
            FROM withdrawals w
            INNER JOIN orders o ON o.id = w.order_id
            INNER JOIN users c ON c.id = o.client_id
            LEFT JOIN users proc ON proc.id = w.processed_by
            {$whereSql}
            ORDER BY w.created_at DESC, w.id DESC";

    $stmt = db()->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengambil daftar order aktif milik Freelancer yang memiliki dana terverifikasi tertahan di platform.
 */
function find_freelancer_held_orders(int $freelancerId): array
{
    $stmt = db()->prepare(
        "SELECT
            o.id AS order_id,
            o.order_code,
            o.service_title,
            o.status AS order_status,
            c.full_name AS client_name,
            COALESCE(SUM(CASE WHEN p.status = 'verified' THEN GREATEST(p.amount - p.refund_amount, 0) ELSE 0 END), 0) AS held_amount
         FROM orders o
         INNER JOIN users c ON c.id = o.client_id
         INNER JOIN payments p ON p.order_id = o.id
         WHERE o.freelancer_id = ?
           AND p.status = 'verified'
           AND o.status IN (
               'in_progress',
               'overdue',
               'preview_submitted',
               'awaiting_final_payment',
               'final_verification',
               'awaiting_client_approval',
               'revision_requested',
               'disputed',
               'cancellation_review'
           )
         GROUP BY o.id, o.order_code, o.service_title, o.status, c.full_name
         HAVING held_amount > 0
         ORDER BY o.updated_at DESC, o.id DESC"
    );
    $stmt->bind_param('i', $freelancerId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Menghitung ringkasan KPI payout untuk panel Admin.
 */
function get_admin_withdrawal_summary_counts(): array
{
    $stmt = db()->prepare(
        "SELECT
            COUNT(*) AS total_count,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_count,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) AS pending_amount,
            COALESCE(SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END), 0) AS processing_count,
            COALESCE(SUM(CASE WHEN status = 'processing' THEN amount ELSE 0 END), 0) AS processing_amount,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END), 0) AS paid_count,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) AS paid_amount,
            COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) AS failed_count
         FROM withdrawals"
    );
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();

    return [
        'total_count' => (int) ($row['total_count'] ?? 0),
        'pending_count' => (int) ($row['pending_count'] ?? 0),
        'pending_amount' => (float) ($row['pending_amount'] ?? 0),
        'processing_count' => (int) ($row['processing_count'] ?? 0),
        'processing_amount' => (float) ($row['processing_amount'] ?? 0),
        'paid_count' => (int) ($row['paid_count'] ?? 0),
        'paid_amount' => (float) ($row['paid_amount'] ?? 0),
        'failed_count' => (int) ($row['failed_count'] ?? 0),
    ];
}

/**
 * Mengambil seluruh daftar payout Freelancer untuk panel Admin.
 */
function find_admin_withdrawals(
    string $statusFilter = 'all',
    string $batchFilter = '',
    string $search = ''
): array {
    $conditions = [];
    $types = '';
    $params = [];

    if (in_array($statusFilter, ['pending', 'processing', 'paid', 'failed'], true)) {
        $conditions[] = 'w.status = ?';
        $types .= 's';
        $params[] = $statusFilter;
    }

    $trimmedBatch = trim($batchFilter);
    if ($trimmedBatch !== '') {
        $conditions[] = 'w.batch_code = ?';
        $types .= 's';
        $params[] = $trimmedBatch;
    }

    $trimmedSearch = trim($search);
    if ($trimmedSearch !== '') {
        $conditions[] = '(o.order_code LIKE ? OR o.service_title LIKE ? OR f.full_name LIKE ? OR w.batch_code LIKE ?)';
        $like = '%' . $trimmedSearch . '%';
        $types .= 'ssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT
                w.id,
                w.order_id,
                w.freelancer_id,
                w.amount,
                w.status,
                w.batch_code,
                w.bank_name,
                w.bank_account_holder,
                w.bank_account_number,
                w.transfer_reference,
                w.processed_by,
                w.failure_reason,
                w.created_at,
                w.processed_at,
                o.order_code,
                o.service_title,
                o.completed_at,
                c.full_name AS client_name,
                f.full_name AS freelancer_name,
                proc.full_name AS processor_name
            FROM withdrawals w
            INNER JOIN orders o ON o.id = w.order_id
            INNER JOIN users c ON c.id = o.client_id
            INNER JOIN users f ON f.id = w.freelancer_id
            LEFT JOIN users proc ON proc.id = w.processed_by
            {$whereSql}
            ORDER BY
                FIELD(w.status, 'pending', 'processing', 'failed', 'paid'),
                w.created_at DESC,
                w.id DESC";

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
 * Mengambil daftar kode batch unik yang pernah dipakai Admin.
 */
function find_admin_batch_codes(): array
{
    $stmt = db()->prepare(
        "SELECT DISTINCT batch_code
         FROM withdrawals
         WHERE batch_code IS NOT NULL
           AND TRIM(batch_code) != ''
         ORDER BY batch_code DESC"
    );
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return array_map(static fn (array $r): string => (string) $r['batch_code'], $rows);
}

/**
 * Memproses satu atau beberapa payout sekaligus dalam satu batch oleh Admin.
 */
function process_batch_withdrawals_by_admin(
    array $withdrawalIds,
    int $adminId,
    string $targetStatus,
    string $batchCode = '',
    string $transferReference = ''
): array {
    if (!in_array($targetStatus, ['processing', 'paid'], true)) {
        return ['error' => 'Status tujuan payout tidak valid.'];
    }

    $cleanIds = [];
    foreach ($withdrawalIds as $id) {
        $intId = (int) $id;
        if ($intId > 0) {
            $cleanIds[$intId] = $intId;
        }
    }
    $cleanIds = array_values($cleanIds);

    if ($cleanIds === []) {
        return ['error' => 'Pilih minimal satu item payout untuk diproses.'];
    }

    $finalBatchCode = trim($batchCode) !== ''
        ? mb_substr(trim($batchCode), 0, 50)
        : generate_payout_batch_code();
    $cleanRef = trim($transferReference) !== ''
        ? mb_substr(trim($transferReference), 0, 100)
        : null;

    $conn = db();
    $conn->begin_transaction();

    try {
        $processedItems = [];
        $totalAmount = 0.0;

        foreach ($cleanIds as $wId) {
            $selStmt = $conn->prepare(
                "SELECT
                    w.id,
                    w.order_id,
                    w.freelancer_id,
                    w.amount,
                    w.status,
                    w.bank_name,
                    o.order_code
                 FROM withdrawals w
                 INNER JOIN orders o ON o.id = w.order_id
                 WHERE w.id = ?
                 LIMIT 1
                 FOR UPDATE"
            );
            $selStmt->bind_param('i', $wId);
            $selStmt->execute();
            $row = $selStmt->get_result()->fetch_assoc();
            $selStmt->close();

            if (!$row || !in_array((string) $row['status'], ['pending', 'processing'], true)) {
                continue;
            }

            $updStmt = $conn->prepare(
                "UPDATE withdrawals
                 SET status = ?,
                     batch_code = ?,
                     transfer_reference = ?,
                     processed_by = ?,
                     processed_at = NOW(),
                     failure_reason = NULL
                 WHERE id = ?
                   AND status IN ('pending', 'processing')"
            );
            $updStmt->bind_param(
                'sssii',
                $targetStatus,
                $finalBatchCode,
                $cleanRef,
                $adminId,
                $wId
            );
            $updStmt->execute();
            $affected = $updStmt->affected_rows;
            $updStmt->close();

            if ($affected > 0) {
                $totalAmount += (float) $row['amount'];
                $processedItems[] = $row;
            }
        }

        if ($processedItems === []) {
            $conn->rollback();
            return ['error' => 'Tidak ada payout terpilih yang berstatus Pending atau Processing.'];
        }

        $conn->commit();

        foreach ($processedItems as $item) {
            $orderCode = (string) $item['order_code'];
            $amountFormatted = format_rupiah((float) $item['amount']);
            $bankName = (string) $item['bank_name'];

            if ($targetStatus === 'paid') {
                create_notification(
                    (int) $item['freelancer_id'],
                    'payout_paid',
                    "Payout Dibayarkan — #{$orderCode}",
                    "Payout sebesar {$amountFormatted} untuk Order #{$orderCode} telah dibayarkan ke rekening {$bankName} (Batch: {$finalBatchCode}).",
                    'freelance/earnings-payout-history.php'
                );
            } else {
                create_notification(
                    (int) $item['freelancer_id'],
                    'payout_processing',
                    "Payout Sedang Diproses — #{$orderCode}",
                    "Payout sebesar {$amountFormatted} untuk Order #{$orderCode} masuk batch {$finalBatchCode} dan sedang diproses Admin.",
                    'freelance/earnings-payout-history.php'
                );
            }
        }

        return [
            'processed_count' => count($processedItems),
            'batch_code' => $finalBatchCode,
            'total_amount' => $totalAmount,
        ];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Menandai satu payout gagal diproses beserta alasannya oleh Admin.
 */
function mark_withdrawal_failed_by_admin(int $withdrawalId, int $adminId, string $failureReason): array
{
    $cleanReason = trim($failureReason);
    if ($cleanReason === '') {
        return ['error' => 'Alasan kegagalan payout wajib diisi oleh Admin.'];
    }

    $conn = db();
    $conn->begin_transaction();

    try {
        $selStmt = $conn->prepare(
            "SELECT
                w.id,
                w.freelancer_id,
                w.amount,
                w.status,
                o.order_code
             FROM withdrawals w
             INNER JOIN orders o ON o.id = w.order_id
             WHERE w.id = ?
             LIMIT 1
             FOR UPDATE"
        );
        $selStmt->bind_param('i', $withdrawalId);
        $selStmt->execute();
        $row = $selStmt->get_result()->fetch_assoc();
        $selStmt->close();

        if (!$row) {
            $conn->rollback();
            return ['error' => 'Data payout tidak ditemukan.'];
        }

        if (!in_array((string) $row['status'], ['pending', 'processing'], true)) {
            $conn->rollback();
            return ['error' => 'Hanya payout berstatus Pending atau Processing yang dapat ditandai gagal.'];
        }

        $updStmt = $conn->prepare(
            "UPDATE withdrawals
             SET status = 'failed',
                 failure_reason = ?,
                 processed_by = ?,
                 processed_at = NOW()
             WHERE id = ?
               AND status IN ('pending', 'processing')"
        );
        $updStmt->bind_param('sii', $cleanReason, $adminId, $withdrawalId);
        $updStmt->execute();
        $affected = $updStmt->affected_rows;
        $updStmt->close();

        if ($affected < 1) {
            $conn->rollback();
            return ['error' => 'Gagal memperbarui status payout.'];
        }

        $conn->commit();

        $orderCode = (string) $row['order_code'];
        $amountFormatted = format_rupiah((float) $row['amount']);

        create_notification(
            (int) $row['freelancer_id'],
            'payout_failed',
            "Payout Gagal Diproses — #{$orderCode}",
            "Payout sebesar {$amountFormatted} untuk Order #{$orderCode} gagal diproses. Alasan: {$cleanReason}. Periksa data rekening pada profil Freelancer Anda.",
            'freelance/earnings-payout-history.php'
        );

        return ['withdrawal_id' => $withdrawalId];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Mengembalikan payout berstatus 'failed' ke antrean 'pending' dengan menyegarkan snapshot rekening Freelancer terbaru.
 */
function retry_failed_withdrawal_by_admin(int $withdrawalId, int $adminId): array
{
    $conn = db();
    $conn->begin_transaction();

    try {
        $selStmt = $conn->prepare(
            "SELECT
                w.id,
                w.freelancer_id,
                w.amount,
                w.status,
                o.order_code,
                fp.bank_name,
                fp.bank_account_holder,
                fp.bank_account_number
             FROM withdrawals w
             INNER JOIN orders o ON o.id = w.order_id
             INNER JOIN freelancer_profiles fp ON fp.user_id = w.freelancer_id
             WHERE w.id = ?
             LIMIT 1
             FOR UPDATE"
        );
        $selStmt->bind_param('i', $withdrawalId);
        $selStmt->execute();
        $row = $selStmt->get_result()->fetch_assoc();
        $selStmt->close();

        if (!$row) {
            $conn->rollback();
            return ['error' => 'Data payout tidak ditemukan.'];
        }

        if ((string) $row['status'] !== 'failed') {
            $conn->rollback();
            return ['error' => 'Hanya payout berstatus Gagal yang dapat dimasukkan ulang ke antrean.'];
        }

        $bankName = trim((string) ($row['bank_name'] ?? ''));
        $bankHolder = trim((string) ($row['bank_account_holder'] ?? ''));
        $bankNumber = trim((string) ($row['bank_account_number'] ?? ''));

        if ($bankName === '' || $bankHolder === '' || $bankNumber === '') {
            $conn->rollback();
            return ['error' => 'Data rekening Freelancer pada profil masih kosong. Minta Freelancer melengkapinya terlebih dahulu.'];
        }

        $updStmt = $conn->prepare(
            "UPDATE withdrawals
             SET status = 'pending',
                 bank_name = ?,
                 bank_account_holder = ?,
                 bank_account_number = ?,
                 batch_code = NULL,
                 transfer_reference = NULL,
                 failure_reason = NULL,
                 processed_by = NULL,
                 processed_at = NULL
             WHERE id = ?
               AND status = 'failed'"
        );
        $updStmt->bind_param('sssi', $bankName, $bankHolder, $bankNumber, $withdrawalId);
        $updStmt->execute();
        $affected = $updStmt->affected_rows;
        $updStmt->close();

        if ($affected < 1) {
            $conn->rollback();
            return ['error' => 'Gagal mengembalikan payout ke antrean.'];
        }

        $conn->commit();

        $orderCode = (string) $row['order_code'];
        create_notification(
            (int) $row['freelancer_id'],
            'payout_retried',
            "Payout Masuk Antrean Ulang — #{$orderCode}",
            "Payout untuk Order #{$orderCode} dimasukkan kembali ke antrean Admin menggunakan data rekening {$bankName}.",
            'freelance/earnings-payout-history.php'
        );

        return ['withdrawal_id' => $withdrawalId];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

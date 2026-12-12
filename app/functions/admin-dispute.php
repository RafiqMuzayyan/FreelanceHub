<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/functions/admin-dispute-helpers.php';
require_once BASE_PATH . '/app/functions/payment.php';
require_once BASE_PATH . '/app/functions/notification.php';
require_once BASE_PATH . '/app/functions/disputes.php';
require_once BASE_PATH . '/app/functions/messages.php';

/**
 * Menghitung ringkasan KPI sengketa, peninjauan pembatalan, dan antrean refund untuk Admin.
 */
function get_admin_dispute_summary_counts(): array
{
    $conn = db();

    $dStmt = $conn->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN status IN ('open', 'under_review') THEN 1 ELSE 0 END), 0) AS active_disputes,
            COALESCE(SUM(CASE WHEN status IN ('resolved', 'closed') THEN 1 ELSE 0 END), 0) AS resolved_disputes
         FROM disputes"
    );
    $dStmt->execute();
    $dRow = $dStmt->get_result()->fetch_assoc() ?: [];
    $dStmt->close();

    $cStmt = $conn->prepare(
        "SELECT COUNT(*) AS pending_cancellations
         FROM orders
         WHERE status = 'cancellation_review'
           AND cancellation_status = 'pending'"
    );
    $cStmt->execute();
    $cRow = $cStmt->get_result()->fetch_assoc() ?: [];
    $cStmt->close();

    $rStmt = $conn->prepare(
        "SELECT COUNT(*) AS pending_refunds
         FROM payments
         WHERE refund_status = 'pending'"
    );
    $rStmt->execute();
    $rRow = $rStmt->get_result()->fetch_assoc() ?: [];
    $rStmt->close();

    return [
        'active_disputes' => (int) ($dRow['active_disputes'] ?? 0),
        'resolved_disputes' => (int) ($dRow['resolved_disputes'] ?? 0),
        'pending_cancellations' => (int) ($cRow['pending_cancellations'] ?? 0),
        'pending_refunds' => (int) ($rRow['pending_refunds'] ?? 0),
    ];
}

/**
 * Mengambil daftar seluruh sengketa (disputes) untuk panel Admin.
 */
function find_admin_disputes(string $statusFilter = 'all', string $search = ''): array
{
    $conditions = [];
    $types = '';
    $params = [];

    if (in_array($statusFilter, ['open', 'under_review', 'resolved', 'closed'], true)) {
        $conditions[] = 'd.status = ?';
        $types .= 's';
        $params[] = $statusFilter;
    } elseif ($statusFilter === 'active') {
        $conditions[] = "d.status IN ('open', 'under_review')";
    }

    $trimmedSearch = trim($search);
    if ($trimmedSearch !== '') {
        $conditions[] = '(o.order_code LIKE ? OR o.service_title LIKE ? OR c.full_name LIKE ? OR f.full_name LIKE ? OR d.reason LIKE ?)';
        $like = '%' . $trimmedSearch . '%';
        $types .= 'sssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT
                d.id,
                d.order_id,
                d.opened_by,
                d.reason,
                d.description,
                d.status,
                d.decision,
                d.resolution_note,
                d.resolved_by,
                d.created_at,
                d.resolved_at,
                o.order_code,
                o.service_title,
                o.status AS order_status,
                c.full_name AS client_name,
                f.full_name AS freelancer_name,
                opener.full_name AS opener_name,
                resolver.full_name AS resolver_name
            FROM disputes d
            INNER JOIN orders o ON o.id = d.order_id
            INNER JOIN users c ON c.id = o.client_id
            INNER JOIN users f ON f.id = o.freelancer_id
            INNER JOIN users opener ON opener.id = d.opened_by
            LEFT JOIN users resolver ON resolver.id = d.resolved_by
            {$whereSql}
            ORDER BY
                CASE WHEN d.status IN ('open', 'under_review') THEN 0 ELSE 1 END ASC,
                d.created_at DESC,
                d.id DESC";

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
 * Mengambil daftar pengajuan pembatalan order (cancellation_review & riwayat keputusan Admin).
 */
function find_admin_cancellation_reviews(string $statusFilter = 'pending', string $search = ''): array
{
    $conditions = ["o.cancellation_status != 'none'"];
    $types = '';
    $params = [];

    if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
        $conditions[] = 'o.cancellation_status = ?';
        $types .= 's';
        $params[] = $statusFilter;
    }

    $trimmedSearch = trim($search);
    if ($trimmedSearch !== '') {
        $conditions[] = '(o.order_code LIKE ? OR o.service_title LIKE ? OR c.full_name LIKE ? OR f.full_name LIKE ?)';
        $like = '%' . $trimmedSearch . '%';
        $types .= 'ssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $conditions);

    $sql = "SELECT
                o.id AS order_id,
                o.order_code,
                o.service_title,
                o.status AS order_status,
                o.cancellation_type,
                o.cancellation_requested_by,
                o.cancellation_reason,
                o.cancellation_status,
                o.cancellation_decision_note,
                o.cancellation_requested_at,
                o.cancellation_decided_at,
                c.full_name AS client_name,
                f.full_name AS freelancer_name,
                req.full_name AS requester_name,
                decider.full_name AS decider_name,
                dp.amount AS dp_amount,
                dp.status AS dp_payment_status,
                dp.refund_amount AS dp_refund_amount,
                dp.refund_status AS dp_refund_status
            FROM orders o
            INNER JOIN users c ON c.id = o.client_id
            INNER JOIN users f ON f.id = o.freelancer_id
            LEFT JOIN users req ON req.id = o.cancellation_requested_by
            LEFT JOIN users decider ON decider.id = o.cancellation_decided_by
            LEFT JOIN payments dp ON dp.order_id = o.id AND dp.payment_type = 'dp'
            {$whereSql}
            ORDER BY
                CASE WHEN o.cancellation_status = 'pending' THEN 0 ELSE 1 END ASC,
                o.cancellation_requested_at DESC,
                o.id DESC";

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
 * Mengambil daftar pembayaran yang memiliki status refund ('pending' atau 'processed').
 */
function find_admin_refund_queue(string $refundStatusFilter = 'all', string $search = ''): array
{
    $conditions = ["p.refund_status IN ('pending', 'processed')"];
    $types = '';
    $params = [];

    if (in_array($refundStatusFilter, ['pending', 'processed'], true)) {
        $conditions = ['p.refund_status = ?'];
        $types .= 's';
        $params[] = $refundStatusFilter;
    }

    $trimmedSearch = trim($search);
    if ($trimmedSearch !== '') {
        $conditions[] = '(o.order_code LIKE ? OR o.service_title LIKE ? OR c.full_name LIKE ? OR f.full_name LIKE ?)';
        $like = '%' . $trimmedSearch . '%';
        $types .= 'ssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $conditions);

    $sql = "SELECT
                p.id AS payment_id,
                p.order_id,
                p.payment_type,
                p.amount AS paid_amount,
                p.status AS payment_status,
                p.refund_amount,
                p.refund_status,
                p.refund_reason,
                p.refund_processed_at,
                p.updated_at,
                o.order_code,
                o.service_title,
                o.status AS order_status,
                c.full_name AS client_name,
                f.full_name AS freelancer_name,
                proc.full_name AS refund_processor_name
            FROM payments p
            INNER JOIN orders o ON o.id = p.order_id
            INNER JOIN users c ON c.id = o.client_id
            INNER JOIN users f ON f.id = o.freelancer_id
            LEFT JOIN users proc ON proc.id = p.refund_processed_by
            {$whereSql}
            ORDER BY
                CASE WHEN p.refund_status = 'pending' THEN 0 ELSE 1 END ASC,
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
 * Mengambil detail lengkap satu order untuk panel pemeriksaan objektif Admin.
 */
function find_admin_case_order_detail(int $orderId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            o.id,
            o.order_code,
            o.client_id,
            o.freelancer_id,
            o.service_id,
            o.service_title,
            o.requirements,
            o.status,
            o.work_started_at,
            o.work_deadline_at,
            o.client_approval_due_at,
            o.completed_at,
            o.cancelled_at,
            o.cancellation_type,
            o.cancellation_requested_by,
            o.cancellation_reason,
            o.cancellation_status,
            o.cancellation_decided_by,
            o.cancellation_decision_note,
            o.cancellation_requested_at,
            o.cancellation_decided_at,
            o.created_at,
            o.updated_at,
            c.full_name AS client_name,
            c.email AS client_email,
            f.full_name AS freelancer_name,
            f.email AS freelancer_email,
            req.full_name AS requester_name,
            decider.full_name AS decider_name
         FROM orders o
         INNER JOIN users c ON c.id = o.client_id
         INNER JOIN users f ON f.id = o.freelancer_id
         LEFT JOIN users req ON req.id = o.cancellation_requested_by
         LEFT JOIN users decider ON decider.id = o.cancellation_decided_by
         WHERE o.id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Mengambil seluruh riwayat update pekerjaan (progress, preview, final, revision_delivery) satu order.
 */
function find_all_order_updates_for_admin(int $orderId): array
{
    $stmt = db()->prepare(
        "SELECT
            ou.id,
            ou.order_id,
            ou.uploaded_by,
            ou.update_type,
            ou.message,
            ou.file_path,
            ou.original_file_name,
            ou.mime_type,
            ou.file_size,
            ou.version_no,
            ou.created_at,
            u.full_name AS uploader_name
         FROM order_updates ou
         INNER JOIN users u ON u.id = ou.uploaded_by
         WHERE ou.order_id = ?
         ORDER BY ou.created_at DESC, ou.id DESC"
    );
    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Menentukan status order lanjutan secara akurat saat pembatalan ditolak
 * atau saat sengketa diputuskan memenangkan Freelancer sebelum pelunasan diverifikasi.
 */
function determine_order_resume_status(mysqli $conn, int $orderId): string
{
    $ordStmt = $conn->prepare("SELECT work_deadline_at FROM orders WHERE id = ? LIMIT 1");
    $ordStmt->bind_param('i', $orderId);
    $ordStmt->execute();
    $orderRow = $ordStmt->get_result()->fetch_assoc();
    $ordStmt->close();

    $payStmt = $conn->prepare(
        "SELECT payment_type, status
         FROM payments
         WHERE order_id = ?"
    );
    $payStmt->bind_param('i', $orderId);
    $payStmt->execute();
    $payRows = $payStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $payStmt->close();

    $dpStatus = null;
    $finalStatus = null;
    foreach ($payRows as $p) {
        if ($p['payment_type'] === 'dp') {
            $dpStatus = (string) $p['status'];
        } elseif ($p['payment_type'] === 'final') {
            $finalStatus = (string) $p['status'];
        }
    }

    if ($finalStatus === 'verified') {
        return 'awaiting_client_approval';
    }

    if ($finalStatus === 'pending_verification') {
        return 'final_verification';
    }

    if ($finalStatus === 'awaiting_payment') {
        return 'awaiting_final_payment';
    }

    $prevStmt = $conn->prepare(
        "SELECT id
         FROM order_updates
         WHERE order_id = ? AND update_type = 'preview'
         LIMIT 1"
    );
    $prevStmt->bind_param('i', $orderId);
    $prevStmt->execute();
    $hasPreview = $prevStmt->get_result()->fetch_assoc() !== null;
    $prevStmt->close();

    if ($hasPreview) {
        return 'preview_submitted';
    }

    if ($dpStatus === 'verified') {
        if (!empty($orderRow['work_deadline_at']) && strtotime((string) $orderRow['work_deadline_at']) <= time()) {
            return 'overdue';
        }
        return 'in_progress';
    }

    if ($dpStatus === 'pending_verification') {
        return 'dp_verification';
    }

    return 'awaiting_dp_payment';
}

/**
 * Mengubah status sengketa dari 'open' menjadi 'under_review' oleh Admin.
 */
function mark_dispute_under_review(int $disputeId): bool
{
    $stmt = db()->prepare(
        "UPDATE disputes
         SET status = 'under_review'
         WHERE id = ?
           AND status = 'open'"
    );
    $stmt->bind_param('i', $disputeId);
    $stmt->execute();

    $affected = $stmt->affected_rows;
    $stmt->close();

    return $affected > 0;
}

/**
 * Memutuskan sengketa oleh Admin ('client_wins' atau 'freelancer_wins') dalam satu transaksi.
 */
function resolve_dispute_by_admin(
    int $disputeId,
    int $adminId,
    string $decision,
    string $resolutionNote
): array {
    if (!in_array($decision, ['client_wins', 'freelancer_wins'], true)) {
        return ['error' => 'Keputusan sengketa tidak valid.'];
    }

    $cleanNote = trim($resolutionNote);
    if ($cleanNote === '') {
        return ['error' => 'Catatan keputusan Admin wajib diisi.'];
    }

    $conn = db();
    $conn->begin_transaction();

    try {
        $dStmt = $conn->prepare(
            "SELECT
                d.id,
                d.order_id,
                d.status,
                o.order_code,
                o.client_id,
                o.freelancer_id,
                o.status AS order_status
             FROM disputes d
             INNER JOIN orders o ON o.id = d.order_id
             WHERE d.id = ?
             LIMIT 1
             FOR UPDATE"
        );
        $dStmt->bind_param('i', $disputeId);
        $dStmt->execute();
        $row = $dStmt->get_result()->fetch_assoc();
        $dStmt->close();

        if (!$row) {
            $conn->rollback();
            return ['error' => 'Data sengketa tidak ditemukan.'];
        }

        if (!in_array((string) $row['status'], ['open', 'under_review'], true)) {
            $conn->rollback();
            return ['error' => 'Sengketa ini sudah diselesaikan sebelumnya.'];
        }

        $orderId = (int) $row['order_id'];
        $orderCode = (string) $row['order_code'];
        $clientId = (int) $row['client_id'];
        $freelancerId = (int) $row['freelancer_id'];

        $updDisp = $conn->prepare(
            "UPDATE disputes
             SET status = 'resolved',
                 decision = ?,
                 resolution_note = ?,
                 resolved_by = ?,
                 resolved_at = NOW()
             WHERE id = ?
               AND status IN ('open', 'under_review')"
        );
        $updDisp->bind_param('ssii', $decision, $cleanNote, $adminId, $disputeId);
        $updDisp->execute();
        $dispAffected = $updDisp->affected_rows;
        $updDisp->close();

        if ($dispAffected < 1) {
            $conn->rollback();
            return ['error' => 'Gagal memperbarui status sengketa.'];
        }

        if ($decision === 'client_wins') {
            $updOrd = $conn->prepare(
                "UPDATE orders
                 SET status = 'cancelled',
                     cancelled_at = NOW(),
                     cancellation_status = 'approved',
                     cancellation_decided_by = ?,
                     cancellation_decision_note = ?,
                     cancellation_decided_at = NOW()
                 WHERE id = ?"
            );
            $updOrd->bind_param('isi', $adminId, $cleanNote, $orderId);
            $updOrd->execute();
            $updOrd->close();

            $payStmt = $conn->prepare(
                "SELECT id, payment_type, amount, status
                 FROM payments
                 WHERE order_id = ?
                 FOR UPDATE"
            );
            $payStmt->bind_param('i', $orderId);
            $payStmt->execute();
            $payments = $payStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $payStmt->close();

            $refundReason = 'Refund 100% sesuai keputusan sengketa Admin (Client menang): ' . $cleanNote;
            foreach ($payments as $pay) {
                $pId = (int) $pay['id'];
                $pStatus = (string) $pay['status'];
                $pAmount = (float) $pay['amount'];

                if ($pStatus === 'verified') {
                    $refStmt = $conn->prepare(
                        "UPDATE payments
                         SET refund_amount = ?,
                             refund_status = 'pending',
                             refund_reason = ?
                         WHERE id = ?"
                    );
                    $refStmt->bind_param('dsi', $pAmount, $refundReason, $pId);
                    $refStmt->execute();
                    $refStmt->close();
                } elseif (in_array($pStatus, ['awaiting_payment', 'pending_verification'], true)) {
                    $canStmt = $conn->prepare("UPDATE payments SET status = 'cancelled' WHERE id = ?");
                    $canStmt->bind_param('i', $pId);
                    $canStmt->execute();
                    $canStmt->close();
                }
            }

            $conn->commit();

            create_notification(
                $clientId,
                'dispute_resolved',
                "Keputusan Sengketa (Client Menang) — #{$orderCode}",
                "Admin memutuskan sengketa Order #{$orderCode} untuk Client. Pesanan dibatalkan dan pembayaran terverifikasi masuk antrean refund 100%. Catatan: {$cleanNote}",
                "client/dispute.php?order_id={$orderId}"
            );
            create_notification(
                $freelancerId,
                'dispute_resolved',
                "Keputusan Sengketa — #{$orderCode}",
                "Admin memutuskan sengketa Order #{$orderCode} dimenangkan oleh Client dan dana dikembalikan kepada Client. Catatan: {$cleanNote}",
                "freelance/order-detail.php?order_id={$orderId}"
            );

            return ['order_id' => $orderId, 'decision' => $decision];
        }

        // Keputusan: freelancer_wins
        $finalStmt = $conn->prepare(
            "SELECT status
             FROM payments
             WHERE order_id = ? AND payment_type = 'final'
             LIMIT 1"
        );
        $finalStmt->bind_param('i', $orderId);
        $finalStmt->execute();
        $finalRow = $finalStmt->get_result()->fetch_assoc();
        $finalStmt->close();

        $isFinalVerified = ($finalRow !== null && (string) $finalRow['status'] === 'verified');

        if ($isFinalVerified) {
            $updOrd = $conn->prepare(
                "UPDATE orders
                 SET status = 'completed',
                     completed_at = NOW()
                 WHERE id = ?"
            );
            $updOrd->bind_param('i', $orderId);
            $updOrd->execute();
            $updOrd->close();
            $targetStatus = 'completed';
        } else {
            $targetStatus = determine_order_resume_status($conn, $orderId);
            $updOrd = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $updOrd->bind_param('si', $targetStatus, $orderId);
            $updOrd->execute();
            $updOrd->close();
        }

        $conn->commit();

        if ($targetStatus === 'completed') {
            create_notification(
                $clientId,
                'dispute_resolved',
                "Keputusan Sengketa (Freelancer Menang) — #{$orderCode}",
                "Admin memutuskan sengketa Order #{$orderCode} untuk Freelancer berdasarkan Agreement dan bukti kerja. Pesanan ditandai Selesai. Catatan: {$cleanNote}",
                "client/dispute.php?order_id={$orderId}"
            );
            create_notification(
                $freelancerId,
                'dispute_resolved',
                "Sengketa Selesai (Freelancer Menang) — #{$orderCode}",
                "Admin memutuskan sengketa Order #{$orderCode} dimenangkan oleh Freelancer. Pesanan ditandai Selesai dan siap diproses payout-nya. Catatan: {$cleanNote}",
                "freelance/earnings-payout-history.php"
            );
        } else {
            create_notification(
                $clientId,
                'dispute_resolved',
                "Keputusan Sengketa (Freelancer Menang) — #{$orderCode}",
                "Admin memutuskan sengketa Order #{$orderCode} untuk Freelancer. Hasil final tetap terkunci sampai pelunasan diverifikasi. Catatan: {$cleanNote}",
                "client/final-payment.php?order_id={$orderId}"
            );
            create_notification(
                $freelancerId,
                'dispute_resolved',
                "Sengketa Selesai (Freelancer Menang) — #{$orderCode}",
                "Admin memutuskan sengketa Order #{$orderCode} untuk Freelancer. Status order dikembalikan ke alur pembayaran/pengerjaan aktif. Catatan: {$cleanNote}",
                "freelance/order-detail.php?order_id={$orderId}"
            );
        }

        return ['order_id' => $orderId, 'decision' => $decision, 'order_status' => $targetStatus];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Memutuskan permohonan pembatalan order ('approve' atau 'reject') sesuai matriks aturan refund DP.
 */
function decide_cancellation_by_admin(
    int $orderId,
    int $adminId,
    string $decision,
    int $dpRefundPercent,
    string $decisionNote
): array {
    if (!in_array($decision, ['approve', 'reject'], true)) {
        return ['error' => 'Keputusan pembatalan tidak valid.'];
    }

    if (!in_array($dpRefundPercent, [0, 50, 100], true)) {
        return ['error' => 'Persentase refund DP harus 0%, 50%, atau 100%.'];
    }

    $cleanNote = trim($decisionNote);
    if ($cleanNote === '') {
        return ['error' => 'Catatan keputusan Admin wajib diisi.'];
    }

    $conn = db();
    $conn->begin_transaction();

    try {
        $ordStmt = $conn->prepare(
            "SELECT
                id,
                order_code,
                client_id,
                freelancer_id,
                status,
                cancellation_type,
                cancellation_status
             FROM orders
             WHERE id = ?
             LIMIT 1
             FOR UPDATE"
        );
        $ordStmt->bind_param('i', $orderId);
        $ordStmt->execute();
        $order = $ordStmt->get_result()->fetch_assoc();
        $ordStmt->close();

        if (!$order) {
            $conn->rollback();
            return ['error' => 'Data pesanan tidak ditemukan.'];
        }

        if ((string) $order['status'] !== 'cancellation_review' || (string) $order['cancellation_status'] !== 'pending') {
            $conn->rollback();
            return ['error' => 'Pesanan ini tidak sedang menunggu peninjauan pembatalan.'];
        }

        $orderCode = (string) $order['order_code'];
        $clientId = (int) $order['client_id'];
        $freelancerId = (int) $order['freelancer_id'];
        $cancelType = (string) ($order['cancellation_type'] ?? '');

        if ($decision === 'approve') {
            // Pembatalan oleh Freelancer atau akibat melewati deadline wajib refund DP 100%
            $effectiveDpPercent = in_array($cancelType, ['freelancer_request', 'missed_deadline'], true)
                ? 100
                : $dpRefundPercent;

            $updOrd = $conn->prepare(
                "UPDATE orders
                 SET status = 'cancelled',
                     cancelled_at = NOW(),
                     cancellation_status = 'approved',
                     cancellation_decided_by = ?,
                     cancellation_decision_note = ?,
                     cancellation_decided_at = NOW()
                 WHERE id = ?
                   AND status = 'cancellation_review'"
            );
            $updOrd->bind_param('isi', $adminId, $cleanNote, $orderId);
            $updOrd->execute();
            $updOrd->close();

            $payStmt = $conn->prepare(
                "SELECT id, payment_type, amount, status
                 FROM payments
                 WHERE order_id = ?
                 FOR UPDATE"
            );
            $payStmt->bind_param('i', $orderId);
            $payStmt->execute();
            $payments = $payStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $payStmt->close();

            foreach ($payments as $pay) {
                $pId = (int) $pay['id'];
                $pType = (string) $pay['payment_type'];
                $pStatus = (string) $pay['status'];
                $pAmount = (float) $pay['amount'];

                if ($pStatus === 'verified') {
                    if ($pType === 'dp') {
                        $refundAmount = round($pAmount * ($effectiveDpPercent / 100), 2);
                        if ($refundAmount > 0.0) {
                            $rReason = "Refund DP {$effectiveDpPercent}% sesuai keputusan pembatalan Admin: {$cleanNote}";
                            $rStmt = $conn->prepare(
                                "UPDATE payments
                                 SET refund_amount = ?,
                                     refund_status = 'pending',
                                     refund_reason = ?
                                 WHERE id = ?"
                            );
                            $rStmt->bind_param('dsi', $refundAmount, $rReason, $pId);
                            $rStmt->execute();
                            $rStmt->close();
                        } else {
                            $rReason = "Refund DP 0% (DP hangus karena Freelancer memiliki bukti kerja valid): {$cleanNote}";
                            $rStmt = $conn->prepare(
                                "UPDATE payments
                                 SET refund_amount = 0.00,
                                     refund_status = 'none',
                                     refund_reason = ?
                                 WHERE id = ?"
                            );
                            $rStmt->bind_param('si', $rReason, $pId);
                            $rStmt->execute();
                            $rStmt->close();
                        }
                    } else {
                        $rReason = "Refund pelunasan 100% akibat pembatalan pesanan: {$cleanNote}";
                        $rStmt = $conn->prepare(
                            "UPDATE payments
                             SET refund_amount = ?,
                                 refund_status = 'pending',
                                 refund_reason = ?
                             WHERE id = ?"
                        );
                        $rStmt->bind_param('dsi', $pAmount, $rReason, $pId);
                        $rStmt->execute();
                        $rStmt->close();
                    }
                } elseif (in_array($pStatus, ['awaiting_payment', 'pending_verification'], true)) {
                    $cStmt = $conn->prepare("UPDATE payments SET status = 'cancelled' WHERE id = ?");
                    $cStmt->bind_param('i', $pId);
                    $cStmt->execute();
                    $cStmt->close();
                }
            }

            $conn->commit();

            create_notification(
                $clientId,
                'cancellation_approved',
                "Pembatalan Disetujui — #{$orderCode}",
                "Admin menyetujui pembatalan Order #{$orderCode} dengan ketentuan refund DP {$effectiveDpPercent}%. Catatan: {$cleanNote}",
                "client/order-progress.php?order_id={$orderId}"
            );
            create_notification(
                $freelancerId,
                'cancellation_approved',
                "Pembatalan Disetujui — #{$orderCode}",
                "Admin menyetujui pembatalan Order #{$orderCode} (refund DP Client: {$effectiveDpPercent}%). Catatan: {$cleanNote}",
                "freelance/order-detail.php?order_id={$orderId}"
            );

            return ['order_id' => $orderId, 'decision' => 'approve', 'refund_percent' => $effectiveDpPercent];
        }

        // Keputusan: reject pembatalan -> kembalikan order ke status operasional sebelumnya
        $resumeStatus = determine_order_resume_status($conn, $orderId);
        $updOrd = $conn->prepare(
            "UPDATE orders
             SET status = ?,
                 cancellation_status = 'rejected',
                 cancellation_decided_by = ?,
                 cancellation_decision_note = ?,
                 cancellation_decided_at = NOW()
             WHERE id = ?
               AND status = 'cancellation_review'"
        );
        $updOrd->bind_param('sisi', $resumeStatus, $adminId, $cleanNote, $orderId);
        $updOrd->execute();
        $updOrd->close();

        $conn->commit();

        create_notification(
            $clientId,
            'cancellation_rejected',
            "Permohonan Pembatalan Ditolak — #{$orderCode}",
            "Admin menolak permohonan pembatalan Order #{$orderCode}; pesanan dilanjutkan. Catatan: {$cleanNote}",
            "client/order-progress.php?order_id={$orderId}"
        );
        create_notification(
            $freelancerId,
            'cancellation_rejected',
            "Permohonan Pembatalan Ditolak — #{$orderCode}",
            "Admin menolak permohonan pembatalan Order #{$orderCode}; pengerjaan dapat dilanjutkan. Catatan: {$cleanNote}",
            "freelance/order-detail.php?order_id={$orderId}"
        );

        return ['order_id' => $orderId, 'decision' => 'reject', 'order_status' => $resumeStatus];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Mencatat pencairan refund oleh Admin ('pending' -> 'processed') dalam satu transaksi.
 */
function process_payment_refund_by_admin(int $paymentId, int $adminId, string $note = ''): array
{
    $cleanNote = trim($note);
    $conn = db();
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            "SELECT
                p.id,
                p.order_id,
                p.payment_type,
                p.refund_amount,
                p.refund_status,
                p.refund_reason,
                o.order_code,
                o.client_id
             FROM payments p
             INNER JOIN orders o ON o.id = p.order_id
             WHERE p.id = ?
             LIMIT 1
             FOR UPDATE"
        );
        $stmt->bind_param('i', $paymentId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            $conn->rollback();
            return ['error' => 'Data pembayaran tidak ditemukan.'];
        }

        if ((string) $row['refund_status'] !== 'pending' || (float) $row['refund_amount'] <= 0.0) {
            $conn->rollback();
            return ['error' => 'Pembayaran ini tidak berada dalam antrean refund pending.'];
        }

        $finalReason = (string) ($row['refund_reason'] ?? '');
        if ($cleanNote !== '') {
            $finalReason = $finalReason !== ''
                ? $finalReason . "\nCatatan Pencairan Admin: " . $cleanNote
                : $cleanNote;
        }

        $updStmt = $conn->prepare(
            "UPDATE payments
             SET refund_status = 'processed',
                 refund_processed_by = ?,
                 refund_processed_at = NOW(),
                 refund_reason = ?
             WHERE id = ?
               AND refund_status = 'pending'"
        );
        $updStmt->bind_param('isi', $adminId, $finalReason, $paymentId);
        $updStmt->execute();
        $affected = $updStmt->affected_rows;
        $updStmt->close();

        if ($affected < 1) {
            $conn->rollback();
            return ['error' => 'Status refund sudah diproses sebelumnya.'];
        }

        $conn->commit();

        $orderId = (int) $row['order_id'];
        $orderCode = (string) $row['order_code'];
        $amountFormatted = format_rupiah((float) $row['refund_amount']);

        create_notification(
            (int) $row['client_id'],
            'refund_processed',
            "Refund Diproses — #{$orderCode}",
            "Pengembalian dana (refund) sebesar {$amountFormatted} untuk Order #{$orderCode} telah diproses oleh Admin.",
            "client/transaction-history-rating.php?order_id={$orderId}"
        );

        return ['payment_id' => $paymentId, 'order_id' => $orderId];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

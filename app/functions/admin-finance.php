<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/functions/payment.php';
require_once BASE_PATH . '/app/functions/admin-dispute.php';
require_once BASE_PATH . '/app/functions/withdrawal.php';

/**
 * Menghitung seluruh metrik KPI keuangan dan antrean operasional Admin secara dinamis dari transaksi database.
 */
function get_admin_finance_dashboard_metrics(): array
{
    $conn = db();

    $pStmt = $conn->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN status = 'verified' THEN amount ELSE 0 END), 0) AS verified_total,
            COALESCE(SUM(CASE WHEN status = 'verified' AND payment_type = 'dp' THEN amount ELSE 0 END), 0) AS dp_verified_total,
            COALESCE(SUM(CASE WHEN status = 'verified' AND payment_type = 'final' THEN amount ELSE 0 END), 0) AS final_verified_total,
            COALESCE(SUM(CASE WHEN status = 'pending_verification' THEN 1 ELSE 0 END), 0) AS pending_verifications,
            COALESCE(SUM(CASE WHEN refund_status = 'processed' THEN refund_amount ELSE 0 END), 0) AS refund_processed_total,
            COALESCE(SUM(CASE WHEN refund_status = 'pending' THEN refund_amount ELSE 0 END), 0) AS refund_pending_total,
            COALESCE(SUM(CASE WHEN refund_status = 'pending' THEN 1 ELSE 0 END), 0) AS refund_pending_count
         FROM payments"
    );
    $pStmt->execute();
    $pRow = $pStmt->get_result()->fetch_assoc() ?: [];
    $pStmt->close();

    $hStmt = $conn->prepare(
        "SELECT
            COALESCE(SUM(GREATEST(p.amount - p.refund_amount, 0)), 0) AS held_escrow_total
         FROM payments p
         INNER JOIN orders o ON o.id = p.order_id
         WHERE p.status = 'verified'
           AND o.status NOT IN ('completed', 'cancelled')"
    );
    $hStmt->execute();
    $hRow = $hStmt->get_result()->fetch_assoc() ?: [];
    $hStmt->close();

    $wStmt = $conn->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) AS payout_paid_total,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END), 0) AS payout_paid_count,
            COALESCE(SUM(CASE WHEN status IN ('pending', 'processing') THEN amount ELSE 0 END), 0) AS payout_queue_total,
            COALESCE(SUM(CASE WHEN status IN ('pending', 'processing') THEN 1 ELSE 0 END), 0) AS payout_queue_count,
            COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) AS payout_failed_count
         FROM withdrawals"
    );
    $wStmt->execute();
    $wRow = $wStmt->get_result()->fetch_assoc() ?: [];
    $wStmt->close();

    $dStmt = $conn->prepare(
        "SELECT COUNT(*) AS active_disputes
         FROM disputes
         WHERE status IN ('open', 'under_review')"
    );
    $dStmt->execute();
    $dRow = $dStmt->get_result()->fetch_assoc() ?: [];
    $dStmt->close();

    $oStmt = $conn->prepare(
        "SELECT
            COUNT(*) AS total_orders,
            COALESCE(SUM(CASE WHEN status NOT IN ('completed', 'cancelled') THEN 1 ELSE 0 END), 0) AS active_orders,
            COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_orders,
            COALESCE(SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_orders,
            COALESCE(SUM(CASE WHEN status = 'cancellation_review' AND cancellation_status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_cancellations
         FROM orders"
    );
    $oStmt->execute();
    $oRow = $oStmt->get_result()->fetch_assoc() ?: [];
    $oStmt->close();

    return [
        'verified_total' => (float) ($pRow['verified_total'] ?? 0),
        'dp_verified_total' => (float) ($pRow['dp_verified_total'] ?? 0),
        'final_verified_total' => (float) ($pRow['final_verified_total'] ?? 0),
        'pending_verifications' => (int) ($pRow['pending_verifications'] ?? 0),
        'refund_processed_total' => (float) ($pRow['refund_processed_total'] ?? 0),
        'refund_pending_total' => (float) ($pRow['refund_pending_total'] ?? 0),
        'refund_pending_count' => (int) ($pRow['refund_pending_count'] ?? 0),
        'held_escrow_total' => (float) ($hRow['held_escrow_total'] ?? 0),
        'payout_paid_total' => (float) ($wRow['payout_paid_total'] ?? 0),
        'payout_paid_count' => (int) ($wRow['payout_paid_count'] ?? 0),
        'payout_queue_total' => (float) ($wRow['payout_queue_total'] ?? 0),
        'payout_queue_count' => (int) ($wRow['payout_queue_count'] ?? 0),
        'payout_failed_count' => (int) ($wRow['payout_failed_count'] ?? 0),
        'active_disputes' => (int) ($dRow['active_disputes'] ?? 0),
        'pending_cancellations' => (int) ($oRow['pending_cancellations'] ?? 0),
        'total_orders' => (int) ($oRow['total_orders'] ?? 0),
        'active_orders' => (int) ($oRow['active_orders'] ?? 0),
        'completed_orders' => (int) ($oRow['completed_orders'] ?? 0),
        'cancelled_orders' => (int) ($oRow['cancelled_orders'] ?? 0),
    ];
}

/**
 * Mengambil transaksi pembayaran terbaru pada platform untuk tabel laporan dashboard Admin.
 */
function find_admin_recent_transactions(int $limit = 10): array
{
    $safeLimit = max(1, min(50, $limit));

    $stmt = db()->prepare(
        "SELECT
            p.id,
            p.order_id,
            p.payment_type,
            p.amount,
            p.status,
            p.verified_at,
            p.refund_amount,
            p.refund_status,
            p.updated_at,
            o.order_code,
            o.service_title,
            o.status AS order_status,
            c.full_name AS client_name,
            f.full_name AS freelancer_name
         FROM payments p
         INNER JOIN orders o ON o.id = p.order_id
         INNER JOIN users c ON c.id = o.client_id
         INNER JOIN users f ON f.id = o.freelancer_id
         ORDER BY p.updated_at DESC, p.id DESC
         LIMIT ?"
    );
    $stmt->bind_param('i', $safeLimit);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengambil daftar pembayaran terbaru yang menunggu verifikasi Admin.
 */
function find_admin_pending_payment_items(int $limit = 5): array
{
    $safeLimit = max(1, min(20, $limit));

    $stmt = db()->prepare(
        "SELECT
            p.id AS payment_id,
            p.order_id,
            p.payment_type,
            p.amount,
            p.updated_at,
            o.order_code,
            o.service_title,
            c.full_name AS client_name,
            pp.verification_due_at
         FROM payments p
         INNER JOIN orders o ON o.id = p.order_id
         INNER JOIN users c ON c.id = o.client_id
         LEFT JOIN payment_proofs pp
             ON pp.id = (
                 SELECT pp2.id
                 FROM payment_proofs pp2
                 WHERE pp2.payment_id = p.id
                 ORDER BY pp2.submitted_at DESC, pp2.id DESC
                 LIMIT 1
             )
         WHERE p.status = 'pending_verification'
         ORDER BY COALESCE(pp.verification_due_at, p.updated_at) ASC, p.id ASC
         LIMIT ?"
    );
    $stmt->bind_param('i', $safeLimit);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengambil daftar sengketa aktif terbaru untuk ringkasan dashboard Admin.
 */
function find_admin_active_dispute_items(int $limit = 5): array
{
    $safeLimit = max(1, min(20, $limit));

    $stmt = db()->prepare(
        "SELECT
            d.id,
            d.order_id,
            d.reason,
            d.status,
            d.created_at,
            o.order_code,
            o.service_title,
            c.full_name AS client_name,
            f.full_name AS freelancer_name
         FROM disputes d
         INNER JOIN orders o ON o.id = d.order_id
         INNER JOIN users c ON c.id = o.client_id
         INNER JOIN users f ON f.id = o.freelancer_id
         WHERE d.status IN ('open', 'under_review')
         ORDER BY d.created_at ASC, d.id ASC
         LIMIT ?"
    );
    $stmt->bind_param('i', $safeLimit);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

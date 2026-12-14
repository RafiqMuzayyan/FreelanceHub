<?php

declare(strict_types=1);

/**
 * Mengambil notifikasi terbaru milik user tertentu dari tabel notifications.
 */
function get_user_recent_notifications(int $userId, int $limit = 5): array
{
    $limit = max(1, min(20, $limit));
    $stmt = db()->prepare(
        'SELECT id, type, title, body, action_url, read_at, created_at
         FROM notifications
         WHERE user_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT ?'
    );
    $stmt->bind_param('ii', $userId, $limit);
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
 * Mengambil seluruh data ringkasan Client Dashboard berdasarkan akun yang sedang login.
 */
function get_client_dashboard_data(int $clientId): array
{
    $kpis = [
        'total_orders'  => 0,
        'action_needed' => 0,
        'in_progress'   => 0,
        'completed'     => 0,
    ];

    $stmt = db()->prepare(
        "SELECT
            COUNT(*) AS total_orders,
            SUM(CASE WHEN status IN ('waiting_agreement', 'awaiting_dp_payment', 'preview_submitted', 'awaiting_final_payment', 'awaiting_client_approval') THEN 1 ELSE 0 END) AS action_needed,
            SUM(CASE WHEN status IN ('negotiation', 'dp_verification', 'in_progress', 'final_verification', 'revision_requested', 'overdue') THEN 1 ELSE 0 END) AS in_progress,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed
         FROM orders
         WHERE client_id = ?"
    );
    $stmt->bind_param('i', $clientId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $kpis['total_orders'] = (int) ($row['total_orders'] ?? 0);
        $kpis['action_needed'] = (int) ($row['action_needed'] ?? 0);
        $kpis['in_progress'] = (int) ($row['in_progress'] ?? 0);
        $kpis['completed'] = (int) ($row['completed'] ?? 0);
    }

    // 5 pesanan terbaru milik Client
    $recentOrders = [];
    $stmt = db()->prepare(
        'SELECT
            o.id,
            o.order_code,
            o.service_title,
            o.status,
            o.created_at,
            o.updated_at,
            u.full_name AS freelancer_name,
            a.total_amount,
            a.dp_amount,
            a.remaining_amount
         FROM orders o
         INNER JOIN users u ON u.id = o.freelancer_id
         LEFT JOIN agreements a ON a.id = (
             SELECT a2.id
             FROM agreements a2
             WHERE a2.order_id = o.id
             ORDER BY a2.version_no DESC
             LIMIT 1
         )
         WHERE o.client_id = ?
         ORDER BY o.updated_at DESC, o.id DESC
         LIMIT 5'
    );
    $stmt->bind_param('i', $clientId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($item = $res->fetch_assoc()) {
        $recentOrders[] = $item;
    }
    $stmt->close();

    // Order terbaru yang menunggu persetujuan Agreement
    $stmt = db()->prepare(
        "SELECT o.id, o.order_code, o.service_title, a.expires_at
         FROM orders o
         LEFT JOIN agreements a ON a.id = (
             SELECT a2.id
             FROM agreements a2
             WHERE a2.order_id = o.id
             ORDER BY a2.version_no DESC
             LIMIT 1
         )
         WHERE o.client_id = ? AND o.status = 'waiting_agreement'
         ORDER BY o.updated_at DESC
         LIMIT 1"
    );
    $stmt->bind_param('i', $clientId);
    $stmt->execute();
    $pendingAgreement = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    // Order terbaru yang perlu pembayaran DP atau pelunasan
    $stmt = db()->prepare(
        "SELECT o.id, o.order_code, o.service_title, o.status, a.dp_amount, a.remaining_amount
         FROM orders o
         LEFT JOIN agreements a ON a.id = (
             SELECT a2.id
             FROM agreements a2
             WHERE a2.order_id = o.id
             ORDER BY a2.version_no DESC
             LIMIT 1
         )
         WHERE o.client_id = ? AND o.status IN ('awaiting_dp_payment', 'dp_verification', 'awaiting_final_payment', 'final_verification')
         ORDER BY o.updated_at DESC
         LIMIT 1"
    );
    $stmt->bind_param('i', $clientId);
    $stmt->execute();
    $pendingPayment = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    return [
        'kpis'              => $kpis,
        'recent_orders'     => $recentOrders,
        'pending_agreement' => $pendingAgreement,
        'pending_payment'   => $pendingPayment,
        'notifications'     => get_user_recent_notifications($clientId, 5),
    ];
}

/**
 * Mengambil seluruh data ringkasan Freelancer Dashboard berdasarkan akun yang sedang login.
 */
function get_freelancer_dashboard_data(int $freelancerId): array
{
    $kpis = [
        'active_services'       => 0,
        'inactive_services'     => 0,
        'incoming_orders'       => 0,
        'needs_response'        => 0,
        'in_progress'           => 0,
        'pending_payout_amount' => 0.0,
    ];

    // Ringkasan jasa milik Freelancer
    $stmt = db()->prepare(
        "SELECT
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_services,
            SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) AS inactive_services
         FROM services
         WHERE freelancer_id = ? AND status <> 'removed'"
    );
    $stmt->bind_param('i', $freelancerId);
    $stmt->execute();
    $svcRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($svcRow) {
        $kpis['active_services'] = (int) ($svcRow['active_services'] ?? 0);
        $kpis['inactive_services'] = (int) ($svcRow['inactive_services'] ?? 0);
    }

    // Ringkasan pesanan masuk milik Freelancer
    $stmt = db()->prepare(
        "SELECT
            COUNT(*) AS incoming_orders,
            SUM(CASE WHEN status IN ('negotiation', 'waiting_agreement', 'revision_requested') THEN 1 ELSE 0 END) AS needs_response,
            SUM(CASE WHEN status IN ('in_progress', 'preview_submitted', 'overdue') THEN 1 ELSE 0 END) AS in_progress
         FROM orders
         WHERE freelancer_id = ?"
    );
    $stmt->bind_param('i', $freelancerId);
    $stmt->execute();
    $ordRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($ordRow) {
        $kpis['incoming_orders'] = (int) ($ordRow['incoming_orders'] ?? 0);
        $kpis['needs_response'] = (int) ($ordRow['needs_response'] ?? 0);
        $kpis['in_progress'] = (int) ($ordRow['in_progress'] ?? 0);
    }

    // Total payout yang masih pending/processing
    $stmt = db()->prepare(
        "SELECT COALESCE(SUM(amount), 0) AS pending_payout_amount
         FROM withdrawals
         WHERE freelancer_id = ? AND status IN ('pending', 'processing')"
    );
    $stmt->bind_param('i', $freelancerId);
    $stmt->execute();
    $wdRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($wdRow) {
        $kpis['pending_payout_amount'] = (float) ($wdRow['pending_payout_amount'] ?? 0);
    }

    // 5 pesanan terbaru milik Freelancer (prioritaskan yang belum selesai/batal)
    $actionOrders = [];
    $stmt = db()->prepare(
        "SELECT
            o.id,
            o.order_code,
            o.service_title,
            o.status,
            o.work_deadline_at,
            o.updated_at,
            u.full_name AS client_name,
            a.estimated_duration_days,
            a.total_amount
         FROM orders o
         INNER JOIN users u ON u.id = o.client_id
         LEFT JOIN agreements a ON a.id = (
             SELECT a2.id
             FROM agreements a2
             WHERE a2.order_id = o.id
             ORDER BY a2.version_no DESC
             LIMIT 1
         )
         WHERE o.freelancer_id = ?
         ORDER BY
            CASE WHEN o.status NOT IN ('completed', 'cancelled') THEN 0 ELSE 1 END ASC,
            o.updated_at DESC,
            o.id DESC
         LIMIT 5"
    );
    $stmt->bind_param('i', $freelancerId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($item = $res->fetch_assoc()) {
        $actionOrders[] = $item;
    }
    $stmt->close();

    return [
        'kpis'          => $kpis,
        'action_orders' => $actionOrders,
        'notifications' => get_user_recent_notifications($freelancerId, 5),
    ];
}

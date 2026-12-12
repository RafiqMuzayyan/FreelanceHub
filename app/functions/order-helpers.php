<?php

declare(strict_types=1);

/**
 * Mengubah nilai ENUM status order menjadi label yang rapi untuk tampilan UI.
 */
function format_order_status_label(string $status): string
{
    $labels = [
        'negotiation' => 'Negosiasi',
        'waiting_agreement' => 'Menunggu Agreement',
        'awaiting_dp_payment' => 'Menunggu Pembayaran DP',
        'dp_verification' => 'Verifikasi DP',
        'in_progress' => 'Sedang Dikerjakan',
        'preview_submitted' => 'Preview Dikirim',
        'awaiting_final_payment' => 'Menunggu Pelunasan',
        'final_verification' => 'Verifikasi Pelunasan',
        'awaiting_client_approval' => 'Menunggu Persetujuan Client',
        'revision_requested' => 'Revisi Diminta',
        'disputed' => 'Dalam Sengketa',
        'overdue' => 'Melewati Deadline',
        'cancellation_review' => 'Peninjauan Pembatalan',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    return $labels[$status] ?? $status;
}

/**
 * Mengembalikan class CSS badge sesuai status order (memakai class asli desain).
 */
function get_order_status_badge_class(string $status): string
{
    $classes = [
        'negotiation' => 'badge',
        'waiting_agreement' => 'badge badge-warning',
        'awaiting_dp_payment' => 'badge badge-warning',
        'dp_verification' => 'badge badge-warning',
        'in_progress' => 'badge badge-primary',
        'preview_submitted' => 'badge badge-primary',
        'awaiting_final_payment' => 'badge badge-warning',
        'final_verification' => 'badge badge-warning',
        'awaiting_client_approval' => 'badge badge-primary',
        'revision_requested' => 'badge badge-warning',
        'disputed' => 'badge badge-danger',
        'overdue' => 'badge badge-danger',
        'cancellation_review' => 'badge badge-warning',
        'completed' => 'badge badge-success',
        'cancelled' => 'badge badge-danger',
    ];

    return $classes[$status] ?? 'badge';
}

/**
 * Mengembalikan daftar tombol aksi untuk tabel My Orders (Client) sesuai status order.
 */
function get_client_order_actions(array $order): array
{
    $orderId = (int) $order['id'];
    $status = (string) $order['status'];

    switch ($status) {
        case 'negotiation':
            return [
                ['label' => 'Chat', 'href' => "chat-negotiation.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
            ];

        case 'waiting_agreement':
            return [
                ['label' => 'Agreement', 'href' => "agreement-review.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
                ['label' => 'Chat', 'href' => "chat-negotiation.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
            ];

        case 'awaiting_dp_payment':
            return [
                ['label' => 'Bayar DP', 'href' => "dp-payment.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
            ];

        case 'dp_verification':
            return [
                ['label' => 'Status DP', 'href' => "dp-verification-status.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
            ];

        case 'preview_submitted':
            return [
                ['label' => 'Preview', 'href' => "work-preview.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
            ];

        case 'awaiting_final_payment':
        case 'final_verification':
            return [
                ['label' => 'Pelunasan', 'href' => "final-payment.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
            ];

        case 'awaiting_client_approval':
            return [
                ['label' => 'File Final', 'href' => "final-deliverables.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
            ];

        case 'revision_requested':
         return [
             ['label' => 'Status Revisi', 'href' => "revision-request.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
             ['label' => 'File Final', 'href' => "final-deliverables.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
         ];

        case 'disputed':
            return [
                ['label' => 'Lihat Dispute', 'href' => "dispute.php?order_id={$orderId}", 'class' => 'btn btn-danger-outline btn-sm'],
            ];

        case 'completed':
            return [
                ['label' => 'File Final', 'href' => "final-deliverables.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Rating', 'href' => "transaction-history-rating.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
            ];

        default:
            return [
                ['label' => 'Detail Progres', 'href' => "order-progress.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
            ];
    }
}

/**
 * Mengembalikan daftar tombol aksi untuk halaman Incoming Orders (Freelancer) sesuai status order.
 */
function get_freelancer_order_actions(array $order): array
{
    $orderId = (int) $order['id'];
    $status = (string) $order['status'];

    switch ($status) {
        case 'negotiation':
            return [
                ['label' => 'Buka Detail', 'href' => "order-detail.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Buka Chat', 'href' => "chat-negotiation.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
                ['label' => 'Kirim Agreement', 'href' => "agreement-form.php?order_id={$orderId}", 'class' => 'btn btn-secondary btn-sm'],
            ];

        case 'waiting_agreement':
            return [
                ['label' => 'Lihat Agreement Terkirim', 'href' => "agreement-form.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Chat Order', 'href' => "chat-negotiation.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
            ];

        case 'in_progress':
        
        case 'overdue':
            return [
                ['label' => 'Buka Detail', 'href' => "order-detail.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Update Progres', 'href' => "work-progress-update.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Kirim Preview', 'href' => "submit-preview.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
            ];

        case 'preview_submitted':
            return [
                ['label' => 'Buka Detail', 'href' => "order-detail.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Lihat / Kirim Preview', 'href' => "submit-preview.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Kirim Hasil Final', 'href' => "submit-final-work.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
            ];

        case 'awaiting_final_payment':
        case 'final_verification':
            return [
                ['label' => 'Buka Detail', 'href' => "order-detail.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Kirim Hasil Final', 'href' => "submit-final-work.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
            ];
        
        case 'awaiting_client_approval':
            return [
                ['label' => 'Buka Detail', 'href' => "order-detail.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Kirim Hasil Final', 'href' => "submit-final-work.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
            ];

        case 'revision_requested':
            return [
                ['label' => 'Buka Detail', 'href' => "order-detail.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Chat Order', 'href' => "chat-negotiation.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Kirim Hasil Revisi', 'href' => "submit-final-work.php?order_id={$orderId}", 'class' => 'btn btn-primary btn-sm'],
            ];

        default:
            return [
                ['label' => 'Buka Detail', 'href' => "order-detail.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
                ['label' => 'Chat Order', 'href' => "chat-negotiation.php?order_id={$orderId}", 'class' => 'btn btn-outline btn-sm'],
            ];
    }
}

/**
 * Mengembalikan indeks tahap progres (1..7) untuk menandai timeline di client/order-progress.php.
 */
function get_order_progress_step(string $status): int
{
    $steps = [
        'negotiation' => 0,
        'waiting_agreement' => 0,
        'awaiting_dp_payment' => 1,
        'dp_verification' => 1,
        'in_progress' => 3,
        'overdue' => 3,
        'revision_requested' => 3,
        'preview_submitted' => 4,
        'awaiting_final_payment' => 5,
        'final_verification' => 5,
        'awaiting_client_approval' => 6,
        'completed' => 7,
    ];

    return $steps[$status] ?? 0;
}
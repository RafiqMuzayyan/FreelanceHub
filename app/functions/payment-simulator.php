<?php

declare(strict_types=1);

/**
 * Mengambil semua channel pembayaran (VA & QRIS) yang aktif.
 */
function get_active_payment_channels(): array
{
    $conn = db();
    $sql = "SELECT id, code, name, channel_type, bank_code, va_prefix, instructions
            FROM payment_channels
            WHERE is_active = 1
            ORDER BY FIELD(channel_type, 'virtual_account', 'qris', 'manual_transfer'), id ASC";

    $result = $conn->query($sql);
    if (!$result) {
        return [];
    }

    $channels = [];
    while ($row = $result->fetch_assoc()) {
        $channels[] = $row;
    }
    $result->free();

    return $channels;
}

/**
 * Mengambil detail 1 channel pembayaran aktif berdasarkan ID.
 */
function find_payment_channel_by_id(int $channelId): ?array
{
    $conn = db();
    $stmt = $conn->prepare(
        'SELECT id, code, name, channel_type, bank_code, va_prefix, instructions
         FROM payment_channels
         WHERE id = ? AND is_active = 1
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $channelId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Menetapkan metode pembayaran (Bank VA / QRIS) pada record payments
 * dan men-generate Nomor VA atau QR payload unik.
 */
function assign_payment_channel_and_generate(int $paymentId, int $clientId, int $channelId): array
{
    $conn = db();

    $channel = find_payment_channel_by_id($channelId);
    if ($channel === null) {
        return ['ok' => false, 'message' => 'Metode pembayaran tidak ditemukan atau tidak aktif.'];
    }

    // Pastikan payment milik client dan masih menunggu pembayaran
    $stmt = $conn->prepare(
        "SELECT p.id, p.order_id, p.payment_type, p.status, p.due_at, o.order_code
         FROM payments p
         INNER JOIN orders o ON o.id = p.order_id
         WHERE p.id = ? AND o.client_id = ?
         LIMIT 1"
    );
    if (!$stmt) {
        return ['ok' => false, 'message' => 'Gagal memeriksa data tagihan.'];
    }

    $stmt->bind_param('ii', $paymentId, $clientId);
    $stmt->execute();
    $payment = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$payment) {
        return ['ok' => false, 'message' => 'Tagihan tidak ditemukan.'];
    }

    if ($payment['status'] !== 'awaiting_payment') {
        return ['ok' => false, 'message' => 'Metode pembayaran tidak dapat diubah pada status saat ini.'];
    }

    $typeTag = $payment['payment_type'] === 'dp' ? 'DP' : 'FN';
    $randSuffix = str_pad((string) random_int(10, 99), 2, '0', STR_PAD_LEFT);
    $paymentRef = sprintf('FH-%s-%04d-%s', $typeTag, (int) $payment['id'], $randSuffix);

    $vaNumber = null;
    $qrPayload = null;
    $provider = 'simulator';

    if ($channel['channel_type'] === 'virtual_account') {
        $prefix = preg_replace('/\D+/', '', (string) ($channel['va_prefix'] ?? '88010'));
        $vaNumber = $prefix . '08' . str_pad((string) $payment['id'], 6, '0', STR_PAD_LEFT) . $randSuffix;
    } elseif ($channel['channel_type'] === 'qris') {
        $qrPayload = app_url('pages/payment-simulator.php?ref=' . rawurlencode($paymentRef));
    } else {
        $provider = 'manual';
    }

    // Set batas waktu 24 jam jika belum ada due_at
    $dueAt = !empty($payment['due_at'])
        ? (string) $payment['due_at']
        : date('Y-m-d H:i:s', strtotime('+24 hours'));

    $update = $conn->prepare(
        'UPDATE payments
         SET payment_channel_id = ?,
             payment_provider = ?,
             payment_reference = ?,
             va_number = ?,
             qr_payload = ?,
             due_at = ?
         WHERE id = ? AND status = \'awaiting_payment\''
    );
    if (!$update) {
        return ['ok' => false, 'message' => 'Gagal menyimpan metode pembayaran.'];
    }

    $update->bind_param('isssssi', $channelId, $provider, $paymentRef, $vaNumber, $qrPayload, $dueAt, $paymentId);
    $ok = $update->execute();
    $update->close();

    if (!$ok) {
        return ['ok' => false, 'message' => 'Gagal men-generate kode pembayaran. Silakan coba lagi.'];
    }

    return [
        'ok' => true,
        'message' => 'Metode pembayaran berhasil dipilih.',
        'payment_reference' => $paymentRef,
        'va_number' => $vaNumber,
        'qr_payload' => $qrPayload,
    ];
}

/**
 * Mencari tagihan berdasarkan Nomor VA atau Kode Referensi (QRIS).
 */
function find_payment_by_va_or_ref(string $lookupCode): ?array
{
    $code = trim($lookupCode);
    if ($code === '') {
        return null;
    }

    $conn = db();
    $stmt = $conn->prepare(
        'SELECT p.id, p.order_id, p.agreement_id, p.payment_type, p.payment_provider,
                p.payment_reference, p.va_number, p.qr_payload, p.amount, p.status,
                p.due_at, p.paid_at,
                o.order_code, o.service_title, o.client_id, o.freelancer_id, o.status AS order_status,
                pc.name AS channel_name, pc.channel_type, pc.bank_code, pc.instructions,
                uc.full_name AS client_name,
                uf.full_name AS freelancer_name
         FROM payments p
         INNER JOIN orders o ON o.id = p.order_id
         INNER JOIN users uc ON uc.id = o.client_id
         INNER JOIN users uf ON uf.id = o.freelancer_id
         LEFT JOIN payment_channels pc ON pc.id = p.payment_channel_id
         WHERE p.va_number = ? OR p.payment_reference = ?
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('ss', $code, $code);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Memproses simulasi pembayaran VA / QRIS hingga status otomatis Verified
 * dan memajukan status order terkait.
 */
function simulate_pay_payment(int $paymentId): array
{
    $conn = db();
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            'SELECT p.id, p.order_id, p.agreement_id, p.payment_type, p.amount, p.status, p.due_at,
                    o.order_code, o.client_id, o.freelancer_id, o.service_title,
                    a.estimated_duration_days
             FROM payments p
             INNER JOIN orders o ON o.id = p.order_id
             INNER JOIN agreements a ON a.id = p.agreement_id
             WHERE p.id = ?
             FOR UPDATE'
        );
        if (!$stmt) {
            throw new RuntimeException('Gagal mengunci data pembayaran.');
        }

        $stmt->bind_param('i', $paymentId);
        $stmt->execute();
        $payment = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$payment) {
            throw new RuntimeException('Tagihan tidak ditemukan.');
        }

        if ($payment['status'] === 'verified') {
            $conn->rollback();
            return ['ok' => false, 'message' => 'Tagihan ini sudah dibayar dan terverifikasi sebelumnya.'];
        }

        if (!in_array($payment['status'], ['awaiting_payment', 'pending_verification'], true)) {
            $conn->rollback();
            return ['ok' => false, 'message' => 'Tagihan tidak dalam status yang dapat dibayar.'];
        }

        if (!empty($payment['due_at']) && strtotime((string) $payment['due_at']) < time()) {
            $conn->rollback();
            return ['ok' => false, 'message' => 'Batas waktu pembayaran untuk tagihan ini telah berakhir.'];
        }

        // 1. Update payments -> verified
        $upPay = $conn->prepare(
            "UPDATE payments
             SET status = 'verified',
                 paid_at = NOW(),
                 verified_at = NOW()
             WHERE id = ?"
        );
        if (!$upPay) {
            throw new RuntimeException('Gagal memperbarui status pembayaran.');
        }
        $upPay->bind_param('i', $paymentId);
        $upPay->execute();
        $upPay->close();

        // 2. Majukan status orders sesuai jenis pembayaran (DP vs Final)
        $orderId = (int) $payment['order_id'];
        if ($payment['payment_type'] === 'dp') {
            $days = max(1, (int) ($payment['estimated_duration_days'] ?? 5));
            $upOrder = $conn->prepare(
                "UPDATE orders
                 SET status = 'in_progress',
                     work_started_at = COALESCE(work_started_at, NOW()),
                     work_deadline_at = COALESCE(work_deadline_at, DATE_ADD(NOW(), INTERVAL ? DAY))
                 WHERE id = ?"
            );
            $upOrder->bind_param('ii', $days, $orderId);
            $upOrder->execute();
            $upOrder->close();
        } else {
            $upOrder = $conn->prepare(
                "UPDATE orders
                 SET status = 'awaiting_client_approval',
                     client_approval_due_at = COALESCE(client_approval_due_at, DATE_ADD(NOW(), INTERVAL 3 DAY))
                 WHERE id = ?"
            );
            $upOrder->bind_param('i', $orderId);
            $upOrder->execute();
            $upOrder->close();
        }

        $conn->commit();

        // 3. Kirim notifikasi ke Client & Freelancer jika fungsi tersedia
        if (function_exists('create_notification')) {
            $labelJenis = $payment['payment_type'] === 'dp' ? 'DP' : 'Pelunasan';
            $nominalStr = 'Rp' . number_format((float) $payment['amount'], 0, ',', '.');

            create_notification(
                (int) $payment['client_id'],
                'payment_verified',
                'Pembayaran ' . $labelJenis . ' Berhasil',
                'Pembayaran ' . $labelJenis . ' sebesar ' . $nominalStr . ' untuk pesanan #' . $payment['order_code'] . ' telah terverifikasi otomatis.',
                $payment['payment_type'] === 'dp'
                    ? 'client/order-progress.php?order_id=' . $orderId
                    : 'client/final-deliverables.php?order_id=' . $orderId
            );

            create_notification(
                (int) $payment['freelancer_id'],
                'payment_verified',
                'Pembayaran ' . $labelJenis . ' Terverifikasi',
                'Client telah menyelesaikan pembayaran ' . $labelJenis . ' (' . $nominalStr . ') untuk pesanan #' . $payment['order_code'] . '.',
                $payment['payment_type'] === 'dp'
                    ? 'freelance/order-detail.php?order_id=' . $orderId
                    : 'freelance/submit-final-work.php?order_id=' . $orderId
            );
        }

        return [
            'ok' => true,
            'message' => 'Pembayaran berhasil! Status pesanan telah diperbarui secara otomatis.',
            'order_id' => $orderId,
            'payment_type' => (string) $payment['payment_type'],
        ];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Mengambil status channel VA / QRIS terkini untuk 1 record payment.
 */
function find_payment_channel_state(int $paymentId): ?array
{
    $conn = db();
    $stmt = $conn->prepare(
        'SELECT p.id, p.payment_channel_id, p.payment_provider, p.payment_reference,
                p.va_number, p.qr_payload, p.amount, p.due_at, p.paid_at,
                pc.name AS channel_name, pc.channel_type, pc.bank_code, pc.instructions
         FROM payments p
         LEFT JOIN payment_channels pc ON pc.id = p.payment_channel_id
         WHERE p.id = ?
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $paymentId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}
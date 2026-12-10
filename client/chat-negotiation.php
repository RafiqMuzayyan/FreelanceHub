<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/messages.php';

if (!is_logged_in()) {
    http_response_code(401);
    exit('Silakan login terlebih dahulu.');
}

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if ($orderId === false || $orderId === null || $orderId < 1) {
    http_response_code(404);
    exit;
}

$currentUserId = (int) $_SESSION['user']['id'];
$order = find_order_for_participant($orderId, $currentUserId);

if ($order === null || $currentUserId !== (int) $order['client_id']) {
    http_response_code(404);
    exit;
}

$chatError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/send-chat.php';
}

$messages = find_chat_messages_by_order((int) $order['id']);
$lastMessageId = $messages !== [] ? (int) end($messages)['id'] : 0;
$isChatClosed = in_array($order['status'], ['completed', 'cancelled'], true);

$pageTitle = 'Chat & Negosiasi #' . $order['order_code'] . ' — FreelanceHub';
$activeClientMenu = 'orders';
$topbarBreadcrumb = 'Client Workspace › Chat & Negosiasi';
$topbarTitle = 'Chat & Negosiasi #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Chat &amp; Negosiasi (Order #<?= e($order['order_code']) ?>)</h1>
            <p class="body-sm text-muted">Komunikasi teks berbasis order untuk menyepakati ruang lingkup, harga, DP, dan tenggat.</p>
          </div>
          <div class="cluster-sm">
            <a href="my-orders.php" class="btn btn-outline btn-sm">Kembali ke Pesanan Saya</a>
            <a href="agreement-review.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-primary btn-sm">Lihat Agreement Form</a>
          </div>
        </div>

        <div class="split-chat">
          <aside class="card stack-sm">
            <h2 class="h5">Konteks Pesanan</h2>
            <div class="kv-list">
              <div class="kv-row">
                <span class="kv-label">ID Order</span>
                <span class="kv-value">#<?= e($order['order_code']) ?></span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Layanan</span>
                <span class="kv-value"><?= e($order['service_title']) ?></span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Freelancer</span>
                <span class="kv-value"><?= e($order['freelancer_name']) ?></span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Status</span>
                <span class="kv-value">
                  <span class="<?= e(get_order_status_badge_class($order['status'])) ?>">
                    <?= e(format_order_status_label($order['status'])) ?>
                  </span>
                </span>
              </div>
            </div>
            <hr class="divider" style="margin:6px 0;">
            <div class="alert alert-info">
              <div class="alert-content">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <p class="caption">Aturan chat: pesan teks saja tanpa lampiran file/gambar, dan hanya tersedia untuk pesanan ini.</p>
              </div>
            </div>
          </aside>

          <section class="chat-panel" aria-label="Ruang percakapan order">
            <div class="chat-panel__header">
              <div class="cluster-sm">
                <span class="avatar avatar-sm"><img src="../assets/images/avatars/nadia.svg" alt="<?= e($order['freelancer_name']) ?>"></span>
                <div>
                  <strong class="body-sm"><?= e($order['freelancer_name']) ?> (Freelancer)</strong>
                  <p class="caption">Terikat pada Order #<?= e($order['order_code']) ?></p>
                </div>
              </div>
              <span class="badge">Teks Saja</span>
            </div>

           <div class="chat-messages" data-order-id="<?= (int) $order['id'] ?>" data-last-id="<?= $lastMessageId ?>">
              <?php if ($messages === []): ?>
                <p class="caption text-muted chat-empty-hint">Belum ada pesan. Mulai negosiasi dengan mengirim pesan di bawah.</p>
              <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                  <?php
                    $isClientSender = ((int) $msg['sender_id'] === (int) $order['client_id']);
                    $rowClass = $isClientSender ? 'chat-bubble-row--client' : 'chat-bubble-row--freelancer';
                    $roleLabel = $isClientSender ? 'Client' : 'Freelancer';
                  ?>
                  <div class="chat-bubble-row <?= e($rowClass) ?>">
                    <span class="caption"><?= e($msg['sender_name']) ?> (<?= e($roleLabel) ?>)</span>
                    <div class="chat-bubble"><?= nl2br(e($msg['message_text'])) ?></div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>

            <?php if ($chatError !== ''): ?>
              <div class="alert alert-danger" style="margin: 0 16px 12px;">
                <div class="alert-content">
                  <span class="body-sm"><?= e($chatError) ?></span>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($isChatClosed): ?>
              <div class="chat-composer">
                <p class="caption text-muted">Percakapan ditutup karena pesanan sudah selesai atau dibatalkan.</p>
              </div>
            <?php else: ?>
              <form class="chat-composer" method="POST" action="">
                <label for="cli-chat-msg" class="sr-only">Tulis pesan teks negosiasi</label>
                <input id="cli-chat-msg" name="message_text" type="text" class="input" placeholder="Tulis pesan teks negosiasi..." maxlength="2000" required>
                <button type="submit" class="btn btn-primary">Kirim Pesan</button>
              </form>
            <?php endif; ?>
          </section>
        </div>
<script src="../assets/js/chat-polling.js"></script>
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>
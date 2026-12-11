<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/messages.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';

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

if ($order === null || $currentUserId !== (int) $order['freelancer_id']) {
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
$activeFreelancerMenu = 'orders';
$topbarBreadcrumb = 'Freelancer Workspace › Chat & Negosiasi';
$topbarTitle = 'Chat & Negosiasi #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Chat &amp; Negosiasi (Order #<?= e($order['order_code']) ?>)</h1>
            <p class="body-sm text-muted">Percakapan teks terikat pada Order #<?= e($order['order_code']) ?> bersama Client <?= e($order['client_name']) ?>.</p>
          </div>
          <div class="cluster-sm">
            <a href="incoming-orders.php" class="btn btn-outline btn-sm">Kembali ke Pesanan Masuk</a>
            <a href="agreement-form.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-primary btn-sm">Buka Agreement Form</a>
          </div>
        </div>

        <div class="split-chat">
          <aside class="card stack-sm">
            <h2 class="h5">Konteks Order</h2>
            <div class="kv-list">
              <div class="kv-row">
                <span class="kv-label">ID Order</span>
                <span class="kv-value">#<?= e($order['order_code']) ?></span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Client</span>
                <span class="kv-value"><?= e($order['client_name']) ?></span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Layanan</span>
                <span class="kv-value"><?= e($order['service_title']) ?></span>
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
            <p class="caption mt-2">Aturan chat: teks saja, tanpa lampiran file, dan hanya tersedia untuk pesanan aktif ini.</p>
          </aside>

          <section class="chat-panel" aria-label="Ruang percakapan order">
            <div class="chat-panel__header">
              <div class="cluster-sm">
                <span class="avatar avatar-sm"><img src="../assets/images/avatars/rafiq.svg" alt="<?= e($order['client_name']) ?>"></span>
                <div>
                  <strong class="body-sm"><?= e($order['client_name']) ?> (Client)</strong>
                  <p class="caption">Order #<?= e($order['order_code']) ?></p>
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
                    $isOwnMessage = ((int) $msg['sender_id'] === $currentUserId);
                    $rowClass = $isOwnMessage ? 'chat-bubble-row--client' : 'chat-bubble-row--freelancer';
                    $roleLabel = ((int) $msg['sender_id'] === (int) $order['client_id']) ? 'Client' : 'Freelancer';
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
                <label for="fre-chat-msg" class="sr-only">Tulis balasan teks</label>
                <input id="fre-chat-msg" name="message_text" type="text" class="input" placeholder="Tulis balasan teks negosiasi..." maxlength="2000" required>
                <button type="submit" class="btn btn-primary">Kirim Pesan</button>
              </form>
            <?php endif; ?>
          </section>
        </div>
<script src="<?=e(app_url('assets/js/chat-polling.js'))?>"></script>
<?php require_once BASE_PATH . '/app/includes/freelancer-layout-end.php'; ?>
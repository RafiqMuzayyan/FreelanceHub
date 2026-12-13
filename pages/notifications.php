<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/notification.php';
require_once BASE_PATH . '/app/guards/auth-check.php';

$currentUserId = (int) ($_SESSION['user']['id'] ?? 0);
$accountType = (string) ($_SESSION['user']['account_type'] ?? 'user');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/payment/mark-notification-read.php';
}

$filter = trim((string) ($_GET['filter'] ?? 'all'));
if (!in_array($filter, ['all', 'unread'], true)) {
    $filter = 'all';
}

$mode = trim((string) ($_GET['mode'] ?? 'client'));
if (!in_array($mode, ['client', 'freelancer'], true)) {
    $mode = 'client';
}

$isFreelancerMode = false;
if ($accountType === 'user' && $mode === 'freelancer') {
    $fpStmt = db()->prepare('SELECT user_id FROM freelancer_profiles WHERE user_id = ? LIMIT 1');
    $fpStmt->bind_param('i', $currentUserId);
    $fpStmt->execute();
    $fpStmt->store_result();
    $isFreelancerMode = $fpStmt->num_rows > 0;
    $fpStmt->close();
}

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($currentPage !== false && $currentPage !== null && $currentPage > 0) ? $currentPage : 1;

$allNotifications = find_notifications_by_user($currentUserId, 100);
$unreadCount = count_unread_notifications($currentUserId);

$filteredNotifications = $filter === 'unread'
    ? array_values(array_filter($allNotifications, static fn (array $n): bool => $n['read_at'] === null))
    : $allNotifications;

$perPage = 10;
$totalItems = count($filteredNotifications);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$notificationsPage = array_slice($filteredNotifications, $offset, $perPage);

$flashSuccess = get_flash('success');
$flashError = get_flash('error');

$buildUrl = static function (array $overrides = []) use ($filter, $mode, $currentPage, $accountType): string {
    $params = [
        'filter' => $filter,
        'page' => $currentPage,
    ];

    if ($accountType === 'user' && $mode === 'freelancer') {
        $params['mode'] = 'freelancer';
    }

    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }

    if (($params['filter'] ?? 'all') === 'all') {
        unset($params['filter']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }

    $query = http_build_query($params);

    return app_url('pages/notifications.php' . ($query !== '' ? '?' . $query : ''));
};

$currentRelativeUrl = 'pages/notifications.php';
$queryParts = [];
if ($filter !== 'all') {
    $queryParts['filter'] = $filter;
}
if ($accountType === 'user' && $isFreelancerMode) {
    $queryParts['mode'] = 'freelancer';
}
if ($currentPage > 1) {
    $queryParts['page'] = $currentPage;
}
if ($queryParts !== []) {
    $currentRelativeUrl .= '?' . http_build_query($queryParts);
}

$pageTitle = 'Pusat Notifikasi — FreelanceHub';
$topbarTitle = 'Pusat Notifikasi';

require_once BASE_PATH . '/app/includes/header.php';

if ($accountType === 'admin') {
    $activeAdminMenu = '';
    $topbarBreadcrumb = 'Admin Panel › Pusat Notifikasi';
    require_once BASE_PATH . '/app/includes/admin-layout-start.php';
} elseif ($isFreelancerMode) {
    $activeFreelancerMenu = '';
    $topbarBreadcrumb = 'Freelancer Workspace › Pusat Notifikasi';
    require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
} else {
    $activeClientMenu = '';
    $topbarBreadcrumb = 'Client Workspace › Pusat Notifikasi';
    require_once BASE_PATH . '/app/includes/client-layout-start.php';
}
?>
        <div class="between mb-6">
          <div>
            <div class="cluster-sm">
              <h1 class="h2">Pusat Notifikasi</h1>
              <?php if ($unreadCount > 0): ?>
                <span class="badge badge-primary"><?= $unreadCount ?> Belum Dibaca</span>
              <?php endif; ?>
            </div>
            <p class="body-sm text-muted">Pembaruan status pembayaran, verifikasi Admin, sengketa, pembatalan, refund, dan payout Freelancer.</p>
          </div>

          <div class="cluster-sm">
            <?php if ($unreadCount > 0): ?>
              <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="mark_all_read">
                <input type="hidden" name="redirect_to" value="<?= e($currentRelativeUrl) ?>">
                <button type="submit" class="btn btn-primary btn-sm">Tandai Semua Dibaca</button>
              </form>
            <?php endif; ?>
            <?php if ($accountType === 'admin'): ?>
              <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="btn btn-outline btn-sm">Kembali ke Dashboard</a>
            <?php elseif ($isFreelancerMode): ?>
              <a href="<?= e(app_url('freelance/earnings-payout-history.php')) ?>" class="btn btn-outline btn-sm">Penghasilan &amp; Payout</a>
            <?php else: ?>
              <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-outline btn-sm">Pesanan Saya</a>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($flashSuccess): ?>
          <div class="alert alert-success mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashSuccess) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
          <div class="alert alert-danger mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashError) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <div class="card card-compact mb-4">
          <div class="between">
            <strong class="body-sm">Tampilkan Notifikasi</strong>
            <div class="chip-group" aria-label="Filter notifikasi">
              <a href="<?= e($buildUrl(['filter' => 'all', 'page' => 1])) ?>" class="chip<?= $filter === 'all' ? ' is-active' : '' ?>">
                Semua (<?= count($allNotifications) ?>)
              </a>
              <a href="<?= e($buildUrl(['filter' => 'unread', 'page' => 1])) ?>" class="chip<?= $filter === 'unread' ? ' is-active' : '' ?>">
                Belum Dibaca (<?= $unreadCount ?>)
              </a>
            </div>
          </div>
        </div>

        <div class="card stack-md">
          <?php if ($notificationsPage === []): ?>
            <div class="empty-state stack-sm">
              <h2 class="h4">Tidak Ada Notifikasi</h2>
              <p class="body-sm text-muted">
                <?= $filter === 'unread' ? 'Semua notifikasi Anda sudah dibaca.' : 'Belum ada notifikasi sistem yang masuk untuk akun Anda.' ?>
              </p>
            </div>
          <?php else: ?>
            <div class="stack-sm">
              <?php foreach ($notificationsPage as $notif): ?>
                <?php
                  $isUnread = ($notif['read_at'] === null);
                  $hasActionUrl = !empty($notif['action_url']);
                ?>
                <div class="notif-item<?= $isUnread ? ' notif-item--unread' : '' ?>">
                  <div class="between">
                    <div class="cluster-sm">
                      <strong class="body-sm"><?= e((string) $notif['title']) ?></strong>
                      <span class="badge <?= $isUnread ? 'badge-primary' : '' ?>">
                        <?= $isUnread ? 'Belum Dibaca' : 'Dibaca' ?>
                      </span>
                    </div>
                    <span class="caption text-muted"><?= e(date('d M Y, H:i', strtotime((string) $notif['created_at']))) ?></span>
                  </div>

                  <p class="body-sm text-muted"><?= nl2br(e((string) $notif['body'])) ?></p>

                  <div class="cluster-sm mt-1">
                    <?php if ($isUnread): ?>
                      <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="mark_single_read">
                        <input type="hidden" name="notification_id" value="<?= (int) $notif['id'] ?>">
                        <input type="hidden" name="action_url" value="<?= e((string) ($notif['action_url'] ?? '')) ?>">
                        <input type="hidden" name="redirect_to" value="<?= e($currentRelativeUrl) ?>">
                        <button type="submit" class="btn btn-primary btn-sm">
                          <?= $hasActionUrl ? 'Buka &amp; Tandai Dibaca' : 'Tandai Dibaca' ?>
                        </button>
                      </form>
                    <?php elseif ($hasActionUrl): ?>
                      <a href="<?= e(app_url((string) $notif['action_url'])) ?>" class="btn btn-outline btn-sm">Buka Tautan</a>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Navigasi halaman notifikasi">
            <a href="<?= e($buildUrl(['page' => max(1, $currentPage - 1)])) ?>" class="page-link<?= $currentPage <= 1 ? ' is-disabled' : '' ?>">&laquo; Sebelumnya</a>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a href="<?= e($buildUrl(['page' => $p])) ?>" class="page-link<?= $p === $currentPage ? ' is-active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a href="<?= e($buildUrl(['page' => min($totalPages, $currentPage + 1)])) ?>" class="page-link<?= $currentPage >= $totalPages ? ' is-disabled' : '' ?>">Berikutnya &raquo;</a>
          </nav>
        <?php endif; ?>
<?php
if ($accountType === 'admin') {
    require_once BASE_PATH . '/app/includes/admin-layout-end.php';
} elseif ($isFreelancerMode) {
    require_once BASE_PATH . '/app/includes/freelancer-layout-end.php';
} else {
    require_once BASE_PATH . '/app/includes/client-layout-end.php';
}

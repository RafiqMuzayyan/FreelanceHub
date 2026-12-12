<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/functions/notification.php';

$notifUserId = (int) ($_SESSION['user']['id'] ?? 0);

if ($notifUserId <= 0) {
    return;
}

$unreadCount = count_unread_notifications($notifUserId);
$recentNotifs = find_notifications_by_user($notifUserId, 8);

$appBasePath = (string) (parse_url(APP_URL, PHP_URL_PATH) ?? '');
$rawRequestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
$currentRelativePath = ltrim($rawRequestUri, '/');
if ($appBasePath !== '' && $appBasePath !== '/') {
    $trimmedBase = trim($appBasePath, '/');
    if (str_starts_with($currentRelativePath, $trimmedBase . '/')) {
        $currentRelativePath = substr($currentRelativePath, strlen($trimmedBase) + 1);
    }
}
if ($currentRelativePath === '') {
    $currentRelativePath = 'pages/notifications.php';
}

$notifCenterHref = app_url('pages/notifications.php');
if (($_SESSION['user']['account_type'] ?? '') === 'user' && isset($activeFreelancerMenu)) {
    $notifCenterHref = app_url('pages/notifications.php?mode=freelancer');
}
?>
          <div class="dropdown">
            <button
              type="button"
              class="icon-btn"
              data-dropdown-toggle="topbar-notif-menu"
              aria-expanded="false"
              aria-label="Buka notifikasi (<?= $unreadCount ?> belum dibaca)"
            >
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
              <?php if ($unreadCount > 0): ?>
                <span class="icon-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
              <?php endif; ?>
            </button>

            <div id="topbar-notif-menu" class="dropdown-menu dropdown-menu--wide is-hidden" data-dropdown-menu>
              <div class="between mb-3">
                <div class="cluster-sm">
                  <strong class="body-sm">Notifikasi</strong>
                  <?php if ($unreadCount > 0): ?>
                    <span class="badge badge-primary"><?= $unreadCount ?> Baru</span>
                  <?php endif; ?>
                </div>
                <?php if ($unreadCount > 0): ?>
                  <form method="POST" action="<?= e(app_url('pages/notifications.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="mark_all_read">
                    <input type="hidden" name="redirect_to" value="<?= e($currentRelativePath) ?>">
                    <button type="submit" class="btn btn-ghost btn-sm">Tandai Dibaca</button>
                  </form>
                <?php endif; ?>
              </div>

              <div class="notif-list">
                <?php if ($recentNotifs === []): ?>
                  <div class="notif-item">
                    <span class="caption text-muted">Belum ada notifikasi sistem untuk akun Anda.</span>
                  </div>
                <?php else: ?>
                  <?php foreach ($recentNotifs as $notif): ?>
                    <?php $isUnread = ($notif['read_at'] === null); ?>
                    <div class="notif-item<?= $isUnread ? ' notif-item--unread' : '' ?>">
                      <div class="between">
                        <strong class="caption"><?= e((string) $notif['title']) ?></strong>
                        <span class="caption text-muted"><?= e(date('d M, H:i', strtotime((string) $notif['created_at']))) ?></span>
                      </div>
                      <p class="caption text-muted"><?= e(mb_strimwidth((string) $notif['body'], 0, 110, '...')) ?></p>
                      <div class="cluster-sm mt-1">
                        <?php if ($isUnread): ?>
                          <form method="POST" action="<?= e(app_url('pages/notifications.php')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="mark_single_read">
                            <input type="hidden" name="notification_id" value="<?= (int) $notif['id'] ?>">
                            <input type="hidden" name="action_url" value="<?= e((string) ($notif['action_url'] ?? '')) ?>">
                            <input type="hidden" name="redirect_to" value="<?= e($currentRelativePath) ?>">
                            <button type="submit" class="btn btn-outline btn-sm">
                              <?= !empty($notif['action_url']) ? 'Buka' : 'Tandai Dibaca' ?>
                            </button>
                          </form>
                        <?php elseif (!empty($notif['action_url'])): ?>
                          <a href="<?= e(app_url((string) $notif['action_url'])) ?>" class="btn btn-ghost btn-sm">Buka Tautan</a>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>

              <hr class="divider" style="margin:10px 0 8px;">
              <a href="<?= e($notifCenterHref) ?>" class="btn btn-outline btn-sm btn-block">Lihat Semua Notifikasi</a>
            </div>
          </div>

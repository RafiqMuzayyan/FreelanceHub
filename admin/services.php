<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/admin-management.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('admin');

$currentAdminId = (int) $_SESSION['user']['id'];
$errors = [];
$oldModerationReason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/admin/moderate-service.php';
}

$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
if (!in_array($statusFilter, ['all', 'active', 'inactive', 'removed'], true)) {
    $statusFilter = 'all';
}

$categoryFilter = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
$categoryFilter = ($categoryFilter !== false && $categoryFilter !== null && $categoryFilter > 0) ? $categoryFilter : 0;

$searchQuery = trim((string) ($_GET['q'] ?? ''));

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($currentPage !== false && $currentPage !== null && $currentPage > 0) ? $currentPage : 1;

$summary = get_admin_service_summary_counts();
$categoriesList = find_admin_categories('all');
$allServices = find_admin_services($statusFilter, $categoryFilter, $searchQuery);

$perPage = 10;
$totalItems = count($allServices);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$servicesPage = array_slice($allServices, $offset, $perPage);

$flashSuccess = get_flash('success');
$flashWarning = get_flash('warning');
$flashError = get_flash('error');

$buildFilterUrl = static function (array $overrides = []) use ($statusFilter, $categoryFilter, $searchQuery, $currentPage): string {
    $params = [
        'status' => $statusFilter,
        'category_id' => $categoryFilter > 0 ? $categoryFilter : null,
        'q' => $searchQuery,
        'page' => $currentPage,
    ];

    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }

    if (($params['status'] ?? 'all') === 'all') {
        unset($params['status']);
    }
    if (empty($params['category_id'])) {
        unset($params['category_id']);
    }
    if (($params['q'] ?? '') === '') {
        unset($params['q']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }

    $query = http_build_query($params);

    return app_url('admin/services.php' . ($query !== '' ? '?' . $query : ''));
};

$hasActiveFilter = ($statusFilter !== 'all' || $categoryFilter > 0 || $searchQuery !== '');

$pageTitle = 'Moderasi Layanan — Admin FreelanceHub';
$activeAdminMenu = 'services';
$topbarBreadcrumb = 'Admin Panel › Moderasi Layanan';
$topbarTitle = 'Moderasi Layanan Marketplace';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/admin-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Moderasi Layanan Marketplace</h1>
            <p class="body-sm text-muted">Pantau layanan yang dipublikasikan Freelancer. Layanan yang melanggar aturan dapat dinonaktifkan atau ditandai removed tanpa menghapus riwayat order.</p>
          </div>
          <?php if ($hasActiveFilter): ?>
            <a href="<?= e(app_url('admin/services.php')) ?>" class="btn btn-ghost btn-sm">Reset Filter</a>
          <?php endif; ?>
        </div>

        <?php if ($flashSuccess): ?>
          <div class="alert alert-success mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashSuccess) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($flashWarning): ?>
          <div class="alert alert-warning mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashWarning) ?></span>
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

        <?php if ($errors !== []): ?>
          <div class="alert alert-danger mb-4">
            <div class="alert-content">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <ul class="body-sm" style="margin:0; padding-left:18px;">
                <?php foreach ($errors as $error): ?>
                  <li><?= e($error) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <div class="grid grid-4 mb-6">
          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Total Layanan</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['total'] ?></strong>
            <span class="caption text-muted">Seluruh layanan di platform</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Aktif</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['active'] ?></strong>
            <span class="caption text-muted">Tampil di marketplace publik</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Nonaktif</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['inactive'] ?></strong>
            <span class="caption text-muted">Disembunyikan sementara</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Removed (Moderasi)</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['removed'] ?></strong>
            <span class="caption text-muted">Dihapus administratif oleh Admin</span>
          </div>
        </div>

        <div class="card card-compact mb-4 stack-md">
          <form class="form-grid filter-bar-4" method="GET" action="">
            <div class="form-field">
              <label for="svc-search" class="form-label">Cari Judul Layanan / Freelancer</label>
              <input
                id="svc-search"
                name="q"
                type="search"
                class="input"
                placeholder="Cari layanan atau nama Freelancer..."
                value="<?= e($searchQuery) ?>"
              >
            </div>

            <div class="form-field">
              <label for="svc-cat" class="form-label">Kategori</label>
              <select id="svc-cat" name="category_id" class="select">
                <option value="">Semua Kategori</option>
                <?php foreach ($categoriesList as $cat): ?>
                  <option value="<?= (int) $cat['id'] ?>" <?= $categoryFilter === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= e((string) $cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-field">
              <label for="svc-status" class="form-label">Status Layanan</label>
              <select id="svc-status" name="status" class="select">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                <option value="removed" <?= $statusFilter === 'removed' ? 'selected' : '' ?>>Removed</option>
              </select>
            </div>

            <div class="cluster-sm">
              <button type="submit" class="btn btn-primary">Terapkan</button>
            </div>
          </form>

          <div class="chip-group" aria-label="Filter cepat status layanan">
            <a href="<?= e($buildFilterUrl(['status' => 'all', 'page' => 1])) ?>" class="chip<?= $statusFilter === 'all' ? ' is-active' : '' ?>">
              Semua (<?= $summary['total'] ?>)
            </a>
            <a href="<?= e($buildFilterUrl(['status' => 'active', 'page' => 1])) ?>" class="chip<?= $statusFilter === 'active' ? ' is-active' : '' ?>">
              Aktif (<?= $summary['active'] ?>)
            </a>
            <a href="<?= e($buildFilterUrl(['status' => 'inactive', 'page' => 1])) ?>" class="chip<?= $statusFilter === 'inactive' ? ' is-active' : '' ?>">
              Nonaktif (<?= $summary['inactive'] ?>)
            </a>
            <a href="<?= e($buildFilterUrl(['status' => 'removed', 'page' => 1])) ?>" class="chip<?= $statusFilter === 'removed' ? ' is-active' : '' ?>">
              Removed (<?= $summary['removed'] ?>)
            </a>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Layanan</th>
                <th>Freelancer</th>
                <th>Kategori</th>
                <th>Harga &amp; Estimasi</th>
                <th>Order</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($servicesPage === []): ?>
                <tr>
                  <td colspan="7" class="body-sm text-muted" style="text-align:center; padding:28px;">
                    Tidak ada layanan yang cocok dengan filter saat ini.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($servicesPage as $svc): ?>
                  <?php
                    $sId = (int) $svc['id'];
                    $sStatus = (string) $svc['status'];
                  ?>
                  <tr>
                    <td data-label="Layanan">
                      <strong><?= e((string) $svc['title']) ?></strong>
                      <div class="caption text-muted"><?= e(mb_strimwidth((string) $svc['description'], 0, 85, '...')) ?></div>
                    </td>
                    <td data-label="Freelancer">
                      <div class="body-sm"><?= e((string) $svc['freelancer_name']) ?></div>
                      <?php if ((string) $svc['freelancer_account_status'] === 'suspended'): ?>
                        <span class="badge badge-danger">Akun Suspended</span>
                      <?php endif; ?>
                    </td>
                    <td data-label="Kategori">
                      <span class="badge"><?= e((string) $svc['category_name']) ?></span>
                    </td>
                    <td data-label="Harga">
                      <strong class="price-text"><?= e(format_rupiah($svc['starting_price'])) ?></strong>
                      <div class="caption text-muted"><?= (int) $svc['estimated_days'] ?> hari</div>
                    </td>
                    <td data-label="Order">
                      <span class="caption"><?= (int) $svc['orders_count'] ?> Order</span>
                    </td>
                    <td data-label="Status">
                      <span class="<?= e(get_service_status_badge_class($sStatus)) ?>">
                        <?= e(format_service_status_label($sStatus)) ?>
                      </span>
                    </td>
                    <td data-label="Aksi">
                      <div class="cluster-sm">
                        <button type="button" class="btn btn-outline btn-sm" data-modal-open="detail-service-modal-<?= $sId ?>">
                          Detail
                        </button>
                        <button type="button" class="btn btn-primary btn-sm" data-modal-open="moderate-service-modal-<?= $sId ?>">
                          Moderasi
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Navigasi halaman moderasi layanan">
            <a href="<?= e($buildFilterUrl(['page' => max(1, $currentPage - 1)])) ?>" class="page-link<?= $currentPage <= 1 ? ' is-disabled' : '' ?>">&laquo; Sebelumnya</a>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a href="<?= e($buildFilterUrl(['page' => $p])) ?>" class="page-link<?= $p === $currentPage ? ' is-active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a href="<?= e($buildFilterUrl(['page' => min($totalPages, $currentPage + 1)])) ?>" class="page-link<?= $currentPage >= $totalPages ? ' is-disabled' : '' ?>">Berikutnya &raquo;</a>
          </nav>
        <?php endif; ?>

        <?php foreach ($servicesPage as $svc): ?>
          <?php
            $sId = (int) $svc['id'];
            $sStatus = (string) $svc['status'];
          ?>
          <div id="detail-service-modal-<?= $sId ?>" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="detail-svc-title-<?= $sId ?>">
              <div class="modal-header">
                <h2 id="detail-svc-title-<?= $sId ?>" class="h4"><?= e((string) $svc['title']) ?></h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <div class="stack-md">
                <div class="kv-list">
                  <div class="kv-row">
                    <span class="kv-label">Freelancer</span>
                    <span class="kv-value"><?= e((string) $svc['freelancer_name']) ?></span>
                  </div>
                  <div class="kv-row">
                    <span class="kv-label">Kategori</span>
                    <span class="kv-value"><?= e((string) $svc['category_name']) ?></span>
                  </div>
                  <div class="kv-row">
                    <span class="kv-label">Harga Mulai</span>
                    <span class="kv-value price-text"><?= e(format_rupiah($svc['starting_price'])) ?></span>
                  </div>
                  <div class="kv-row">
                    <span class="kv-label">Estimasi Pengerjaan</span>
                    <span class="kv-value"><?= (int) $svc['estimated_days'] ?> hari</span>
                  </div>
                  <div class="kv-row">
                    <span class="kv-label">Status</span>
                    <span class="kv-value">
                      <span class="<?= e(get_service_status_badge_class($sStatus)) ?>"><?= e(format_service_status_label($sStatus)) ?></span>
                    </span>
                  </div>
                </div>
                <div class="card-muted stack-xs">
                  <strong class="body-sm">Deskripsi Layanan</strong>
                  <p class="body-sm text-muted"><?= nl2br(e((string) $svc['description'])) ?></p>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Tutup</button>
                <?php if ($sStatus === 'active'): ?>
                  <a href="<?= e(app_url('pages/service-detail.php?service_id=' . $sId)) ?>" target="_blank" rel="noopener" class="btn btn-primary">Lihat Halaman Publik</a>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div id="moderate-service-modal-<?= $sId ?>" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="mod-svc-title-<?= $sId ?>">
              <div class="modal-header">
                <h2 id="mod-svc-title-<?= $sId ?>" class="h4">Moderasi Layanan — <?= e((string) $svc['title']) ?></h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <form class="stack-md" method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="moderate_service">
                <input type="hidden" name="service_id" value="<?= $sId ?>">

                <div class="form-field">
                  <label for="mod-status-<?= $sId ?>" class="form-label">Status Baru <span class="form-required">*</span></label>
                  <select id="mod-status-<?= $sId ?>" name="target_status" class="select" required>
                    <option value="inactive" <?= $sStatus !== 'inactive' ? 'selected' : '' ?>>Nonaktifkan Sementara (Inactive)</option>
                    <option value="removed" <?= $sStatus === 'inactive' ? 'selected' : '' ?>>Hapus Administratif (Removed)</option>
                    <option value="active" <?= $sStatus === 'removed' ? 'selected' : '' ?>>Aktifkan Kembali (Active)</option>
                  </select>
                </div>

                <div class="form-field">
                  <label for="mod-reason-<?= $sId ?>" class="form-label">Alasan Moderasi</label>
                  <textarea
                    id="mod-reason-<?= $sId ?>"
                    name="moderation_reason"
                    class="textarea"
                    maxlength="500"
                    placeholder="Wajib diisi minimal 10 karakter bila menonaktifkan atau menghapus layanan (misal: konten melanggar aturan marketplace)."
                  ><?= e($oldModerationReason) ?></textarea>
                </div>

                <div class="modal-footer">
                  <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                  <button type="submit" class="btn btn-primary">Simpan Status Moderasi</button>
                </div>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
<?php require_once BASE_PATH . '/app/includes/admin-layout-end.php'; ?>

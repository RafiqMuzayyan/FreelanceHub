<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/admin-management.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('admin');

$errors = [];
$oldName = '';
$oldDescription = '';
$oldIsActive = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/admin/manage-category.php';
}

$editId = filter_input(INPUT_GET, 'edit_id', FILTER_VALIDATE_INT);
$editId = ($editId !== false && $editId !== null && $editId > 0) ? $editId : 0;
$editingCategory = $editId > 0 ? find_admin_category_by_id($editId) : null;

if ($editingCategory !== null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $oldName = (string) $editingCategory['name'];
    $oldDescription = (string) ($editingCategory['description'] ?? '');
    $oldIsActive = (int) $editingCategory['is_active'];
}

$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
if (!in_array($statusFilter, ['all', 'active', 'inactive'], true)) {
    $statusFilter = 'all';
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($currentPage !== false && $currentPage !== null && $currentPage > 0) ? $currentPage : 1;

$summary = get_admin_category_summary_counts();
$allCategories = find_admin_categories($statusFilter, $searchQuery);

$perPage = 10;
$totalItems = count($allCategories);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$categoriesPage = array_slice($allCategories, $offset, $perPage);

$flashSuccess = get_flash('success');
$flashError = get_flash('error');

$buildFilterUrl = static function (array $overrides = []) use ($statusFilter, $searchQuery, $currentPage): string {
    $params = [
        'status' => $statusFilter,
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
    if (($params['q'] ?? '') === '') {
        unset($params['q']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }

    $query = http_build_query($params);

    return app_url('admin/categories.php' . ($query !== '' ? '?' . $query : ''));
};

$pageTitle = 'Kelola Kategori — Admin FreelanceHub';
$activeAdminMenu = 'categories';
$topbarBreadcrumb = 'Admin Panel › Kelola Kategori';
$topbarTitle = 'Kelola Kategori Layanan';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/admin-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Kelola Kategori Layanan</h1>
            <p class="body-sm text-muted">Tambah, perbarui, aktifkan/nonaktifkan, atau hapus kategori marketplace yang belum dipakai layanan.</p>
          </div>
          <a href="<?= e(app_url('admin/services.php')) ?>" class="btn btn-outline btn-sm">Moderasi Layanan</a>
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

        <div class="grid grid-3 mb-6">
          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Total Kategori</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['total'] ?></strong>
            <span class="caption text-muted">Seluruh kategori terdaftar</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Kategori Aktif</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['active'] ?></strong>
            <span class="caption text-muted">Tersedia di filter marketplace</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Kategori Nonaktif</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['inactive'] ?></strong>
            <span class="caption text-muted">Disembunyikan dari pilihan baru</span>
          </div>
        </div>

        <div class="card stack-md mb-6">
          <div class="between">
            <h2 class="h4"><?= $editingCategory !== null ? 'Edit Kategori #' . (int) $editingCategory['id'] : 'Tambah Kategori Baru' ?></h2>
            <?php if ($editingCategory !== null): ?>
              <a href="<?= e(app_url('admin/categories.php')) ?>" class="btn btn-ghost btn-sm">Batal Edit</a>
            <?php endif; ?>
          </div>

          <form class="form-grid" method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="<?= $editingCategory !== null ? 'update_category' : 'create_category' ?>">
            <?php if ($editingCategory !== null): ?>
              <input type="hidden" name="category_id" value="<?= (int) $editingCategory['id'] ?>">
            <?php endif; ?>

            <div class="form-field">
              <label for="cat-name" class="form-label">Nama Kategori <span class="form-required">*</span></label>
              <input
                id="cat-name"
                name="name"
                type="text"
                class="input"
                minlength="2"
                maxlength="100"
                placeholder="Contoh: Desain Grafis, Pengembangan Web"
                value="<?= e($oldName) ?>"
                required
              >
            </div>

            <div class="form-field">
              <label for="cat-active" class="form-label">Status Kategori</label>
              <select id="cat-active" name="is_active" class="select">
                <option value="1" <?= $oldIsActive === 1 ? 'selected' : '' ?>>Aktif</option>
                <option value="0" <?= $oldIsActive === 0 ? 'selected' : '' ?>>Nonaktif</option>
              </select>
            </div>

            <div class="form-field form-field--full">
              <label for="cat-desc" class="form-label">Deskripsi Singkat (Opsional)</label>
              <textarea
                id="cat-desc"
                name="description"
                class="textarea"
                maxlength="1000"
                placeholder="Jelaskan jenis jasa yang termasuk dalam kategori ini..."
              ><?= e($oldDescription) ?></textarea>
            </div>

            <div class="form-field--full cluster">
              <button type="submit" class="btn btn-primary">
                <?= $editingCategory !== null ? 'Simpan Perubahan Kategori' : 'Tambah Kategori' ?>
              </button>
              <?php if ($editingCategory !== null): ?>
                <a href="<?= e(app_url('admin/categories.php')) ?>" class="btn btn-outline">Batal</a>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <div class="card card-compact mb-4">
          <form class="form-grid filter-bar-3" method="GET" action="">
            <div class="form-field">
              <label for="cat-search" class="form-label">Cari Nama / Slug Kategori</label>
              <input
                id="cat-search"
                name="q"
                type="search"
                class="input"
                placeholder="Cari kategori..."
                value="<?= e($searchQuery) ?>"
              >
            </div>

            <div class="form-field">
              <label for="cat-status-filter" class="form-label">Status</label>
              <select id="cat-status-filter" name="status" class="select">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
              </select>
            </div>

            <div class="cluster-sm">
              <button type="submit" class="btn btn-primary">Filter</button>
              <?php if ($statusFilter !== 'all' || $searchQuery !== ''): ?>
                <a href="<?= e(app_url('admin/categories.php')) ?>" class="btn btn-ghost">Reset</a>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Nama &amp; Slug</th>
                <th>Deskripsi</th>
                <th>Jumlah Layanan</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($categoriesPage === []): ?>
                <tr>
                  <td colspan="5" class="body-sm text-muted" style="text-align:center; padding:28px;">
                    Belum ada kategori layanan yang cocok dengan filter saat ini.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($categoriesPage as $cat): ?>
                  <?php
                    $cId = (int) $cat['id'];
                    $cActive = (int) $cat['is_active'];
                    $cServices = (int) $cat['service_count'];
                  ?>
                  <tr>
                    <td data-label="Nama & Slug">
                      <strong><?= e((string) $cat['name']) ?></strong>
                      <div class="caption text-muted"><code><?= e((string) $cat['slug']) ?></code></div>
                    </td>
                    <td data-label="Deskripsi">
                      <span class="caption text-muted">
                        <?= !empty($cat['description']) ? e(mb_strimwidth((string) $cat['description'], 0, 100, '...')) : '-' ?>
                      </span>
                    </td>
                    <td data-label="Layanan">
                      <span class="badge"><?= $cServices ?> Layanan</span>
                    </td>
                    <td data-label="Status">
                      <span class="<?= e(get_category_active_badge_class($cActive)) ?>">
                        <?= e(format_category_active_label($cActive)) ?>
                      </span>
                    </td>
                    <td data-label="Aksi">
                      <div class="cluster-sm">
                        <a href="<?= e(app_url('admin/categories.php?edit_id=' . $cId)) ?>" class="btn btn-outline btn-sm">Edit</a>
                        <form method="POST" action="">
                          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                          <input type="hidden" name="action" value="toggle_category">
                          <input type="hidden" name="category_id" value="<?= $cId ?>">
                          <input type="hidden" name="target_active" value="<?= $cActive === 1 ? '0' : '1' ?>">
                          <button type="submit" class="btn btn-outline btn-sm">
                            <?= $cActive === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                          </button>
                        </form>
                        <?php if ($cServices === 0): ?>
                          <button type="button" class="btn btn-danger-outline btn-sm" data-modal-open="delete-cat-modal-<?= $cId ?>">
                            Hapus
                          </button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Navigasi halaman kategori">
            <a href="<?= e($buildFilterUrl(['page' => max(1, $currentPage - 1)])) ?>" class="page-link<?= $currentPage <= 1 ? ' is-disabled' : '' ?>">&laquo; Sebelumnya</a>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a href="<?= e($buildFilterUrl(['page' => $p])) ?>" class="page-link<?= $p === $currentPage ? ' is-active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a href="<?= e($buildFilterUrl(['page' => min($totalPages, $currentPage + 1)])) ?>" class="page-link<?= $currentPage >= $totalPages ? ' is-disabled' : '' ?>">Berikutnya &raquo;</a>
          </nav>
        <?php endif; ?>

        <?php foreach ($categoriesPage as $cat): ?>
          <?php
            $cId = (int) $cat['id'];
            $cServices = (int) $cat['service_count'];
          ?>
          <?php if ($cServices === 0): ?>
            <div id="delete-cat-modal-<?= $cId ?>" class="modal-backdrop is-hidden" aria-hidden="true">
              <div class="modal" role="dialog" aria-modal="true" aria-labelledby="del-cat-title-<?= $cId ?>">
                <div class="modal-header">
                  <h2 id="del-cat-title-<?= $cId ?>" class="h4">Hapus Kategori — <?= e((string) $cat['name']) ?></h2>
                  <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  </button>
                </div>
                <p class="body-sm text-muted">
                  Apakah Anda yakin ingin menghapus kategori <strong><?= e((string) $cat['name']) ?></strong>? Tindakan ini tidak dapat dibatalkan.
                </p>
                <div class="modal-footer">
                  <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                  <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete_category">
                    <input type="hidden" name="category_id" value="<?= $cId ?>">
                    <button type="submit" class="btn btn-danger">Ya, Hapus Kategori</button>
                  </form>
                </div>
              </div>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
<?php require_once BASE_PATH . '/app/includes/admin-layout-end.php'; ?>

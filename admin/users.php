<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/admin-management.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('admin');

$currentAdminId = (int) $_SESSION['user']['id'];
$errors = [];
$oldSuspendReason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/admin/manage-user.php';
}

$roleFilter = trim((string) ($_GET['role'] ?? 'all'));
if (!in_array($roleFilter, ['all', 'client_only', 'freelancer', 'admin'], true)) {
    $roleFilter = 'all';
}

$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
if (!in_array($statusFilter, ['all', 'active', 'suspended'], true)) {
    $statusFilter = 'all';
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($currentPage !== false && $currentPage !== null && $currentPage > 0) ? $currentPage : 1;

$summary = get_admin_user_summary_counts();
$allUsers = find_admin_users($roleFilter, $statusFilter, $searchQuery);

$perPage = 10;
$totalItems = count($allUsers);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$usersPage = array_slice($allUsers, $offset, $perPage);

$flashSuccess = get_flash('success');
$flashWarning = get_flash('warning');
$flashError = get_flash('error');

$buildFilterUrl = static function (array $overrides = []) use ($roleFilter, $statusFilter, $searchQuery, $currentPage): string {
    $params = [
        'role' => $roleFilter,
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

    if (($params['role'] ?? 'all') === 'all') {
        unset($params['role']);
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

    return app_url('admin/users.php' . ($query !== '' ? '?' . $query : ''));
};

$hasActiveFilter = ($roleFilter !== 'all' || $statusFilter !== 'all' || $searchQuery !== '');

$pageTitle = 'Kelola Pengguna — Admin FreelanceHub';
$activeAdminMenu = 'users';
$topbarBreadcrumb = 'Admin Panel › Kelola Pengguna';
$topbarTitle = 'Kelola Pengguna Platform';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/admin-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Kelola Pengguna</h1>
            <p class="body-sm text-muted">Pantau akun Client, Freelancer, dan Admin. Admin dapat menangguhkan (suspend) atau mengaktifkan kembali akun pengguna.</p>
          </div>
          <?php if ($hasActiveFilter): ?>
            <a href="<?= e(app_url('admin/users.php')) ?>" class="btn btn-ghost btn-sm">Reset Filter</a>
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
              <span>Total Pengguna</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['total'] ?></strong>
            <span class="caption text-muted">Termasuk <?= $summary['admins'] ?> akun Admin</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Akun Aktif</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['active'] ?></strong>
            <span class="caption text-muted">Dapat mengakses fitur platform</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Akun Suspended</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['suspended'] ?></strong>
            <span class="caption text-muted">Sedang ditangguhkan Admin</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Mode Freelancer</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['freelancers'] ?></strong>
            <span class="caption text-muted">Memiliki profil Freelancer</span>
          </div>
        </div>

        <div class="card card-compact mb-4 stack-md">
          <form class="form-grid filter-bar-4" method="GET" action="">
            <div class="form-field">
              <label for="usr-search" class="form-label">Cari Nama / Username / Email</label>
              <input
                id="usr-search"
                name="q"
                type="search"
                class="input"
                placeholder="Cari pengguna..."
                value="<?= e($searchQuery) ?>"
              >
            </div>

            <div class="form-field">
              <label for="usr-role" class="form-label">Peran Akun</label>
              <select id="usr-role" name="role" class="select">
                <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>Semua Peran</option>
                <option value="client_only" <?= $roleFilter === 'client_only' ? 'selected' : '' ?>>Client Saja</option>
                <option value="freelancer" <?= $roleFilter === 'freelancer' ? 'selected' : '' ?>>Client &amp; Freelancer</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
              </select>
            </div>

            <div class="form-field">
              <label for="usr-status" class="form-label">Status Akun</label>
              <select id="usr-status" name="status" class="select">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
              </select>
            </div>

            <div class="cluster-sm">
              <button type="submit" class="btn btn-primary">Terapkan</button>
            </div>
          </form>

          <div class="chip-group" aria-label="Filter cepat status pengguna">
            <a href="<?= e($buildFilterUrl(['status' => 'all', 'page' => 1])) ?>" class="chip<?= $statusFilter === 'all' ? ' is-active' : '' ?>">
              Semua (<?= $summary['total'] ?>)
            </a>
            <a href="<?= e($buildFilterUrl(['status' => 'active', 'page' => 1])) ?>" class="chip<?= $statusFilter === 'active' ? ' is-active' : '' ?>">
              Aktif (<?= $summary['active'] ?>)
            </a>
            <a href="<?= e($buildFilterUrl(['status' => 'suspended', 'page' => 1])) ?>" class="chip<?= $statusFilter === 'suspended' ? ' is-active' : '' ?>">
              Suspended (<?= $summary['suspended'] ?>)
            </a>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Pengguna</th>
                <th>Peran</th>
                <th>Order &amp; Aktivitas</th>
                <th>Status Akun</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($usersPage === []): ?>
                <tr>
                  <td colspan="5" class="body-sm text-muted" style="text-align:center; padding:28px;">
                    Tidak ada data pengguna yang cocok dengan filter saat ini.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($usersPage as $usr): ?>
                  <?php
                    $uId = (int) $usr['id'];
                    $uAccountType = (string) $usr['account_type'];
                    $uStatus = (string) $usr['status'];
                    $isFreelancer = ((int) $usr['is_freelancer']) === 1;
                  ?>
                  <tr>
                    <td data-label="Pengguna">
                      <strong><?= e((string) $usr['full_name']) ?></strong>
                      <div class="caption text-muted">@<?= e((string) $usr['username']) ?> &bull; <?= e((string) $usr['email']) ?></div>
                    </td>
                    <td data-label="Peran">
                      <?php if ($uAccountType === 'admin'): ?>
                        <span class="badge badge-primary">Admin</span>
                      <?php elseif ($isFreelancer): ?>
                        <span class="badge badge-accent">Client &amp; Freelancer</span>
                      <?php else: ?>
                        <span class="badge">Client</span>
                      <?php endif; ?>
                    </td>
                    <td data-label="Aktivitas">
                      <div class="caption">
                        Order Client: <strong><?= (int) $usr['client_orders_count'] ?></strong>
                        <?php if ($isFreelancer): ?>
                          &bull; Order Freelancer: <strong><?= (int) $usr['freelancer_orders_count'] ?></strong>
                        <?php endif; ?>
                      </div>
                      <div class="caption text-muted">
                        Bergabung <?= e(date('d M Y', strtotime((string) $usr['created_at']))) ?>
                        <?php if (!empty($usr['last_activity_at'])): ?>
                          &bull; Aktif <?= e(date('d M Y, H:i', strtotime((string) $usr['last_activity_at']))) ?>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td data-label="Status">
                      <span class="<?= e(get_user_status_badge_class($uStatus)) ?>">
                        <?= e(format_user_status_label($uStatus)) ?>
                      </span>
                    </td>
                    <td data-label="Aksi">
                      <?php if ($uAccountType === 'admin'): ?>
                        <span class="caption text-muted">Akun Admin</span>
                      <?php elseif ($uStatus === 'active'): ?>
                        <button type="button" class="btn btn-danger-outline btn-sm" data-modal-open="suspend-user-modal-<?= $uId ?>">
                          Tangguhkan
                        </button>
                      <?php else: ?>
                        <button type="button" class="btn btn-primary btn-sm" data-modal-open="activate-user-modal-<?= $uId ?>">
                          Aktifkan Kembali
                        </button>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Navigasi halaman pengguna">
            <a href="<?= e($buildFilterUrl(['page' => max(1, $currentPage - 1)])) ?>" class="page-link<?= $currentPage <= 1 ? ' is-disabled' : '' ?>">&laquo; Sebelumnya</a>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a href="<?= e($buildFilterUrl(['page' => $p])) ?>" class="page-link<?= $p === $currentPage ? ' is-active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a href="<?= e($buildFilterUrl(['page' => min($totalPages, $currentPage + 1)])) ?>" class="page-link<?= $currentPage >= $totalPages ? ' is-disabled' : '' ?>">Berikutnya &raquo;</a>
          </nav>
        <?php endif; ?>

        <?php foreach ($usersPage as $usr): ?>
          <?php
            $uId = (int) $usr['id'];
            $uAccountType = (string) $usr['account_type'];
            $uStatus = (string) $usr['status'];
          ?>
          <?php if ($uAccountType === 'user' && $uStatus === 'active'): ?>
            <div id="suspend-user-modal-<?= $uId ?>" class="modal-backdrop is-hidden" aria-hidden="true">
              <div class="modal" role="dialog" aria-modal="true" aria-labelledby="suspend-user-title-<?= $uId ?>">
                <div class="modal-header">
                  <h2 id="suspend-user-title-<?= $uId ?>" class="h4">Tangguhkan Akun — <?= e((string) $usr['full_name']) ?></h2>
                  <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  </button>
                </div>
                <form class="stack-md" method="POST" action="">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="suspend_user">
                  <input type="hidden" name="user_id" value="<?= $uId ?>">

                  <div class="alert alert-warning">
                    <div class="alert-content">
                      <span class="body-sm">Akun yang berstatus <strong>Suspended</strong> tidak dapat login dan tidak dapat menggunakan fitur privat marketplace.</span>
                    </div>
                  </div>

                  <div class="form-field">
                    <label for="suspend-reason-<?= $uId ?>" class="form-label">Alasan Penangguhan <span class="form-required">*</span></label>
                    <textarea
                      id="suspend-reason-<?= $uId ?>"
                      name="suspend_reason"
                      class="textarea"
                      minlength="10"
                      maxlength="500"
                      placeholder="Contoh: Pelanggaran ketentuan transaksi atau laporan penipuan berulang."
                      required
                    ><?= e($oldSuspendReason) ?></textarea>
                  </div>

                  <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Tangguhkan Akun</button>
                  </div>
                </form>
              </div>
            </div>
          <?php elseif ($uAccountType === 'user' && $uStatus === 'suspended'): ?>
            <div id="activate-user-modal-<?= $uId ?>" class="modal-backdrop is-hidden" aria-hidden="true">
              <div class="modal" role="dialog" aria-modal="true" aria-labelledby="activate-user-title-<?= $uId ?>">
                <div class="modal-header">
                  <h2 id="activate-user-title-<?= $uId ?>" class="h4">Aktifkan Kembali Akun — <?= e((string) $usr['full_name']) ?></h2>
                  <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  </button>
                </div>
                <p class="body-sm text-muted">
                  Akun <strong><?= e((string) $usr['full_name']) ?></strong> (@<?= e((string) $usr['username']) ?>) akan diaktifkan kembali sehingga pengguna dapat login dan bertransaksi di FreelanceHub.
                </p>
                <div class="modal-footer">
                  <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                  <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="activate_user">
                    <input type="hidden" name="user_id" value="<?= $uId ?>">
                    <button type="submit" class="btn btn-primary">Ya, Aktifkan Akun</button>
                  </form>
                </div>
              </div>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
<?php require_once BASE_PATH . '/app/includes/admin-layout-end.php'; ?>

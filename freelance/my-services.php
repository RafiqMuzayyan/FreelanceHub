<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('freelancer');
require_once BASE_PATH . '/app/functions/services.php';

$freelancerId = (int) $_SESSION['user']['id'];

// Proses aksi POST (toggle status / hapus layanan) dengan CSRF + PRG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.');
        redirect('freelance/my-services.php');
    }

    $action = trim((string) ($_POST['action'] ?? ''));
    $serviceId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT) ?: 0;

    if ($serviceId < 1) {
        set_flash('error', 'Layanan tidak valid.');
        redirect('freelance/my-services.php');
    }

    if ($action === 'toggle_status') {
        $res = toggle_freelancer_service_status($serviceId, $freelancerId);
        if ($res['ok']) {
            $label = $res['new_status'] === 'active' ? 'diaktifkan' : 'dinonaktifkan';
            set_flash('success', 'Layanan berhasil ' . $label . '.');
        } else {
            set_flash('error', $res['error'] ?? 'Gagal mengubah status layanan.');
        }
    } elseif ($action === 'remove') {
        $res = remove_freelancer_service($serviceId, $freelancerId);
        if ($res['ok']) {
            set_flash('success', 'Layanan berhasil dihapus dari katalog Anda.');
        } else {
            set_flash('error', $res['error'] ?? 'Gagal menghapus layanan.');
        }
    }

    redirect('freelance/my-services.php');
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
if (!in_array($statusFilter, ['all', 'active', 'inactive'], true)) {
    $statusFilter = 'all';
}

$services = get_freelancer_services($freelancerId, $statusFilter, $searchQuery);
$hasFilter = ($searchQuery !== '' || $statusFilter !== 'all');

$flashSuccess = get_flash('success');
$flashError = get_flash('error');

$pageTitle = 'Jasa Saya — ' . APP_NAME;
$activeFreelancerMenu = 'services';
$topbarBreadcrumb = 'Freelancer Workspace › Jasa Saya';
$topbarTitle = 'Jasa Saya';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Jasa Saya</h1>
            <p class="body-sm text-muted">Kelola katalog layanan yang Anda tawarkan kepada Client di FreelanceHub.</p>
          </div>
          <a href="create-edit-service.php" class="btn btn-primary">Tambah Jasa Baru</a>
        </div>

        <?php if (!empty($flashSuccess)): ?>
          <div class="alert alert-success mb-4" role="status">
            <div class="alert-content">
              <span class="body-sm"><?= e($flashSuccess) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($flashError)): ?>
          <div class="alert alert-danger mb-4" role="alert">
            <div class="alert-content">
              <span class="body-sm"><?= e($flashError) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <div class="card card-compact mb-4">
          <form method="GET" action="" class="form-grid filter-bar-3">
            <div class="form-field">
              <label for="ms-search" class="form-label">Cari Jasa</label>
              <input id="ms-search" name="q" type="text" class="input" placeholder="Cari judul layanan..." value="<?= e($searchQuery) ?>">
            </div>
            <div class="form-field">
              <label for="ms-status" class="form-label">Status</label>
              <select id="ms-status" name="status" class="select">
                <option value="all"<?= $statusFilter === 'all' ? ' selected' : '' ?>>Semua Status</option>
                <option value="active"<?= $statusFilter === 'active' ? ' selected' : '' ?>>Aktif</option>
                <option value="inactive"<?= $statusFilter === 'inactive' ? ' selected' : '' ?>>Nonaktif</option>
              </select>
            </div>
            <div class="cluster-sm">
              <button type="submit" class="btn btn-outline">Filter</button>
              <?php if ($hasFilter): ?>
                <a href="my-services.php" class="btn btn-ghost btn-sm">Reset</a>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <?php if (empty($services)): ?>
          <div class="empty-state">
            <span class="empty-state__icon">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            </span>
            <h2 class="h4"><?= $hasFilter ? 'Layanan Tidak Ditemukan' : 'Belum Ada Layanan' ?></h2>
            <p class="body-sm text-muted">
              <?= $hasFilter
                  ? 'Tidak ada layanan milik Anda yang cocok dengan kata kunci atau filter status tersebut.'
                  : 'Buat layanan pertama Anda agar Client dapat menemukan dan memesan jasa Anda.' ?>
            </p>
            <?php if ($hasFilter): ?>
              <a href="my-services.php" class="btn btn-outline btn-sm">Tampilkan Semua Jasa</a>
            <?php else: ?>
              <a href="create-edit-service.php" class="btn btn-primary btn-sm">Tambah Jasa Baru</a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="grid grid-3">
            <?php foreach ($services as $service): ?>
              <?php
              $isActive = $service['status'] === 'active';
              $coverUrl = get_service_cover_url($service['cover_image_path'] ?? null, (int) $service['id']);
              ?>
              <article class="service-card">
                <div class="service-card__cover">
                  <img src="<?= e($coverUrl) ?>" alt="<?= e($service['title']) ?>">
                </div>
                <div class="service-card__body">
                  <div class="between">
                    <span class="badge"><?= e($service['category_name']) ?></span>
                    <span class="badge <?= $isActive ? 'badge-success' : '' ?>">
                      <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                    </span>
                  </div>
                  <h2 class="service-card__title"><?= e($service['title']) ?></h2>
                  <p class="price-text">Mulai Rp<?= e(number_format((float) $service['starting_price'], 0, ',', '.')) ?></p>
                  <p class="caption text-muted">Estimasi pengerjaan: <?= (int) $service['estimated_days'] ?> hari</p>

                  <div class="cluster-sm mt-2" style="flex-wrap:wrap;">
                    <a href="create-edit-service.php?id=<?= (int) $service['id'] ?>" class="btn btn-outline btn-sm">Edit</a>

                    <?php if ($isActive): ?>
                      <a href="../pages/service-detail.php?service_id=<?= (int) $service['id'] ?>" class="btn btn-ghost btn-sm">Lihat sbg Visitor</a>
                    <?php endif; ?>

                    <form method="POST" action="" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="toggle_status">
                      <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
                      <button type="submit" class="btn <?= $isActive ? 'btn-outline' : 'btn-primary' ?> btn-sm">
                        <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                      </button>
                    </form>

                    <button
                      type="button"
                      class="btn btn-danger-outline btn-sm"
                      data-modal-open="del-svc-modal"
                      data-delete-service-id="<?= (int) $service['id'] ?>"
                      data-delete-service-title="<?= e($service['title']) ?>"
                    >Hapus</button>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div id="del-svc-modal" class="modal-backdrop is-hidden" aria-hidden="true">
          <div class="modal" role="dialog" aria-modal="true" aria-labelledby="del-svc-title">
            <div class="modal-header">
              <h2 id="del-svc-title" class="h4">Konfirmasi Hapus Jasa</h2>
              <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
              </button>
            </div>
            <p class="body-sm text-muted">
              Apakah Anda yakin ingin menghapus layanan <strong id="del-svc-name">ini</strong>? Layanan akan disembunyikan dari katalog publik dan riwayat pesanan lama tetap tersimpan aman.
            </p>
            <form method="POST" action="" class="modal-footer">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="service_id" id="del-svc-id" value="">
              <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
              <button type="submit" class="btn btn-danger">Ya, Hapus Jasa</button>
            </form>
          </div>
        </div>

        <script>
          document.addEventListener('DOMContentLoaded', function () {
            var idInput = document.getElementById('del-svc-id');
            var nameEl = document.getElementById('del-svc-name');
            document.querySelectorAll('[data-delete-service-id]').forEach(function (btn) {
              btn.addEventListener('click', function () {
                if (idInput) idInput.value = btn.getAttribute('data-delete-service-id') || '';
                if (nameEl) nameEl.textContent = '"' + (btn.getAttribute('data-delete-service-title') || '') + '"';
              });
            });
          });
        </script>
<?php
require_once BASE_PATH . '/app/includes/freelancer-layout-end.php';

<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('freelancer');
require_once BASE_PATH . '/app/functions/portfolios.php';

$freelancerId = (int) $_SESSION['user']['id'];

// Proses form POST (Create / Edit / Delete) dengan CSRF + PRG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('errors', ['Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.']);
        redirect('freelance/portfolio-management.php');
    }

    $action = trim((string) ($_POST['action'] ?? 'save'));

    if ($action === 'delete') {
        $portfolioId = filter_input(INPUT_POST, 'portfolio_id', FILTER_VALIDATE_INT) ?: 0;
        if ($portfolioId < 1) {
            set_flash('errors', ['Portofolio tidak valid.']);
        } else {
            $res = delete_freelancer_portfolio($portfolioId, $freelancerId);
            if ($res['ok']) {
                set_flash('success', 'Portofolio berhasil dihapus.');
            } else {
                set_flash('errors', [$res['error'] ?? 'Gagal menghapus portofolio.']);
            }
        }
        redirect('freelance/portfolio-management.php');
    }

    $portfolioIdRaw = filter_input(INPUT_POST, 'portfolio_id', FILTER_VALIDATE_INT);
    $portfolioId = ($portfolioIdRaw !== false && $portfolioIdRaw !== null && $portfolioIdRaw > 0) ? (int) $portfolioIdRaw : null;

    $result = save_freelancer_portfolio($freelancerId, $_POST, $_FILES['image'] ?? null, $portfolioId);

    if ($result['ok']) {
        set_flash('success', $result['created'] ? 'Portofolio baru berhasil ditambahkan.' : 'Portofolio berhasil diperbarui.');
    } else {
        set_flash('errors', $result['errors']);
    }

    redirect('freelance/portfolio-management.php');
}

$portfolios = get_freelancer_portfolios($freelancerId);
$flashSuccess = get_flash('success');
$flashErrors = get_flash('errors', []);

$pageTitle = 'Manajemen Portofolio — ' . APP_NAME;
$activeFreelancerMenu = 'portfolio';
$topbarBreadcrumb = 'Freelancer Workspace › Portofolio';
$topbarTitle = 'Manajemen Portofolio';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Manajemen Portofolio</h1>
            <p class="body-sm text-muted">Tampilkan karya terbaik Anda pada profil publik Freelancer tanpa menampilkan data pribadi klien nyata.</p>
          </div>
          <button type="button" class="btn btn-primary" data-modal-open="port-modal" data-portfolio-add>Tambah Portofolio</button>
        </div>

        <?php if (!empty($flashSuccess)): ?>
          <div class="alert alert-success mb-4" role="status">
            <div class="alert-content">
              <span class="body-sm"><?= e($flashSuccess) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($flashErrors)): ?>
          <div class="alert alert-danger mb-4" role="alert">
            <div class="alert-content">
              <ul class="body-sm" style="margin:0;padding-left:18px;">
                <?php foreach ($flashErrors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <?php if (empty($portfolios)): ?>
          <div class="empty-state mb-6">
            <span class="empty-state__icon">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
            </span>
            <h2 class="h4">Belum Ada Portofolio</h2>
            <p class="body-sm text-muted">Tambahkan karya terbaik Anda agar calon Client dapat melihat kualitas hasil pekerjaan Anda.</p>
            <button type="button" class="btn btn-primary btn-sm" data-modal-open="port-modal" data-portfolio-add>Tambah Portofolio Pertama</button>
          </div>
        <?php else: ?>
          <div class="grid grid-3 mb-6">
            <?php foreach ($portfolios as $item): ?>
              <?php
              $imgUrl = get_freelancer_portfolio_image_url($item['image_path'] ?? null, (int) $item['id']);
              $projectUrl = trim((string) ($item['project_url'] ?? ''));
              $hasValidUrl = $projectUrl !== '' && (str_starts_with($projectUrl, 'http://') || str_starts_with($projectUrl, 'https://'));
              ?>
              <article class="portfolio-card">
                <div class="portfolio-card__media">
                  <img src="<?= e($imgUrl) ?>" alt="<?= e($item['title']) ?>">
                </div>
                <div class="portfolio-card__body">
                  <h2 class="h5"><?= e($item['title']) ?></h2>
                  <?php if (!empty($item['description'])): ?>
                    <p class="caption"><?= e(mb_strimwidth((string) $item['description'], 0, 140, '...')) ?></p>
                  <?php endif; ?>
                  <?php if ($hasValidUrl): ?>
                    <p class="caption mt-1">
                      <a href="<?= e($projectUrl) ?>" target="_blank" rel="noopener noreferrer">Lihat Tautan Proyek &rarr;</a>
                    </p>
                  <?php endif; ?>
                  <div class="cluster-sm mt-2">
                    <button
                      type="button"
                      class="btn btn-outline btn-sm"
                      data-modal-open="port-modal"
                      data-portfolio-edit
                      data-id="<?= (int) $item['id'] ?>"
                      data-title="<?= e($item['title']) ?>"
                      data-description="<?= e((string) ($item['description'] ?? '')) ?>"
                      data-project-url="<?= e($projectUrl) ?>"
                    >Edit</button>
                    <button
                      type="button"
                      class="btn btn-danger-outline btn-sm"
                      data-modal-open="del-port-modal"
                      data-portfolio-delete-id="<?= (int) $item['id'] ?>"
                      data-portfolio-delete-title="<?= e($item['title']) ?>"
                    >Hapus</button>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div id="port-modal" class="modal-backdrop is-hidden" aria-hidden="true">
          <div class="modal" role="dialog" aria-modal="true" aria-labelledby="port-modal-title">
            <div class="modal-header">
              <h2 id="port-modal-title" class="h4">Tambah Portofolio</h2>
              <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
              </button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data" class="stack-md" id="portfolio-form">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="portfolio_id" id="pt-id" value="">

              <div class="form-field">
                <label for="pt-title" class="form-label">Judul Proyek <span class="form-required">*</span></label>
                <input id="pt-title" name="title" type="text" class="input" required maxlength="150" placeholder="Contoh: Kopi Senja Rebrand">
              </div>

              <div class="form-field">
                <label for="pt-url" class="form-label">Tautan Proyek (Opsional)</label>
                <input id="pt-url" name="project_url" type="url" class="input" maxlength="255" placeholder="https://contoh-proyek.com">
              </div>

              <div class="form-field">
                <label for="pt-desc" class="form-label">Deskripsi / Konteks (Opsional)</label>
                <textarea id="pt-desc" name="description" class="textarea" maxlength="2000" placeholder="Jelaskan singkat konsep, alat, dan hasil proyek tanpa menampilkan data pribadi klien nyata..."></textarea>
              </div>

              <div class="dropzone" data-dropzone tabindex="0" role="button" style="cursor: pointer;">
                <input id="pt-image" name="image" type="file" class="sr-only" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-dropzone-input>
                <span class="dropzone__icon">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                </span>
                <strong class="body-sm" id="pt-image-label">Gambar Portofolio <span class="form-required">*</span></strong>
                <p class="caption" data-dropzone-status>Seret &amp; lepas gambar ke sini, atau klik untuk memilih file.</p>
                <p class="caption">Maksimal 5 MB &bull; Format JPG/JPEG, PNG, WEBP.</p>
              </div>

              <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary" id="pt-submit-btn">Simpan Portofolio</button>
              </div>
            </form>
          </div>
        </div>

        <div id="del-port-modal" class="modal-backdrop is-hidden" aria-hidden="true">
          <div class="modal" role="dialog" aria-modal="true" aria-labelledby="del-port-title">
            <div class="modal-header">
              <h2 id="del-port-title" class="h4">Konfirmasi Hapus Portofolio</h2>
              <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
              </button>
            </div>
            <p class="body-sm text-muted">
              Apakah Anda yakin ingin menghapus portofolio <strong id="del-port-name">ini</strong>? File gambar dan data portofolio akan dihapus permanen.
            </p>
            <form method="POST" action="" class="modal-footer">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="portfolio_id" id="del-port-id" value="">
              <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
              <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </form>
          </div>
        </div>

        <script src="<?= e(app_url('assets/js/dropzone.js')) ?>"></script>
        <script>
          document.addEventListener('DOMContentLoaded', function () {
            var modalTitle = document.getElementById('port-modal-title');
            var idInput = document.getElementById('pt-id');
            var titleInput = document.getElementById('pt-title');
            var urlInput = document.getElementById('pt-url');
            var descInput = document.getElementById('pt-desc');
            var imgInput = document.getElementById('pt-image');
            var imgLabel = document.getElementById('pt-image-label');
            var statusEl = document.querySelector('#port-modal [data-dropzone-status]');
            var submitBtn = document.getElementById('pt-submit-btn');

            document.querySelectorAll('[data-portfolio-add]').forEach(function (btn) {
              btn.addEventListener('click', function () {
                modalTitle.textContent = 'Tambah Portofolio';
                idInput.value = '';
                titleInput.value = '';
                urlInput.value = '';
                descInput.value = '';
                imgInput.value = '';
                imgInput.required = true;
                imgLabel.innerHTML = 'Gambar Portofolio <span class="form-required">*</span>';
                if (statusEl) statusEl.textContent = 'Seret & lepas gambar ke sini, atau klik untuk memilih file.';
                submitBtn.textContent = 'Simpan Portofolio';
              });
            });

            document.querySelectorAll('[data-portfolio-edit]').forEach(function (btn) {
              btn.addEventListener('click', function () {
                modalTitle.textContent = 'Edit Portofolio';
                idInput.value = btn.getAttribute('data-id') || '';
                titleInput.value = btn.getAttribute('data-title') || '';
                urlInput.value = btn.getAttribute('data-project-url') || '';
                descInput.value = btn.getAttribute('data-description') || '';
                imgInput.value = '';
                imgInput.required = false;
                imgLabel.textContent = 'Ganti Gambar Portofolio (Opsional)';
                if (statusEl) statusEl.textContent = 'Biarkan kosong jika tetap memakai gambar saat ini.';
                submitBtn.textContent = 'Simpan Perubahan';
              });
            });

            var delIdInput = document.getElementById('del-port-id');
            var delNameEl = document.getElementById('del-port-name');
            document.querySelectorAll('[data-portfolio-delete-id]').forEach(function (btn) {
              btn.addEventListener('click', function () {
                if (delIdInput) delIdInput.value = btn.getAttribute('data-portfolio-delete-id') || '';
                if (delNameEl) delNameEl.textContent = '"' + (btn.getAttribute('data-portfolio-delete-title') || '') + '"';
              });
            });
          });
        </script>
<?php
require_once BASE_PATH . '/app/includes/freelancer-layout-end.php';

<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/marketplace.php';

$q = trim((string) ($_GET['q'] ?? ''));
$availableOnly = (($_GET['available_only'] ?? '') === '1');
$sort = trim((string) ($_GET['sort'] ?? 'rating_desc'));

$allowedSorts = ['rating_desc', 'projects_desc', 'experience_desc', 'newest'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'rating_desc';
}

$freelancers = search_public_freelancers([
    'q'              => $q,
    'available_only' => $availableOnly,
    'sort'           => $sort,
], 36);

$hasActiveFilters = ($q !== '' || $availableOnly || $sort !== 'rating_desc');

$pageTitle = 'Cari Freelancer — ' . APP_NAME;
$activeNav = 'freelancers';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section-sm">
      <div class="container">
        <div class="between mb-6" style="flex-wrap:wrap;gap:12px;">
          <div>
            <h1 class="h2">Cari Freelancer</h1>
            <p class="body-sm text-muted">Temukan Freelancer berdasarkan nama, keahlian, headline, atau lokasi.</p>
          </div>
          <span class="badge badge-accent"><?= count($freelancers) ?> Freelancer ditemukan</span>
        </div>

        <form method="GET" action="" class="card mb-6">
          <div class="form-grid">
            <div class="form-field">
              <label for="sf-q" class="form-label">Kata Kunci</label>
              <div class="search-input-wrap">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input id="sf-q" name="q" type="search" class="input" placeholder="Nama, headline, bio, atau lokasi..." value="<?= e($q) ?>">
              </div>
            </div>

            <div class="form-field">
              <label for="sf-sort" class="form-label">Urutkan</label>
              <select id="sf-sort" name="sort" class="select">
                <option value="rating_desc"<?= $sort === 'rating_desc' ? ' selected' : '' ?>>Rating Tertinggi</option>
                <option value="projects_desc"<?= $sort === 'projects_desc' ? ' selected' : '' ?>>Proyek Selesai Terbanyak</option>
                <option value="experience_desc"<?= $sort === 'experience_desc' ? ' selected' : '' ?>>Pengalaman Terlama</option>
                <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Terbaru Bergabung</option>
              </select>
            </div>

            <div class="form-field form-field--full">
              <label class="check-row">
                <input type="checkbox" name="available_only" value="1"<?= $availableOnly ? ' checked' : '' ?>>
                <span>Hanya tampilkan Freelancer yang sedang tersedia menerima pesanan</span>
              </label>
            </div>

            <div class="form-field--full cluster-sm">
              <button type="submit" class="btn btn-primary">Cari Freelancer</button>
              <?php if ($hasActiveFilters): ?>
                <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="btn btn-outline">Reset Filter</a>
              <?php endif; ?>
            </div>
          </div>
        </form>

        <?php if (empty($freelancers)): ?>
          <div class="card empty-state">
            <h2 class="h4">Tidak Ada Freelancer yang Cocok</h2>
            <p class="body-sm text-muted mt-1">
              <?= $hasActiveFilters
                  ? 'Coba ubah kata kunci atau filter ketersediaan Anda.'
                  : 'Belum ada Freelancer aktif yang terdaftar saat ini.' ?>
            </p>
            <?php if ($hasActiveFilters): ?>
              <div class="mt-4">
                <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="btn btn-outline btn-sm">Tampilkan Semua Freelancer</a>
              </div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="grid grid-3">
            <?php foreach ($freelancers as $fl): ?>
              <?php $avatarUrl = get_avatar_url($fl['avatar_path'] ?? null, (int) $fl['id']); ?>
              <article class="freelancer-card">
                <div class="freelancer-card__head">
                  <span class="avatar avatar-lg">
                    <img src="<?= e($avatarUrl) ?>" alt="<?= e($fl['full_name']) ?>">
                  </span>
                  <div style="min-width:0;">
                    <h2 class="h4 truncate"><?= e($fl['full_name']) ?></h2>
                    <p class="caption text-muted truncate"><?= e($fl['headline'] ?: 'Freelancer') ?></p>
                  </div>
                </div>

                <div class="cluster-sm" style="flex-wrap:wrap;">
                  <span class="badge <?= (int) $fl['is_available'] === 1 ? 'badge-success' : 'badge-warning' ?>">
                    <span class="badge-dot"></span><?= (int) $fl['is_available'] === 1 ? 'Tersedia' : 'Sedang Penuh' ?>
                  </span>
                  <?php if (!empty($fl['location'])): ?>
                    <span class="skill-tag"><?= e($fl['location']) ?></span>
                  <?php endif; ?>
                  <?php if ((int) $fl['experience_years'] > 0): ?>
                    <span class="skill-tag"><?= (int) $fl['experience_years'] ?> thn pengalaman</span>
                  <?php endif; ?>
                </div>

                <p class="body-sm text-muted">
                  <?= e(mb_strimwidth((string) ($fl['bio'] ?? ''), 0, 130, '...')) ?>
                </p>

                <div class="between caption text-muted" style="margin-top:auto;padding-top:12px;border-top:1px solid var(--color-secondary);">
                  <span>
                    <?php if ($fl['avg_rating'] !== null): ?>
                      &#9733; <?= e(number_format((float) $fl['avg_rating'], 1)) ?> (<?= (int) $fl['review_count'] ?>)
                    <?php else: ?>
                      Belum ada ulasan
                    <?php endif; ?>
                  </span>
                  <span><?= (int) $fl['completed_orders'] ?> proyek &bull; <?= (int) $fl['active_services_count'] ?> jasa</span>
                </div>

                <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $fl['id'])) ?>" class="btn btn-primary btn-sm btn-block">Lihat Profil Lengkap</a>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';

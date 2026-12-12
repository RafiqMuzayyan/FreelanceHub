<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/marketplace.php';

$q = trim((string) ($_GET['q'] ?? ''));
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: 0;
$minPrice = trim((string) ($_GET['min_price'] ?? ''));
$maxPrice = trim((string) ($_GET['max_price'] ?? ''));
$sort = trim((string) ($_GET['sort'] ?? 'newest'));

$allowedSorts = ['newest', 'price_asc', 'price_desc', 'rating_desc'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}

$categories = get_active_categories();
$services = search_public_services([
    'q'           => $q,
    'category_id' => $categoryId,
    'min_price'   => $minPrice,
    'max_price'   => $maxPrice,
    'sort'        => $sort,
], 36);

$hasActiveFilters = ($q !== '' || $categoryId > 0 || $minPrice !== '' || $maxPrice !== '' || $sort !== 'newest');

$pageTitle = 'Jelajahi Jasa — ' . APP_NAME;
$activeNav = 'services';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section-sm">
      <div class="container">
        <div class="between mb-6" style="flex-wrap:wrap;gap:12px;">
          <div>
            <h1 class="h2">Jelajahi Jasa Freelance</h1>
            <p class="body-sm text-muted">Temukan layanan aktif berdasarkan kata kunci, kategori, rentang harga, dan urutan.</p>
          </div>
          <span class="badge badge-accent"><?= count($services) ?> layanan ditemukan</span>
        </div>

        <form method="GET" action="" class="card mb-6">
          <div class="form-grid">
            <div class="form-field form-field--full">
              <label for="es-q" class="form-label">Kata Kunci</label>
              <div class="search-input-wrap">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input id="es-q" name="q" type="search" class="input" placeholder="Cari judul layanan, deskripsi, atau nama Freelancer..." value="<?= e($q) ?>">
              </div>
            </div>

            <div class="form-field">
              <label for="es-cat" class="form-label">Kategori</label>
              <select id="es-cat" name="category_id" class="select">
                <option value="">Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['id'] ?>"<?= $categoryId === (int) $cat['id'] ? ' selected' : '' ?>>
                    <?= e($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-field">
              <label for="es-sort" class="form-label">Urutkan</label>
              <select id="es-sort" name="sort" class="select">
                <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Terbaru</option>
                <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>Harga Terendah</option>
                <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>Harga Tertinggi</option>
                <option value="rating_desc"<?= $sort === 'rating_desc' ? ' selected' : '' ?>>Rating Tertinggi</option>
              </select>
            </div>

            <div class="form-field">
              <label for="es-min" class="form-label">Harga Minimal (Rp)</label>
              <input id="es-min" name="min_price" type="number" min="0" step="10000" class="input" placeholder="Contoh: 100000" value="<?= e($minPrice) ?>">
            </div>

            <div class="form-field">
              <label for="es-max" class="form-label">Harga Maksimal (Rp)</label>
              <input id="es-max" name="max_price" type="number" min="0" step="10000" class="input" placeholder="Contoh: 1000000" value="<?= e($maxPrice) ?>">
            </div>

            <div class="form-field--full cluster-sm">
              <button type="submit" class="btn btn-primary">Terapkan Filter</button>
              <?php if ($hasActiveFilters): ?>
                <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="btn btn-outline">Reset Filter</a>
              <?php endif; ?>
            </div>
          </div>
        </form>

        <?php if (empty($services)): ?>
          <div class="card empty-state">
            <h2 class="h4">Tidak Ada Layanan yang Cocok</h2>
            <p class="body-sm text-muted mt-1">
              <?= $hasActiveFilters
                  ? 'Coba ubah kata kunci, kategori, atau rentang harga Anda.'
                  : 'Belum ada layanan aktif yang dipublikasikan saat ini.' ?>
            </p>
            <?php if ($hasActiveFilters): ?>
              <div class="mt-4">
                <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="btn btn-outline btn-sm">Tampilkan Semua Layanan</a>
              </div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="grid grid-3">
            <?php foreach ($services as $service): ?>
              <?php
              $coverUrl = get_service_cover_url($service['cover_image_path'] ?? null, (int) $service['id']);
              $avatarUrl = get_avatar_url($service['freelancer_avatar'] ?? null, (int) $service['freelancer_id']);
              ?>
              <article class="service-card">
                <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $service['id'])) ?>" class="service-card__cover">
                  <img src="<?= e($coverUrl) ?>" alt="<?= e($service['title']) ?>">
                </a>
                <div class="service-card__body">
                  <div class="between">
                    <span class="badge badge-accent"><?= e($service['category_name']) ?></span>
                    <span class="caption text-muted">Est. <?= (int) $service['estimated_days'] ?> hari</span>
                  </div>
                  <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $service['id'])) ?>" class="service-card__title">
                    <?= e($service['title']) ?>
                  </a>
                  <p class="body-sm text-muted">
                    <?= e(mb_strimwidth((string) $service['description'], 0, 95, '...')) ?>
                  </p>
                  <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $service['freelancer_id'])) ?>" class="service-card__freelancer">
                    <span class="avatar avatar-sm"><img src="<?= e($avatarUrl) ?>" alt="<?= e($service['freelancer_name']) ?>"></span>
                    <span><?= e($service['freelancer_name']) ?></span>
                    <?php if ($service['avg_rating'] !== null): ?>
                      <span>&bull; &#9733; <?= e(number_format((float) $service['avg_rating'], 1)) ?> (<?= (int) $service['review_count'] ?>)</span>
                    <?php endif; ?>
                  </a>
                  <div class="service-card__footer">
                    <div>
                      <span class="caption text-muted">Mulai dari</span>
                      <div class="price-text"><?= e(format_rupiah($service['starting_price'])) ?></div>
                    </div>
                    <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $service['id'])) ?>" class="btn btn-primary btn-sm">Lihat Detail</a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';

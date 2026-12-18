<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/marketplace.php';

$q = trim((string) ($_GET['q'] ?? ''));
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: 0;
$minPrice = trim((string) ($_GET['min_price'] ?? ''));
$maxPrice = trim((string) ($_GET['max_price'] ?? ''));
$minRating = trim((string) ($_GET['min_rating'] ?? ''));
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
    'min_rating'  => $minRating,
    'sort'        => $sort,
], 36);

$hasActiveFilters = ($q !== '' || $categoryId > 0 || $minPrice !== '' || $maxPrice !== '' || $minRating !== '' || $sort !== 'newest');

$pageTitle = 'Jelajahi Jasa — ' . APP_NAME;
$activeNav = 'services';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section-sm">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= e(app_url('index.php')) ?>">Beranda</a><span>/</span><span>Jelajahi Jasa</span>
        </nav>

        <div class="between mb-6">
          <div>
            <h1 class="h2">Jelajahi Jasa</h1>
            <p class="body-sm text-muted">Temukan layanan freelance terkurasi sesuai kebutuhan dan anggaran proyek Anda.</p>
          </div>
        </div>

        <form method="GET" action="" id="explore-services-form">
          <div class="split-filters">
            <aside class="card stack-md" aria-label="Filter layanan">
              <div class="between">
                <h2 class="h5">Filter Layanan</h2>
                <?php if ($hasActiveFilters): ?>
                  <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="btn btn-ghost btn-sm">Reset Filter</a>
                <?php endif; ?>
              </div>

              <div class="form-field">
                <label for="exp-kw" class="form-label">Kata Kunci</label>
                <input id="exp-kw" name="q" type="text" class="input" value="<?= e($q) ?>" placeholder="Cari layanan...">
              </div>

              <div class="form-field">
                <label for="exp-cat" class="form-label">Kategori</label>
                <select id="exp-cat" name="category_id" class="select">
                  <option value="">Semua Kategori</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"<?= $categoryId === (int) $cat['id'] ? ' selected' : '' ?>>
                      <?= e($cat['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-grid filter-bar-2">
                <div class="form-field">
                  <label for="exp-min" class="form-label">Harga Min</label>
                  <input id="exp-min" name="min_price" type="number" min="0" step="10000" class="input" placeholder="100000" value="<?= e($minPrice) ?>">
                </div>
                <div class="form-field">
                  <label for="exp-max" class="form-label">Harga Maks</label>
                  <input id="exp-max" name="max_price" type="number" min="0" step="10000" class="input" placeholder="1000000" value="<?= e($maxPrice) ?>">
                </div>
              </div>

              <div class="form-field">
                <label for="exp-rating" class="form-label">Rating Freelancer Minimal</label>
                <select id="exp-rating" name="min_rating" class="select">
                  <option value="">Semua Rating</option>
                  <option value="4.5"<?= $minRating === '4.5' ? ' selected' : '' ?>>4.5 ke atas</option>
                  <option value="4.8"<?= $minRating === '4.8' ? ' selected' : '' ?>>4.8 ke atas</option>
                </select>
              </div>

              <button type="submit" class="btn btn-primary btn-block">Terapkan Filter</button>
            </aside>

            <div>
              <div class="card card-compact between mb-4">
                <span class="body-sm">Menampilkan <strong><?= count($services) ?></strong> layanan aktif</span>
                <div class="cluster-sm">
                  <label for="exp-sort" class="caption">Urutkan:</label>
                  <select id="exp-sort" name="sort" class="select" style="width:auto;min-height:38px;" onchange="this.form.submit()">
                    <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Terbaru</option>
                    <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>Harga Terendah</option>
                    <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>Harga Tertinggi</option>
                    <option value="rating_desc"<?= $sort === 'rating_desc' ? ' selected' : '' ?>>Rating Tertinggi</option>
                  </select>
                </div>
              </div>

              <?php if (empty($services)): ?>
                <div class="empty-state">
                  <span class="empty-state__icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                  </span>
                  <h3 class="h4">Layanan Tidak Ditemukan</h3>
                  <p class="body-sm text-muted">
                    <?= $hasActiveFilters
                        ? 'Tidak ada layanan yang cocok dengan kombinasi kata kunci, kategori, dan rentang harga Anda.'
                        : 'Belum ada layanan aktif yang dipublikasikan saat ini.' ?>
                  </p>
                  <?php if ($hasActiveFilters): ?>
                    <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="btn btn-outline btn-sm">Reset Filter</a>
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
                          <span class="badge"><?= e($service['category_name']) ?></span>
                          <span class="caption" style="display:inline-flex; align-items:center; gap:4px;">
                            <?php if ($service['avg_rating'] !== null): ?>
                              <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                              <strong><?= e(number_format((float) $service['avg_rating'], 1)) ?></strong> (<?= (int) $service['review_count'] ?>)
                            <?php else: ?>
                              Baru
                            <?php endif; ?>
                          </span>
                        </div>
                        <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $service['id'])) ?>" class="service-card__title">
                          <?= e($service['title']) ?>
                        </a>
                        <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $service['freelancer_id'])) ?>" class="service-card__freelancer">
                          <?= render_avatar($service['freelancer_avatar'] ?? null, (string) $service['freelancer_name'], 'sm', $avatarUrl) ?>
                          <span><?= e($service['freelancer_name']) ?></span>
                        </a>
                        <div class="service-card__footer">
                          <span class="caption">Mulai dari</span>
                          <span class="price-text"><?= e(format_rupiah($service['starting_price'])) ?></span>
                        </div>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </form>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';

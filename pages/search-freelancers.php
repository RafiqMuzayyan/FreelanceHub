<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/marketplace.php';

$q = trim((string) ($_GET['q'] ?? ''));
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: 0;
$minRating = trim((string) ($_GET['min_rating'] ?? ''));
$minProjects = filter_input(INPUT_GET, 'min_projects', FILTER_VALIDATE_INT) ?: 0;
$sort = trim((string) ($_GET['sort'] ?? 'rating_desc'));

$allowedSorts = ['rating_desc', 'projects_desc', 'name_asc'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'rating_desc';
}

$categories = get_active_categories();
$freelancers = search_public_freelancers([
    'q'            => $q,
    'category_id'  => $categoryId,
    'min_rating'   => $minRating,
    'min_projects' => $minProjects,
    'sort'         => $sort,
], 36);

$hasActiveFilters = ($q !== '' || $categoryId > 0 || $minRating !== '' || $minProjects > 0 || $sort !== 'rating_desc');

$pageTitle = 'Cari Freelancer — ' . APP_NAME;
$activeNav = 'freelancers';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section-sm">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= e(app_url('index.php')) ?>">Beranda</a><span>/</span><span>Cari Freelancer</span>
        </nav>

        <div class="between mb-6">
          <div>
            <h1 class="h2">Cari Freelancer</h1>
            <p class="body-sm text-muted">Temukan talenta berdasarkan bidang keahlian, rating, dan rekam jejak proyek selesai.</p>
          </div>
        </div>

        <form method="GET" action="" id="search-freelancers-form">
          <div class="split-filters">
            <aside class="card stack-md" aria-label="Filter talenta">
              <div class="between">
                <h2 class="h5">Filter Talenta</h2>
                <?php if ($hasActiveFilters): ?>
                  <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="btn btn-ghost btn-sm">Reset</a>
                <?php endif; ?>
              </div>

              <div class="form-field">
                <label for="fr-kw" class="form-label">Nama / Keahlian</label>
                <input id="fr-kw" name="q" type="text" class="input" placeholder="Contoh: Logo, UI Design, SEO" value="<?= e($q) ?>">
              </div>

              <div class="form-field">
                <label for="fr-skill" class="form-label">Bidang Keahlian</label>
                <select id="fr-skill" name="category_id" class="select">
                  <option value="">Semua Bidang</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"<?= $categoryId === (int) $cat['id'] ? ' selected' : '' ?>>
                      <?= e($cat['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-field">
                <label for="fr-rat" class="form-label">Rating Minimal</label>
                <select id="fr-rat" name="min_rating" class="select">
                  <option value="">Semua</option>
                  <option value="4.8"<?= $minRating === '4.8' ? ' selected' : '' ?>>4.8+</option>
                  <option value="4.5"<?= $minRating === '4.5' ? ' selected' : '' ?>>4.5+</option>
                </select>
              </div>

              <div class="form-field">
                <label for="fr-proj" class="form-label">Minimal Proyek Selesai</label>
                <select id="fr-proj" name="min_projects" class="select">
                  <option value="">Semua</option>
                  <option value="5"<?= $minProjects === 5 ? ' selected' : '' ?>>5+ proyek</option>
                  <option value="20"<?= $minProjects === 20 ? ' selected' : '' ?>>20+ proyek</option>
                  <option value="50"<?= $minProjects === 50 ? ' selected' : '' ?>>50+ proyek</option>
                </select>
              </div>

              <button type="submit" class="btn btn-primary btn-block">Cari Talenta</button>
            </aside>

            <div>
              <div class="card card-compact between mb-4">
                <span class="body-sm">Menampilkan <strong><?= count($freelancers) ?></strong> profil freelancer</span>
                <div class="cluster-sm">
                  <label for="fr-sort" class="caption">Urutkan:</label>
                  <select id="fr-sort" name="sort" class="select" style="width:auto;min-height:38px;" onchange="this.form.submit()">
                    <option value="rating_desc"<?= $sort === 'rating_desc' ? ' selected' : '' ?>>Rating Tertinggi</option>
                    <option value="projects_desc"<?= $sort === 'projects_desc' ? ' selected' : '' ?>>Proyek Terbanyak</option>
                    <option value="name_asc"<?= $sort === 'name_asc' ? ' selected' : '' ?>>Nama A&ndash;Z</option>
                  </select>
                </div>
              </div>

              <?php if (empty($freelancers)): ?>
                <div class="empty-state">
                  <span class="empty-state__icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                  </span>
                  <h3 class="h4">Tidak Ada Freelancer yang Cocok</h3>
                  <p class="body-sm text-muted">
                    <?= $hasActiveFilters
                        ? 'Ubah filter keahlian, rating, atau jumlah proyek minimal untuk melihat daftar Freelancer.'
                        : 'Belum ada Freelancer aktif yang terdaftar saat ini.' ?>
                  </p>
                  <?php if ($hasActiveFilters): ?>
                    <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="btn btn-outline btn-sm">Reset Filter</a>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <div class="grid grid-2">
                  <?php foreach ($freelancers as $fl): ?>
                    <?php $avatarUrl = get_avatar_url($fl['avatar_path'] ?? null, (int) $fl['id']); ?>
                    <article class="freelancer-card">
                      <div class="freelancer-card__head">
                        <span class="avatar avatar-lg">
                          <img src="<?= e($avatarUrl) ?>" alt="<?= e($fl['full_name']) ?>">
                        </span>
                        <div style="min-width:0;">
                          <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $fl['id'])) ?>" class="h5"><?= e($fl['full_name']) ?></a>
                          <p class="caption"><?= e($fl['headline'] ?: 'Freelancer') ?></p>
                          <?php if (!empty($fl['location'])): ?>
                            <p class="caption"><?= e($fl['location']) ?></p>
                          <?php endif; ?>
                        </div>
                      </div>

                      <div class="between body-sm">
                        <span style="display:inline-flex; align-items:center; gap:4px;">
                          <?php if ($fl['avg_rating'] !== null): ?>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            <strong><?= e(number_format((float) $fl['avg_rating'], 1)) ?></strong>
                            <span class="text-muted">(<?= (int) $fl['review_count'] ?> ulasan)</span>
                          <?php else: ?>
                            <span class="text-muted">Belum ada ulasan</span>
                          <?php endif; ?>
                        </span>
                        <span class="text-muted"><strong><?= (int) $fl['completed_orders'] ?></strong> proyek selesai</span>
                      </div>

                      <div class="skill-tags">
                        <span class="skill-tag"><?= (int) $fl['is_available'] === 1 ? 'Tersedia' : 'Sedang Penuh' ?></span>
                        <?php if ((int) $fl['experience_years'] > 0): ?>
                          <span class="skill-tag"><?= (int) $fl['experience_years'] ?> thn pengalaman</span>
                        <?php endif; ?>
                        <span class="skill-tag"><?= (int) $fl['active_services_count'] ?> jasa aktif</span>
                      </div>

                      <div class="cluster mt-2">
                        <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $fl['id'])) ?>" class="btn btn-outline btn-sm" style="flex:1;">Lihat Profil</a>
                        <a href="<?= e(app_url('pages/explore-services.php?q=' . urlencode((string) $fl['full_name']))) ?>" class="btn btn-primary btn-sm" style="flex:1;">Lihat Jasa</a>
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

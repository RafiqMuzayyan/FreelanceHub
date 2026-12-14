<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/marketplace.php';

$freelancerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$freelancerId) {
    $freelancerId = filter_input(INPUT_GET, 'freelancer_id', FILTER_VALIDATE_INT);
}

$freelancer = ($freelancerId && $freelancerId > 0)
    ? get_public_freelancer_detail((int) $freelancerId)
    : null;

if ($freelancer === null) {
    http_response_code(404);
    $pageTitle = 'Freelancer Tidak Ditemukan — ' . APP_NAME;
    $activeNav = 'freelancers';
    require BASE_PATH . '/app/includes/header.php';
    require BASE_PATH . '/app/includes/navbar.php';
    ?>
    <main id="main-content">
      <section class="section">
        <div class="container">
          <div class="empty-state">
            <h1 class="h3">Profil Freelancer Tidak Ditemukan</h1>
            <p class="body-sm text-muted">Profil yang Anda cari tidak tersedia atau akun tidak aktif.</p>
            <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="btn btn-primary btn-sm">Kembali ke Cari Freelancer</a>
          </div>
        </div>
      </section>
    </main>
    <?php
    require BASE_PATH . '/app/includes/footer.php';
    exit;
}

$services = get_public_freelancer_services((int) $freelancer['id']);
$portfolios = get_public_freelancer_portfolios((int) $freelancer['id']);
$reviews = get_public_freelancer_reviews((int) $freelancer['id'], 20);
$avatarUrl = get_avatar_url($freelancer['avatar_path'] ?? null, (int) $freelancer['id']);

$pageTitle = 'Profil Freelancer — ' . $freelancer['full_name'] . ' — ' . APP_NAME;
$activeNav = 'freelancers';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section-sm">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= e(app_url('index.php')) ?>">Beranda</a><span>/</span>
          <a href="<?= e(app_url('pages/search-freelancers.php')) ?>">Cari Freelancer</a><span>/</span>
          <span><?= e($freelancer['full_name']) ?></span>
        </nav>

        <div class="card mb-6">
          <div class="between" style="align-items:flex-start;">
            <div class="cluster" style="align-items:flex-start;">
              <span class="avatar avatar-xl">
                <img src="<?= e($avatarUrl) ?>" alt="<?= e($freelancer['full_name']) ?>">
              </span>
              <div class="stack-xs">
                <div class="cluster-sm">
                  <h1 class="h2"><?= e($freelancer['full_name']) ?></h1>
                  <span class="badge <?= (int) $freelancer['is_available'] === 1 ? 'badge-success' : 'badge-warning' ?>">
                    <?= (int) $freelancer['is_available'] === 1 ? 'Freelancer Aktif' : 'Sedang Penuh' ?>
                  </span>
                </div>
                <p class="body-sm">
                  <strong><?= e($freelancer['headline'] ?: 'Freelancer') ?></strong>
                  <?php if (!empty($freelancer['location'])): ?>
                    &bull; <?= e($freelancer['location']) ?>
                  <?php endif; ?>
                </p>
                <div class="cluster body-sm text-muted">
                  <span style="display:inline-flex; align-items:center; gap:4px;">
                    <?php if ($freelancer['avg_rating'] !== null): ?>
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                      <strong class="text-primary"><?= e(number_format((float) $freelancer['avg_rating'], 1)) ?></strong> (<?= (int) $freelancer['review_count'] ?> ulasan)
                    <?php else: ?>
                      Belum ada ulasan
                    <?php endif; ?>
                  </span>
                  <span>&bull;</span>
                  <span><strong><?= (int) $freelancer['completed_orders'] ?></strong> proyek selesai</span>
                  <?php if ((int) $freelancer['experience_years'] > 0): ?>
                    <span>&bull;</span>
                    <span>Pengalaman: <strong><?= (int) $freelancer['experience_years'] ?> tahun</strong></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <div class="cluster">
              <?php if (!empty($services)): ?>
                <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $services[0]['id'])) ?>" class="btn btn-primary">Pesan Lewat Alur Order</a>
              <?php endif; ?>
              <?php if (!is_logged_in()): ?>
                <a href="<?= e(app_url('auth/login.php')) ?>" class="btn btn-outline">Masuk</a>
              <?php endif; ?>
            </div>
          </div>

          <hr class="divider">

          <div class="grid grid-2">
            <div>
              <h2 class="h5 mb-2">Tentang Freelancer</h2>
              <p class="body-sm text-muted">
                <?= !empty($freelancer['bio'])
                    ? nl2br(e($freelancer['bio']))
                    : 'Freelancer belum menambahkan bio profesional.' ?>
              </p>
            </div>
            <div>
              <h2 class="h5 mb-2">Informasi Singkat</h2>
              <div class="skill-tags">
                <span class="skill-tag">@<?= e($freelancer['username']) ?></span>
                <span class="skill-tag"><?= (int) $freelancer['is_available'] === 1 ? 'Tersedia' : 'Sedang Penuh' ?></span>
                <?php if (!empty($freelancer['location'])): ?>
                  <span class="skill-tag"><?= e($freelancer['location']) ?></span>
                <?php endif; ?>
                <span class="skill-tag">Bergabung <?= e(date('M Y', strtotime($freelancer['member_since']))) ?></span>
              </div>
              <p class="caption mt-3">Catatan platform: Chat langsung tanpa pesanan tidak tersedia; silakan pilih jasa dan kirim Order Request.</p>
            </div>
          </div>
        </div>

        <h2 class="h3 mb-4">Jasa Aktif (<?= count($services) ?>)</h2>
        <?php if (empty($services)): ?>
          <div class="empty-state mb-8">
            <p class="body-sm text-muted">Freelancer ini belum memiliki jasa aktif saat ini.</p>
          </div>
        <?php else: ?>
          <div class="grid grid-3 mb-8">
            <?php foreach ($services as $service): ?>
              <?php $coverUrl = get_service_cover_url($service['cover_image_path'] ?? null, (int) $service['id']); ?>
              <article class="service-card">
                <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $service['id'])) ?>" class="service-card__cover">
                  <img src="<?= e($coverUrl) ?>" alt="<?= e($service['title']) ?>">
                </a>
                <div class="service-card__body">
                  <div class="between">
                    <span class="badge"><?= e($service['category_name']) ?></span>
                    <span class="caption" style="display:inline-flex; align-items:center; gap:4px;">
                      <?php if ($freelancer['avg_rating'] !== null): ?>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        <strong><?= e(number_format((float) $freelancer['avg_rating'], 1)) ?></strong> (<?= (int) $freelancer['review_count'] ?>)
                      <?php else: ?>
                        Est. <?= (int) $service['estimated_days'] ?> hari
                      <?php endif; ?>
                    </span>
                  </div>
                  <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $service['id'])) ?>" class="service-card__title">
                    <?= e($service['title']) ?>
                  </a>
                  <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $freelancer['id'])) ?>" class="service-card__freelancer">
                    <span class="avatar avatar-sm"><img src="<?= e($avatarUrl) ?>" alt="<?= e($freelancer['full_name']) ?>"></span>
                    <span><?= e($freelancer['full_name']) ?></span>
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

        <h2 class="h3 mb-4">Galeri Portofolio</h2>
        <?php if (empty($portfolios)): ?>
          <div class="empty-state mb-8">
            <p class="body-sm text-muted">Freelancer ini belum menambahkan portofolio.</p>
          </div>
        <?php else: ?>
          <div class="grid grid-3 mb-8">
            <?php foreach ($portfolios as $item): ?>
              <?php
              $portfolioImg = get_portfolio_image_url($item['image_path'] ?? null, (int) $item['id']);
              $projectUrl = trim((string) ($item['project_url'] ?? ''));
              $isValidUrl = $projectUrl !== '' && (str_starts_with($projectUrl, 'http://') || str_starts_with($projectUrl, 'https://'));
              ?>
              <div class="portfolio-card">
                <div class="portfolio-card__media">
                  <img src="<?= e($portfolioImg) ?>" alt="<?= e($item['title']) ?>">
                </div>
                <div class="portfolio-card__body">
                  <strong class="body-sm"><?= e($item['title']) ?></strong>
                  <?php if (!empty($item['description'])): ?>
                    <p class="caption"><?= e(mb_strimwidth((string) $item['description'], 0, 120, '...')) ?></p>
                  <?php endif; ?>
                  <?php if ($isValidUrl): ?>
                    <a href="<?= e($projectUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm mt-2">Lihat Proyek</a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($reviews)): ?>
          <h2 class="h3 mb-4">Ulasan Client (<?= count($reviews) ?>)</h2>
          <div class="stack-md">
            <?php foreach ($reviews as $review): ?>
              <?php $clientAvatar = get_avatar_url($review['client_avatar'] ?? null, (int) $review['client_id']); ?>
              <article class="card stack-sm">
                <div class="between">
                  <div class="cluster-sm">
                    <span class="avatar avatar-sm"><img src="<?= e($clientAvatar) ?>" alt="<?= e($review['client_name']) ?>"></span>
                    <div>
                      <strong class="body-sm"><?= e($review['client_name']) ?></strong>
                      <p class="caption text-muted">
                        <?= e($review['service_title']) ?> &bull; <?= e(date('d M Y', strtotime($review['created_at']))) ?>
                      </p>
                    </div>
                  </div>
                  <span class="badge badge-success">&#9733; <?= (int) $review['rating'] ?> / 5</span>
                </div>
                <?php if (!empty($review['comment'])): ?>
                  <p class="body-sm"><?= nl2br(e($review['comment'])) ?></p>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';

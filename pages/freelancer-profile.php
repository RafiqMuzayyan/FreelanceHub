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
          <div class="card empty-state">
            <h1 class="h3">Profil Freelancer Tidak Ditemukan</h1>
            <p class="body-sm text-muted mt-1">Profil yang Anda cari tidak tersedia atau akun tidak aktif.</p>
            <div class="mt-4">
              <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="btn btn-primary btn-sm">Kembali ke Cari Freelancer</a>
            </div>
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

$pageTitle = $freelancer['full_name'] . ' — Profil Freelancer — ' . APP_NAME;
$activeNav = 'freelancers';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section-sm">
      <div class="container stack-lg">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= e(app_url('index.php')) ?>">Beranda</a><span>/</span>
          <a href="<?= e(app_url('pages/search-freelancers.php')) ?>">Cari Freelancer</a><span>/</span>
          <span><?= e($freelancer['full_name']) ?></span>
        </nav>

        <div class="card">
          <div class="between" style="flex-wrap:wrap;gap:20px;align-items:flex-start;">
            <div class="cluster" style="align-items:flex-start;">
              <span class="avatar avatar-xl">
                <img src="<?= e($avatarUrl) ?>" alt="<?= e($freelancer['full_name']) ?>">
              </span>
              <div class="stack-sm">
                <div class="cluster-sm" style="flex-wrap:wrap;">
                  <h1 class="h2"><?= e($freelancer['full_name']) ?></h1>
                  <span class="badge <?= (int) $freelancer['is_available'] === 1 ? 'badge-success' : 'badge-warning' ?>">
                    <span class="badge-dot"></span><?= (int) $freelancer['is_available'] === 1 ? 'Tersedia Menerima Pesanan' : 'Sedang Penuh' ?>
                  </span>
                </div>
                <p class="body-sm"><strong><?= e($freelancer['headline'] ?: 'Freelancer') ?></strong> &bull; <span class="text-muted">@<?= e($freelancer['username']) ?></span></p>
                <div class="cluster-sm" style="flex-wrap:wrap;">
                  <?php if (!empty($freelancer['location'])): ?>
                    <span class="skill-tag"><?= e($freelancer['location']) ?></span>
                  <?php endif; ?>
                  <?php if ((int) $freelancer['experience_years'] > 0): ?>
                    <span class="skill-tag"><?= (int) $freelancer['experience_years'] ?> tahun pengalaman</span>
                  <?php endif; ?>
                  <span class="skill-tag">Bergabung <?= e(date('M Y', strtotime($freelancer['member_since']))) ?></span>
                </div>
              </div>
            </div>

            <div class="cluster-sm" style="flex-wrap:wrap;">
              <div class="card" style="padding:12px 16px;text-align:center;min-width:110px;">
                <div class="h3">
                  <?= $freelancer['avg_rating'] !== null ? '&#9733; ' . e(number_format((float) $freelancer['avg_rating'], 1)) : '—' ?>
                </div>
                <span class="caption text-muted"><?= (int) $freelancer['review_count'] ?> ulasan</span>
              </div>
              <div class="card" style="padding:12px 16px;text-align:center;min-width:110px;">
                <div class="h3"><?= (int) $freelancer['completed_orders'] ?></div>
                <span class="caption text-muted">Proyek selesai</span>
              </div>
            </div>
          </div>

          <?php if (!empty($freelancer['bio'])): ?>
            <hr class="divider" style="margin:20px 0;">
            <div>
              <h2 class="h4 mb-2">Tentang Freelancer</h2>
              <p class="body-sm text-muted"><?= nl2br(e($freelancer['bio'])) ?></p>
            </div>
          <?php endif; ?>
        </div>

        <section>
          <div class="between mb-4">
            <div>
              <h2 class="h3">Layanan yang Ditawarkan</h2>
              <p class="body-sm text-muted">Daftar layanan aktif milik <?= e($freelancer['full_name']) ?>.</p>
            </div>
            <span class="badge badge-accent"><?= count($services) ?> layanan</span>
          </div>

          <?php if (empty($services)): ?>
            <div class="card empty-state">
              <p class="body-sm text-muted">Freelancer ini belum memiliki layanan aktif saat ini.</p>
            </div>
          <?php else: ?>
            <div class="grid grid-3">
              <?php foreach ($services as $service): ?>
                <?php $coverUrl = get_service_cover_url($service['cover_image_path'] ?? null, (int) $service['id']); ?>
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
        </section>

        <section>
          <div class="between mb-4">
            <div>
              <h2 class="h3">Portofolio</h2>
              <p class="body-sm text-muted">Contoh hasil karya yang dibagikan oleh <?= e($freelancer['full_name']) ?>.</p>
            </div>
            <span class="badge badge-accent"><?= count($portfolios) ?> karya</span>
          </div>

          <?php if (empty($portfolios)): ?>
            <div class="card empty-state">
              <p class="body-sm text-muted">Freelancer ini belum menambahkan portofolio.</p>
            </div>
          <?php else: ?>
            <div class="grid grid-3">
              <?php foreach ($portfolios as $item): ?>
                <?php
                $portfolioImg = get_portfolio_image_url($item['image_path'] ?? null, (int) $item['id']);
                $projectUrl = trim((string) ($item['project_url'] ?? ''));
                $isValidUrl = $projectUrl !== '' && (str_starts_with($projectUrl, 'http://') || str_starts_with($projectUrl, 'https://'));
                ?>
                <article class="portfolio-card">
                  <div class="portfolio-card__media">
                    <img src="<?= e($portfolioImg) ?>" alt="<?= e($item['title']) ?>">
                  </div>
                  <div class="portfolio-card__body">
                    <h3 class="h4"><?= e($item['title']) ?></h3>
                    <?php if (!empty($item['description'])): ?>
                      <p class="body-sm text-muted"><?= e(mb_strimwidth((string) $item['description'], 0, 120, '...')) ?></p>
                    <?php endif; ?>
                    <?php if ($isValidUrl): ?>
                      <div class="mt-2">
                        <a href="<?= e($projectUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Lihat Proyek</a>
                      </div>
                    <?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <section>
          <div class="between mb-4">
            <div>
              <h2 class="h3">Ulasan Client</h2>
              <p class="body-sm text-muted">Rating dan ulasan nyata dari Client setelah menyelesaikan pesanan.</p>
            </div>
            <span class="badge badge-accent"><?= count($reviews) ?> ulasan</span>
          </div>

          <?php if (empty($reviews)): ?>
            <div class="card empty-state">
              <p class="body-sm text-muted">Belum ada ulasan untuk Freelancer ini.</p>
            </div>
          <?php else: ?>
            <div class="stack-md">
              <?php foreach ($reviews as $review): ?>
                <?php $clientAvatar = get_avatar_url($review['client_avatar'] ?? null, (int) $review['client_id']); ?>
                <article class="card stack-sm">
                  <div class="between" style="flex-wrap:wrap;gap:8px;">
                    <div class="cluster-sm">
                      <span class="avatar avatar-sm"><img src="<?= e($clientAvatar) ?>" alt="<?= e($review['client_name']) ?>"></span>
                      <div>
                        <strong class="body-sm"><?= e($review['client_name']) ?></strong>
                        <p class="caption text-muted">
                          <?= e($review['service_title_snapshot']) ?> &bull; <?= e(date('d M Y', strtotime($review['created_at']))) ?>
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
        </section>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';

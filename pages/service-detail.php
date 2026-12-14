<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/services.php';
require_once BASE_PATH . '/app/functions/marketplace.php';

// Ambil dan validasi ID layanan dari URL (?service_id=...)
$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);

if ($serviceId === false || $serviceId === null || $serviceId < 1) {
    http_response_code(404);
    exit;
}

// Ambil data layanan aktif dari database
$service = find_active_service_by_id($serviceId);

if ($service === null) {
    http_response_code(404);
    exit;
}

$freelancerId = (int) $service['freelancer_id'];
$conn = db();

// Ambil statistik rating & jumlah ulasan nyata milik Freelancer
$avgRating = 0.0;
$reviewCount = 0;
$stmtReview = $conn->prepare(
    'SELECT COUNT(*) AS review_count, COALESCE(AVG(rating), 0) AS avg_rating
     FROM reviews
     WHERE freelancer_id = ?'
);
if ($stmtReview) {
    $stmtReview->bind_param('i', $freelancerId);
    $stmtReview->execute();
    $reviewRow = $stmtReview->get_result()->fetch_assoc();
    if ($reviewRow) {
        $reviewCount = (int) ($reviewRow['review_count'] ?? 0);
        $avgRating = (float) ($reviewRow['avg_rating'] ?? 0);
    }
    $stmtReview->close();
}

// Ambil jumlah proyek selesai nyata milik Freelancer
$completedCount = 0;
$stmtCompleted = $conn->prepare(
    "SELECT COUNT(*) AS completed_count
     FROM orders
     WHERE freelancer_id = ? AND status = 'completed'"
);
if ($stmtCompleted) {
    $stmtCompleted->bind_param('i', $freelancerId);
    $stmtCompleted->execute();
    $completedRow = $stmtCompleted->get_result()->fetch_assoc();
    if ($completedRow) {
        $completedCount = (int) ($completedRow['completed_count'] ?? 0);
    }
    $stmtCompleted->close();
}

// Ambil portofolio nyata milik Freelancer (maks. 4 item terbaru)
$portfolios = [];
$stmtPortfolio = $conn->prepare(
    'SELECT *
     FROM portfolios
     WHERE freelancer_id = ?
     ORDER BY id DESC
     LIMIT 4'
);
if ($stmtPortfolio) {
    $stmtPortfolio->bind_param('i', $freelancerId);
    $stmtPortfolio->execute();
    $resultPortfolio = $stmtPortfolio->get_result();
    while ($row = $resultPortfolio->fetch_assoc()) {
        $portfolios[] = $row;
    }
    $stmtPortfolio->close();
}

// Helper gambar portofolio (mengikuti pola marketplace.php)
$resolvePortfolioImg = static function (array $item): string {
    $rawPath = trim((string) ($item['image_path'] ?? $item['thumbnail_path'] ?? $item['file_path'] ?? ''));
    $portfolioId = (int) ($item['id'] ?? 0);

    if (function_exists('get_portfolio_image_url')) {
        return get_portfolio_image_url($rawPath !== '' ? $rawPath : null, $portfolioId);
    }

    if ($rawPath === '') {
        return app_url('assets/images/portfolio/portfolio-1.svg');
    }

    if (str_starts_with($rawPath, 'http://') || str_starts_with($rawPath, 'https://')) {
        return $rawPath;
    }

    return app_url(ltrim($rawPath, '/'));
};

// Ambil URL cover layanan & avatar freelancer via helper marketplace.php
$coverSrc = get_service_cover_url($service['cover_image_path'] ?? null, (int) $service['id']);
$avatarSrc = get_avatar_url($service['avatar_path'] ?? $service['freelancer_avatar'] ?? null, $freelancerId);

// Susun slide carousel dari cover layanan + gambar portofolio (jika ada)
$carouselSlides = [
    [
        'src' => $coverSrc,
        'alt' => (string) $service['title'],
    ],
];

foreach ($portfolios as $portfolioItem) {
    $rawImg = trim((string) ($portfolioItem['image_path'] ?? $portfolioItem['thumbnail_path'] ?? $portfolioItem['file_path'] ?? ''));
    if ($rawImg !== '') {
        $carouselSlides[] = [
            'src' => $resolvePortfolioImg($portfolioItem),
            'alt' => (string) ($portfolioItem['title'] ?? 'Portofolio Freelancer'),
        ];
    }
}

// Cek status login user saat ini untuk tombol CTA
$currentUser = $_SESSION['user'] ?? null;
$isLoggedIn = is_array($currentUser) && !empty($currentUser['id']);
$currentUserId = $isLoggedIn ? (int) $currentUser['id'] : 0;
$currentAccountType = $isLoggedIn ? (string) ($currentUser['account_type'] ?? '') : '';
$isOwner = $isLoggedIn && $currentUserId === $freelancerId;
$isAdmin = $isLoggedIn && $currentAccountType === 'admin';

$freelancerProfileUrl = app_url('pages/freelancer-profile.php?id=' . $freelancerId);

$pageTitle = $service['title'] . ' — ' . APP_NAME;
$activeNav = 'services';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/navbar.php';
?>

  <main id="main-content">
    <section class="section-sm">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= e(app_url('index.php')) ?>">Beranda</a><span>/</span>
          <a href="<?= e(app_url('pages/explore-services.php')) ?>">Jelajahi Jasa</a><span>/</span>
          <span><?= e($service['title']) ?></span>
        </nav>

        <div class="split-main">
          <div class="stack-lg">
            <div class="carousel" data-carousel>
              <div class="carousel-track">
                <?php foreach ($carouselSlides as $index => $slide): ?>
                  <div class="carousel-slide<?= $index === 0 ? ' is-active' : '' ?>" data-carousel-slide>
                    <img src="<?= e($slide['src']) ?>" alt="<?= e($slide['alt']) ?>">
                  </div>
                <?php endforeach; ?>
              </div>
              <?php if (count($carouselSlides) > 1): ?>
                <div class="carousel-controls">
                  <button type="button" class="btn btn-outline btn-sm" data-carousel-dir="prev">Sebelumnya</button>
                  <span class="caption" data-carousel-counter>1 / <?= count($carouselSlides) ?></span>
                  <button type="button" class="btn btn-outline btn-sm" data-carousel-dir="next">Berikutnya</button>
                </div>
              <?php endif; ?>
            </div>

            <div class="card stack-md">
              <div class="between">
                <span class="badge badge-primary"><?= e($service['category_name']) ?></span>
              </div>
              <h1 class="h2"><?= e($service['title']) ?></h1>
              <div class="cluster body-sm text-muted">
                <span><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span>
                <?php if ($reviewCount > 0): ?>
                  <span><strong class="text-primary"><?= number_format($avgRating, 1) ?></strong> (<?= $reviewCount ?> ulasan)</span>
                <?php else: ?>
                  <span>Belum ada ulasan</span>
                <?php endif; ?>
                <span>&bull;</span>
                <span><strong><?= $completedCount ?></strong> proyek selesai</span>
                <span>&bull;</span>
                <span>Estimasi awal: <strong><?= (int) $service['estimated_days'] ?> hari kerja</strong></span>
              </div>
              <hr class="divider" style="margin:4px 0;">
              <div>
                <h2 class="h4 mb-2">Deskripsi Layanan</h2>
                <p class="body-sm text-muted"><?= nl2br(e($service['description'])) ?></p>
              </div>
              <div>
                <h2 class="h4 mb-2">Ketentuan Pengerjaan di FreelanceHub</h2>
                <ul class="stack-xs body-sm">
                  <li style="display:flex; align-items:flex-start; gap:8px;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;"><polyline points="20 6 9 17 4 12"/></svg> <span>Ruang lingkup, harga final, dan tenggat disepakati bersama melalui Agreement Form sebelum pembayaran</span></li>
                  <li style="display:flex; align-items:flex-start; gap:8px;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;"><polyline points="20 6 9 17 4 12"/></svg> <span>Pembayaran bertahap (DP maksimal 50% dan pelunasan setelah preview) diverifikasi oleh Admin</span></li>
                  <li style="display:flex; align-items:flex-start; gap:8px;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;"><polyline points="20 6 9 17 4 12"/></svg> <span>Pemantauan progres berkala dan Work Preview sebelum pelunasan</span></li>
                  <li style="display:flex; align-items:flex-start; gap:8px;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;"><polyline points="20 6 9 17 4 12"/></svg> <span>Maksimal 2 kali revisi minor sesuai ruang lingkup Agreement</span></li>
                </ul>
              </div>
            </div>

            <div class="card stack-md">
              <div class="between">
                <h2 class="h4">Portofolio Terkait</h2>
                <a href="<?= e($freelancerProfileUrl) ?>" class="btn btn-ghost btn-sm">Lihat Semua Portofolio</a>
              </div>
              <?php if ($portfolios === []): ?>
                <p class="body-sm text-muted">Freelancer belum menambahkan item portofolio.</p>
              <?php else: ?>
                <div class="grid grid-2">
                  <?php foreach ($portfolios as $item): ?>
                    <div class="portfolio-card">
                      <div class="portfolio-card__media">
                        <img src="<?= e($resolvePortfolioImg($item)) ?>" alt="<?= e((string) ($item['title'] ?? 'Portofolio')) ?>">
                      </div>
                      <div class="portfolio-card__body">
                        <strong class="body-sm"><?= e((string) ($item['title'] ?? 'Portofolio')) ?></strong>
                        <?php if (!empty($item['description'])): ?>
                          <p class="caption"><?= e((string) $item['description']) ?></p>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <aside class="sticky-panel stack-md">
            <div class="card stack-md">
              <div class="between">
                <span class="caption">Harga Mulai</span>
                <span class="h2 price-text"><?= e(format_rupiah($service['starting_price'])) ?></span>
              </div>
              <p class="caption text-muted">Harga final, nominal DP (maks. 50%), dan pelunasan ditentukan saat tahap negosiasi melalui Agreement Form.</p>
              <div class="kv-list">
                <div class="kv-row"><span class="kv-label">Estimasi Pengerjaan</span><span class="kv-value"><?= (int) $service['estimated_days'] ?> hari</span></div>
                <div class="kv-row"><span class="kv-label">Kuota Revisi Minor</span><span class="kv-value">Maks. 2 kali</span></div>
                <div class="kv-row"><span class="kv-label">Skema Pembayaran</span><span class="kv-value">DP &amp; Pelunasan</span></div>
              </div>

              <?php if (!$isLoggedIn): ?>
                <a href="<?= e(app_url('auth/login.php')) ?>" class="btn btn-primary btn-lg btn-block">Masuk untuk Memesan</a>
                <a href="<?= e(app_url('auth/register.php')) ?>" class="btn btn-outline btn-block">Daftar Akun Baru</a>
              <?php elseif ($isAdmin): ?>
                <p class="caption text-muted">Anda sedang masuk sebagai Admin. Pemesanan jasa hanya tersedia untuk akun Client.</p>
              <?php elseif ($isOwner): ?>
                <p class="caption text-muted">Ini adalah layanan milik Anda sendiri sehingga tidak dapat dipesan.</p>
                <a href="<?= e(app_url('freelance/incoming-orders.php')) ?>" class="btn btn-outline btn-block">Lihat Pesanan Masuk</a>
              <?php else: ?>
                <a href="<?= e(app_url('client/order-request.php?service_id=' . (int) $service['id'])) ?>" class="btn btn-primary btn-lg btn-block">Pesan Jasa</a>
              <?php endif; ?>
            </div>

            <div class="card stack-sm">
              <div class="freelancer-card__head">
                <span class="avatar avatar-lg"><img src="<?= e($avatarSrc) ?>" alt="<?= e($service['freelancer_name']) ?>"></span>
                <div>
                  <a href="<?= e($freelancerProfileUrl) ?>" class="h5"><?= e($service['freelancer_name']) ?></a>
                  <p class="caption"><?= e($service['headline'] ?? 'Freelancer') ?> &bull; <?= e($service['location'] ?? 'Indonesia') ?></p>
                </div>
              </div>
              <p class="body-sm text-muted"><?= e($service['bio'] ?? 'Belum ada bio.') ?></p>
              <a href="<?= e($freelancerProfileUrl) ?>" class="btn btn-secondary btn-sm btn-block">Kunjungi Profil Freelancer</a>
            </div>
          </aside>
        </div>
      </div>
    </section>
  </main>

<?php require_once BASE_PATH . '/app/includes/footer.php'; ?>